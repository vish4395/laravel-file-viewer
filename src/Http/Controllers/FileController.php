<?php

namespace Vish4395\LaravelFileViewer\Http\Controllers;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Vish4395\LaravelFileViewer\Conversion\ConversionManager;
use Vish4395\LaravelFileViewer\Events\FileDownloaded;
use Vish4395\LaravelFileViewer\Events\FileStreamed;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Streams a file from a storage disk. Reached only through a signed, expiring URL;
 * the configured authorization gate is checked again on every request.
 */
class FileController
{
    /**
     * Types a browser displays without running scripts. Every other type is served with a
     * sandbox CSP, so opening the stream URL directly can never execute script on the app's origin.
     */
    public static function isPassive(string $mime): bool
    {
        if ($mime === 'image/svg+xml' || str_contains($mime, 'xml')) {
            return false;
        }

        return str_starts_with($mime, 'image/')
            || str_starts_with($mime, 'audio/')
            || str_starts_with($mime, 'video/')
            || in_array($mime, ['application/pdf', 'text/plain', 'text/csv'], true);
    }

    public function __invoke(Request $request): Response
    {
        $disk = $request->query('disk');
        $path = $request->query('path');

        abort_unless(is_string($disk) && $disk !== '' && is_string($path), 404);

        $path = LaravelFileViewer::guard($disk, $path, 'stream');

        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk($disk);

        $name = $request->query('name');
        $name = is_string($name) && $name !== '' ? $name : basename($path);
        $disposition = $request->boolean('download') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE;
        $mimeType = PreviewFile::resolveMimeType($storage->mimeType($path), $path);

        // The converted copy is served only after the original passed its checks above, and is looked
        // up from the original's identity: a cache path never appears in a URL.
        $servePath = $path;
        if ($request->query('variant') === 'converted') {
            $source = LaravelFileViewer::describe($disk, $path);
            $cached = $source ? app(ConversionManager::class)->cached($source) : null;
            abort_if($cached === null, 404);
            $storage = Storage::disk($cached['disk']);
            $servePath = $cached['path'];
            $mimeType = ConversionManager::mimeFor($cached['extension']);
            $name = pathinfo($name, PATHINFO_FILENAME).'.'.$cached['extension'];
        }

        $headers = [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ];

        $base = strtolower(trim((string) strtok($mimeType, ';')));
        if (! self::isPassive($base)) {
            // Opened directly in a tab, the file is shown but its scripts cannot run.
            $headers['Content-Security-Policy'] = "sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'";
        }

        if ($storage->getAdapter() instanceof LocalFilesystemAdapter) {
            // Supports HTTP Range requests (video seeking, partial PDF loading), ETag and Last-Modified.
            $response = new BinaryFileResponse($storage->path($servePath), 200, $headers, false, null, true, true);
            $response->headers->set('Content-Type', $mimeType);
            $response->setContentDisposition($disposition, $name, $this->fallbackName($name));

            if ($response->isNotModified($request)) {
                return $response; // 304: the browser's copy is current, not a new view
            }

            $this->report($request, $disk, $path, $name, $mimeType);

            return $response;
        }

        if (config('laravel-file-viewer.stream.use_temporary_urls', false) && $storage->providesTemporaryUrls()) {
            $expiry = now()->addMinutes(max(1, (int) config('laravel-file-viewer.stream.temporary_url_expiry', 5)));
            $this->report($request, $disk, $path, $name, $mimeType);

            // The storage service serves the bytes, with its own range and caching support.
            return redirect()->away($storage->temporaryUrl($servePath, $expiry, [
                'ResponseContentType' => $mimeType,
                'ResponseContentDisposition' => HeaderUtils::makeDisposition($disposition, $name, $this->fallbackName($name)),
            ]));
        }

        return $this->streamFromDisk($request, $storage, $disk, $path, $name, $mimeType, $headers, $disposition, $servePath);
    }

