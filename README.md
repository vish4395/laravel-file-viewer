<div align="center">

<a href="https://github.com/vish4395/laravel-file-viewer">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/logo-dark.svg">
    <img src="docs/brand/logo-light.svg" alt="Laravel File Viewer logo" width="420">
  </picture>
</a>

### Preview any file in your Laravel app

PDF · Word · Excel · PowerPoint · images · video · audio · code · Markdown · ZIP · 3D · email · EPUB · maps<br>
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

**Typical uses**: document management systems, admin panels (Filament, Nova), CRMs and helpdesks with attachments, insurance claims, HR and legal portals, invoice and contract review, learning platforms, and anywhere users upload files.

---

## 🚦 Features

- 📄 Previews images, video, audio, PDF, Word (DOCX), Excel (XLSX), PowerPoint (PPTX), OpenDocument (ODT/ODS/ODP), CSV, code and text, logs, XML, ZIP archives, 3D models, emails (EML/MSG), EPUB eBooks and maps (GeoJSON/GPX/KML)
- 🔐 **Private files work out of the box**: files are streamed through signed, expiring URLs, so local and S3 disks need no public URL
- 🛡️ Optional authorization gate, checked again on every file request, plus built-in protection against path traversal, hidden files and secret files (`.env`, keys)
- 🧩 Extensible: register your own renderers, replace or disable built-in ones
- ✨ Fluent API, the classic `show()` method, and an embeddable Blade component
- 🏠 Fully self-hosted: every script, style and font ships with the package; no CDN, no third-party viewer unless you opt in
- 🌍 Interface in the **11 most-spoken languages** (English, Chinese, Hindi, Spanish, Arabic with right-to-left layout, French, Bengali, Portuguese, Russian, Indonesian, German)
- 🎨 Modern interface with **light, dark and system themes**, keyboard shortcuts, loading and error states, and a configurable accent colour
- 🔍 Rich viewers: PDF with thumbnails, outline, search, zoom and printing; images with zoom, rotate and flip; a PowerPoint presenter with thumbnails and slideshow mode; sortable, filterable CSV and spreadsheet tables; code with line numbers; Markdown with a split source / rendered preview; JSON and XML trees; a log viewer with level filters
- 🔧 Configurable toolbar (download, open in new tab, copy link, fullscreen, theme)
- 🔌 Auto-discovered

---

## 📚 Documentation

The full guides are in **[docs/](docs/README.md)**:

[Getting started](docs/guide/getting-started.md) · [Usage](docs/guide/usage.md) · [Display options](docs/guide/display-options.md) · [File sources](docs/guide/file-sources.md) · [Security](docs/guide/security.md) · [Formats](docs/guide/formats.md) · [Conversion and thumbnails](docs/guide/conversion-and-thumbnails.md) · [JavaScript API](docs/guide/javascript-api.md) · [Events](docs/guide/events.md) · [Custom renderers](docs/guide/custom-renderers.md) · [Configuration](docs/guide/configuration.md) · [Artisan commands](docs/guide/artisan-commands.md) · [Troubleshooting](docs/guide/troubleshooting.md) · [AI agents](docs/guide/ai-agents.md) · [Integrations](docs/integrations.md)

---

## 📸 Screenshots

Captured from the workbench demo (`composer serve`) at 1440 × 900.

| | |
|---|---|
| ![PDF viewer with page thumbnails](docs/screenshots/pdf.png) PDF: thumbnails, outline, search, print | ![PowerPoint presenter](docs/screenshots/pptx.png) PowerPoint: thumbnails, notes, slideshow with animations |
| ![Spreadsheet table view](docs/screenshots/xlsx-table.png) Spreadsheet table view: sort and filter | ![Word document in dark theme](docs/screenshots/docx-dark.png) Word, dark theme |
| ![Markdown split view](docs/screenshots/markdown-split.png) Markdown split view | ![Log viewer](docs/screenshots/log.png) Log viewer with level filters |
| ![Email viewer](docs/screenshots/email.png) Email: tracking pixels blocked | ![3D model viewer](docs/screenshots/3d.png) 3D model viewer |
| ![Gallery](docs/screenshots/gallery.png) Gallery with thumbnails | ![Embedded in a host app](docs/screenshots/embed.png) Embedded in a host app |
| ![Hindi interface with watermark](docs/screenshots/hindi-watermark.jpg) Hindi interface with a watermark | ![Demo home page](docs/screenshots/home.png) Demo home page |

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

