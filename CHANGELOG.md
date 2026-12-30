# Changelog

All notable changes to `laravel-file-viewer` are documented in this file. The project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- **`LaravelFileViewer::allows($disk, $path)`**: runs the same checks as a preview (safe path, allowed disk, gate, file exists) and returns `true`/`false` instead of a 403/404, without firing events. Use it to show or hide preview links and buttons; the signed routes still check every request. Pass `checkExists: false` to skip the storage call.
- **Draco-compressed 3D models**: GLB/GLTF files using `KHR_draco_mesh_compression` now open in the 3D viewer. The decoder ships with three.js 0.181.2 (gltf variant, Apache-2.0) under `resources/assets/extra-viewers/draco/`, is served from your own app (no CDN) and downloads only when a Draco model is opened. Turn it off with `model.draco` (`FILE_VIEWER_MODEL_DRACO=false`); Draco models then show the error state. Re-run `php artisan file-viewer:install` after updating so the decoder files are published.
- **German interface language**: the viewer now ships a German (`de`) translation, picked automatically for German locales (`de_AT`, `de-DE`, ...) and with `->locale('de')`.
- **Japanese interface language**: the viewer now ships a Japanese (`ja`) translation, picked automatically for Japanese locales (`ja_JP`, `ja-JP`, ...) and with `->locale('ja')`.
- **Jupyter notebook viewer** (`ipynb`): renders Markdown, code cells with execution counts, and text, HTML or image outputs. Output HTML is sanitized with DOMPurify, and remote images load only after the user allows them.

