# Release draft: 3.0.0

> **Not published.** This is the draft for the GitHub release. Publishing steps are at the end of this file. The tag is `3.0.0` (no `v` prefix, like `2.0.0`); `composer.json` has no `version` field and needs none: Packagist reads the tag.

---

<!-- GitHub release title: Laravel File Viewer 3.0 — Universal File Viewer -->

# Laravel File Viewer v3.0.0

## One Package. Every File.

Laravel File Viewer 3.0 shows any file from any Laravel storage disk as a preview in the browser: PDF, Word, Excel, PowerPoint, OpenDocument, images, video, audio, code, Markdown, JSON, XML, logs, ZIP, 3D models, email, eBooks and maps. Files stay private: they reach the browser through signed, expiring URLs, your gate is checked on every request, and every viewer script is served from your app, with no CDN and no third-party viewer.

**Upgrading from 2.x?** `show()` calls keep working. Run `composer require vish4395/laravel-file-viewer:^3.0`, then `php artisan file-viewer:install`. See [UPGRADING.md](../../UPGRADING.md).

## Highlights

- 🔐 **Private files by default.** No more public URLs: files stream through signed, expiring routes with range requests and caching headers. Works with local, S3, R2, MinIO and any Laravel disk.
- 🛡️ **Authorization on every request.** A Laravel gate `($user, $disk, $path)` is re-checked for every file, frame, thumbnail and converted copy, so revoked access takes effect at once.
- ✨ **New API.** `LaravelFileViewer::disk('s3')->file($path)->render()`, galleries, a Blade component, a JavaScript modal and inline viewer, uploads (`fromFile()`), your own models (`find()`), and remote URLs behind SSRF protection.
- 🎨 **New interface.** One design for every viewer: light, dark and system themes, keyboard shortcuts, loading and error states, mobile layout, watermarks, and 10 interface languages including right-to-left Arabic.
- 📂 **More formats.** New viewers for 3D models (GLB, GLTF, OBJ, STL), email (EML, MSG), EPUB, maps (GeoJSON, GPX, KML), logs and XML; much richer PDF, PowerPoint, spreadsheet, code, JSON and Markdown viewers.
- 🔁 **Optional conversion.** Legacy DOC/XLS/PPT, AVI/MKV/WMV and TIFF/HEIC/PSD can be converted with LibreOffice, FFmpeg or ImageMagick (off by default, sandboxed, cached, queueable), plus thumbnails.

## New renderer capabilities

| Viewer | What's new |
|---|---|
| PDF | Thumbnails, outline, search with highlighting, zoom presets, rotate, print, password prompt, lazy rendering |
| PowerPoint | Presenter with thumbnails, speaker notes, slideshow with animations, embedded fonts, presentation order, Canva and python-pptx decks |
| Excel / CSV | Sheet tabs; table view with sorting and filtering |
| Word / OpenDocument | Sandboxed rendering; ODT/ODS/ODP through officeParser |
| Images | Zoom, rotate, flip, fit, actual size, transparency grid |
| Code and text | Syntax highlighting for every Prism language, theme picker, line numbers, formatter, Markdown split view, JSON and XML trees, log viewer with level filters |
| ZIP | Searchable file tree, never extracted on the server |
| 3D | Orbit, zoom, pan, auto-rotate, wireframe, lighting presets, animations, model statistics |
| Email | Headers, sanitized HTML, attachments; tracking pixels and remote images blocked until allowed |
| EPUB | Contents, search, font size, light/sepia/dark reading themes |
| Maps | Shapes and feature list on a plain grid; tile maps only if you configure a provider |

## Security

- Signed, expiring URLs for every file; gate on every request; path traversal, hidden files (`.env`, `.git`) and secret extensions refused; optional disk allowlist.
- **Fixed XSS in crafted `.xlsx`, `.docx` and `.pptx` files** (these issues also exist in 2.x: upgrade if users can upload Office files).
- PDF.js runs with `isEvalSupported: false` (CVE-2024-4367); jQuery for the PowerPoint viewer upgraded to 3.7.1 (CVE-2020-11022/11023).
- Streamed active files get a `sandbox` Content-Security-Policy; document HTML is sanitized with DOMPurify and shown in sandboxed frames.
- Remote URLs (off by default): public addresses only, redirects re-checked, DNS pinned against rebinding, size and time limits.
- Conversion (off by default): no shell, private work folders, timeouts, hardened LibreOffice profiles, FFmpeg limited to the expected demuxer.
- Nothing contacts a third party unless you opt in (Google viewer fallback, Google Fonts for PowerPoint, map tiles).

