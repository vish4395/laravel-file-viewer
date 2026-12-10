<?php

namespace Vish4395\LaravelFileViewer\Thumbnails;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Vish4395\LaravelFileViewer\Conversion\ConversionManager;
use Vish4395\LaravelFileViewer\Conversion\FfmpegConverter;
use Vish4395\LaravelFileViewer\Conversion\LibreOfficeConverter;
use Vish4395\LaravelFileViewer\Conversion\ProcessRunner;
use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Thumbnails for galleries and file lists.
 *
 * Images are resized with GD (no external program) after a pixel-count check, so a small file that
 * decodes to a huge bitmap is refused. PDF first pages (pdftoppm), video posters (FFmpeg) and documents
 * (LibreOffice → PDF → pdftoppm) need conversion.enabled and the program installed. Thumbnails are
 * cached under a key of source disk, path, size, modification time, generator version, width and
 * format, and are only served through a signed URL after the source file's path rules and gate pass.
 */
class ThumbnailManager
{
    public const VERSION = '1';

    /** @var list<string> */
    public const IMAGES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    /** @var list<string> */
    public const VIDEOS = ['mp4', 'webm', 'mov', 'm4v', 'ogv', 'avi', 'mkv', 'wmv', 'flv', 'mpg', 'mpeg', '3gp'];

    /** @var list<string> */
    public const DOCUMENTS = ['docx', 'doc', 'odt', 'rtf', 'pptx', 'ppt', 'odp', 'xlsx', 'xls', 'ods'];

    public static function enabled(): bool
    {
        return (bool) config('laravel-file-viewer.thumbnails.enabled', true);
    }

    /** The allowed width closest to the one asked for. */
    public static function width(int $requested): int
    {
        $widths = array_values(array_filter(array_map('intval', (array) config('laravel-file-viewer.thumbnails.widths', [160, 320, 640])), fn ($w) => $w > 0));
        if ($widths === []) {
            return 320;
        }
        usort($widths, fn ($a, $b) => abs($a - $requested) <=> abs($b - $requested));

        return $widths[0];
    }

    public static function format(): string
    {
        return function_exists('imagewebp') && config('laravel-file-viewer.thumbnails.format', 'webp') === 'webp' ? 'webp' : 'jpg';
    }

    public function cachePath(PreviewFile $file, int $width): string
    {
        $key = hash('sha256', implode('|', [$file->disk, $file->path, $file->size, (string) $file->lastModified, self::VERSION, $width, self::format()]));

        return ConversionManager::cacheDirectory().'/thumbnails/'.substr($key, 0, 2).'/'.$key.'.'.self::format();
    }

    /** Whether a thumbnail can be made for this file with what is installed and enabled. */
    public function supports(PreviewFile $file): bool
    {
        if (! self::enabled() || ! function_exists('imagecreatefromstring')) {
            return false;
        }
        if (in_array($file->extension, self::IMAGES, true)) {
            return true;
        }
        if (! ConversionManager::enabled()) {
            return false;
        }
        if ($file->extension === 'pdf') {
            return ProcessRunner::available($this->pdftoppm());
        }
        // Converters are used only when listed in conversion.converters (the operator's allowlist).
        if (in_array($file->extension, self::VIDEOS, true)) {
            return $this->manager()->configured(FfmpegConverter::class) !== null; // every VIDEOS entry has a forced demuxer
        }

        return in_array($file->extension, self::DOCUMENTS, true)
            && $this->manager()->configured(LibreOfficeConverter::class) !== null && ProcessRunner::available($this->pdftoppm());
    }

