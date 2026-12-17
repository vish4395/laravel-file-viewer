# Framework integrations

Laravel File Viewer has no frontend framework dependency. Every viewer is a server-rendered page reached
through a **signed preview URL**, so any stack can show it: link to it, put it in an iframe, or open it with
the small `window.FileViewer` script (`@fileViewerScripts`). The same three building blocks appear in every
example below:

| Building block | PHP | Where it is used |
|---|---|---|
| Full page | `return LaravelFileViewer::disk($disk)->file($path)->render();` (or return the builder) | A route of its own |
| Signed preview URL | `LaravelFileViewer::disk($disk)->file($path)->previewUrl()` | Iframes, links, modals, SPA props |
| Blade component | `<x-laravel-file-viewer::viewer path="..." disk="..." />` | Any Blade view |

Authorization is always server-side: check your policy before creating the URL **and** set the
`authorization.gate` config, which the package re-checks on every preview and file request (see
[Private files and authorization](../README.md#-private-files-and-authorization)). A signed URL is a
short-lived capability: create it per request, for the current user, and don't cache or share it.

## Status

| Stack | Status | How it was checked |
|---|---|---|
| Blade | **Verified** | Workbench demo pages (`/view`, `/embed`, `/gallery`, `/js-api`) and the PHPUnit suite |
| Livewire 3 | Illustrative | Written against the Livewire 3 API, not run in CI |
| Inertia + Vue 3 | Illustrative | Written against Inertia 2 / Vue 3, not run in CI |
| Inertia + React | Illustrative | Written against Inertia 2 / React 18+, not run in CI |
| Filament 4 and 5 | Tested | Separate package [`vish4395/laravel-file-viewer-filament`](https://github.com/vish4395/laravel-file-viewer-filament), tested in CI on Filament 4.15+ and 5 |
| Filament 3 | Illustrative | Written against the Filament 3 actions API, not run in CI |
| Laravel Nova 4/5 | Docs-checked | Corrected against the official Nova 4 and Nova 5 action docs; not run in a licensed Nova app |

Illustrative examples use only the package's public API (the three building blocks above), which is
covered by tests; what is not tested is the surrounding framework code. The Nova example is
docs-checked against the published Nova 4/5 docs only — it has not been run inside a licensed Nova
app, so it stays below Blade's Verified. Report a problem with one of them as an issue and it will
be fixed or marked.

---

## Blade (verified)

**Full page**, with authorization and display options:

```php
// routes/web.php
Route::get('/documents/{document}/preview', function (Document $document) {
    Gate::authorize('view', $document);

    return LaravelFileViewer::disk('s3')
        ->file($document->path)
        ->name($document->original_name)
        ->metadata(['Uploaded by' => $document->owner->name])
        ->downloadable(auth()->user()->can('download', $document))
        ->watermark('Confidential · :name · :date')
        ->render();
})->middleware('auth')->name('documents.preview');
```

**Embedded** in an existing page:

```blade
<x-laravel-file-viewer::viewer :path="$document->path" disk="s3" height="70vh"
    :downloadable="false" watermark="Internal" class="rounded-lg shadow" />
```

**Modal** and **file manager** (a list where every row opens the modal, with previous/next across the list):

```blade
{{-- layouts/app.blade.php, once --}}
@fileViewerScripts

<ul>
    @foreach ($folder->files as $file)
        <li>
            <a href="{{ LaravelFileViewer::disk('s3')->file($file->path)->name($file->name)->previewUrl() }}"
               data-file-viewer="folder-{{ $folder->id }}" data-file-viewer-title="{{ $file->name }}">
                {{ $file->name }}
            </a>
        </li>
    @endforeach
</ul>
```

Links keep working without JavaScript (they open the preview page), and Ctrl/Cmd-click still opens a new tab.

**Private files**: nothing extra. Files are streamed through the package's signed, expiring route; keep
`security.allowed_disks` limited to the disks users may read from.

---

## Livewire 3 (illustrative)

Create the URL in `render()` so it is fresh and signed for the current user. Give the iframe a `wire:key`
tied to the file, so Livewire replaces it when the file changes and leaves it alone otherwise (re-rendering
an iframe reloads the document).

```php
// app/Livewire/DocumentPreview.php
class DocumentPreview extends Component
{
    public Document $document;

    public function render()
    {
        $this->authorize('view', $this->document);

        return view('livewire.document-preview', [
            'previewUrl' => LaravelFileViewer::disk('s3')->file($this->document->path)->name($this->document->name)->previewUrl(),
        ]);
    }
}
```

```blade
{{-- resources/views/livewire/document-preview.blade.php --}}
<div>
    <iframe wire:key="preview-{{ $document->id }}" src="{{ $previewUrl }}" title="{{ $document->name }}"
            allow="fullscreen" style="width:100%;height:70vh;border:0"></iframe>

    {{-- Or a modal --}}
    <button type="button" x-data data-url="{{ $previewUrl }}"
            @click="FileViewer.open($el.dataset.url)">Preview</button>
</div>
```

With `wire:navigate`, keep `@fileViewerScripts` in the layout: the script guards against loading twice.

---

## Inertia + Vue 3 (illustrative)

Create the signed URL in the controller and pass it as a prop. Load `@fileViewerScripts` in
`resources/views/app.blade.php`.

```php
public function show(Document $document)
{
    $this->authorize('view', $document);

    return Inertia::render('Documents/Show', [
        'document' => $document->only('id', 'name'),
        'previewUrl' => LaravelFileViewer::disk('s3')->file($document->path)->name($document->name)->previewUrl(),
    ]);
}
```

```vue
<!-- resources/js/Pages/Documents/Show.vue -->
<script setup>
import { onMounted, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({ document: Object, previewUrl: String })
const container = ref(null)
let viewer = null

function mount() {
  viewer?.destroy()
  viewer = window.FileViewer.create({ container: container.value, source: props.previewUrl, height: '70vh' })
  viewer.on('page-change', (e) => console.log('page', e.detail.page))
}

onMounted(mount)
watch(() => props.previewUrl, mount)
onBeforeUnmount(() => viewer?.destroy())
</script>

<template>
  <div ref="container" />
  <button type="button" @click="window.FileViewer.open(previewUrl)">Open in a modal</button>
</template>
```

TypeScript: `/// <reference path="../../public/vendor/laravel-file-viewer/file-viewer/types/embed.d.ts" />`.

---

## Inertia + React (illustrative)

```jsx
// resources/js/Pages/Documents/Show.jsx
import { useEffect, useRef } from 'react'

export default function Show({ document, previewUrl }) {
  const container = useRef(null)

  useEffect(() => {
    const viewer = window.FileViewer.create({ container: container.current, source: previewUrl, height: '70vh' })
    return () => viewer.destroy() // also runs when previewUrl changes
  }, [previewUrl])

  return (
    <>
      <div ref={container} />
      <button type="button" onClick={() => window.FileViewer.open(previewUrl)}>Open in a modal</button>
    </>
  )
}
```

React 18 Strict Mode mounts effects twice in development; the cleanup above destroys the first viewer, so
only one iframe remains.

---

## Filament 4 and 5

Use the plugin [`vish4395/laravel-file-viewer-filament`](https://github.com/vish4395/laravel-file-viewer-filament). It adds a table action, an infolist entry and a thumbnail column:

```bash
composer require vish4395/laravel-file-viewer-filament
```

```php
use Vish4395\LaravelFileViewerFilament\Actions\PreviewFileAction;
use Vish4395\LaravelFileViewerFilament\Infolists\FilePreviewEntry;

PreviewFileAction::make()->disk('s3')->path(fn (Document $record) => $record->file_path);

FilePreviewEntry::make('file_path')->disk('s3')->height('600px');
```

The action and the entry are hidden when `LaravelFileViewer::allows()` refuses the file, and the preview routes check the gate again on every request.

## Filament 3 (illustrative)

A table or page action that opens the preview in Filament's own modal:

```php
use Filament\Tables\Actions\Action;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

Action::make('preview')
    ->icon('heroicon-o-eye')
    ->authorize(fn (Document $record) => auth()->user()->can('view', $record))
    ->modalHeading(fn (Document $record) => $record->name)
    ->modalWidth('7xl')
    ->modalSubmitAction(false)
    ->modalCancelActionLabel('Close')
    ->modalContent(fn (Document $record) => view('filament.file-preview', [
        'url' => LaravelFileViewer::disk('s3')->file($record->path)->name($record->name)->previewUrl(),
    ]));
```

```blade
{{-- resources/views/filament/file-preview.blade.php --}}
<iframe src="{{ $url }}" title="Preview" allow="fullscreen" style="width:100%;height:75vh;border:0;border-radius:.5rem"></iframe>
```

Filament's panel CSS is not affected: the viewer runs in the iframe.

---

## Laravel Nova 4/5 (docs-checked)

Open the preview in a new tab from an action. Define the action, then register it on the resource:

```php
// app/Nova/Actions/PreviewFile.php
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Actions\ActionResponse;
use Laravel\Nova\Fields\ActionFields;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

class PreviewFile extends Action
{
    public function handle(ActionFields $fields, Collection $models)
    {
        if ($models->count() !== 1) {
            return ActionResponse::danger('Preview one file at a time.');
        }

        $document = $models->first();
        abort_unless(auth()->user()->can('view', $document), 403);

        return ActionResponse::openInNewTab(
            LaravelFileViewer::disk('s3')->file($document->path)->name($document->name)->previewUrl()
        );
    }
}
```

```php
// app/Nova/Document.php, in actions()
use Laravel\Nova\Http\Requests\NovaRequest;

// ...

public function actions(NovaRequest $request): array
{
    return [
        Actions\PreviewFile::make()->showInline()->withoutConfirmation()->sole(),
    ];
}
```

`showInline()` puts the action on each index row (it also appears on the detail page),
`withoutConfirmation()` skips the confirmation modal, and `sole()` offers it only when a single
file is selected; the `count() !== 1` guard in `handle()` covers the empty case (`sole()` needs
Nova 4.26 or later). Mind the two similarly named Nova methods: `Action::openInNewTab($name, $url)`
creates a static action at registration time, while `handle()` returns the response
`ActionResponse::openInNewTab($url)`.

The preview page is a full page of its own, so no Nova assets are involved. As at the top of this
page, also set the `authorization.gate` config: it re-checks access when the signed preview URL is
opened, whatever the action did.

---

## Custom toolbar options, by stack

The options travel inside the signed preview URL, so they cannot be changed by the user. Set them on the
builder before calling `previewUrl()`, `render()` or the component:

| Option | Builder | Component attribute |
|---|---|---|
| Theme | `->theme('dark')` | `theme="dark"` |
| Hide Download / Open / Copy link | `->downloadable(false)` | `:downloadable="false"` |
| Hide Print | `->printable(false)` | `:printable="false"` |
| Hide Fullscreen | `->fullscreen(false)` | — |
| Watermark | `->watermark('Confidential · :name')` | `watermark="..."` |
| Language | `->locale('hi')` | `locale="hi"` |

Hiding buttons and watermarks are deterrents, not access control; the gate is.