### Language

The interface follows your app's locale (`App::setLocale()`), using Laravel's JSON translations. The 11 most-spoken languages ship with the package:

| Language | Locale | | Language | Locale |
|---|---|---|---|---|
| English | `en` | | French | `fr` |
| Chinese (Simplified) | `zh_CN` | | Bengali | `bn` |
| Hindi | `hi` | | Portuguese (Brazil) | `pt_BR` |
| Spanish | `es` | | Russian | `ru` |
| Arabic (right-to-left) | `ar` | | Indonesian | `id` |
| German | `de` | | | |

The closest translation is picked automatically: an app set to `pt` or `pt_PT` gets `pt_BR`, `es_MX` gets `es`, and `zh` gets `zh_CN` (Traditional Chinese is never shown as Simplified). Use `->locale('ar')` (or `locale="ar"` on the component) to pick a language for one preview. To translate into another language or change wording, run `php artisan vendor:publish --tag=lang --provider="Vish4395\LaravelFileViewer\LaravelFileViewerServiceProvider"` and add `lang/vendor/laravel-file-viewer/{locale}.json` (copy `hi.json` for the full list of strings), or put the keys in your app's own `lang/{locale}.json`. Right-to-left locales (Arabic, Hebrew, Persian, Urdu, …) get `dir="rtl"`; the layout mirrors and numbers keep their direction. Document content is never translated, and some controls drawn by third-party libraries (the spreadsheet grid's own menus, for example) stay in English.

> **These are deterrents, not access control.** A watermark, a hidden download button or disabled printing cannot stop screenshots, the browser's developer tools or a determined user: anyone who can view a file can copy it. Use the [authorization gate](#-private-files-and-authorization) to decide who can open it.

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

| Parameter          | Type           | Default         | Description                                                    |
|--------------------|----------------|-----------------|----------------------------------------------------------------|
| `fileName`         | `string`       | —               | Display name                                                   |
| `filePath`         | `string`       | —               | Path relative to the disk                                      |
| `fileUrl`          | `string\|null` | `null`          | URL the browser loads the file from. `null`: signed stream URL |
| `disk`             | `string\|null` | `default_disk`  | Laravel storage disk                                           |
| `fileData`         | `array`        | `[]`            | Header details: `[['label' => …, 'value' => …]]` or `['Label' => 'value']` |
| `expiresInMinutes` | `int\|null`    | `url_expiry`    | Lifetime of the generated signed URLs                          |

### Embed in any page (Blade component)

```blade
<x-laravel-file-viewer::viewer path="documents/report.pdf" disk="s3" height="600px" />
```

The viewer is rendered in an iframe, so its CSS and scripts never touch your page. Attributes: `path` (required), `disk`, `name`, `height` (default `600px`), `:metadata="[...]"`, `:expires-in="30"`, `theme`, `:downloadable="false"`, `:printable="false"`, `watermark`, plus any HTML attribute (`class`, `style`, ...).

For your own links or iframes, `LaravelFileViewer::disk('s3')->file($path)->previewUrl()` returns a signed URL to the preview page, and `->streamUrl()` a signed URL to the file itself.

---

## 🔁 Conversion and thumbnails (optional)

**Conversion** turns formats browsers cannot show into ones they can: legacy Office files (DOC, XLS, PPT, RTF, ODG, VSD…) → PDF with LibreOffice, AVI/MKV/WMV/FLV/MPEG… → MP4 and WMA/AMR/APE… → MP3 with FFmpeg, TIFF/HEIC/PSD/TGA → PNG with ImageMagick. It is **off by default** and the programs are not bundled:

```env
FILE_VIEWER_CONVERSION=true
FILE_VIEWER_LIBREOFFICE=/usr/bin/soffice     # binaries are looked up on PATH when not set
FILE_VIEWER_CONVERSION_QUEUE=true            # optional: convert in a queue job, show "preparing…" meanwhile
```

Install only the programs you need (the core viewer needs none of them):

| Program | Used for | macOS | Ubuntu / Debian |
|---|---|---|---|
| LibreOffice | Office → PDF, document thumbnails | `brew install --cask libreoffice` | `apt install libreoffice` |
| FFmpeg | video → MP4, audio → MP3, video posters | `brew install ffmpeg` | `apt install ffmpeg` |
| ImageMagick | TIFF/HEIC/PSD → PNG | `brew install imagemagick` | `apt install imagemagick` |
| poppler (`pdftoppm`) | PDF thumbnails | `brew install poppler` | `apt install poppler-utils` |

