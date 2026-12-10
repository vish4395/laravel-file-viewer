[← Documentation](../README.md)

# JavaScript API

Open previews in a modal, embed them inline, build galleries and react to viewer events from your own pages. No dependencies, no global CSS: every viewer runs in an iframe.

## Setup

Add the directive to your layout, after running `php artisan file-viewer:install`:

```blade
@fileViewerScripts
```

It loads `vendor/laravel-file-viewer/file-viewer/embed.js` (deferred) and defines `window.FileViewer`.

All sources are **preview page URLs** from `previewUrl()`. They are signed, so build them in PHP:

```php
$url = LaravelFileViewer::disk('s3')->file($document->path)->name($document->name)->previewUrl();
```

## Links that open a modal

```blade
<a href="{{ $reportUrl }}" data-file-viewer>Report</a>

{{-- Links sharing a group become a gallery with previous/next --}}
<a href="{{ $photoUrl }}" data-file-viewer="claim-4821" data-file-viewer-title="Photo">Photo</a>
<a href="{{ $invoiceUrl }}" data-file-viewer="claim-4821">Invoice</a>
```

Without JavaScript, the links still open the preview page normally.

## Modal

```js
FileViewer.open(previewUrl);

// A gallery, starting at the second file
FileViewer.open([url1, { source: url2, title: 'Invoice' }, url3], { index: 1 });
```

The modal uses a native `<dialog>`: focus stays inside it, `Esc` or a click on the backdrop closes it, `←`/`→` move through a gallery, and focus returns to the element that opened it. Closing unloads the viewer, so audio and video stop.

## Inline viewer

```js
const viewer = FileViewer.create({
    container: '#preview',       // element or selector
    source: previewUrl,
    height: '600px',
    title: 'Quarterly report',   // accessible name of the frame
});

viewer.on('page-change', (e) => console.log(e.detail.page, e.detail.pages));
viewer.setTheme('dark');
viewer.close();     // hide
viewer.open();      // show again
viewer.destroy();   // remove the frame and listeners
```

### Options

| Option | Type | Description |
|---|---|---|
| `container` | `string \| Element` | Where to put an inline viewer; leave out for a modal |
| `source` | `string` | One preview URL |
| `items` | `Array<string \| { source, title }>` | Several URLs: a gallery |
| `index` | `number` | First item shown |
| `height` | `string` | Inline height (default `600px`) |
| `title` | `string` | Accessible title of the frame and modal |
| `labels` | `{ close, previous, next }` | Button labels, for translation |
| `autoOpen` | `boolean` | Inline viewers open immediately unless `false` |
| `onReady`, `onLoading`, `onLoaded`, `onError`, `onClose`, `onDestroy`, `onPageChange`, `onZoomChange`, `onFileChange` | `function` | Event shortcuts |

### Methods

| Method | Description |
|---|---|
| `open(source?)` | Show (optionally another URL) |
| `close()` | Hide |
| `destroy()` | Remove everything |
| `go(index)`, `next()`, `previous()` | Move through a gallery |
| `setItems(items, index?)` | Replace the gallery |
| `current()` | The current `{ source, title }` |
| `setTheme('system' \| 'light' \| 'dark')` | Change the viewer's theme |
| `on(name, fn)`, `off(name, fn?)` | Listen to [events](#events) |

`FileViewer.version` holds the script version and `FileViewer.events` the event names.

## Events

Every viewer page dispatches `viewer:<name>` events on its own `document`. Embedded viewers also post them to the parent page, where `FileViewer` re-dispatches them on the container element (they bubble) and passes them to `viewer.on()` listeners. Only same-origin parents receive them.

| Event | Detail |
|---|---|
| `ready` | `{ name }`: the file name |
| `loading` / `loaded` | `{}` |
| `error` | `{ message }` |
| `page-change` | `{ page, pages }`: PDF pages, slides |
| `zoom-change` | `{ zoom, mode? }`: PDF, images |
| `file-change` | `{ index, total, source, title }`: gallery |
| `close` / `destroy` | `{}`: host side |

```js
document.querySelector('#preview').addEventListener('viewer:error', (e) => {
    showToast(`Could not open the file: ${e.detail.message}`);
});
```

## TypeScript

```ts
/// <reference path="../../public/vendor/laravel-file-viewer/file-viewer/types/embed.d.ts" />

const viewer = window.FileViewer.create({ container: '#preview', source: url });
```

## Frameworks

Livewire, Inertia (Vue and React), Filament and Nova examples: [integrations.md](../integrations.md).

Next: [Events](events.md)
