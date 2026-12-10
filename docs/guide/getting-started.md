[← Documentation](../README.md)

# Getting started

Laravel File Viewer turns a file on any Laravel storage disk into a preview page in the browser. This page takes you from `composer require` to a working preview.

## Requirements

| | Version |
|---|---|
| PHP | 8.2 or newer (8.3+ for Laravel 13) |
| Laravel | 11, 12 or 13 |
| PHP extensions | `fileinfo` (MIME detection). Optional: `gd` (image thumbnails), `curl` (remote URLs) |

> [!NOTE]
> Laravel 11 no longer receives security fixes, and Composer 2.9+ refuses to install it by default. The package still works and is tested on it, but use Laravel 12 or 13 for new projects.

Nothing else is needed for the built-in viewers: they run in the browser with scripts served by your app. Server programs (LibreOffice, FFmpeg, ImageMagick, poppler) are only for the optional [conversion and thumbnails](conversion-and-thumbnails.md).

## 1. Install

```bash
composer require vish4395/laravel-file-viewer
php artisan file-viewer:install
```

The package is auto-discovered. `file-viewer:install` copies the viewer scripts, styles and fonts to `public/vendor/laravel-file-viewer`.

> [!IMPORTANT]
> Run `php artisan file-viewer:install` again **after every package update**, or the browser keeps old scripts. Adding it to your deploy script is the easiest way. `php artisan file-viewer:doctor` warns when the published assets are out of date.

Options:

| Option | What it does |
|---|---|
| `--config` | Also publish `config/laravel-file-viewer.php` |
| `--views` | Also publish the Blade views to `resources/views/vendor/laravel-file-viewer` for customization |

## 2. Show your first preview

```php
use Illuminate\Support\Facades\Route;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

Route::get('/preview', function () {
    return LaravelFileViewer::disk('public')
        ->file('documents/report.pdf')
        ->render();
});
```

Open `/preview` in the browser. The package detects the type (PDF here), picks the matching viewer and streams the file through a signed URL that expires after 60 minutes. The `public` disk is only an example: private disks and S3 work the same way.

## 3. Protect it

A route like the one above lets anyone who can reach it see the file. In a real app:

1. Check access in your controller as usual (`$this->authorize('view', $document)`).
2. Define a gate so that **every file request** is checked again, not only the page. See [Security and authorization](security.md).

```php
// AppServiceProvider::boot()
Gate::define('view-file', fn (?User $user, string $disk, string $path) => $user?->canSeeFile($disk, $path) ?? false);
```

```env
FILE_VIEWER_GATE=view-file
```

## 4. Check the installation

```bash
php artisan file-viewer:doctor
```

It reports PHP and Laravel versions, `APP_KEY`, published assets, routes, disks, the gate, privacy-related options and which conversion programs were found. It exits with an error code when something is wrong, so you can run it in CI or a deploy script.

## Try the demo

Clone the repository and run:

```bash
composer install
composer serve   # http://127.0.0.1:8000
```

The demo lists the files in `workbench/samples` (put your own files there) and has a card for each feature: themes, watermark, languages, gallery, JavaScript modal, remote URLs, uploads and conversion.

## Next steps

- [Usage](usage.md): the fluent API, galleries, the Blade component and signed URLs
- [Supported formats](formats.md): what each viewer can do
- [Configuration](configuration.md): every option