### Fixed
- **3D viewer, Draco models (security)**: a model could name a URL starting with the Draco decoder folder (`…/draco/../../any/route`) to make the viewer send a same-origin request with the user's cookies; the decoder now loads through its own loader that allows only its three files. `model.max_vertices` is now checked before a Draco model is decoded (from the counts the file declares) and again as each mesh is decoded, so a small file that expands to a huge mesh no longer freezes the browser tab.
- **Excel preview breaking when a middleware injects a script before `</head>`** (for example Laravel Boost's browser logger or a debug toolbar): the spreadsheet frame's HTML string no longer contains literal `</head>`, `</body>`, `</style>` or `</html>`, so a string replace on the response cannot land inside the viewer's inline script. A test now checks that viewer pages contain one `</head>` and one `</body>`.

## [3.0.1] - 2026-12-12

### Changed

- `file-viewer:install` now ends with a one-line link to star the repository.

## [3.0.0] - 2026-12-10

Upgrade guide: [UPGRADING.md](UPGRADING.md).

### Added
- **Gallery swipe**: on touch screens a horizontal swipe moves to the previous or next file, also inside the file. Swipes that belong to the viewer (slides, 3D, maps, zoomed images, sideways scrolling, pinch zoom) are left to it; right-to-left pages swap the direction.
- **Plural forms**: counts (files, rows, pages, slides, matches, …) use the browser's plural rules for the interface language, so Russian, Arabic and other languages get grammatically correct forms. New helper `FileViewerUI.plural(count, forms)`.
- **10 interface languages**: English, Chinese (Simplified, `zh_CN`), Hindi, Spanish, Arabic (right-to-left), French, Bengali, Portuguese (`pt_BR`), Russian and Indonesian. The viewer picks the closest translation for the app's locale (`pt` → `pt_BR`, `es_MX` → `es`, `zh` → `zh_CN`; Traditional Chinese is never mapped to Simplified).
- **AI agent guidelines**: [Laravel Boost](https://laravel.com/docs/boost) guidelines in `resources/boost/guidelines/core.blade.php` (picked up by `php artisan boost:install`), and an `llms.txt` summary in the repository.
- **New look**: logo, social preview image and a redesigned README with a comparison table and FAQ (`docs/brand/`).
- **Private files**: when no `fileUrl` is given, files are streamed through a new signed, expiring route (`laravel-file-viewer.file`). Local disks support HTTP range requests (video seeking), `ETag` and `Last-Modified`; S3-like disks can redirect to temporary URLs (`stream.use_temporary_urls`).
- **Authorization gate** (`authorization.gate`), checked when the preview renders and again on every file and preview request.
- **Fluent API**: `LaravelFileViewer::disk('s3')->file($path)->name()->metadata()->expiresIn()->render()`. The builder can also be returned from a controller, and gives `previewUrl()` / `streamUrl()`.
- **Blade component** `<x-laravel-file-viewer::viewer path="..." />`, which embeds the viewer in an iframe so its CSS never affects the host page, served by a new signed `laravel-file-viewer.preview` route.
- **Renderer registry**: register custom renderers (`LaravelFileViewer::registerRenderer()`, `Contracts\Renderer`, `Renderers\ViewRenderer`), replace built-in ones by name, or configure them with `renderers.register` / `renderers.disable`.
- Disk allowlist `security.allowed_disks` (env `FILE_VIEWER_ALLOWED_DISKS`): when set, only the listed disks can be previewed or streamed. Unknown disk names now return 404 instead of a server error.
- Path protection: `..` segments, null bytes, hidden files and secret extensions (`security.denied_extensions`) are refused on every disk.
- Extension-based detection, so files whose MIME type is sniffed as generic (`application/zip`, `text/plain`, `application/octet-stream`) still reach the right viewer (DOCX/XLSX/PPTX/ODF/CSV/JSON/SVG).
- More text and code formats routed to the code viewer (YAML, TOML, INI, XML, SQL, shell, PHP, TypeScript, Python, …), with syntax highlighting for all of them.
- `$extension`, `$downloadUrl` and `$file` (`PreviewFile`) view variables.
- **Display options** per preview: `->theme()`, `->downloadable(false)`, `->printable(false)`, `->fullscreen(false)` and `->watermark('Confidential · :name · :date')` on the fluent API, the same attributes on the Blade component, carried tamper-proof in the signed preview URL. New config keys `toolbar.print` and `watermark.text`. The watermark covers every viewer, follows the slideshow into fullscreen and is printed.
- **3D model viewer** (`glb`, `gltf`, `obj`, `stl`, three.js): orbit/zoom/pan, reset, auto-rotate, wireframe, lighting presets, background colour, animation playback, model statistics and dimensions, load progress, size and vertex limits (`model.*`); external files referenced by models are never fetched.
- **Email viewer** (`eml`, `msg`): headers, sanitized HTML in a script-free sandboxed frame with a strict CSP, plain-text fallback, inline `cid:` images, attachment list with downloads (following `->downloadable()`); remote images and tracking pixels load only on request.
- **EPUB reader** (epub.js): contents, full-book search, font size, light/sepia/dark themes, progress slider, keyboard paging; scripts, frames, forms, event handlers and remote references are stripped from each chapter and a strict CSP is added.
- **Map viewer** (`geojson`, `gpx`, `kml`, Leaflet + togeojson): shapes on a plain grid with a feature list and property popups (as text); a tile background only when `maps.tiles` is configured.
- **Optional conversion engine** (off by default): legacy Office → PDF (LibreOffice), AVI/MKV/WMV… → MP4 and WMA/AMR… → MP3 (FFmpeg), TIFF/HEIC/PSD → PNG (ImageMagick). No shell, fixed input names, private work directories, timeouts, size limits, a minimal environment, `command_prefix` for resource and network limits, FFmpeg demuxer forced from the extension, LibreOffice macros and link updates off. Results cached per file version and served through the original's signed URL and gate; optional queue mode with a "preparing" page; `ConversionStarted` / `ConversionCompleted` / `ConversionFailed` events; `Contracts\Converter` for your own converters.
- **Thumbnails**: `thumbnailUrl()` and the signed `laravel-file-viewer.thumbnail` route; GD image thumbnails with a pixel limit, PDF/video/document thumbnails when conversion is enabled; gallery lists show them lazily with an icon fallback.
- `file-viewer:clear-cache` also removes old conversions and thumbnails (`conversion.cache_ttl`).
- Static analysis: PHPStan level 6 with Larastan (`composer analyse`), run in CI.
- **More file sources**: `LaravelFileViewer::fromFile()` previews uploads and any local file (copied as a stream to `sources.temporary_disk`; `php artisan file-viewer:clear-cache` deletes old copies); `LaravelFileViewer::find($id)` resolves your own identifiers through `resolveFilesUsing()` or a `Contracts\FileResolver` class; `LaravelFileViewer::remote($url)` previews remote files through an SSRF-safe relay that is **off by default** (`remote.*` config: host allowlist, public addresses only, every redirect re-checked, the checked address pinned, chunked relay with a size cap). New route `laravel-file-viewer.remote`.
- **Non-local disks** now stream in chunks with `ETag`/`Last-Modified` (304 replies), range requests when the adapter's stream can seek, and 416 for unsatisfiable ranges; local disks answer 304 too.
- First-party viewer scripts (`viewer.js`, `embed.js`) are now written in TypeScript and built with Vite (`build/file-viewer`); the built, readable files are committed, so installing needs no Node.js. TypeScript typings for the host-page API ship in `public/vendor/laravel-file-viewer/file-viewer/types/`.
- **Spreadsheet table view** (`T`, filter button): the current sheet as a plain table with column sorting (numbers numerically, text by locale, blanks last), row filtering with highlights, a sticky header and row numbers, an optional header row, and incremental rendering (1,000 rows at a time) for large sheets. Cell text is inserted as text in the viewer page; the full Luckysheet view stays sandboxed.
- **Log viewer** for `.log` files: entries parsed from Laravel/Monolog, ISO-timestamp and syslog formats, level chips with counts (click to toggle, Shift-click for one level), search with highlights, newest/oldest first, collapsible stack traces, `L` to switch to raw text; very large logs show their last 8 MB. `.log` and `.txt` files are always typed `text/plain`, even when they contain HTML.
- **XML tree view** (`xml`, `xsd`, `xsl`, `rss`, `atom`, `wsdl`, `plist`, `kml`, `gpx`): attributes as `@name`, text as `#text`, with the JSON viewer's search and expand/collapse; parser errors are shown clearly. Parsed with the browser's DOMParser, which never runs scripts or loads external entities.
- **Translations**: every interface string (toolbars, loading and error states, file types, video player controls, accessibility labels) goes through Laravel's translator. English and Hindi ship with the package (`--tag=lang` to publish); `->locale()` / `locale="..."` sets the language for one preview; right-to-left locales get `dir="rtl"` with numbers kept in order. `formatBytes()` translates the word "bytes" when a translation exists.
- **Gallery mode**: `->gallery([...])` shows several files on one page with a file list and previous/next navigation; each file is authorized separately and refused files are left out.
- **In-page JavaScript API** (`@fileViewerScripts`, `window.FileViewer`): inline viewers (`FileViewer.create()`), an accessible modal (`FileViewer.open()`, or `data-file-viewer` links), galleries with previous/next across grouped links, `setTheme()`, `close()` and `destroy()`. Viewer pages dispatch frontend events (`viewer:ready`, `loading`, `loaded`, `error`, `page-change`, `zoom-change`, plus `file-change`, `close` and `destroy` on the host), forwarded to same-origin host pages only.
- **Events** for audit logs and analytics: `PreviewRequested`, `PreviewAuthorized`, `PreviewDenied` (with a reason), `RendererResolved`, `RendererFailed`, `PreviewOpened`, `FileStreamed` and `FileDownloaded`. Payloads carry the disk, path and type, never signed URLs; seeking in a video does not count as a new view.
- Artisan commands `file-viewer:install`, `file-viewer:formats` and `file-viewer:doctor` (checks versions, extensions, `APP_KEY`, stale or missing assets, routes, disks, the gate and privacy options; fails with a non-zero exit code on problems; never prints credentials).
- Config: `url_expiry`, `routes.prefix`, `routes.middleware`, `authorization.gate`, `security.*`, `stream.*`, `renderers.*`.
- ODT/ODS/ODP previews using an ODF-only build of [officeParser](https://github.com/harshankur/officeParser) (MIT), converted to HTML in the browser and shown in a sandboxed iframe. Content-faithful, not layout-faithful: page layout, headers/footers and positioned images are not kept.
- ZIP archive viewer with a folder tree and search; configurable Prism themes and a JSON/JS/HTML/CSS/XML formatter in the code viewer; `csv_row_limit`, `pptx_slides_scale` and `code_theme` options.
- Test suite (PHPUnit + Testbench) and a GitHub Actions matrix for PHP 8.2–8.5 and Laravel 11–13.
- **New viewer interface** shared by every format: a redesigned header (file type, size, page/slide/row counts), labelled and keyboard-focusable actions with tooltips, a "link copied" toast, consistent loading and error states with *Try again* and *Download* actions, and responsive layouts down to phone width.
- **Light, dark and system themes** with a theme switcher that remembers the user's choice (`ui.theme`, `ui.theme_switcher`), plus a configurable accent colour (`ui.accent`). Document frames follow the theme of the page around them.
- **Image viewer**: zoom in and out (buttons, `+`/`-`, mouse wheel, pinch), actual size, fit to screen, rotate left and right, flip horizontally and vertically, reset, live zoom percentage, image dimensions in the header and a checkerboard behind transparent images.
- **PDF viewer**: page thumbnails, page number input, previous and next page, zoom presets (fit width, fit page, 50–300 %) and `Ctrl`+wheel zoom, rotate, text search with highlighted matches (`Ctrl`/`Cmd`+`F`), selectable text, sharp rendering on high-DPI screens, lazy rendering of visible pages only, a download progress bar and a password prompt for protected PDFs.
- **PowerPoint slideshow and extras**: in *Present* mode, slide transitions (fade, push, cover, wipe, split, zoom) and click-by-click entrance, exit and emphasis animations play as in PowerPoint, hidden slides are skipped and automatic advance timings are honoured; reduced-motion settings are respected. Outside the slideshow every slide shows its final state. New speaker notes panel (`N`), all-slides grid (`G`) and *Hidden* badges on hidden slides.
- `pptx.google_fonts` (env `FILE_VIEWER_PPTX_GOOGLE_FONTS`, default `false`): optionally load fonts a deck names but does not embed from Google Fonts. Off by default because it sends each viewer's IP address to Google.
- **PowerPoint fonts**: fonts embedded in a presentation (`ppt/fonts/*.fntdata`, EOT with MicroType Express compression, as written by PowerPoint, Google Slides and Canva) are decoded in the browser with [mtx-decompressor](https://github.com/ChristopherVR/mtx-decompressor) (MPL-2.0) and used for the slides, so text matches the original design. The deck is downloaded once and shared with the renderer.
- **PowerPoint presenter**: slides scale to fit any window and aspect ratio, a thumbnail rail, slide number input, zoom, keyboard (`←`/`→`, `Home`/`End`, `PgUp`/`PgDn`) and swipe navigation, and a fullscreen slideshow mode (`P`).
- **CSV viewer**: delimiter detection (comma, semicolon, tab, pipe), UTF-8 BOM handling, row numbers, a sticky header, sortable columns, row filtering with highlighted matches and right-aligned numeric columns.
- **Code viewer**: line numbers, a wrap-lines toggle (`W`), copy contents, and an `auto` syntax theme that follows light/dark mode (new default for `code_theme`). Files over 1 MB are shown without highlighting so the page stays responsive.
- **Markdown**: Code / Split / Preview modes (`M` to switch) with synced scrolling in split view. GitHub-flavoured Markdown (tables, task lists, highlighted code blocks, heading links) is rendered with [marked](https://github.com/markedjs/marked) and sanitized with [DOMPurify](https://github.com/cure53/DOMPurify): no scripts, inline styles, forms or `javascript:` links, links open in a new tab, and remote images load only after the user clicks *Show images*. `.md` files are always typed `text/markdown`, so they are sandboxed when opened directly.
- Archive limits `archive.max_size` (200 MB) and `archive.max_entries` (5000): larger ZIPs are not downloaded into the browser, and very long listings are cut off with a notice.
- **JSON tree view**: Tree / Code modes (`T`), collapsible nodes rendered on demand, expand/collapse all, search across keys and values with highlighted matches, and a clear message for invalid JSON.
- **Video and audio**: playback speed (0.5×–2×), picture-in-picture for video, `K` to play/pause, and a clear "your browser cannot play this file" page with a download button for formats or codecs the browser does not support (e.g. AVI, MKV), instead of a broken player.
- **Spreadsheets**: find across all sheets (`Ctrl`/`Cmd`+`F`); next/previous switch to the right sheet and select the cell.
- **PDF outline and printing**: a collapsible bookmarks panel (when the PDF has one) that jumps to the exact position of each entry, and a Print button (`Ctrl`/`Cmd`+`P`) that prints every page, not only the ones rendered on screen. Outline links to other sites open in a new tab; `javascript:` and other schemes are ignored.
- **Word documents**: zoom (`+`/`-`, fit width with `0`) and find in document with highlighted matches (`Ctrl`/`Cmd`+`F`, also from the viewer page).
- **Archive viewer**: collapsible folders, file-type icons and correct folder counts for ZIP files that store no folder entries.
- Office font fallbacks: documents that use Calibri, Aptos, Cambria, Segoe UI and similar fonts render with a metric-compatible local font instead of the browser's serif default.
- Workbench demo redesigned: a product-style home page with filters and search, and an embed page that shows the component inside a sample host application.

### Changed
- **JSON tree on large files**: children are drawn 500 at a time with a "Show more" button, so opening a 50,000-item array creates about 2,600 page elements instead of 250,000. Search now covers the whole file (it stopped after 200,000 values before, and could report "No matches" for items near the end).
- All viewer assets are self-hosted (Tailwind, Font Awesome, Prism, Luckysheet, PDF.js, Video.js, Viewer.js, js-beautify): no CDN requests.
- Package routes now use the `web` middleware group (configurable) and controllers instead of closures; every package route is signed.
- Legacy binary Office files (`.doc`, `.xls`, `.ppt`) and formats browsers cannot display (TIFF, HEIC, PSD, RAR, 7z, …) go to the download page instead of a viewer that cannot read them.
- RAR/TAR/GZIP archives get the download page instead of an empty details header.
- The Google Docs fallback uses the standard `https://docs.google.com/viewer` URL.
- The download button forces a download (`Content-Disposition: attachment`) for streamed files.
- `code_theme` defaults to `auto` (light theme in light mode, dark theme in dark mode). Set it to `prism-tomorrow` to keep the previous default.
- `pptx_slides_scale` is deprecated and ignored: slides now scale to fit the window.
- PowerPoint slides no longer use PPTXjs's built-in slide UI (`divs2slides`); the package's own presenter replaces it.
- Streamed files are sent with a `sandbox` Content-Security-Policy unless they are a passive type (raster image, audio, video, PDF, plain text, CSV), so opening the file URL directly cannot run scripts on your domain.

### Fixed
- Syntax highlighting only worked for HTML/CSS/JS: the Prism language files were missing. All Prism 1.29.0 languages are now bundled.
- Archive search hid files inside folders whose own name did not match.
- ZIP files whose display name had no `.zip` extension were reported as unreadable.
- Luckysheet images and fonts returned 404 (incomplete vendoring) and its CSS loaded an icon font from a third-party CDN.
- The audio visualizer muted cross-origin audio and started an extra animation loop on every play.
- Video sources without a file extension in the URL could fail to play; the source type is now set from the MIME type.
- The code viewer crashed where `localStorage` is unavailable, and an unknown `code_theme` value produced a broken stylesheet URL.
- `formatBytes()` reported files of 1 PB and more as "1 TB".
- ODF files sniffed as `application/zip` were sent to the archive viewer.
- PowerPoint: custom vector shapes with several paths or several `moveTo` commands (most Canva illustrations) were skipped, and curve points were read incorrectly; they now draw, scaled to their shape (PPTXjs patch 9).
- PowerPoint: slides followed the file's internal order instead of the presentation order, so reordered decks showed slides in the wrong order (PPTXjs patch 7).
- PowerPoint: decks exported from Canva (for example SlidesCarnival templates) rendered nothing, because they omit the optional `ppt/tableStyles.xml`; fonts the device lacks now fall back to a font of the same kind (serif, script, monospace or sans-serif) instead of Times; text that would overflow its box is shrunk to fit, like PowerPoint's "shrink text on overflow"; and a renderer crash now shows the error screen at once instead of after 90 seconds.
- PowerPoint: presentations with an empty table-style list (written by python-pptx and other tools) rendered no slides at all; one unsupported shape no longer aborts the whole presentation; text boxes no longer get a black outline that PowerPoint does not draw. These are local patches to PPTXjs, listed in `resources/assets/officetohtml/PPTXjs/PATCHES.md`.
- The toolbar no longer appears before a viewer has finished loading.
- `composer serve` stopped after five minutes (Composer's script timeout).

### Security
- The PowerPoint viewer's jQuery is upgraded from 3.3.1 to 3.7.1, which fixes CVE-2020-11022 and CVE-2020-11023 (scripts running from HTML passed to `.html()`). A test fails if an older jQuery is bundled again.
- Removed three stray Office lock files (`~$*.pptx`) from the vendored PPTXjs folder.
- **Excel (XLSX) XSS (also present in 2.x):** Luckysheet inserts cell text, sheet names and comments into the page as HTML, so a crafted `.xlsx` could run script on your domain as soon as it was previewed. The spreadsheet now runs in a sandboxed frame with an opaque origin, which cannot reach the viewer page, the host application or its cookies; the workbook is parsed outside the sandbox and passed in as plain data.
- **Word (DOCX) XSS (also present in 2.x):** docx-preview rendered HTML chunks embedded in a document (`altChunk`) in an unsandboxed frame on your domain, and kept `javascript:` hyperlinks, so a crafted `.docx` could run script on your domain when it was previewed. Embedded HTML is no longer rendered, and documents are rendered off-page and sanitized with DOMPurify before they are shown.
- **PowerPoint XSS (also present in 2.x):** PPTXjs concatenated hyperlink targets and shape names from the file into HTML attributes without escaping, so a crafted `.pptx` could run script on your domain as soon as it was previewed, without any click. Link targets are now limited to `http`, `https` and `mailto` and escaped, and every slide's HTML is sanitized with DOMPurify before it is inserted; remote images and media referenced by a deck are dropped. Upgrade if you preview presentations uploaded by users.
- PDF documents are opened with `isEvalSupported: false`, which closes CVE-2024-4367 (JavaScript execution through crafted fonts) in the bundled pdf.js 3.11.174. A test enforces this for every `getDocument()` call.
- Invalid `ui.theme` and `ui.accent` values fall back to safe defaults and cannot inject markup into the page.

### Removed
- Unused vendored files (about 20 MB): the old officeToHtml bundle (SheetJS, docx, pdf, jQuery UI, image viewer), `loading.gif` and `office.css`. Republish assets after upgrading.
- `resources/assets/webodf/` (WebODF, AGPL-3.0, unmaintained), replaced by the officeParser bundle above.

## [2.0.0] - 2026-05-20

### Added
- Dedicated viewer routes for PDF, Excel (XLSX), PowerPoint (PPTX), and CSV with their own Blade views.
- Luckysheet-based Excel viewer with chart and formula support (replaces plain HTML table renderer).
- `default_disk` config option to select the filesystem disk used for resolving files.
- `google_viewer_fallback` config option to opt into the Google Docs viewer for unsupported types.
- Per-button toolbar visibility config to show/hide individual toolbar actions.
- Viewer redesign with Tailwind CSS: new header, full-viewport layout, and consistent loading states (replacing the Bootstrap 5 views introduced earlier in this release cycle).
- Audio visualizer on the audio preview; loading indicator on the image preview.

### Changed
- Upgraded Video.js 7 → 8 and Viewer.js 1.11.1 → 1.11.6; trimmed unused Video.js themes.
- Office fallback view slimmed down now that PDF/XLSX/PPTX/CSV route to dedicated views.
- README rewritten for the current API, config options, and supported file types.

### Fixed
- DOCX preview now renders inside an iframe for full CSS isolation from Bootstrap and host styles; restored proper Word formatting and theme rendering.
- Excel viewer no longer crashes with SIGILL — replaced SheetJS 0.10.2 (902 KB) with 0.20.3 mini (273 KB).
- Removed Handsontable Pro dependency that was license-blocked in production.
- Video preview restored to Video.js + forest theme with proper responsive layout (removed Bootstrap ratio wrapper that conflicted with the Video.js wrapper).

### Security
- Code-review fixes: tightened security checks, removed dead code, upgraded outdated APIs, refreshed SRI hashes.

## [1.0.5] - 2026-05-19

### Added
- Laravel 13 support.

### Fixed
- Security and code-quality fixes.

## [1.0.4] - 2025-09-10

### Refactored Core Logic
- Removed duplicate file existence checks in `LaravelFileViewer.php`.
- Unified error handling for missing files.
- Fixed unreachable code and redundant returns in icon class logic.

### UI/UX Improvements
- Enhanced image preview with a loading indicator and better viewer initialization.
- Added an audio visualizer to the audio preview for a richer user experience.

### Assets
- Added a new loading GIF for improved feedback during image loading.

### Documentation
- Updated README with improved formatting, new star history chart, and removed sponsor section.
- Minor corrections and enhancements for clarity.

## [1.0.3] - 2025-05-22

### Added
- New Blade view: `previewFileDocxjs.blade.php` for DOCX preview using docx-preview.js.

### Changed
- All preview Blade views updated to use camelCase variables (`fileName`, `fileUrl`, `fileData`, `iconClass`).
- Icon logic updated to use Font Awesome 6 and `fa-solid` classes.
- Layout now uses Font Awesome 6 Free CDN.
- Enhanced file type detection and preview logic in `LaravelFileViewer.php`:
	- DOCX files use the new docxjs preview.
	- Improved handling for application/* MIME types.
	- Refactored method signatures to use camelCase and static methods.
- Various bug fixes and code cleanups in Blade views and main class.

## [1.0.2] - 2023-03-10

### Added
- Added new asset: `resources/assets/officetohtml/jquery/jquery.min.js` for improved jQuery support.

### Changed
- Improved README.md formatting and documentation (added star history, removed sponsors).
- Minor publishing logic change in `LaravelFileViewerServiceProvider.php` for asset publishing.

## [1.0.1] - 2023-01-03

### Changed
- Updated `composer.json` to require `laravel/framework` version `^8.0|^9.0|^10.0` for broader compatibility.

## [1.0.0] - 2023-01-01

- Initial release