    /**
     * Streams a file from a non-local disk without loading it into memory. Sends ETag and
     * Last-Modified (answering 304 when the browser's copy is current) and honours a single
     * byte range when the disk's stream can seek; otherwise it sends the whole file and
     * advertises "Accept-Ranges: none". For seeking in large videos on S3-like disks, enable
     * stream.use_temporary_urls instead.
     *
     * @param  array<string, string>  $headers
     */
    private function streamFromDisk(Request $request, FilesystemAdapter $storage, string $disk, string $path, string $name, string $mimeType, array $headers, string $disposition, ?string $servePath = null): Response
    {
        $servePath ??= $path;
        $size = (int) $storage->size($servePath);
        $lastModified = null;
        try {
            $lastModified = $storage->lastModified($servePath);
        } catch (\Throwable) {
            // Not every adapter reports it.
        }

        $response = new StreamedResponse(null, 200, $headers);
        $response->setEtag(sha1($disk.'|'.$servePath.'|'.$size.'|'.$lastModified));
        if ($lastModified !== null) {
            $response->setLastModified((new \DateTimeImmutable)->setTimestamp($lastModified));
        }
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition($disposition, $name, $this->fallbackName($name)));

        if ($response->isNotModified($request)) {
            return $response;
        }

        $stream = $storage->readStream($servePath);
        abort_if($stream === null, 404);
        $seekable = stream_get_meta_data($stream)['seekable'];
        [$start, $end] = [0, max(0, $size - 1)];

        $range = $request->headers->get('Range');
        if ($seekable && is_string($range) && $size > 0) {
            $parsed = $this->parseRange($range, $size);
            if ($parsed === false) {
                fclose($stream);

                return new Response('', 416, ['Content-Range' => "bytes */{$size}"] + $headers);
            }
            if ($parsed !== null && ! $this->ifRangeFails($request, $response)) {
                [$start, $end] = $parsed;
                $response->setStatusCode(206);
                $response->headers->set('Content-Range', "bytes {$start}-{$end}/{$size}");
            }
        }

        $response->headers->set('Accept-Ranges', $seekable ? 'bytes' : 'none');
        $response->headers->set('Content-Length', (string) ($size > 0 ? $end - $start + 1 : 0));
        $this->report($request, $disk, $path, $name, $mimeType);

        $response->setCallback(function () use ($stream, $start, $end, $size) {
            if ($start > 0) {
                fseek($stream, $start);
            }
            $remaining = $size > 0 ? $end - $start + 1 : 0;
            while ($remaining > 0 && ! feof($stream)) {
                $chunk = fread($stream, (int) min(1024 * 1024, $remaining));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $remaining -= strlen($chunk);
                echo $chunk;
                flush();
            }
            fclose($stream);
        });

        return $response;
    }

    /**
     * One range of "bytes=a-b", "bytes=a-" or "bytes=-n". Null when the header is not a single
     * byte range (ignored: the whole file is sent); false when it cannot be satisfied (416).
     *
     * @return array{int, int}|false|null
     */
    private function parseRange(string $header, int $size): array|false|null
    {
        if (! preg_match('/^bytes=(\d*)-(\d*)$/', trim($header), $m) || ($m[1] === '' && $m[2] === '')) {
            return null;
        }

        if ($m[1] === '') {
            $length = (int) $m[2];
            if ($length === 0) {
                return false;
            }

            return [max(0, $size - $length), $size - 1];
        }

        $start = (int) $m[1];
        $end = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);

        return $start >= $size || $start > $end ? false : [$start, $end];
    }

    /** If-Range with a validator that no longer matches: send the whole, current file. */
    private function ifRangeFails(Request $request, Response $response): bool
    {
        $ifRange = $request->headers->get('If-Range');

        return is_string($ifRange) && $ifRange !== '' && $ifRange !== $response->getEtag()
            && $ifRange !== $response->headers->get('Last-Modified');
    }

    private function report(Request $request, string $disk, string $path, string $name, string $mimeType): void
    {
        if ($request->boolean('download')) {
            FileDownloaded::dispatch($disk, $path, $name);
        } elseif (! $this->isFollowUpRange($request)) {
            FileStreamed::dispatch($disk, $path, $mimeType);
        }
    }

    /** A Range request that does not start at byte 0 continues a view already counted. */
    private function isFollowUpRange(Request $request): bool
    {
        $range = (string) $request->headers->get('Range', '');

        return $range !== '' && ! preg_match('/^bytes=0-/i', trim($range));
    }

    private function fallbackName(string $name): string
    {
        $fallback = str_replace(['%', '/', '\\', '"'], '', Str::ascii($name));

        return $fallback !== '' ? $fallback : 'file';
    }
}
