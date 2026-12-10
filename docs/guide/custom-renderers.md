[← Documentation](../README.md)

# Custom renderers

A renderer decides whether it supports a file and returns the view that shows it. Add one for a format the package doesn't cover, or replace a built-in viewer.

## A view-based renderer

```php
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Renderers\ViewRenderer;

// AppServiceProvider::boot()
LaravelFileViewer::registerRenderer(new ViewRenderer(
    name: 'dicom',
    view: 'previews.dicom',             // your Blade view
    mimeTypes: ['application/dicom'],
    extensions: ['dcm'],
    priority: 60,                       // higher is asked first; built-ins use 50–90
));
```

Extension matches count as much as MIME matches, so `priority` decides conflicts. Built-in priorities: Office and ODF 90, PDF and CSV 80, 3D/email/EPUB/maps 75, archives 70, media 60, text 50.

### The view

Your view receives:

| Variable | Content |
|---|---|
| `$fileUrl` | Signed URL of the file; fetch it in the browser |
| `$downloadUrl` | Signed download URL |
| `$fileName` | Display name |
| `$extension` | Lower-case extension. Use this, not the URL, to decide anything about the type: stream URLs have no extension |
| `$type` | MIME type |
| `$file` | The `PreviewFile` object |
| `$fileData`, `$metadata` | Details rows and metadata (`$metadata['size']`) |
| `$iconClass`, `$filesizebyteformat` | Icon class and formatted size |

To match the built-in look, extend the package layout and include the header:

```blade
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')
    <main class="fv-main">
        <div class="fv-stage" id="stage"></div>
    </main>
</div>
@endsection

@push('scripts')
<script>
    const stage = document.getElementById('stage');
    FileViewerUI.state(stage, 'loading');
    fetch(@json($fileUrl))
        .then((r) => r.arrayBuffer())
        .then((data) => { /* render it */ FileViewerUI.state(stage, null); })
        .catch(() => FileViewerUI.state(stage, 'error'));
</script>
@endpush
```

Look at a built-in view such as `previewFileText.blade.php` for a complete example (loading and error states, toolbar buttons, keyboard shortcuts).

## Full control

Implement `Vish4395\LaravelFileViewer\Contracts\Renderer`:

```php
use Illuminate\Contracts\View\View;
use Vish4395\LaravelFileViewer\Contracts\Renderer;
use Vish4395\LaravelFileViewer\PreviewFile;

class DicomRenderer implements Renderer
{
    public function name(): string { return 'dicom'; }

    public function priority(): int { return 60; }

    public function supports(PreviewFile $file): bool
    {
        return $file->extension === 'dcm';
    }

    public function render(PreviewFile $file, array $viewData): View
    {
        return view('previews.dicom', $viewData);
    }
}
```

Register it with `LaravelFileViewer::registerRenderer(new DicomRenderer)` or list the class in `renderers.register`.

## Replacing or disabling built-ins

Registering a renderer with a built-in name replaces it: `pdf`, `docx`, `xlsx`, `pptx`, `odf`, `csv`, `archive`, `image`, `video`, `audio`, `text`, `epub`, `email`, `model`, `map`. Turn built-ins off with `renderers.disable`.

Next: [Configuration reference](configuration.md)
