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
    private static function isPassive(string $mime): bool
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

        if ($request->boolean('download')) {
            FileDownloaded::dispatch($disk, $path, $name);
        } elseif (! $this->isFollowUpRange($request)) {
            FileStreamed::dispatch($disk, $path, $mimeType);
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
            $response = new BinaryFileResponse($storage->path($path), 200, $headers, false, null, true, true);
            $response->headers->set('Content-Type', $mimeType);
            $response->setContentDisposition($disposition, $name, $this->fallbackName($name));

            return $response;
        }

        if (config('laravel-file-viewer.stream.use_temporary_urls', false) && $storage->providesTemporaryUrls()) {
            $expiry = now()->addMinutes(max(1, (int) config('laravel-file-viewer.stream.temporary_url_expiry', 5)));

            return redirect()->away($storage->temporaryUrl($path, $expiry, [
                'ResponseContentType' => $mimeType,
                'ResponseContentDisposition' => HeaderUtils::makeDisposition($disposition, $name, $this->fallbackName($name)),
            ]));
        }

        return $storage->response($path, $name, $headers, $disposition);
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
