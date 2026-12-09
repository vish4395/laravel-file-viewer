<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

Route::get('/', function () {
    $files = collect(Storage::disk('samples')->allFiles())
        ->reject(fn (string $path) => str_starts_with(basename($path), '.'))
        ->values();

    $items = $files->map(fn (string $path) => sprintf(
        '<li><a href="%s">%s</a> · <a href="%s">embedded</a></li>',
        e(url('/view').'?path='.rawurlencode($path)),
        e($path),
        e(url('/embed').'?path='.rawurlencode($path)),
    ))->implode('');

    return '<!doctype html><title>Laravel File Viewer demo</title><h1>Laravel File Viewer demo</h1>'
        .($items !== '' ? "<ul>{$items}</ul>" : '<p>Drop files into workbench/samples.</p>');
});

Route::get('/view', fn () => LaravelFileViewer::file((string) request('path'))
    ->metadata(['Source' => 'workbench/samples']));

Route::get('/embed', fn () => Blade::render(<<<'BLADE'
    <!doctype html>
    <title>Embedded viewer</title>
    <h1 style="font-family:sans-serif">Host page heading (must keep its own styles)</h1>
    <x-laravel-file-viewer::viewer :path="$path" height="560px" style="border:1px solid #ccc" />
    BLADE, ['path' => (string) request('path')]));
