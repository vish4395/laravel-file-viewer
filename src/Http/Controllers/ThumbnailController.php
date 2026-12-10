<?php

namespace Vish4395\LaravelFileViewer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Thumbnails\ThumbnailManager;

/**
 * A small image of a file, for galleries and lists. Signed URL only; the source file's path rules,
 * disk allowlist and gate are checked on every request, exactly as for the file itself. 404 when no
 * thumbnail can be made: show a file-type icon instead.
 */
class ThumbnailController
{
    public function __invoke(Request $request, ThumbnailManager $thumbnails): Response
    {
        $disk = $request->query('disk');
        $path = $request->query('path');
        abort_unless(is_string($disk) && $disk !== '' && is_string($path) && ThumbnailManager::enabled(), 404);

        $path = LaravelFileViewer::guard($disk, $path, 'thumbnail');
        $file = LaravelFileViewer::describe($disk, $path);
        $thumb = $file ? $thumbnails->get($file, (int) $request->query('w', 320)) : null;
        abort_if($thumb === null, 404);

        $storage = Storage::disk($thumb['disk']);
        $response = response($storage->get($thumb['path']), 200, [
            'Content-Type' => $thumb['mime'],
            'X-Content-Type-Options' => 'nosniff',
            // Private: a shared cache must never hand one user's thumbnail to another.
            'Cache-Control' => 'private, max-age=86400',
        ]);
        $response->setEtag(basename($thumb['path']));
        $response->isNotModified($request);

        return $response;
    }
}
