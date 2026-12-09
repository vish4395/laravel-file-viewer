# Changelog

All notable changes to `laravel-file-viewer` are documented in this file. The project follows [Semantic Versioning](https://semver.org/).

## [3.0.0] - Unreleased

Upgrade guide: [UPGRADING.md](UPGRADING.md).

### Added
- **Private files**: when no `fileUrl` is given, files are streamed through a new signed, expiring route (`laravel-file-viewer.file`). Local disks support HTTP range requests (video seeking), `ETag` and `Last-Modified`; S3-like disks can redirect to temporary URLs (`stream.use_temporary_urls`).
- **Authorization gate** (`authorization.gate`), checked when the preview renders and again on every file and preview request.
- **Fluent API**: `LaravelFileViewer::disk('s3')->file($path)->name()->metadata()->expiresIn()->render()`. The builder can also be returned from a controller, and gives `previewUrl()` / `streamUrl()`.
- **Blade component** `<x-laravel-file-viewer::viewer path="..." />`, which embeds the viewer in an iframe so its CSS never affects the host page, served by a new signed `laravel-file-viewer.preview` route.
- **Renderer registry**: register custom renderers (`LaravelFileViewer::registerRenderer()`, `Contracts\Renderer`, `Renderers\ViewRenderer`), replace built-in ones by name, or configure them with `renderers.register` / `renderers.disable`.
- Path protection: `..` segments, null bytes, hidden files and secret extensions (`security.denied_extensions`) are refused on every disk.
- Extension-based detection, so files whose MIME type is sniffed as generic (`application/zip`, `text/plain`, `application/octet-stream`) still reach the right viewer (DOCX/XLSX/PPTX/ODF/CSV/JSON/SVG).
- More text and code formats routed to the code viewer (YAML, TOML, INI, XML, SQL, shell, PHP, TypeScript, Python, …), with syntax highlighting for all of them.
- `$extension`, `$downloadUrl` and `$file` (`PreviewFile`) view variables.
- Artisan commands `file-viewer:install` and `file-viewer:formats`.
- Config: `url_expiry`, `routes.prefix`, `routes.middleware`, `authorization.gate`, `security.*`, `stream.*`, `renderers.*`.
- ODT/ODS/ODP previews using an ODF-only build of [officeParser](https://github.com/harshankur/officeParser) (MIT), converted to HTML in the browser and shown in a sandboxed iframe. Content-faithful, not layout-faithful: page layout, headers/footers and positioned images are not kept.
- ZIP archive viewer with a folder tree and search; configurable Prism themes and a JSON/JS/HTML/CSS/XML formatter in the code viewer; `csv_row_limit`, `pptx_slides_scale` and `code_theme` options.
- Test suite (PHPUnit + Testbench) and a GitHub Actions matrix for PHP 8.2–8.5 and Laravel 11–13.

### Changed
- All viewer assets are self-hosted (Tailwind, Font Awesome, Prism, Luckysheet, PDF.js, Video.js, Viewer.js, js-beautify): no CDN requests.
- Package routes now use the `web` middleware group (configurable) and controllers instead of closures; every package route is signed.
- Legacy binary Office files (`.doc`, `.xls`, `.ppt`) and formats browsers cannot display (TIFF, HEIC, PSD, RAR, 7z, …) go to the download page instead of a viewer that cannot read them.
- RAR/TAR/GZIP archives get the download page instead of an empty details header.
- The Google Docs fallback uses the standard `https://docs.google.com/viewer` URL.
- The download button forces a download (`Content-Disposition: attachment`) for streamed files.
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
