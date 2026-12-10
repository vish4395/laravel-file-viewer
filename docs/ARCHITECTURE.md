# Architecture

How the package is put together, for contributors. Users want the [guides](README.md) instead.

## Principles

1. **PHP never parses documents.** It resolves the file, checks access, picks a renderer and streams bytes. Every format is rendered in the browser by a vendored library. This keeps the server free of format parsers and native dependencies (conversion is the optional exception).
2. **Private by default.** Files reach the browser only through signed, expiring routes that re-check the gate on every request.
3. **Nothing external by default.** All scripts, styles and fonts are served from the app; anything that would contact a third party is opt-in.
4. **Isolation.** Each viewer is its own page (or iframe), so viewer CSS and scripts never touch the host app.

## Request flow

```mermaid
sequenceDiagram
    participant App as Your controller
    participant FV as LaravelFileViewer
    participant Reg as RendererRegistry
    participant B as Browser (viewer page)
    participant FC as FileController (signed route)
    participant D as Storage disk

    App->>FV: disk('s3')->file($path)->render()
    FV->>FV: guard(): PathGuard, allowed disks, gate, exists
    FV->>Reg: resolve(PreviewFile)
    Reg-->>FV: highest-priority renderer (or download page)
    FV-->>B: viewer page with signed fileUrl
    B->>FC: GET /laravel-file-viewer/file?signature=…
    FC->>FC: signature, guard() again (gate on every request)
    FC->>D: stream (BinaryFileResponse locally, chunked readStream otherwise)
    D-->>B: bytes (ranges, ETag, 304)
    B->>B: vendored library renders the file
```

## Main parts

| Part | Files | Responsibility |
|---|---|---|
| Entry points | `LaravelFileViewer`, `PendingPreview`, `LaravelFileViewerFacade`, `View/Components/Viewer` | Static API (`show()`, `disk()`, `fromFile()`, `find()`, `remote()`), the fluent builder (Responsable) and the Blade component |
| File model | `PreviewFile` | Disk, path, name, size, modification time, extension and a MIME type corrected from the extension when sniffing is generic (`application/zip`, `text/plain`) |
| Options | `ViewerOptions` | Theme, toolbar switches, watermark (with placeholders) and locale; normalized and carried in the signed `opts` parameter so users cannot change them |
| Security | `Security/PathGuard`, `Security/RemoteUrlGuard`, `LaravelFileViewer::guard()` | Path rules, disk allowlist, the gate, and the SSRF rules for remote URLs |
| Renderers | `Contracts/Renderer`, `Renderers/RendererRegistry`, `Renderers/ViewRenderer` | Built-ins defined in `RendererRegistry::defaults()` with priorities; apps register, replace or disable renderers |
| HTTP | `Http/Controllers/{File,Preview,Frame,Remote,Thumbnail}Controller`, `routes/web.php` | Signed routes; streaming with ranges and conditional requests; DOCX/ODF frames; remote relay; thumbnails |
| Remote | `Remote/RemoteSource`, `Remote/CurlTransport` | Fetch with pinned DNS, redirects re-checked, size caps, chunked relay |
| Conversion | `Conversion/*`, `Contracts/Converter` | Optional LibreOffice/FFmpeg/ImageMagick converters, `ProcessRunner` (no shell, timeouts, minimal env), cache, queue job |
| Thumbnails | `Thumbnails/ThumbnailManager`, `GenerateThumbnailJob` | GD resizing; PDF/video/document thumbnails through allowlisted converters |
| Events | `Events/*` | 11 Laravel events for auditing |
| Console | `Console/*` | `install`, `doctor`, `formats`, `clear-cache` |

## Frontend

| Layer | Where | Notes |
|---|---|---|
| Layout | `resources/views/layouts/blank_app_no_logo.blade.php` | Loads the shell, sets theme, `lang`/`dir`, watermark and `window.FileViewerI18n` |
| Shell | `resources/assets/file-viewer/viewer.css`, `viewer.js` | Design tokens (CSS variables), light/dark/system, `.fv-*` components; `window.FileViewerUI` (`state`, `toast`, `keys`, `emit`, `t`, theme, fullscreen) |
| Host API | `resources/assets/file-viewer/embed.js` | `window.FileViewer`: modal (`<dialog>`), inline viewers, galleries, event bridge (same-origin `postMessage`) |
| Viewers | `resources/views/previewFile*.blade.php` | One view per renderer; each loads only its own libraries |
| Vendored libraries | `resources/assets/<library>/` | Upstream layout, never hand-edited; see [DEPENDENCIES.md](DEPENDENCIES.md) |

`viewer.js`, `embed.js` and the type definitions are **built** from TypeScript in `build/file-viewer/src` (Vite, readable output). The 3D, email, EPUB and map bundles are built in `build/extra-viewers` (esbuild), the ODF bundle in `build/odf-viewer`. Built files are committed, so users never need Node.js.

## Security boundaries

| Boundary | Enforced by |
|---|---|
| Who can open a file | Gate on render and on every file, preview, frame, thumbnail and converted-file request |
| Which files can be reached | `PathGuard` (traversal, null bytes, hidden segments, denied extensions), `security.allowed_disks` |
| Link tampering | Laravel signed URLs over disk, path and options |
| Hostile documents | DOMPurify, sandboxed frames with CSP, `nosniff`, a `sandbox` CSP on streamed active types, pdf.js without eval |
| Internal network (remote URLs) | `RemoteUrlGuard` + pinned connections in `CurlTransport` |
| Server programs (conversion) | `ProcessRunner`: argument arrays, private work directories, timeouts, `command_prefix` for OS limits |

## Extension points

- Renderers: `Contracts\Renderer` or `ViewRenderer` ([guide](guide/custom-renderers.md))
- Converters: `Contracts\Converter` ([guide](guide/conversion-and-thumbnails.md#your-own-converter))
- File identifiers: `Contracts\FileResolver` or `resolveFilesUsing()`
- Events: Laravel events and browser `viewer:*` events
- Views: publish with `file-viewer:install --views`

## Public API (stable within 3.x)

`show()`, the fluent builder, `<x-laravel-file-viewer::viewer>`, config keys, route names (`laravel-file-viewer.*`), view names and asset paths. Changes to any of these need a major version.
