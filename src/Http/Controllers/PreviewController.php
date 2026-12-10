<?php

namespace Vish4395\LaravelFileViewer\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

/**
 * The full preview page for a disk path, reached through a signed URL (used by the Blade component).
 */
class PreviewController
{
    public function __invoke(Request $request): View
    {
        $disk = $request->query('disk');
        $path = $request->query('path');
        $name = $request->query('name');
        $meta = $request->query('meta');
        $expiresIn = $request->query('expires_in');

        abort_unless(is_string($disk) && $disk !== '' && is_string($path) && $path !== '', 404);

        $fileData = [];
        if (is_string($meta) && $meta !== '') {
            $decoded = json_decode($meta, true);
            $fileData = is_array($decoded) ? $decoded : [];
        }

        $options = [];
        $opts = $request->query('opts');
        if (is_string($opts) && $opts !== '') {
            $decoded = json_decode($opts, true);
            $options = is_array($decoded) ? $decoded : [];
        }

        $file = LaravelFileViewer::makeFile(
            fileName: is_string($name) && $name !== '' ? $name : basename($path),
            filePath: $path,
            fileUrl: null,
            disk: $disk,
            fileData: $fileData,
            expiresInMinutes: is_numeric($expiresIn) ? (int) $expiresIn : null,
        );

        return LaravelFileViewer::render($file, $options);
    }
}