    /**
     * The cached thumbnail, made if needed. Null when none can be made (the caller shows an icon).
     *
     * @return array{disk: string, path: string, mime: string}|null
     */
    public function get(PreviewFile $file, int $width, bool $queue = true): ?array
    {
        $width = self::width($width);
        $disk = Storage::disk(ConversionManager::cacheDisk());
        $target = $this->cachePath($file, $width);
        $mime = self::format() === 'webp' ? 'image/webp' : 'image/jpeg';

        if ($disk->exists($target)) {
            return ['disk' => ConversionManager::cacheDisk(), 'path' => $target, 'mime' => $mime];
        }
        if (! $this->supports($file)) {
            return null;
        }

        // Size caps for every type: images are decoded in PHP, the rest go to external programs.
        $isImage = in_array($file->extension, self::IMAGES, true);
        $max = $isImage
            ? (int) config('laravel-file-viewer.thumbnails.max_source_size', 30 * 1024 * 1024)
            : (int) config('laravel-file-viewer.conversion.max_size', 100 * 1024 * 1024);
        if ($max > 0 && $file->size > $max) {
            return null;
        }

        // With conversion.queue, external programs never run inside a web request: queue the work
        // (once, behind a lock) and answer 404 until the thumbnail is cached.
        if (! $isImage && $queue && config('laravel-file-viewer.conversion.queue', false)) {
            $lock = 'laravel-file-viewer:thumb:'.basename($target);
            if (Cache::add($lock, 1, (int) config('laravel-file-viewer.conversion.timeout', 120) + 60)) {
                $job = new GenerateThumbnailJob($file->disk, $file->path, $width);
                if ($connection = config('laravel-file-viewer.conversion.queue_connection')) {
                    $job->onConnection((string) $connection);
                }
                dispatch($job);
            }

            return null;
        }

        $workDir = ConversionManager::makeWorkDir();
        try {
            $input = $workDir.'/input.'.$file->extension;
            ConversionManager::copyToLocal($file->disk, $file->path, $input);
            $image = $this->rasterize($file, $input, $workDir, $width);
            $bytes = $image === null ? null : $this->resize($image, $width);
            if ($bytes === null) {
                return null;
            }
            $disk->put($target, $bytes);

            return ['disk' => ConversionManager::cacheDisk(), 'path' => $target, 'mime' => $mime];
        } catch (\Throwable) {
            return null;
        } finally {
            ConversionManager::removeDirectory($workDir);
        }
    }

    /** A local image file to scale down: the source itself, or a page/frame made from it. */
    private function rasterize(PreviewFile $file, string $input, string $workDir, int $width): ?string
    {
        if (in_array($file->extension, self::IMAGES, true)) {
            return $input;
        }
        if (in_array($file->extension, self::VIDEOS, true)) {
            $ffmpeg = $this->manager()->configured(FfmpegConverter::class);

            return $ffmpeg?->poster($input, $workDir, $file->extension);
        }
        if (in_array($file->extension, self::DOCUMENTS, true)) {
            $office = $this->manager()->configured(LibreOfficeConverter::class);
            if ($office === null) {
                return null;
            }
            $input = $office->convert($input, $workDir, $file);
        }

        // PDF first page at twice the width (sharp after scaling); -r caps the work for huge pages.
        ProcessRunner::run($this->pdftoppm(), ['-f', '1', '-l', '1', '-singlefile', '-png', '-scale-to', (string) ($width * 2), $input, $workDir.'/page'], $workDir, 'pdftoppm');

        return is_file($workDir.'/page.png') ? $workDir.'/page.png' : null;
    }

    private function resize(string $path, int $width): ?string
    {
        $info = @getimagesize($path);
        $maxPixels = (int) config('laravel-file-viewer.thumbnails.max_pixels', 50_000_000);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $maxPixels < $info[0] * $info[1]) {
            return null; // not an image, or a decompression bomb
        }

        $source = @imagecreatefromstring((string) file_get_contents($path));
        if ($source === false) {
            return null;
        }

        [$w, $h] = [$info[0], $info[1]];
        $tw = min($width, $w);
        $th = max(1, (int) round($h * $tw / $w));
        $thumb = imagecreatetruecolor($tw, $th);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagefill($thumb, 0, 0, imagecolorallocatealpha($thumb, 255, 255, 255, 127));
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $tw, $th, $w, $h);
        imagedestroy($source);

        ob_start();
        self::format() === 'webp' ? imagewebp($thumb, null, 80) : imagejpeg($thumb, null, 82);
        imagedestroy($thumb);

        return (string) ob_get_clean() ?: null;
    }

    private function manager(): ConversionManager
    {
        return app(ConversionManager::class);
    }

    private function pdftoppm(): string
    {
        return (string) config('laravel-file-viewer.conversion.binaries.pdftoppm', 'pdftoppm');
    }
}