All three converters are listed in `conversion.converters` by default, so setting `FILE_VIEWER_CONVERSION=true` is enough when the programs are on `PATH` (otherwise set `FILE_VIEWER_LIBREOFFICE`, `FILE_VIEWER_FFMPEG`, `FILE_VIEWER_IMAGEMAGICK` or `FILE_VIEWER_PDFTOPPM` to their full paths). Run `php artisan file-viewer:doctor` to confirm they are found.

- The converted copy is cached on `conversion.cache_disk` under a key of the file's disk, path, size, modification time and converter version, and is served only through the original file's signed URL, after its gate passes. Downloads still give the original.
- Programs run without a shell, with fixed input names (your file names never reach a command line), in a private temporary directory removed afterwards, with a timeout (`conversion.timeout`), size limits (`conversion.max_size`) and a minimal environment. FFmpeg may read only the local input with the one demuxer its extension implies; LibreOffice gets a fresh profile per job with macros off and link updates disabled.
- **Run converters isolated.** Add CPU, memory and network limits with `conversion.command_prefix`, e.g. `['prlimit', '--as=2147483648', '--cpu=120', '--']`, `['unshare', '-n', '--']` or `['firejail', '--quiet', '--net=none', '--']` on Linux, or run the queue worker in a locked-down container.
- If a program is missing or a conversion fails, the normal download page is shown and a `ConversionFailed` event is dispatched. `php artisan file-viewer:doctor` lists which converters are installed.

**Thumbnails**: `LaravelFileViewer::disk('s3')->file($path)->thumbnailUrl(320)` gives a signed URL of a small image (widths snap to `thumbnails.widths`). Images are resized with GD (decompression bombs are refused by `thumbnails.max_pixels`); PDF first pages, video posters and document thumbnails also need conversion enabled and `pdftoppm` / FFmpeg / LibreOffice. The URL answers 404 when no thumbnail can be made, so show an icon then. Gallery file lists use thumbnails automatically. Thumbnails are checked against the source file's gate, sent with `Cache-Control: private`, and keyed like conversions.

Schedule `php artisan file-viewer:clear-cache` (for example hourly) to remove temporary copies, and conversions and thumbnails older than `conversion.cache_ttl` hours.

**What has been tested**: image thumbnails (GD) and PDF thumbnails (poppler `pdftoppm`) against the real tools; the LibreOffice and FFmpeg converters with stand-in programs that check arguments, isolation, timeouts and clean-up, not with real LibreOffice or FFmpeg installs. ImageMagick has not been run.

---

## 📦 File sources and storage

| Source | API | Notes |
|---|---|---|
| Disk + path | `LaravelFileViewer::disk('s3')->file($path)` | Any Laravel disk. The default; checked by path rules, the disk allowlist and the gate. |
| Upload or local file | `LaravelFileViewer::fromFile($request->file('doc'))` (any `SplFileInfo`) | Copied as a stream to `sources.temporary_disk` so the viewer can load it after the request; schedule `php artisan file-viewer:clear-cache` to delete copies older than `sources.temporary_ttl` hours. |
| Your own identifiers | `LaravelFileViewer::find($document)` | Register a resolver with `LaravelFileViewer::resolveFilesUsing(fn ($doc) => ['disk' => 's3', 'path' => $doc->path, 'name' => $doc->name])` or a `Contracts\FileResolver` class in `sources.resolver`. |
| Remote URL | `LaravelFileViewer::remote('https://…')` | **Off by default** (`remote.enabled`). The server fetches and relays the file; see below. |
| Your own URL | `->url($publicUrl)` | The browser loads the file from your URL directly; the package does not fetch it. |

**How files are served.** Local disks: `BinaryFileResponse` with range requests (video seeking), `ETag` and `Last-Modified` (304 replies). Other disks (S3, R2, MinIO, SFTP, FTP, Azure, GCS, custom adapters): streamed in chunks through PHP with `ETag`/`Last-Modified`, and with range requests when the adapter's stream can seek; or, with `stream.use_temporary_urls`, a redirect to the storage service's own short-lived URL, which is the better choice for large videos and large PDFs on S3-like storage, since the storage service then answers range requests and no PHP worker is held for the transfer (needs CORS on the bucket).

