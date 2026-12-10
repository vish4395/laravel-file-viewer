<?php

namespace Vish4395\LaravelFileViewer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\MimeTypes;
use Vish4395\LaravelFileViewer\Events\FileDownloaded;
use Vish4395\LaravelFileViewer\Events\FileStreamed;
use Vish4395\LaravelFileViewer\Events\PreviewDenied;
use Vish4395\LaravelFileViewer\Events\PreviewRequested;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\PreviewFile;
use Vish4395\LaravelFileViewer\Remote\RemoteSource;
use Vish4395\LaravelFileViewer\Security\RemoteUrlGuard;

/**
 * Relays a remote file (LaravelFileViewer::remote()). Signed URL only; remote.enabled, the URL checks
 * and the gate are applied again on every request.
 */
class RemoteController
{
    public function __invoke(Request $request, RemoteUrlGuard $guard, RemoteSource $source): Response
    {
        $url = $request->query('url');
        abort_unless(is_string($url) && $url !== '', 404);

        PreviewRequested::dispatch(LaravelFileViewer::REMOTE, $url);

        $target = RemoteUrlGuard::enabled() ? $guard->check($url) : null;
        if ($target === null) {
            PreviewDenied::dispatch(LaravelFileViewer::REMOTE, $url, RemoteUrlGuard::enabled() ? PreviewDenied::REASON_INVALID_PATH : PreviewDenied::REASON_DISK_NOT_ALLOWED, 'stream');
            abort(404);
        }

        // The gate decides on the canonical URL: exactly what will be fetched.
        LaravelFileViewer::authorize(LaravelFileViewer::REMOTE, $target['url'], 'stream');

        $urlPath = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        $name = $request->query('name');
        $name = is_string($name) && $name !== '' ? $name : (basename($urlPath) ?: 'file');
        $typeSource = PreviewFile::extensionOf($urlPath) !== '' ? $urlPath : $name;
        // The type comes from the extension where the package knows it, else a safe generic type:
        // never the remote server's word alone, which could claim text/html.
        $mimeType = PreviewFile::resolveMimeType('application/octet-stream', $typeSource);
        if ($mimeType === 'application/octet-stream') {
            $guessed = (new MimeTypes)->getMimeTypes(PreviewFile::extensionOf($typeSource))[0] ?? null;
            $mimeType = $guessed ?? 'application/octet-stream';
        }

        $download = $request->boolean('download');
        $fallback = str_replace(['%', '/', '\\', '"'], '', Str::ascii($name)) ?: 'file';
        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => HeaderUtils::makeDisposition($download ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE, $name, $fallback),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ];
        if (! FileController::isPassive(strtolower($mimeType))) {
            $headers['Content-Security-Policy'] = "sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'";
        }

        $range = $request->headers->get('Range');
        $response = $source->stream($url, is_string($range) ? $range : null, $headers);
        if ($response === null) {
            PreviewDenied::dispatch(LaravelFileViewer::REMOTE, $url, PreviewDenied::REASON_NOT_FOUND, 'stream');
            abort(404);
        }

        if ($download) {
            FileDownloaded::dispatch(LaravelFileViewer::REMOTE, $url, $name);
        } elseif (! is_string($range) || preg_match('/^bytes=0-/i', trim($range))) {
            FileStreamed::dispatch(LaravelFileViewer::REMOTE, $url, $mimeType);
        }

        return $response;
    }
}
