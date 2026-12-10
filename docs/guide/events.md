[← Documentation](../README.md)

# Events

The package dispatches Laravel events for audit logs, analytics and alerts. It stores nothing itself. Payloads never contain signed URLs, which would grant access to the file.

All classes are in `Vish4395\LaravelFileViewer\Events`.

## Preview and access

| Event | When | Properties |
|---|---|---|
| `PreviewRequested` | A preview or file request arrives, before any check | `disk`, `path` |
| `PreviewAuthorized` | The gate allowed access (only when `authorization.gate` is set) | `disk`, `path`, `context` |
| `PreviewDenied` | Access refused, just before the 403/404 | `disk`, `path`, `reason`, `context` |
| `RendererResolved` | A viewer was picked | `disk`, `path`, `mimeType`, `extension`, `renderer` (`null` = download page) |
| `RendererFailed` | A renderer threw while building the page (the exception is rethrown) | `disk`, `path`, `renderer`, `exception` |
| `PreviewOpened` | The viewer page was built | `disk`, `path`, `name`, `mimeType`, `size`, `renderer` |
| `FileStreamed` | The file was served for viewing (range requests while seeking a video don't count again) | `disk`, `path`, `mimeType` |
| `FileDownloaded` | The file was served as a download | `disk`, `path`, `name` |

`context` is `preview` or `stream`. `PreviewDenied::$reason` is one of `invalid_path`, `disk_not_allowed`, `unauthorized`, `not_found` (also available as `PreviewDenied::REASON_*` constants).

## Conversion

| Event | When | Properties |
|---|---|---|
| `ConversionStarted` | A converter starts | `disk`, `path`, `converter` |
| `ConversionCompleted` | It finished | `disk`, `path`, `converter`, `outputExtension`, `seconds` |
| `ConversionFailed` | It failed; the download page is shown | `disk`, `path`, `converter`, `reason` |

## Examples

Audit log of views and downloads:

```php
use Illuminate\Support\Facades\Event;
use Vish4395\LaravelFileViewer\Events\FileDownloaded;
use Vish4395\LaravelFileViewer\Events\PreviewOpened;

Event::listen(function (PreviewOpened $event) {
    AuditLog::create(['user_id' => auth()->id(), 'action' => 'view', 'disk' => $event->disk, 'path' => $event->path]);
});

Event::listen(function (FileDownloaded $event) {
    AuditLog::create(['user_id' => auth()->id(), 'action' => 'download', 'disk' => $event->disk, 'path' => $event->path]);
});
```

Alert on repeated denials:

```php
use Vish4395\LaravelFileViewer\Events\PreviewDenied;

Event::listen(function (PreviewDenied $event) {
    if ($event->reason === PreviewDenied::REASON_UNAUTHORIZED) {
        Log::warning('File preview denied', ['user' => auth()->id(), 'path' => $event->path]);
    }
});
```

Find formats your users open that have no viewer:

```php
use Vish4395\LaravelFileViewer\Events\RendererResolved;

Event::listen(fn (RendererResolved $e) => $e->renderer ?? Log::info('No viewer for .'.$e->extension));
```

Failures in the browser (for example a damaged file a JavaScript library cannot read) are reported by the [frontend events](javascript-api.md#events), not by `RendererFailed`.

Next: [Custom renderers](custom-renderers.md)
