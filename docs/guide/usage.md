[← Documentation](../README.md)

# Usage

There are four ways to show a preview. They all end up on the same viewer page and follow the same security rules.

| Entry point | Use it when |
|---|---|
| [Fluent API](#fluent-api) | You return a preview from a route or controller (recommended) |
| [Gallery](#gallery) | You show several files on one page with previous/next |
| [Blade component](#blade-component) | You embed a viewer inside one of your own pages |
| [Classic `show()`](#classic-show) | You are upgrading from v1/v2 and want to keep existing calls |

For links, lists and JavaScript modals, use the [signed URLs](#signed-urls) or the [JavaScript API](javascript-api.md).

## Fluent API

```php
use Vish4395\LaravelFileViewer\LaravelFileViewer;

class DocumentController extends Controller
{
    public function show(Document $document)
    {
        $this->authorize('view', $document);

        return LaravelFileViewer::disk('s3')
            ->file($document->path)
            ->name($document->original_name)
            ->metadata(['Uploaded by' => $document->owner->name, 'Status' => $document->status])
            ->render();
    }
}
```

The builder implements `Responsable`, so you can also return it without calling `render()`.

| Method | Description |
|---|---|
| `disk(string $disk)` | Storage disk (default: `default_disk`, which is `public`) |
| `file(string $path)` | Path relative to the disk |
| `name(string $name)` | Name shown in the header and used for downloads (default: the file's base name) |
| `metadata(array $data)` | Extra rows in the details panel: `['Label' => 'value']` |
| `url(string $url)` | Load the file from your own URL instead of the signed stream (the browser fetches it directly) |
| `expiresIn(int $minutes)` | Lifetime of the signed URLs for this preview (default: `url_expiry`, 60) |
| `theme(string)`, `downloadable(bool)`, `printable(bool)`, `fullscreen(bool)`, `watermark(string)`, `locale(string)` | [Display options](display-options.md) |
| `render()` | Returns the view |
| `previewUrl()`, `streamUrl(bool $download = false)`, `thumbnailUrl(int $width = 320)` | [Signed URLs](#signed-urls) |

Other ways to create the builder are described in [File sources](file-sources.md): `LaravelFileViewer::fromFile($upload)`, `LaravelFileViewer::find($model)` and `LaravelFileViewer::remote($url)`.

## Gallery

```php
return LaravelFileViewer::disk('s3')
    ->name('Claim #4821')
    ->gallery([
        $claim->photo,                                            // a path
        ['path' => $claim->pdf, 'name' => 'Claim form.pdf'],      // a path with a display name
        $claim->invoice,
    ])
    ->render();
```

One page with a file list (with [thumbnails](conversion-and-thumbnails.md#thumbnails) when available) and previous/next buttons. Keyboard: `←`/`→` on the gallery page, `[`/`]` or `Alt`+`←`/`→` while focus is inside a file.

Each file is checked like a single preview: files the gate refuses, unsafe paths and missing files are left out, and the page returns 404 when none remain. Display options and the watermark apply to every file.

## Blade component

```blade
<x-laravel-file-viewer::viewer path="documents/report.pdf" disk="s3" height="600px" />
```

The viewer is rendered in an iframe, so its CSS and scripts never touch your page.

| Attribute | Default | Description |
|---|---|---|
| `path` | required | Path on the disk |
| `disk` | `default_disk` | Storage disk |
| `name` | file name | Display name |
| `height` | `600px` | Iframe height |
| `:metadata` | `[]` | Details rows |
| `:expires-in` | `url_expiry` | Minutes the URLs are valid |
| `theme` | config | `system`, `light` or `dark` |
| `:downloadable`, `:printable` | config | Show the download / print buttons |
| `watermark` | config | Watermark text |
| `locale` | app locale | Interface language |

Any other HTML attribute (`class`, `style`, `id`, …) is passed to the iframe.

## Classic `show()`

The v2 signature still works:

```php
return LaravelFileViewer::show(
    fileName: 'report.pdf',
    filePath: 'documents/report.pdf',
    fileUrl: null,           // null = signed stream URL; or a URL the browser can reach
    disk: 'public',
    fileData: [['label' => 'Department', 'value' => 'Finance']],
    expiresInMinutes: 30,
);
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `fileName` | `string` | | Display name |
| `filePath` | `string` | | Path relative to the disk |
| `fileUrl` | `?string` | `null` | URL the browser loads the file from; `null` uses the signed stream |
| `disk` | `?string` | `default_disk` | Storage disk |
| `fileData` | `array` | `[]` | Details rows: `[['label' => …, 'value' => …]]` or `['Label' => 'value']` |
| `expiresInMinutes` | `?int` | `url_expiry` | Lifetime of the signed URLs |

The `LaravelFileViewer` facade exposes the same static methods.

## Signed URLs

Use these for your own links, iframes, `<img>` tags and file lists:

```php
$preview = LaravelFileViewer::disk('s3')->file($path);

$preview->previewUrl();       // the viewer page (put it in a link, an iframe or FileViewer.open())
$preview->streamUrl();        // the raw file, for viewing
$preview->streamUrl(true);    // the raw file, as a download
$preview->thumbnailUrl(320);  // a small image; 404 when none can be made
```

All of them are signed with `APP_KEY`, expire after `url_expiry` minutes (or `expiresIn()`), and pass the [gate](security.md#authorization-gate) on every request. Display options set on the builder (theme, watermark, …) are carried in the preview URL and cannot be changed by the user, because the signature covers them.

Next: [Display options](display-options.md)
