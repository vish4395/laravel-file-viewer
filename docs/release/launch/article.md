---
title: How to preview private S3 files in Laravel without making them public
tags: laravel, php, aws, webdev
---

Your users upload contracts, invoices or medical forms to S3. The bucket is private, as it should be. Then someone asks: "Can I just look at the file without downloading it?"

The common shortcuts are poor ones. Making the object public exposes it to anyone with the link. Handing the URL to an online Office viewer sends your customer's document to a third party.

## What you want instead

1. The bucket stays private.
2. Your app decides who may see each file.
3. Links expire.
4. The document is rendered without a third-party service.

## Do it yourself for PDFs and images

Laravel already covers the simple case:

```php
Route::get('/documents/{document}/preview', function (Document $document) {
    Gate::authorize('view', $document);

    return redirect(Storage::disk('s3')->temporaryUrl($document->path, now()->addMinutes(5)));
})->middleware('auth');
```

The browser can show a PDF or an image from that URL, if the object has the right content type. It cannot show a Word document, a spreadsheet or a slide deck: those just download.

## Every other format

I maintain [Laravel File Viewer](https://github.com/vish4395/laravel-file-viewer), which renders those in the browser with JavaScript libraries served from your own app.

```bash
composer require vish4395/laravel-file-viewer:^3.0
php artisan file-viewer:install
```

```php
use Vish4395\LaravelFileViewer\LaravelFileViewer;

Route::get('/documents/{document}/preview', function (Document $document) {
    Gate::authorize('view', $document);

    return LaravelFileViewer::disk('s3')->file($document->path)->render();
})->middleware('auth');
```

The page loads the file through a signed route on your app that expires after 60 minutes by default.

## Authorize the file request too

Checking access on the preview page is not enough: the file has its own URL. By default, anyone holding that signed URL can read the file until it expires. Define a gate and the package checks it on every file request:

```php
// AppServiceProvider::boot()
Gate::define('preview-file', function (User $user, string $disk, string $path) {
    return Document::where('path', $path)->where('user_id', $user->id)->exists();
});
```

```env
FILE_VIEWER_GATE=preview-file
```

## Large files

By default the file is streamed through PHP. For large videos, set `FILE_VIEWER_USE_TEMPORARY_URLS=true` to redirect to S3's own short-lived URL. Your bucket then needs a CORS rule that allows your app's origin.

## Limits

Browser rendering is not pixel-identical to Microsoft Office, and legacy `.doc`, `.xls` and `.ppt` files need optional server-side conversion with LibreOffice. Test with your own documents.

The package is MIT licensed: https://github.com/vish4395/laravel-file-viewer