## Developer experience

- Laravel events for auditing: `PreviewOpened`, `FileStreamed`, `FileDownloaded`, `PreviewDenied` and more.
- Custom renderers and converters through small contracts; replace or disable any built-in viewer.
- Artisan commands: `file-viewer:install`, `file-viewer:doctor` (checks your setup), `file-viewer:formats`, `file-viewer:clear-cache`.
- TypeScript types for the JavaScript API; frontend events (`page-change`, `zoom-change`, …).
- Laravel Boost guidelines ship with the package, so AI coding agents know how to use it.
- Full documentation in [`docs/`](../README.md).

## Performance

- Each viewer loads only its own libraries; the shared shell is about 130 KB of CSS and 12 KB of JS.
- Streaming a 200 MB file uses about 16 MB of PHP memory; PHP never parses documents.
- Large JSON files open with about 2,600 page elements instead of 250,000.
- Measurements and method: [docs/PERFORMANCE.md](../PERFORMANCE.md).

## Requirements

| Laravel | PHP |
|---|---|
| 11 | 8.2, 8.3, 8.4 |
| 12 | 8.2, 8.3, 8.4, 8.5 |
| 13 | 8.3, 8.4, 8.5 |

Unchanged from 2.x. No database, queue, Node.js or Docker needed for the viewers. Laravel 11 no longer receives security fixes, and Composer 2.9+ refuses to install it by default. The package still works and is tested on it, but use Laravel 12 or 13 for new projects.

## Breaking and behaviour changes

No PHP API was removed. Check these when upgrading (details in [UPGRADING.md](../../UPGRADING.md)):

- **Republish assets** (`php artisan file-viewer:install`): asset folders moved and old bundles were removed.
- **Re-check published views**: every view changed.
- Legacy `.doc`/`.xls`/`.ppt` and images browsers can't show now get a download page (or conversion, if enabled) instead of a broken preview.
- Hidden paths, secret extensions and `..` paths now return 404.
- Package routes run in the `web` middleware group and are all signed.
- `code_theme` defaults to `auto`.

## Deprecated

- `pptx_slides_scale`: ignored; slides scale to fit the window.

## Known limitations

- Not yet tested with real LibreOffice, FFmpeg or ImageMagick installs (tests use stand-in programs), real cloud storage (S3, R2, Azure, GCS), a real Outlook `.msg` file, or real phones.
- ODF previews keep content, not exact layout. Compressed 3D models (Draco/KTX2) are not supported.
- Some menus drawn by third-party libraries (for example the spreadsheet grid) stay in English. The new translations would benefit from native-speaker review.
- Not supported: AI, EPS, CAD (DWG) and medical imaging (DICOM); see `docs/research/tier-d.md`.

## What's next

- PDF.js 4.x, a lighter spreadsheet engine, and removing old jQuery copies (4.0).
- Optional AI features (summaries, document Q&A) once a provider can be chosen and tested.

## Thanks

Built on PDF.js, docx-preview, Luckysheet and LuckyExcel, PPTXjs, officeParser, Viewer.js, Video.js, Prism, marked, DOMPurify, three.js, postal-mime, msgreader, epub.js, Leaflet, togeojson, JSZip and mtx-decompressor. Thank you to their maintainers and to everyone who reported issues and contributed.

**Full changelog**: https://github.com/vish4395/laravel-file-viewer/compare/2.0.0...3.0.0

---

## Publishing steps (maintainer)

1. Confirm the `Tests` workflow is green on `develop/v3` (tests matrix, quality, frontend, browser, coverage).
2. Open a pull request `develop/v3` → `master`, review and merge.
3. In `CHANGELOG.md`, replace `## [3.0.0] - Unreleased` with today's date; commit to `master`.
4. Tag and push: `git tag 3.0.0 && git push origin 3.0.0`.
5. Create the GitHub release from tag `3.0.0`, title "Laravel File Viewer 3.0 — Universal File Viewer", body: the section above between the two rules.
6. Packagist updates automatically through the GitHub hook; if not, click "Update" on https://packagist.org/packages/vish4395/laravel-file-viewer.
7. Smoke test in a fresh app: `composer require vish4395/laravel-file-viewer:^3.0 && php artisan file-viewer:install`, then preview a PDF from a private disk.
8. Upload `docs/brand/og-image.png` as the repository's social preview (Settings → General).
