<div align="center">

<a href="https://github.com/vish4395/laravel-file-viewer">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/logo-dark.svg">
    <img src="docs/brand/logo-light.svg" alt="Laravel File Viewer logo" width="420">
  </picture>
</a>

### Preview any file in your Laravel app

PDF · Word · Excel · PowerPoint · images · video · audio · code · Markdown · ZIP · 3D · email · EPUB · maps · Jupyter<br>
From any storage disk, private by default, fully self-hosted.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/vish4395/laravel-file-viewer.svg?style=for-the-badge&color=F0263F&label=packagist)](https://packagist.org/packages/vish4395/laravel-file-viewer)
[![Total Downloads](https://img.shields.io/packagist/dt/vish4395/laravel-file-viewer.svg?style=for-the-badge&color=111827)](https://packagist.org/packages/vish4395/laravel-file-viewer)
[![Tests](https://img.shields.io/github/actions/workflow/status/vish4395/laravel-file-viewer/tests.yml?style=for-the-badge&label=tests)](https://github.com/vish4395/laravel-file-viewer/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/vish4395/laravel-file-viewer/php?style=for-the-badge&color=777BB4)](https://packagist.org/packages/vish4395/laravel-file-viewer)
[![License](https://img.shields.io/github/license/vish4395/laravel-file-viewer?style=for-the-badge&color=111827)](LICENSE.md)
[![GitHub Stars](https://img.shields.io/github/stars/vish4395/laravel-file-viewer?style=for-the-badge&color=F0263F)](https://github.com/vish4395/laravel-file-viewer/stargazers)

**[Live demo](https://file-viewer.newai.in/)** · **[Documentation](docs/README.md)** · **[Quick start](#-quick-start)** · **[Formats](#-supported-file-types)** · **[Screenshots](#-screenshots)** · **[Configuration](#%EF%B8%8F-configuration)** · **[AI agents](#-use-it-with-ai-coding-agents)** · **[FAQ](#-faq)**

<img src="docs/screenshots/demo.gif" alt="Demo: a PDF in Laravel File Viewer, switching to dark mode, then a PowerPoint deck and a Word document" width="100%">

</div>

## What is Laravel File Viewer?

**Laravel File Viewer** (`vish4395/laravel-file-viewer`) is an open-source Laravel package that shows a file stored on any Laravel disk (local, S3, R2, MinIO, SFTP…) as a preview page in the browser, so users can read documents, spreadsheets, slides, media and code without downloading them. One line of PHP returns the preview:

```php
return LaravelFileViewer::disk('s3')->file($document->path)->render();
```

It works with PHP 8.2+ and Laravel 11, 12 and 13. Files are streamed through signed, expiring URLs (private files never need a public link), access can be checked by your own gate on every request, and every viewer script ships with the package: no CDN, no Google or Microsoft viewer.

**In plain terms:** browsers can show images and PDFs, but not Word, Excel, PowerPoint, email or 3D files, and a private file on S3 has no public link to open. Without a package you would make the file public, send it to Google's viewer, or wire up a JavaScript library per format. Laravel File Viewer does all of that for you, on your own server.

**Typical uses**: document management systems, admin panels (Filament, Nova), CRMs and helpdesks with attachments, insurance claims, HR and legal portals, invoice and contract review, learning platforms, and anywhere users upload files.

---

## 📋 Requirements

- PHP 8.2+ (Laravel 13 needs PHP 8.3+)
- Laravel 11, 12 or 13
- PHP `fileinfo` extension (for MIME detection)

> [!NOTE]
> Laravel 11 no longer receives security fixes, and Composer 2.9+ refuses to install it by default. The package still works and is tested on it, but use Laravel 12 or 13 for new projects.

---

## 🛠️ Installation

```bash
composer require vish4395/laravel-file-viewer
php artisan file-viewer:install
```

`file-viewer:install` publishes the viewer assets to `public/vendor/laravel-file-viewer`. **Run it again after every package update.** Add `--config` to also publish the config file, or `--views` to publish the Blade views for customization.

---

## 🚀 Quick Start

### Fluent API (recommended)

```php
use Vish4395\LaravelFileViewer\LaravelFileViewer;

class DocumentController extends Controller
{
    public function show(Document $document)
    {
        $this->authorize('view', $document);

        return LaravelFileViewer::disk('s3')        // any disk, public or private
            ->file($document->path)
            ->name($document->original_name)        // optional display name
            ->metadata(['Uploaded by' => $document->owner->name])
            ->render();                             // or return the builder itself
    }
}
```

The file is streamed to the browser through a signed URL that expires after `url_expiry` minutes (60 by default; change it per preview with `->expiresIn(15)`). Use `->url($publicUrl)` if you would rather serve the file from your own URL.

### Gallery

```php
return LaravelFileViewer::disk('s3')
    ->name('Claim #4821')
    ->gallery([$claim->photo, ['path' => $claim->pdf, 'name' => 'Claim form.pdf'], $claim->invoice])
    ->render();
```

One page with a file list and previous/next buttons (`←`/`→` on the page, `[`/`]` or `Alt`+`←`/`→` from inside a file). Each file is checked like a single preview: files the gate refuses, unsafe paths and missing files are left out, and the page returns 404 if none remain. Display options and the watermark apply to every file.

### Display options

```php
return LaravelFileViewer::disk('s3')
    ->file($document->path)
    ->theme('dark')                                   // 'system', 'light' or 'dark' for this preview
    ->downloadable(false)                             // hide Download, Open in new tab and Copy link
    ->printable(false)                                // hide Print; browser printing gives a blank page
    ->fullscreen(false)                               // hide the fullscreen button
    ->watermark('Confidential · :name · :date')      // drawn across the whole preview
    ->render();
```

Watermark placeholders: `:name` and `:email` (the logged-in user), `:date`, `:time`, `:datetime` and `:app`. Set a default for every preview with `watermark.text` (env `FILE_VIEWER_WATERMARK`) and turn it off for one with `->watermark('')`. Defaults for the buttons live under `toolbar` in the config.

> **These are deterrents, not access control.** A watermark, a hidden download button or disabled printing cannot stop screenshots, the browser's developer tools or a determined user: anyone who can view a file can copy it. Use the [authorization gate](#-private-files-and-authorization) to decide who can open it.

### Language

The interface follows your app's locale and ships in 12 languages (English, Chinese, Hindi, Spanish, Arabic with right-to-left layout, French, Bengali, Portuguese, Russian, Indonesian, German, Japanese). Use `->locale('ar')` for one preview, or publish the translations to add your own. → [Display options](docs/guide/display-options.md)

### Classic `show()` (v1/v2 compatible)

```php
return LaravelFileViewer::show(
    fileName: 'report.pdf',
    filePath: 'documents/report.pdf',
    fileUrl: null,          // null = signed stream URL; or pass a URL the browser can reach
    disk: 'public',
    fileData: [
        ['label' => 'Department', 'value' => 'Finance'],
    ],
);
```

All parameters and the signed-URL helpers: → [Usage](docs/guide/usage.md)

### Embed in any page (Blade component)

```blade
<x-laravel-file-viewer::viewer path="documents/report.pdf" disk="s3" height="600px" />
```

The viewer is rendered in an iframe, so its CSS and scripts never touch your page. Attributes: `path` (required), `disk`, `name`, `height` (default `600px`), `:metadata="[...]"`, `:expires-in="30"`, `theme`, `:downloadable="false"`, `:printable="false"`, `watermark`, plus any HTML attribute (`class`, `style`, ...).

For your own links or iframes, `LaravelFileViewer::disk('s3')->file($path)->previewUrl()` returns a signed URL to the preview page, and `->streamUrl()` a signed URL to the file itself.

---

## 🚦 Features

- **80+ file extensions in one package:** PDF, Word, Excel, PowerPoint, OpenDocument, CSV, images, video, audio, code, Markdown, logs, JSON/XML, ZIP, 3D models, email (EML/MSG), EPUB, maps (GeoJSON/GPX/KML) and Jupyter notebooks.
- **Private by default:** files are streamed through signed, expiring URLs, so local and S3 disks never need a public link.
- **Access checked on every request:** an optional Laravel gate, plus built-in refusal of path traversal, hidden files and secrets (`.env`, keys).
- **Fully self-hosted:** every script, style and font ships with the package. No CDN, and no Google or Microsoft viewer unless you opt in.
- **Rich viewers:** PDF thumbnails, outline, search and print; a PowerPoint presenter with slideshow; sortable, filterable spreadsheets; image zoom and rotate; Markdown split view; JSON/XML trees; log level filters.
- **Polished interface:** light, dark and system themes, keyboard shortcuts, loading and error states, a configurable accent colour and toolbar.
- **12 languages**, including Arabic with right-to-left layout.
- **Three ways in:** a fluent API, the classic `show()` method and an embeddable Blade component, plus a JavaScript modal and gallery.
- **Extensible:** add your own renderers, or replace and disable built-in ones.

---

## 📚 Documentation

The full guides are in **[docs/](docs/README.md)**:

[Getting started](docs/guide/getting-started.md) · [Usage](docs/guide/usage.md) · [Display options](docs/guide/display-options.md) · [File sources](docs/guide/file-sources.md) · [Security](docs/guide/security.md) · [Formats](docs/guide/formats.md) · [Conversion and thumbnails](docs/guide/conversion-and-thumbnails.md) · [JavaScript API](docs/guide/javascript-api.md) · [Events](docs/guide/events.md) · [Custom renderers](docs/guide/custom-renderers.md) · [Configuration](docs/guide/configuration.md) · [Artisan commands](docs/guide/artisan-commands.md) · [Troubleshooting](docs/guide/troubleshooting.md) · [AI agents](docs/guide/ai-agents.md) · [Integrations](docs/integrations.md)

---

## 📸 Screenshots

Captured from the workbench demo (`composer serve`) at 1440 × 900.

| | |
|---|---|
| ![PDF viewer with page thumbnails](docs/screenshots/pdf.png)<br>PDF: thumbnails, outline, search, print | ![PowerPoint presenter](docs/screenshots/pptx.png)<br>PowerPoint: thumbnails, notes, slideshow with animations |
| ![Spreadsheet table view](docs/screenshots/xlsx-table.png)<br>Spreadsheet table view: sort and filter | ![Word document in dark theme](docs/screenshots/docx-dark.png)<br>Word, dark theme |
| ![Markdown split view](docs/screenshots/markdown-split.png)<br>Markdown split view | ![Log viewer](docs/screenshots/log.png)<br>Log viewer with level filters |
| ![Email viewer](docs/screenshots/email.png)<br>Email: tracking pixels blocked | ![3D model viewer](docs/screenshots/3d.png)<br>3D model viewer |
| ![Gallery](docs/screenshots/gallery.png)<br>Gallery with thumbnails | ![Embedded in a host app](docs/screenshots/embed.png)<br>Embedded in a host app |
| ![Hindi interface with watermark](docs/screenshots/hindi-watermark.jpg)<br>Hindi interface with a watermark | ![Demo home page](docs/screenshots/home.png)<br>Demo home page |

---

## 🔁 Conversion and thumbnails (optional)

Turn formats browsers can't show into ones they can (legacy Office files → PDF with LibreOffice, AVI/MKV/WMV → MP4 with FFmpeg, TIFF/HEIC/PSD → PNG with ImageMagick), and get small preview images with `->thumbnailUrl(320)`. Conversion is **off by default** and the programs are not bundled:

```env
FILE_VIEWER_CONVERSION=true
FILE_VIEWER_CONVERSION_QUEUE=true   # optional: convert in a queue job
```

Converters run without a shell, in a temporary directory, with timeouts and size limits; run `php artisan file-viewer:doctor` to see which are installed. **What has been tested:** GD and `pdftoppm` thumbnails against the real tools; LibreOffice and FFmpeg with stand-in programs only; ImageMagick not yet run.

→ [Conversion and thumbnails](docs/guide/conversion-and-thumbnails.md): install commands, isolation, caching, queues.

---

## 📦 File sources and storage

Preview from any Laravel disk (`disk('s3')->file($path)`), an upload (`fromFile($request->file('doc'))`), your own models (`find($document)` with a resolver), your own URL (`->url(...)`), or a remote URL (`remote('https://…')`, off by default and guarded against SSRF).

Local disks are served with range requests, `ETag` and `Last-Modified`. Other disks (S3, R2, MinIO, SFTP, Azure, GCS…) are streamed in chunks through PHP, with range requests when the stream can seek; set `stream.use_temporary_urls` to redirect large videos and PDFs to the storage service's own short-lived URL instead. **What has been tested:** local disks and the non-local code path (in-memory adapter); real S3, R2, MinIO, SFTP, FTP, Azure and GCS have not been integration-tested.

→ [File sources and storage](docs/guide/file-sources.md)

---

## 🔐 Private files and authorization

Package URLs are signed with your `APP_KEY` and expire, so nobody can change the path or reuse a link forever. A signed link still works for anyone who has it until it expires. To check access on **every** request, so that revoked access takes effect immediately, define a gate and name it in the config:

```php
// AppServiceProvider::boot()
Gate::define('view-file', function (?User $user, string $disk, string $path) {
    return $user !== null && $user->canSeeFile($disk, $path);
});
```

```php
// config/laravel-file-viewer.php
'authorization' => ['gate' => 'view-file'],   // or FILE_VIEWER_GATE=view-file
```

The gate runs when the preview is rendered and on every file, preview and stream request. The `$user` parameter must be nullable for the gate to run for guests. The package routes use the `web` middleware group, so the session user is available.

The package also always refuses paths containing `..`, null bytes, segments starting with a dot (`.env`, `.git/…`) and the extensions listed in `security.denied_extensions` (`env`, `pem`, `key`, `p12`, `pfx`, …), whatever disk they are on.

To decide whether to show a preview link or button, ask the same checks without a 403:

```php
@if (LaravelFileViewer::allows('s3', $document->path))
    <a href="{{ LaravelFileViewer::disk('s3')->file($document->path)->previewUrl() }}">Preview</a>
@endif
```

`allows()` returns `false` for unsafe paths, disks that aren't allowed, a denied gate or a missing file (`checkExists: false` skips the storage call). It only controls what you show: the signed routes still check every request.

---

## ⚙️ Configuration

Publish with `php artisan file-viewer:install --config`. The options you are most likely to change:

| Key | Env | Default | Description |
|-----|-----|---------|-------------|
| `default_disk` | `FILE_VIEWER_DISK` | `public` | Disk used when none is given |
| `url_expiry` | `FILE_VIEWER_URL_EXPIRY` | `60` | Minutes the signed URLs stay valid |
| `google_viewer_fallback` | `FILE_VIEWER_GOOGLE_FALLBACK` | `false` | Send unsupported files to the Google Docs viewer (shares the URL with Google; needs a public URL) |
| `routes.prefix` | `FILE_VIEWER_ROUTE_PREFIX` | `laravel-file-viewer` | URL prefix of the package routes |
| `authorization.gate` | `FILE_VIEWER_GATE` | `null` | Gate checked on every request |
| `security.allowed_disks` | `FILE_VIEWER_ALLOWED_DISKS` (comma-separated) | `[]` | Disks files may be previewed from; empty allows every configured disk |
| `stream.use_temporary_urls` | `FILE_VIEWER_USE_TEMPORARY_URLS` | `false` | On S3-like disks, redirect to a short-lived temporary URL instead of streaming through PHP (needs CORS on the bucket) |
| `ui.theme` | `FILE_VIEWER_THEME` | `system` | `system` (follows the OS), `light` or `dark` |

→ [Configuration reference](docs/guide/configuration.md): every option and environment variable.

---

## 📂 Supported File Types

Laravel File Viewer picks the right viewer from the file's type, so one call covers all of these. Looking for a specific viewer?

**Documents:** [Laravel PDF viewer](#how-do-i-preview-a-pdf-word-or-excel-file-in-laravel) · [Word DOCX viewer](#how-do-i-preview-a-pdf-word-or-excel-file-in-laravel) · [Excel XLSX viewer](#how-do-i-show-an-excel-or-csv-file-as-a-table-in-laravel) · [PowerPoint PPTX viewer](#how-do-i-show-a-powerpoint-pptx-presentation-in-laravel) · [OpenDocument ODT/ODS/ODP viewer](#-supported-file-types) · [CSV viewer](#how-do-i-show-an-excel-or-csv-file-as-a-table-in-laravel) · [EPUB reader](#can-it-open-epub-ebooks-jupyter-notebooks-or-maps)<br>
**Media:** [image viewer](#-supported-file-types) (JPG, PNG, WebP, SVG, AVIF…) · [video player](#how-do-i-stream-video-and-audio-from-s3-in-laravel) (MP4, WebM, MOV) · [audio player](#how-do-i-stream-video-and-audio-from-s3-in-laravel) (MP3, WAV, FLAC…)<br>
**Developer files:** [code viewer with syntax highlighting](#can-it-show-code-markdown-json-and-log-files) · [Markdown viewer](#can-it-show-code-markdown-json-and-log-files) · [JSON and XML viewer](#can-it-show-code-markdown-json-and-log-files) · [log viewer](#can-it-show-code-markdown-json-and-log-files) · [Jupyter IPYNB viewer](#can-it-open-epub-ebooks-jupyter-notebooks-or-maps) · [ZIP contents viewer](#-supported-file-types)<br>
**Specialist:** [email EML/MSG viewer](#how-do-i-view-eml-or-outlook-msg-email-files-in-laravel) · [3D model viewer](#can-it-show-3d-models-glb-gltf-stl-obj) (GLB, GLTF, STL, OBJ) · [map viewer](#can-it-open-epub-ebooks-jupyter-notebooks-or-maps) (GeoJSON, GPX, KML)

| Category | Extensions | Viewer |
|----------|------------|--------|
| Images | `jpg`, `png`, `gif`, `webp`, `svg`, `avif`, `bmp`, `ico` | Viewer.js (zoom, rotate) |
| Video | `mp4`, `webm`, `ogv`, `mov`, … (any `video/*`) | Video.js. Playback depends on the browser's codecs |
| Audio | `mp3`, `wav`, `ogg`, `m4a`, `aac`, `flac`, `opus` | Native player with visualizer |
| PDF | `pdf` | PDF.js |
| Word | `docx` | docx-preview |
| Excel | `xlsx` | LuckyExcel + Luckysheet (read-only) |
| PowerPoint | `pptx` | PPTXjs |
| OpenDocument | `odt`, `ods`, `odp` | officeParser → HTML, sandboxed |
| CSV | `csv` | Table (first `csv_row_limit` rows) |
| Code and text | `txt`, `log`, `md`, `json`, `xml`, `yml`, `toml`, `ini`, `php`, `js`, `ts`, `py`, `sql`, `sh`, … | Prism.js highlighting, theme picker, formatter for JSON/JS/HTML/CSS/XML |
| ZIP | `zip` | File tree with search (JSZip) |
| Logs and XML | `log`; `xml`, `xsd`, `xsl`, `rss`, `atom`, `wsdl`, `plist` | Log entries with level filters; XML tree with search |
| 3D models | `glb`, `gltf`, `obj`, `stl` | three.js: orbit, zoom, wireframe, lighting, animations; Draco-compressed GLB/GLTF |
| Email | `eml`, `msg` | Sender, recipients, sanitized body, attachments; remote images and tracking pixels load only on request |
| eBooks | `epub` | epub.js: contents, search, font size, light/sepia/dark |
| Jupyter notebook | `ipynb` | Markdown, code and outputs, sanitized |
| Maps | `geojson`, `gpx`, `kml` | Leaflet: shapes and a feature list; tile background opt-in |
| Everything else | `doc`, `xls`, `ppt`, `rar`, `7z`, `tiff`, `heic`, … | Download page (or Google Docs viewer if enabled); with [conversion](#-conversion-and-thumbnails-optional) enabled, legacy Office files, more video/audio formats and TIFF/HEIC/PSD are converted for preview |

Legacy Office formats (`.doc`, `.xls`, `.ppt`) are binary formats the browser libraries cannot read, so they get the download page unless conversion (LibreOffice) is enabled. The 3D, email, eBook, notebook and map scripts load only on their own pages; disable any viewer with `renderers.disable` (`model`, `email`, `epub`, `notebook`, `map`).

> **Tested with:** generated GLB/GLTF/OBJ/STL models, an EML with a tracking pixel, script, form and inline image, a three-chapter EPUB with a script and a remote image, and GeoJSON/GPX/KML files, in Chromium and WebKit. **MSG has not been tested with a real Outlook file.**

> **ODF previews are content-faithful, not layout-faithful.** `.odt`, `.ods` and `.odp` files are converted to HTML in the browser: text, headings, inline formatting, lists, tables, images and spreadsheet cells come through, but page size and margins, headers and footers, text boxes and positioned images do not. Use a PDF when the exact layout matters.

Full details, privacy notes and limits for each viewer: → [Supported formats](docs/guide/formats.md)

Run `php artisan file-viewer:formats` to list the renderers active in your app, and `php artisan file-viewer:doctor` to check the installation: PHP and Laravel versions, `APP_KEY`, published assets (missing or out of date), routes, disks, the gate and privacy-relevant options. It exits with an error code when something is wrong, so it can run in a deploy script, and it never prints credentials.

---

## 🖥️ JavaScript API, events and custom renderers

- **JavaScript:** add `@fileViewerScripts` to your layout, then links with `data-file-viewer` open in an accessible modal (links sharing a group become a gallery), or embed inline with `FileViewer.create({ container: '#preview', source: previewUrl })`. No dependencies, no global CSS, TypeScript typings included. → [JavaScript API](docs/guide/javascript-api.md) · [Livewire, Inertia, Filament, Nova](docs/integrations.md)
- **Laravel events** (`PreviewOpened`, `FileDownloaded`, `PreviewDenied`, …) for audit logs and analytics; payloads never contain signed URLs. → [Events](docs/guide/events.md)
- **Custom renderers:** add a viewer for your own format, or replace a built-in one, with a `ViewRenderer` or the `Renderer` contract. → [Custom renderers](docs/guide/custom-renderers.md)

---

## ⚖️ How it compares

| | Laravel File Viewer | Google Docs / Office Online viewer | Wiring pdf.js, docx-preview, SheetJS yourself |
|---|---|---|---|
| Formats | 80+ extensions in one package | Office and PDF | One library per format |
| Private files (S3, local) | Yes: signed, expiring stream URLs | No: the file must be public | You build the streaming |
| Access check on every request | Yes: Laravel gate | No | You build it |
| Data leaves your server | Never (unless you opt in) | Yes, to Google or Microsoft | Depends |
| Works offline / intranet | Yes | No | Yes |
| Setup | `composer require` + one command | URL template | Days of integration |

---

## 🤖 Use it with AI coding agents

The package ships [Laravel Boost](https://laravel.com/docs/boost) guidelines (`resources/boost/guidelines/core.blade.php`). If your app uses Boost, run `php artisan boost:install` after installing this package and select it: Claude Code, Cursor, Copilot, Codex and other agents then know the API, the security rules and when to use the viewer instead of making files public. An [`llms.txt`](llms.txt) summary is in the repository root.

Not using Boost? Paste this into your `CLAUDE.md`, `AGENTS.md` or `.cursor/rules`:

```md
## File previews
Use vish4395/laravel-file-viewer to show stored files in the browser; never make files public just to preview them.
- Controller: `return LaravelFileViewer::disk($disk)->file($path)->name($originalName)->render();`
- Blade: `<x-laravel-file-viewer::viewer path="..." disk="..." height="600px" />`
- Several files: `->gallery([...])`; uploads: `LaravelFileViewer::fromFile($request->file('doc'))`
- Signed URLs for links and lists: `->previewUrl()`, `->streamUrl()`, `->thumbnailUrl(320)`
- Access: authorize first, and set `authorization.gate` so every file request is checked.
```

Prompts to try with your agent:

- *"Add a Preview button to the documents table that opens the file in a modal with laravel-file-viewer."*
- *"Show attachments of a support ticket as a gallery with thumbnails, only for users who can view the ticket."*
- *"Add a Filament table action that previews the record's file with a watermark of the user's email."*
- *"Log every PreviewOpened and FileDownloaded event to the audit log."*

---

## ❓ FAQ

### How do I preview a PDF, Word or Excel file in Laravel?
Install the package, run `php artisan file-viewer:install`, and return `LaravelFileViewer::disk('public')->file('docs/report.pdf')->render()` from a route or controller. The same call works for DOCX, XLSX, PPTX, CSV, images, video and the other [supported types](#-supported-file-types); the right viewer is picked from the file type.

### How do I show a PowerPoint (PPTX) presentation in Laravel?
Laravel File Viewer renders `.pptx` files in the browser with slide thumbnails, speaker notes and a full-screen slideshow, with no Microsoft or Google viewer involved: `LaravelFileViewer::disk('s3')->file('decks/q3.pptx')->render()`.

### How do I show an Excel or CSV file as a table in Laravel?
Return the `.xlsx` or `.csv` file with `LaravelFileViewer::disk('s3')->file($path)->render()`. Excel files open in a read-only spreadsheet grid with every sheet, or in a sortable, filterable table view; CSV files open as a sortable table (the first `csv_row_limit` rows).

### How do I stream video and audio from S3 in Laravel?
Laravel File Viewer streams MP4, WebM, MOV, MP3, WAV, FLAC and other media through signed URLs with range requests, so seeking works without making the bucket public. For large videos, set `FILE_VIEWER_USE_TEMPORARY_URLS=true` to let S3 serve the bytes directly.

### How do I view EML or Outlook MSG email files in Laravel?
Laravel File Viewer shows `.eml` and `.msg` files with sender, recipients, date, a sanitized HTML body and downloadable attachments. Remote images and tracking pixels load only when the user asks for them. (MSG support has not been tested with real Outlook files yet.)

### Can it show 3D models (GLB, GLTF, STL, OBJ)?
Yes. `.glb`, `.gltf`, `.stl` and `.obj` files, including Draco-compressed GLB/GLTF, open in a three.js viewer with orbit, zoom, wireframe, lighting presets and animation playback. Only data embedded in the file is used; textures and `.bin` files the model refers to are never fetched.

### Can it show code, Markdown, JSON and log files?
Yes. Around 50 text and code extensions (PHP, JavaScript, TypeScript, Python, Go, Rust, Java, SQL, YAML, TOML, …) get syntax highlighting with line numbers. Markdown has a split source and rendered view, JSON and XML have collapsible trees, and `.log` files have level filters.

### Can it open EPUB eBooks, Jupyter notebooks or maps?
Yes. EPUB books open in a reader with contents, search and light, sepia and dark modes. Jupyter `.ipynb` notebooks show Markdown, code cells and their outputs, sanitized. GeoJSON, GPX and KML files are drawn with Leaflet on a plain grid; a tile background is opt-in because tiles send coordinates to the map provider.

### Is there a self-hosted alternative to the Google Docs viewer or Office Online viewer for Laravel?
Yes, that is what Laravel File Viewer is. Every viewer script ships with the package, so files never leave your server, private files need no public URL, and it works on an intranet or offline. See [How it compares](#%EF%B8%8F-how-it-compares).

### Can I preview private files stored on Amazon S3?
Yes. The package streams the file through a signed URL that expires (60 minutes by default), so the bucket and the file stay private. For large videos or PDFs you can redirect to S3's own temporary URL instead with `stream.use_temporary_urls`. For sensitive files, shorten the link lifetime with `FILE_VIEWER_URL_EXPIRY=5`.

### How do I stop users from opening files they shouldn't see?
Authorize in your controller as usual, and also define a gate and set `authorization.gate`. The gate is checked again on every file and stream request, so revoking access takes effect at once, even for links already shared. See [Private files and authorization](#-private-files-and-authorization).

### Does it send my files to Google or Microsoft?
No. Every viewer runs in the browser with scripts served from your app. Google's viewer is used only if you turn on `google_viewer_fallback`, and remote fonts, map tiles and email images load only when you allow them.

### Can I embed the viewer in my own page, Livewire component or Filament panel?
Yes: use the Blade component `<x-laravel-file-viewer::viewer path="..." />` (an isolated iframe), the JavaScript modal (`@fileViewerScripts` and `FileViewer.open(...)`), or a signed `previewUrl()`. Examples for Livewire, Inertia (Vue and React), Filament and Nova are in [docs/integrations.md](docs/integrations.md).

### Can it open old .doc, .xls and .ppt files?
Yes, with conversion turned on and LibreOffice installed on the server: they are converted to PDF once and cached. FFmpeg and ImageMagick do the same for older video formats and for TIFF, HEIC and PSD images. See [Conversion and thumbnails](#-conversion-and-thumbnails-optional).

### Can users be prevented from downloading or printing?
You can hide the download, print and fullscreen buttons and draw a watermark with the user's name and the date. These are deterrents only: anyone who can see a file can screenshot it.

### Which Laravel and PHP versions are supported?
Laravel 11, 12 and 13 on PHP 8.2 or newer (Laravel 13 needs PHP 8.3+). Version 3 keeps the v2 `show()` method, so upgrades need no code changes; see [UPGRADING.md](UPGRADING.md).

---

## ⬆️ Upgrading

See [UPGRADING.md](UPGRADING.md). Coming from v2: `show()` calls keep working; re-run `php artisan file-viewer:install` and re-publish any customized views.

---

## 🧪 Development

```bash
composer install
composer test        # PHPUnit
composer lint        # Pint (code style)
composer serve       # demo app at http://127.0.0.1:8000: put sample files in workbench/samples
```

---

## 📈 Help Us Grow!

If you find this package useful:

- ⭐ Star this repo on GitHub
- 📦 Try it in your next Laravel project
- 🐦 Share it on X ([@vish4395](https://x.com/vish4395))
- 💬 Share feedback and suggestions

---

## 📋 Changelog

See [CHANGELOG](CHANGELOG.md) for recent updates.

---

## 🤝 Contributing

PRs are welcome!
See [CONTRIBUTING](CONTRIBUTING.md) for details.
Questions? Email [vishal@newai.in](mailto:vishal@newai.in) or open an issue.

---

## 🔒 Security

If you discover any security issues, please email [vishal@newai.in](mailto:vishal@newai.in) instead of using the issue tracker.

---

## 👏 Credits

- [Vishal Sharma](https://github.com/vish4395)
- [VolodymyrBaydalka/docxjs](https://github.com/VolodymyrBaydalka/docxjs)
- [mtx-decompressor](https://github.com/ChristopherVR/mtx-decompressor) (MPL-2.0, a port of libeot) to load fonts embedded in PowerPoint files
- [marked](https://github.com/markedjs/marked) (MIT) and [DOMPurify](https://github.com/cure53/DOMPurify) (Apache-2.0 / MPL-2.0) for the Markdown preview
- [PDF.js](https://github.com/mozilla/pdf.js), [Viewer.js](https://github.com/fengyuanchen/viewerjs), [Video.js](https://github.com/videojs/video.js), [Prism](https://github.com/PrismJS/prism), [js-beautify](https://github.com/beautifier/js-beautify), [JSZip](https://github.com/Stuk/jszip)
- [Luckysheet](https://github.com/dream-num/Luckysheet) and [LuckyExcel](https://github.com/dream-num/Luckyexcel), [PPTXjs](https://github.com/meshesha/PPTXjs)
- [three.js](https://github.com/mrdoob/three.js) (MIT), [postal-mime](https://github.com/postalsys/postal-mime) (MIT-0), [msgreader](https://github.com/HiraokaHyperTools/msgreader) (Apache-2.0), [epub.js](https://github.com/futurepress/epub.js) (BSD-2-Clause), [Leaflet](https://github.com/Leaflet/Leaflet) (BSD-2-Clause), [togeojson](https://github.com/placemark/togeojson) (BSD-2-Clause): bundled in `resources/assets/extra-viewers/` by `build/extra-viewers`, licenses alongside
- [officeParser](https://github.com/harshankur/officeParser) — MIT, ODF-only build in `resources/assets/odf-viewer/` (bundled licenses in `THIRD-PARTY-LICENSES.txt`)
- [All Contributors](../../contributors)

---

## 📄 License

MIT. See [License File](LICENSE.md) for details.

---

## ⭐ Star History

<a href="https://www.star-history.com/">
 <picture>
   <source media="(prefers-color-scheme: dark)" srcset="https://api.star-history.com/chart?repos=vish4395/laravel-file-viewer&type=timeline&theme=dark&legend=top-left&sealed_token=PSicdklK8VWYpz1DMdqmYZHTX4TBRearY96op2sq6RGLeMeL9LlYs3SpZ5PEesZlnIkbbhxl3wW9Ivv8GBDXTWbya7deARWR-5mrFatqyDBwPuKmIgdiRw" />
   <source media="(prefers-color-scheme: light)" srcset="https://api.star-history.com/chart?repos=vish4395/laravel-file-viewer&type=timeline&legend=top-left&sealed_token=PSicdklK8VWYpz1DMdqmYZHTX4TBRearY96op2sq6RGLeMeL9LlYs3SpZ5PEesZlnIkbbhxl3wW9Ivv8GBDXTWbya7deARWR-5mrFatqyDBwPuKmIgdiRw" />
   <img alt="Star History Chart" src="https://api.star-history.com/chart?repos=vish4395/laravel-file-viewer&type=timeline&legend=top-left&sealed_token=PSicdklK8VWYpz1DMdqmYZHTX4TBRearY96op2sq6RGLeMeL9LlYs3SpZ5PEesZlnIkbbhxl3wW9Ivv8GBDXTWbya7deARWR-5mrFatqyDBwPuKmIgdiRw" />
 </picture>
</a>

---
