<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Vish4395\LaravelFileViewer\Contracts\Converter;
use Vish4395\LaravelFileViewer\Events\ConversionCompleted;
use Vish4395\LaravelFileViewer\Events\ConversionFailed;
use Vish4395\LaravelFileViewer\Events\ConversionStarted;
use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Optional server-side conversion (conversion.enabled, off by default).
 *
 * Results are cached on conversion.cache_disk under a key made from the source disk, path, size,
 * modification time, the converter's name and version and the output type: a changed file gets a new
 * key, and two users can never share an entry for different files. Cached files are only ever served
 * through the original file's signed URL, after the original's path rules and gate pass.
 */
class ConversionManager
{
    public static function enabled(): bool
    {
        return (bool) config('laravel-file-viewer.conversion.enabled', false);
    }

    /** @return list<Converter> Configured converters, installed or not. */
    public function converters(): array
    {
        $list = [];
        foreach ((array) config('laravel-file-viewer.conversion.converters', []) as $class) {
            $converter = app($class);
            if (! $converter instanceof Converter) {
                throw new \InvalidArgumentException("[$class] must implement ".Converter::class.'.');
            }
            $list[] = $converter;
        }

        return $list;
    }

    /**
     * A converter of the given class, only if it is listed in conversion.converters and installed.
     *
     * @template T of Converter
     *
     * @param  class-string<T>  $class
     * @return T|null
     */
    public function configured(string $class): ?Converter
    {
        if (! self::enabled()) {
            return null;
        }
        foreach ($this->converters() as $converter) {
            if ($converter instanceof $class && $converter->available()) {
                return $converter;
            }
        }

        return null;
    }

    public function find(PreviewFile $file): ?Converter
    {
        if (! self::enabled()) {
            return null;
        }

        foreach ($this->converters() as $converter) {
            if ($converter->supports($file) && $converter->available()) {
                return $converter;
            }
        }

        return null;
    }

    public function cacheKey(PreviewFile $file, Converter $converter): string
    {
        return hash('sha256', implode('|', [
            $file->disk, $file->path, $file->size, (string) $file->lastModified,
            $converter->name(), $converter->version(), $converter->outputExtension($file),
        ]));
    }

    public function cachePath(PreviewFile $file, Converter $converter): string
    {
        $key = $this->cacheKey($file, $converter);

        return self::cacheDirectory().'/converted/'.substr($key, 0, 2).'/'.$key.'.'.$converter->outputExtension($file);
    }

    /** Content type of a converted file, by extension (only the types converters produce). */
    public static function mimeFor(string $extension): string
    {
        return [
            'pdf' => 'application/pdf', 'mp4' => 'video/mp4', 'mp3' => 'audio/mpeg',
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp',
        ][$extension] ?? 'application/octet-stream';
    }

    public static function cacheDisk(): string
    {
        return (string) config('laravel-file-viewer.conversion.cache_disk', 'local');
    }

    public static function cacheDirectory(): string
    {
        return trim((string) config('laravel-file-viewer.conversion.cache_directory', 'laravel-file-viewer/cache'), '/') ?: 'laravel-file-viewer/cache';
    }

    /**
     * The cached result for a file, if there is one.
     *
     * @return array{disk: string, path: string, extension: string}|null
     */
    public function cached(PreviewFile $file): ?array
    {
        $converter = $this->find($file);
        if ($converter === null) {
            return null;
        }
        $path = $this->cachePath($file, $converter);

        return Storage::disk(self::cacheDisk())->exists($path)
            ? ['disk' => self::cacheDisk(), 'path' => $path, 'extension' => $converter->outputExtension($file)]
            : null;
    }

    /**
     * Converts a file (or returns the cached result). Null when no converter applies, the file is too
     * large, or the conversion fails (a ConversionFailed event says why).
     *
     * @return array{disk: string, path: string, extension: string}|null
     */
    public function convert(PreviewFile $file): ?array
    {
        $converter = $this->find($file);
        if ($converter === null) {
            return null;
        }

        $cacheDisk = Storage::disk(self::cacheDisk());
        $target = $this->cachePath($file, $converter);
        $extension = $converter->outputExtension($file);
        if ($cacheDisk->exists($target)) {
            return ['disk' => self::cacheDisk(), 'path' => $target, 'extension' => $extension];
        }

        $max = (int) config('laravel-file-viewer.conversion.max_size', 100 * 1024 * 1024);
        if ($max > 0 && $file->size > $max) {
            ConversionFailed::dispatch($file->disk, $file->path, $converter->name(), 'source larger than conversion.max_size');

            return null;
        }

        $workDir = self::makeWorkDir();
        $started = microtime(true);
        ConversionStarted::dispatch($file->disk, $file->path, $converter->name());

        try {
            // The input gets a fixed name: the original file name never reaches the command line.
            $input = $workDir.'/input'.($file->extension !== '' ? '.'.$file->extension : '');
            self::copyToLocal($file->disk, $file->path, $input);

            $output = $converter->convert($input, $workDir, $file);
            $real = realpath($output);
            if ($real === false || ! str_starts_with($real, realpath($workDir).DIRECTORY_SEPARATOR) || filesize($real) === 0) {
                throw new \RuntimeException('The converter returned no usable file.');
            }
            if ($max > 0 && filesize($real) > $max) {
                throw new \RuntimeException('The converted file is larger than conversion.max_size.');
            }

            $stream = fopen($real, 'rb');
            try {
                $cacheDisk->writeStream($target, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            ConversionCompleted::dispatch($file->disk, $file->path, $converter->name(), $extension, round(microtime(true) - $started, 3));

            return ['disk' => self::cacheDisk(), 'path' => $target, 'extension' => $extension];
        } catch (\Throwable $e) {
            ConversionFailed::dispatch($file->disk, $file->path, $converter->name(), $e->getMessage());

            return null;
        } finally {
            self::removeDirectory($workDir);
        }
    }

    /** A new private directory for one job. */
    public static function makeWorkDir(): string
    {
        $base = (string) config('laravel-file-viewer.conversion.work_directory') ?: sys_get_temp_dir();
        $dir = rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'lfv-'.Str::lower(Str::random(24));
        if (! @mkdir($dir, 0700, true)) {
            throw new \RuntimeException('Could not create a conversion work directory.');
        }

        return realpath($dir) ?: $dir;
    }

    public static function copyToLocal(string $disk, string $path, string $destination): void
    {
        $in = Storage::disk($disk)->readStream($path);
        if ($in === null) {
            throw new \RuntimeException('The source file could not be read.');
        }
        $out = fopen($destination, 'wb');
        try {
            stream_copy_to_stream($in, $out);
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    public static function removeDirectory(string $dir): void
    {
        if (! is_dir($dir) || ! str_contains(basename($dir), 'lfv-')) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