**What has been tested.** Local disks and the non-local code path (with Flysystem's in-memory adapter, including the temporary-URL redirect) are covered by the test suite. Real S3, R2, MinIO, SFTP, FTP, Azure Blob and Google Cloud Storage have **not** been integration-tested; they go through the same Laravel filesystem API, so they are expected to work, but check your own setup.

**Remote URLs.** Enable with `FILE_VIEWER_REMOTE_ENABLED=true` and, ideally, limit hosts with `FILE_VIEWER_REMOTE_HOSTS=docs.example.com,*.cdn.example.com`. Every URL and every redirect is checked: http/https only, no `user:password@`, ports 80/443, the host allowlist, and the host must resolve only to public addresses: localhost, private networks, link-local and cloud metadata (`169.254.169.254`), carrier-grade NAT and IPv6 equivalents are refused. The connection goes to the address that was checked, so a DNS answer that changes in between cannot reach your network. Files are relayed in chunks (never loaded into memory), cut off at `remote.max_size` (50 MB), and served with the type their extension implies, never the remote server's claim alone. The gate receives `'@remote'` as the disk and the URL as the path. Requires `ext-curl`.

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

Publish with `php artisan file-viewer:install --config`. Main options:

| Key | Env | Default | Description |
|-----|-----|---------|-------------|
| `default_disk` | `FILE_VIEWER_DISK` | `public` | Disk used when none is given |
| `url_expiry` | `FILE_VIEWER_URL_EXPIRY` | `60` | Minutes the signed URLs stay valid |
| `google_viewer_fallback` | `FILE_VIEWER_GOOGLE_FALLBACK` | `false` | Send unsupported files to the Google Docs viewer (shares the URL with Google; needs a public URL) |
| `routes.prefix` | `FILE_VIEWER_ROUTE_PREFIX` | `laravel-file-viewer` | URL prefix of the package routes |
| `routes.middleware` | — | `['web']` | Middleware of the package routes (`signed` is always added) |
| `authorization.gate` | `FILE_VIEWER_GATE` | `null` | Gate checked on every request |
| `security.deny_hidden_files` | — | `true` | Refuse dot-files and dot-directories |
| `security.denied_extensions` | — | `env, pem, key, …` | Extensions that are never served |
| `stream.use_temporary_urls` | `FILE_VIEWER_USE_TEMPORARY_URLS` | `false` | On S3-like disks, redirect to a short-lived temporary URL instead of streaming through PHP (needs CORS on the bucket) |
| `renderers.register` / `renderers.disable` | — | `[]` | Add renderer classes / turn off built-in renderers by name |
| `security.allowed_disks` | `FILE_VIEWER_ALLOWED_DISKS` (comma-separated) | `[]` | Disks files may be previewed from; empty allows every configured disk |
| `archive.max_size` / `archive.max_entries` | `FILE_VIEWER_ARCHIVE_MAX_SIZE` / `_MAX_ENTRIES` | 200 MB / 5000 | Larger ZIPs get a download page; longer listings are cut off |
| `toolbar.*` | `FILE_VIEWER_TOOLBAR_*` | `true` | Show the download, new-tab, copy-link and fullscreen buttons |
| `csv_row_limit` | `FILE_VIEWER_CSV_ROW_LIMIT` | `5000` | Rows shown in the CSV viewer |
| `ui.theme` | `FILE_VIEWER_THEME` | `system` | `system` (follows the OS), `light` or `dark` |
| `ui.theme_switcher` | `FILE_VIEWER_THEME_SWITCHER` | `true` | Show the theme button; the user's choice is remembered in the browser |
| `ui.accent` | `FILE_VIEWER_ACCENT` | `#4f46e5` | Accent colour (hex) for buttons and highlights |
| `pptx.google_fonts` | `FILE_VIEWER_PPTX_GOOGLE_FONTS` | `false` | Load fonts a presentation names but does not embed from Google Fonts (sends viewers' IP addresses to Google) |
| `pptx_slides_scale` | `FILE_VIEWER_PPTX_SLIDES_SCALE` | `50%` | Deprecated and ignored: slides scale to fit the window |
| `code_theme` | `FILE_VIEWER_CODE_THEME` | `auto` | Syntax-highlight theme; `auto` follows light/dark mode (users can switch in the viewer) |

Streaming from a local disk supports HTTP range requests (video seeking), `ETag` and `Last-Modified`. Other disks are streamed in full through PHP unless `stream.use_temporary_urls` is on.

---

## 📂 Supported File Types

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
| 3D models | `glb`, `gltf`, `obj`, `stl` | three.js: orbit, zoom, pan, auto-rotate, wireframe, lighting presets, background, animations, model statistics. Draco-compressed GLB/GLTF (`KHR_draco_mesh_compression`) decode with the vendored Draco decoder, fetched from your own app only when such a model is opened (`model.draco` turns it off). Files a model refers to (textures, `.bin`, `.mtl`) are never fetched |
| Email | `eml`, `msg` | postal-mime / msgreader: sender, recipients, date, sanitized HTML in a script-free frame, plain text, attachments. Remote images and tracking pixels load only on request |
| eBooks | `epub` | epub.js: contents, search, font size, light/sepia/dark, progress. Scripts, forms and remote resources are stripped from every chapter |
| Jupyter notebook | `ipynb` | Cells and outputs: Markdown, code with execution counts, stream, error, HTML and image results. Output HTML is sanitized with DOMPurify; remote images load only on request |
| Maps | `geojson`, `gpx`, `kml` | Leaflet: shapes on a plain grid with a feature list. A tile background appears only if you set `maps.tiles`, because tiles send coordinates to the provider |
| Everything else | `doc`, `xls`, `ppt`, `rar`, `7z`, `tiff`, `heic`, … | Download page (or Google Docs viewer if enabled); with [conversion](#-conversion-and-thumbnails-optional) enabled, legacy Office files, more video/audio formats and TIFF/HEIC/PSD are converted for preview |

Legacy Office formats (`.doc`, `.xls`, `.ppt`) are binary formats the browser libraries cannot read, so they get the download page unless conversion (LibreOffice) is enabled. The 3D, email, eBook, notebook and map scripts load only on their own pages; disable any viewer with `renderers.disable` (`model`, `email`, `epub`, `notebook`, `map`).

> **Tested with:** generated GLB/GLTF/OBJ/STL models, an EML with a tracking pixel, script, form and inline image, a three-chapter EPUB with a script and a remote image, and GeoJSON/GPX/KML files, in Chromium and WebKit. **MSG has not been tested with a real Outlook file.**

> **ODF previews are content-faithful, not layout-faithful.** `.odt`, `.ods` and `.odp` files are converted to HTML in the browser: text, headings, inline formatting, lists, tables, images and spreadsheet cells come through, but page size and margins, headers and footers, text boxes and positioned images do not. Use a PDF when the exact layout matters.

Run `php artisan file-viewer:formats` to list the renderers active in your app, and `php artisan file-viewer:doctor` to check the installation: PHP and Laravel versions, `APP_KEY`, published assets (missing or out of date), routes, disks, the gate and privacy-relevant options. It exits with an error code when something is wrong, so it can run in a deploy script, and it never prints credentials.

---

## 🖥️ JavaScript API, modal and gallery

Add `@fileViewerScripts` to your layout (after `php artisan file-viewer:install`) to get `window.FileViewer`. It has no dependencies and adds no global CSS: every viewer runs in an iframe.

```blade
{{-- Links open a modal; links sharing a group become a gallery with previous/next --}}
<a href="{{ LaravelFileViewer::disk('s3')->file($a)->previewUrl() }}" data-file-viewer="docs">Report</a>
<a href="{{ LaravelFileViewer::disk('s3')->file($b)->previewUrl() }}" data-file-viewer="docs">Invoice</a>
```

```js
// Inline viewer
const viewer = FileViewer.create({ container: '#preview', source: previewUrl, height: '600px' });
viewer.on('page-change', e => console.log(e.detail.page, e.detail.pages));
viewer.setTheme('dark');
viewer.close();     // hide
viewer.destroy();   // remove and free memory

// Modal (also takes an array of URLs for a gallery)
FileViewer.open(previewUrl);
```

The modal uses a native `<dialog>`: focus stays inside it, `Esc` or a click on the backdrop closes it, `←`/`→` move through a gallery, and focus returns to the link that opened it. Closing unloads the viewer, so media stops playing.

TypeScript users can reference the typings: `/// <reference path="../../public/vendor/laravel-file-viewer/file-viewer/types/embed.d.ts" />`.

Examples for Livewire, Inertia (Vue and React), Filament and Nova: [docs/integrations.md](docs/integrations.md).

**Frontend events.** Every viewer page dispatches `viewer:<name>` events on its `document`. Embedded viewers also post them to the parent page, where `FileViewer` re-dispatches them on the container (they bubble) and passes them to `viewer.on()` listeners. Only same-origin parents receive them.

| Event | Detail |
|---|---|
| `ready` | `{ name }` (file name) |
| `loading` / `loaded` | `{}` |
| `error` | `{ message }` |
| `page-change` | `{ page, pages }` (PDF pages, slides) |
| `zoom-change` | `{ zoom, mode? }` (PDF, images) |
| `file-change` | `{ index, total, source, title }` (gallery) |
| `close` / `destroy` | `{}` (host side) |

## 📣 Events

The package dispatches Laravel events you can listen to for audit logs or analytics. Nothing is stored by the package itself. Payloads never contain signed URLs, which grant access to the file.

| Event (`Vish4395\LaravelFileViewer\Events\…`) | When | Properties |
|---|---|---|
| `PreviewRequested` | A preview or file request arrives, before any check | `disk`, `path` |
| `PreviewAuthorized` | The configured gate allowed access (only when `authorization.gate` is set) | `disk`, `path`, `context` (`preview` or `stream`) |
| `PreviewDenied` | Access refused, just before the 403/404 | `disk`, `path`, `reason` (`invalid_path`, `disk_not_allowed`, `unauthorized`, `not_found`), `context` |
| `RendererResolved` | A renderer was picked | `disk`, `path`, `mimeType`, `extension`, `renderer` (`null` = download page) |
| `RendererFailed` | A renderer threw while building the page (the exception is rethrown) | `disk`, `path`, `renderer`, `exception` |
| `PreviewOpened` | The viewer page was built | `disk`, `path`, `name`, `mimeType`, `size`, `renderer` |
| `FileStreamed` | The file was served for viewing (range requests while seeking a video don't count again) | `disk`, `path`, `mimeType` |
| `FileDownloaded` | The file was served as a download | `disk`, `path`, `name` |

```php
use Illuminate\Support\Facades\Event;
use Vish4395\LaravelFileViewer\Events\FileDownloaded;

Event::listen(function (FileDownloaded $event) {
    AuditLog::create(['user_id' => auth()->id(), 'action' => 'download', 'path' => $event->path]);
});
```

Failures that happen in the browser (for example a damaged file the JavaScript library cannot read) are reported by the frontend events, not by `RendererFailed`.

## 🧩 Custom renderers

A renderer decides whether it supports a file and returns a view. The simplest way is a `ViewRenderer`:

```php
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Renderers\ViewRenderer;

// AppServiceProvider::boot()
LaravelFileViewer::registerRenderer(new ViewRenderer(
    name: 'glb',
    view: 'previews.model',          // your Blade view; receives $fileUrl, $fileName, $type, $file, ...
    mimeTypes: ['model/gltf-binary'],
    extensions: ['glb'],
    priority: 60,                    // higher is asked first; built-ins use 50–90
));
```

For full control, implement `Vish4395\LaravelFileViewer\Contracts\Renderer` (`name()`, `priority()`, `supports(PreviewFile $file)`, `render(PreviewFile $file, array $viewData)`). Registering a renderer with a built-in name (`pdf`, `docx`, `xlsx`, `pptx`, `odf`, `csv`, `archive`, `image`, `video`, `audio`, `text`) replaces it. Renderers can also be listed in `renderers.register`, and built-ins turned off with `renderers.disable`.

---

## ⚖️ How it compares

| | Laravel File Viewer | Google Docs / Office Online viewer | Wiring pdf.js, docx-preview, SheetJS yourself |
|---|---|---|---|
| Formats | 50+ extensions in one package | Office and PDF | One library per format |
| Private files (S3, local) | ✅ signed, expiring stream URLs | ❌ file must be public | You build the streaming |
| Access check on every request | ✅ Laravel gate | ❌ | You build it |
| Data leaves your server | ❌ never (unless you opt in) | ✅ sent to Google or Microsoft | Depends |
| Works offline / intranet | ✅ | ❌ | ✅ |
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

## 🌟 Why Laravel File Viewer?

- **Save hours**: No need to wire up multiple JS libraries yourself.
- **Modern UI**: Looks great out of the box with a consistent toolbar.
- **Flexible**: Works with any Laravel storage disk: local, S3, or custom, public or private.
- **Trusted**: Used in production by agencies and startups.

---

## 📈 Help Us Grow!

If you find this package useful:

- ⭐ Star this repo on GitHub
- 📦 Try it in your next Laravel project
- 🐦 Tweet about it [@vish4395](https://twitter.com/vish4395)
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
