<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\PreviewFile;

$kinds = [
    'documents' => ['label' => 'Documents', 'icon' => 'fa-file-lines', 'ext' => ['pdf', 'docx', 'odt', 'doc', 'rtf']],
    'slides' => ['label' => 'Presentations', 'icon' => 'fa-display', 'ext' => ['pptx', 'ppt', 'odp']],
    'sheets' => ['label' => 'Spreadsheets', 'icon' => 'fa-table', 'ext' => ['xlsx', 'xls', 'ods', 'csv', 'tsv']],
    'images' => ['label' => 'Images', 'icon' => 'fa-image', 'ext' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif', 'bmp', 'ico']],
    'media' => ['label' => 'Audio & video', 'icon' => 'fa-play', 'ext' => ['mp4', 'webm', 'mov', 'm4v', 'ogv', 'mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac', 'opus']],
    'more' => ['label' => '3D, mail, books & maps', 'icon' => 'fa-cube', 'ext' => ['glb', 'gltf', 'stl', 'obj', 'eml', 'msg', 'epub', 'geojson', 'gpx', 'kml']],
    'code' => ['label' => 'Code & data', 'icon' => 'fa-code', 'ext' => ['php', 'js', 'ts', 'json', 'xml', 'yaml', 'yml', 'md', 'txt', 'log', 'css', 'html', 'py', 'sql', 'sh']],
    'archives' => ['label' => 'Archives', 'icon' => 'fa-file-zipper', 'ext' => ['zip', 'rar', 'tar', 'gz', '7z']],
];

$sampleFiles = function () use ($kinds) {
    $disk = Storage::disk('samples');

    return collect($disk->allFiles())
        ->reject(fn (string $path) => str_starts_with(basename($path), '.'))
        ->map(function (string $path) use ($disk, $kinds) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $kind = collect($kinds)->search(fn ($k) => in_array($ext, $k['ext'], true)) ?: 'other';

            return [
                'path' => $path,
                'name' => basename($path),
                'ext' => $ext,
                'kind' => $kind,
                'size' => LaravelFileViewer::formatBytes((int) $disk->size($path), 1),
                'icon' => LaravelFileViewer::getIconClass(PreviewFile::resolveMimeType($disk->mimeType($path), $path)),
            ];
        })
        ->sortBy([
            fn ($a, $b) => (array_search($a['kind'], $order = ['documents', 'slides', 'sheets', 'images', 'media', 'code', 'archives', 'other'], true)) <=> array_search($b['kind'], $order, true),
            ['name', 'asc'],
        ])
        ->values();
};

Route::get('/', function () use ($kinds, $sampleFiles) {
    $files = $sampleFiles();

    return view('demo::home', ['files' => $files, 'kinds' => $kinds]);
});

// Optional demo switches: ?watermark=Text&download=0&print=0&theme=dark
Route::get('/view', function () {
    $preview = LaravelFileViewer::file((string) request('path'))->metadata(['Source' => 'workbench/samples']);
    if (request()->filled('watermark')) {
        $preview->watermark((string) request('watermark'));
    }
    if (request()->has('download')) {
        $preview->downloadable(request()->boolean('download'));
    }
    if (request()->has('print')) {
        $preview->printable(request()->boolean('print'));
    }
    if (request()->filled('locale')) {
        $preview->locale((string) request('locale'));
    }
    if (in_array(request('theme'), ['light', 'dark', 'system'], true)) {
        $preview->theme((string) request('theme'));
    }

    return $preview;
});

Route::get('/embed', fn () => view('demo::embed', [
    'path' => (string) request('path'),
    'files' => $sampleFiles(),
    'kinds' => $kinds,
]));

// In-page JavaScript API demo: modal, gallery and an inline viewer with live events.
Route::get('/languages', function () {
    $languages = ['en' => 'English', 'zh_CN' => '中文 (简体)', 'hi' => 'हिन्दी', 'es' => 'Español', 'ar' => 'العربية', 'fr' => 'Français', 'bn' => 'বাংলা', 'pt_BR' => 'Português (Brasil)', 'ru' => 'Русский', 'id' => 'Bahasa Indonesia', 'de' => 'Deutsch', 'ja' => '日本語'];
    $files = collect(['rich-paper.pdf', 'animated-deck.pptx', 'sales.xlsx', 'rich-demo.docx', 'laravel.log', 'update.eml', 'tiny-book.epub', 'photo-coast.jpg', 'sample.rar'])
        ->filter(fn ($p) => Storage::disk('samples')->exists($p))->values()->all();
    $current = array_key_exists((string) request('locale'), $languages) ? (string) request('locale') : 'ar';
    $path = in_array(request('path'), $files, true) ? (string) request('path') : ($files[0] ?? 'sample.pdf');

    return view('demo::languages', [
        'languages' => $languages,
        'files' => $files,
        'current' => $current,
        'path' => $path,
        'src' => LaravelFileViewer::disk('samples')->file($path)->locale($current)->previewUrl(),
    ]);
});

Route::get('/js-api', fn () => view('demo::js-api', [
    'files' => collect(['rich-paper.pdf', 'animated-deck.pptx', 'rich-demo.docx', 'photo-coast.jpg', 'photo-city.jpg'])
        ->filter(fn ($p) => Storage::disk('samples')->exists($p))
        ->map(fn ($p) => ['name' => $p, 'url' => LaravelFileViewer::disk('samples')->file($p)->previewUrl()])
        ->values(),
]));

// Gallery mode: several files on one page.
Route::get('/gallery', fn () => LaravelFileViewer::disk('samples')
    ->name('Sample gallery')
    ->gallery(['rich-paper.pdf', 'photo-coast.jpg', 'animated-deck.pptx', 'rich-demo.docx', '../secret.txt', 'missing.pdf']));

// Gallery of browser-test fixtures (tests/Browser/fixtures), used by the Playwright suite.
Route::get('/fixture-gallery', fn () => LaravelFileViewer::disk('samples')
    ->name('Fixture gallery')
    ->gallery(['outline-test.pdf', 'gradient.png', 'animated-deck.pptx', 'letter.docx']));

// Remote URL source demo: /remote?url=https://…. Remote sources are off by default; the demo app
// enables them for every request (the stream route checks the setting again).
config(['laravel-file-viewer.remote.enabled' => true]);
Route::get('/remote', function () {
    return LaravelFileViewer::remote((string) request('url'))->metadata(['Source' => 'remote URL']);
});

// fromFile(): preview an uploaded file.
Route::post('/upload', function (Request $request) {
    $request->validate(['file' => ['required', 'file', 'max:51200']]);

    return LaravelFileViewer::fromFile($request->file('file'))->metadata(['Source' => 'upload']);
});

// find(): application identifiers resolved to files (here: IDs mapped to samples).
LaravelFileViewer::resolveFilesUsing(fn ($id) => match ((int) $id) {
    1 => ['disk' => 'samples', 'path' => 'rich-review.pdf', 'name' => 'Document #1 (rich-review.pdf)'],
    2 => ['disk' => 'samples', 'path' => 'sales.xlsx', 'name' => 'Document #2 (sales.xlsx)'],
    default => null,
});
Route::get('/find/{id}', fn (string $id) => LaravelFileViewer::find($id)->metadata(['Source' => 'resolver']));
