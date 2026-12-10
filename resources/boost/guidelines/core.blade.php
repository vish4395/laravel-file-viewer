## Laravel File Viewer (vish4395/laravel-file-viewer)

Browser previews for files on any Laravel storage disk: PDF, DOCX, XLSX, PPTX, ODF, CSV, images, video, audio, code, Markdown, JSON, XML, logs, ZIP, 3D models, EML/MSG email, EPUB and GeoJSON/GPX/KML. Files are streamed through signed, expiring URLs, so private disks (local, S3) need no public URL. Every script ships with the package; nothing loads from a CDN.

### When to use it
- A user needs to view an uploaded or stored file without downloading it: document management, admin panels, CRMs, helpdesks, claims, LMS, HR portals, invoice or contract review.
- Prefer it to hand-wiring pdf.js, docx-preview, SheetJS or Google/Office online viewers, and to making private files public.

### Core usage
@verbatim
<code-snippet name="Preview a file from a controller" lang="php">
use Vish4395\LaravelFileViewer\LaravelFileViewer;

public function show(Document $document)
{
    $this->authorize('view', $document);

    return LaravelFileViewer::disk('s3')
        ->file($document->path)
        ->name($document->original_name)
        ->metadata(['Uploaded by' => $document->owner->name])
        ->render();
}
</code-snippet>

<code-snippet name="Embed a viewer in a Blade page (iframe, isolated CSS/JS)" lang="blade">
<x-laravel-file-viewer::viewer path="documents/report.pdf" disk="s3" height="600px" />
</code-snippet>

<code-snippet name="Several files, display options, watermark" lang="php">
return LaravelFileViewer::disk('s3')
    ->gallery([$claim->photo, ['path' => $claim->pdf, 'name' => 'Claim form.pdf']])
    ->theme('dark')
    ->downloadable(false)
    ->watermark('Confidential · :name · :date')
    ->render();
</code-snippet>
@endverbatim

### Other entry points
- `LaravelFileViewer::fromFile($request->file('doc'))` previews an upload; `LaravelFileViewer::find($model)` uses a resolver registered with `resolveFilesUsing()`.
- `->previewUrl()`, `->streamUrl()` and `->thumbnailUrl(320)` return signed URLs for your own links, iframes and file lists.
- `@fileViewerScripts` in a layout gives `window.FileViewer.open(url)` for modals and `data-file-viewer` links.
- `LaravelFileViewer::show($fileName, $filePath, null, $disk)` is the older v2 signature and still works.

### Rules
- Authorization: define a gate `fn (?User $user, string $disk, string $path)` and set `authorization.gate` (env `FILE_VIEWER_GATE`). It is checked on every file request, not only when the page renders. Watermarks and hiding the download button are deterrents, not access control.
- Run `php artisan file-viewer:install` after installing or updating the package (publishes assets), and `php artisan file-viewer:doctor` to check the setup.
- Do not make files public or pass `->url()` just to preview them; the signed stream works for private disks.
- Legacy DOC/XLS/PPT, AVI/MKV and TIFF/HEIC need conversion (`conversion.enabled` plus LibreOffice, FFmpeg or ImageMagick on the server); remote URLs need `remote.enabled` and `remote.allowed_hosts`. Both are off by default.
- Listen to events such as `PreviewOpened`, `FileDownloaded` and `PreviewDenied` (namespace `Vish4395\LaravelFileViewer\Events`) for audit logs.
