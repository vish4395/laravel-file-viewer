# Final technical report: Laravel File Viewer 3.0.0

Date: 2026-12-11 · Branch: `develop/v3` (73 commits ahead of `master` at `d315036`) · Status: **release candidate, not tagged**

This report follows section 44 of [planv3.md](planv3.md). Every number in it was measured on the branch; where something was not measured or not tested, the report says so.

## 1. Executive summary

**What changed.** 2.x rendered files by passing a public URL to a mix of viewers. Its routes were signed but checked nothing about who was asking, unknown types went to Microsoft's online viewer, and crafted Office files could run scripts. 3.0 keeps the same entry point (`show()`) but rebuilds everything behind it:

- files stream through signed, expiring routes, with a gate checked on every request;
- a renderer registry replaces hard-coded type switches;
- every viewer shares one accessible, themed, translated interface;
- more than 50 extensions now have a viewer, including new 3D, email, EPUB and map viewers;
- optional server-side conversion, thumbnails and remote URLs are off by default and hardened.

**What was preserved.** `LaravelFileViewer::show()` (same signature), the facade, route names, config keys (new ones are additive), view names and asset paths. No PHP API was removed. One config key is deprecated (`pptx_slides_scale`, ignored).

**What remains incomplete.**

- Verification with real LibreOffice, FFmpeg and ImageMagick, real cloud storage, a real Outlook file, Firefox (CI only) and real phones.
- The first CI run of the new jobs and its coverage number.
- Native-speaker review of the new translations.
- The maintainer's merge and tag.
- Researched but not built (allowed by the plan): AI, EPS, CAD and DICOM formats, and AI features.

## 2. Architecture

| | 2.x | 3.0 |
|---|---|---|
| Type detection | Nested MIME `switch` in one class | `RendererRegistry` with priorities; MIME corrected from the extension (`PreviewFile`) |
| File delivery | App passes a public URL | Signed stream route (ranges, ETag, 304, 416); app URLs still accepted |
| Access control | Signed routes, no resource-level check | Gate on render and every file, preview, frame, thumbnail and converted-file request |
| Path safety | None | `PathGuard`: traversal, null bytes, hidden segments, denied extensions, disk allowlist |
| Unknown types | Microsoft Office Online / Google viewer | Download page; Google only with `google_viewer_fallback` |
| Frontend | Per-viewer pages, CDN assets, jQuery in several viewers | Shared shell (`viewer.css`, `viewer.js` built from TypeScript), all assets self-hosted, jQuery only on the PPTX page |
| Host integration | Full page only | Full page, Blade component (iframe), JS modal and inline API, galleries |

**Main design decisions** (locked in planv3 §0.2):

- PHP never parses documents; rendering happens in the browser.
- Private by default.
- Nothing external by default.
- Every viewer is isolated in its own document or iframe.
- Users never need Node.js: built assets are committed.

**New public API**: fluent builder (`disk()->file()->…->render()`, Responsable), `gallery()`, `fromFile()`, `find()` / `resolveFilesUsing()`, `remote()`, `previewUrl()` / `streamUrl()` / `thumbnailUrl()`, display options (`theme`, `downloadable`, `printable`, `fullscreen`, `watermark`, `locale`), the Blade component, `window.FileViewer`, `@fileViewerScripts`, 11 Laravel events, 4 Artisan commands.

**Extension points**: `Contracts\Renderer` / `ViewRenderer`, `Contracts\Converter`, `Contracts\FileResolver`, events, browser `viewer:*` events, publishable views and translations.

Details: [ARCHITECTURE.md](ARCHITECTURE.md).

## 3. Features

**Verified formats** (rendered in Chromium and WebKit from real or generated samples):

- PDF, DOCX, XLSX, PPTX, ODT/ODS/ODP, CSV
- Images: JPG, PNG, GIF, WebP, SVG, AVIF, BMP, ICO
- Media: MP4/WebM/MOV video; MP3/WAV/OGG/M4A/AAC/FLAC/OPUS audio
- Text: about 40 code and text types, Markdown, JSON, XML, logs
- ZIP, GLB/GLTF/OBJ/STL, EML, EPUB, GeoJSON/GPX/KML

A browser sweep of 58 workbench samples gave 55 clean previews and 3 expected error pages (an AVI the browser cannot play, a truncated deck and a blocked attack workbook).

**Optional features**:

- Conversion with LibreOffice, FFmpeg or ImageMagick
- Thumbnails
- Remote URLs
- Map tiles
- Google viewer fallback
- PowerPoint Google Fonts

**Implemented but not fully verified**:

- MSG (no real Outlook file tested)
- Real conversions (stand-in programs only)

**Unsupported**:

- RAR, 7z, TAR and GZ listing (download page)
- Draco/KTX2-compressed 3D models
- AI, EPS, DWG and DICOM

**Deferred**:

- Touch swipe between files in the gallery
- Per-material 3D details
- ICU plural forms
- AI features (§34)

Full list: [guide/formats.md](guide/formats.md).

## 4. Security

**Original findings, confirmed and fixed** (details in [CHANGELOG.md](../CHANGELOG.md)):

| Finding | Severity | Fix |
|---|---|---|
| XSS through crafted `.xlsx` (Luckysheet inserted cell text as HTML) | High | Spreadsheet in an opaque-origin sandbox; workbook passed in as data |
| XSS through crafted `.docx` (`altChunk` HTML, `javascript:` links) | High | Embedded HTML not rendered; DOMPurify before display |
| XSS through crafted `.pptx` (unescaped link targets and shape names) | High | Scheme allowlist, escaping, DOMPurify on every slide (PPTXjs patches) |
| pdf.js 3.11.174 CVE-2024-4367 | High | `isEvalSupported: false`, enforced by a test |
| jQuery 3.3.1 CVE-2020-11022/11023 (PPTX page) | Medium | Upgraded to 3.7.1 (SRI-verified), enforced by a test |
| No resource-level authorization | High | Gate on every request |
| Path traversal and secret files reachable | High | `PathGuard`, denied extensions, disk allowlist |
| Files served directly could run scripts on the app's origin | Medium | `sandbox` CSP on streamed active types, `nosniff` |
| External Office/Google viewers by default | Medium (privacy) | Removed; Google viewer opt-in only |
| CDN assets | Low | All assets self-hosted |

**Found and fixed during 3.0 development** by automated security reviews:

- the gate was not checked on remote-URL redirects;
- reads were uncapped;
- numeric and IPv6-mapped hosts were not refused;
- FFmpeg could detect playlist-style demuxers;
- LibreOffice links and macros were not locked down;
- thumbnails ignored the converter allowlist and size caps.

**Security tests**:

- `StreamAndSecurityTest`
- `RemoteSourceTest` (44 tests)
- `ConversionTest`
- `ThumbnailTest`
- `AssetsTest`: pdf.js eval, jQuery version, PPTXjs patches, no remote CSS
- Browser tests that check no remote requests or scripts run for 3D, email, EPUB and maps
- Attack samples (`attack-*.pptx/.docx/.xlsx`) rendered with no script execution

**Remaining risks**:

- Luckysheet and PPTXjs are large, lightly maintained libraries. They are contained by sandboxing and sanitizing, but upstream fixes are slow.
- pdf.js 3.x relies on the eval workaround rather than an upgrade.
- Conversion runs complex native programs on untrusted input. Isolation beyond the package (namespaces, containers) is the operator's job, through `command_prefix`.
- `stream.use_temporary_urls` trades per-request gate checks for offloading, by design.

**Operational recommendations**:

- Set `authorization.gate`.
- Set `security.allowed_disks`.
- Keep `url_expiry` short.
- Run conversion in a queue worker inside a locked-down container.
- Schedule `file-viewer:clear-cache`.
- Run `file-viewer:install` and `file-viewer:doctor` on every deploy.

## 5. Performance

Machine: Apple M2, PHP 8.4.1, Chromium headless. Method and full table: [PERFORMANCE.md](PERFORMANCE.md).

| Measure | Result |
|---|---|
| Shared shell on every page | ~130 KB CSS, ~12 KB JS |
| Heaviest pages | XLSX ~4.2 MB JS (Luckysheet), PDF ~1.4 MB JS (pdf.js); each loads only on its own page |
| Time to loaded | 33–382 ms for the samples measured; 5–7 MB text files under 100 ms after download |
| PHP memory, 200 MB local stream | ~16 MB above baseline |
| JSON tree, 50,000 items | 250,111 → 2,613 page elements on open (fixed on this branch) |

**Baseline comparison.** No 2.x measurements were taken before the rewrite. The 2.x bundle also shipped about 20 MB of unused vendored files, which are now removed. A 2.x versus 3.0 load-time comparison is not available.

**Limitations**:

- Luckysheet's size.
- No gzip on `php artisan serve` (a production web server should compress `public/vendor`).
- Search near the end of very large JSON arrays draws the rows before the match (~1.3 s for 50,000 items).

## 6. Testing

| Suite | Result |
|---|---|
| PHPUnit (local, PHP 8.4.1, Laravel 13.46) | **222 tests, 3,805 assertions, all passing** |
| PHPStan level 6 (Larastan) | No errors |
| Pint | Passing |
| TypeScript check | Passing |
| Playwright, Chromium + WebKit (local) | 70 passed |
| Playwright, iPhone 13 profile (local) | 34 passed, 1 skipped (desktop-only interaction) |
| Playwright, Firefox | Not run locally (browser fails to launch on this machine); runs in CI |
| Coverage | Not measured locally (no driver); CI `coverage` job uses PCOV; number pending the first run |

**Compatibility matrix**: CI runs PHP 8.2–8.5 × Laravel 11–13 (valid combinations only, plus prefer-lowest). Locally verified: PHP 8.4 + Laravel 13. CI results for the new jobs have not been seen yet (the GitHub CLI is not authenticated in this environment).

Details: [TESTING.md](TESTING.md).

## 7. Repository changes

Compared with `master`: 917 files changed (607 added, 285 deleted, 24 modified, 1 renamed); +65,236 / −271,658 lines. The deletions are mostly unused vendored bundles.

| Area | Main additions |
|---|---|
| `src/` | Registry, `PendingPreview`, `PreviewFile`, `ViewerOptions`, `Security/`, `Remote/`, `Conversion/`, `Thumbnails/`, `Events/`, controllers, 4 commands, contracts |
| `resources/` | Shared shell, rebuilt views, 10 language files, extra-viewer bundles, Boost guidelines |
| `build/` | TypeScript shell (Vite), extra viewers (esbuild), ODF bundle, Playwright tests, `perf.mjs` |
| `tests/` | 11 feature and 3 unit test classes, browser fixtures |
| Docs | README, CHANGELOG, UPGRADING, SECURITY, AGENTS, `docs/` (14 guides, architecture, dependencies, performance, testing, research, release draft, brand) |
| CI | Tests matrix, quality, frontend, browser and coverage jobs |

**Dependencies.**

- Added (vendored): three.js, postal-mime, msgreader, epub.js, Leaflet, togeojson, officeParser (ODF build), marked, DOMPurify, mtx-decompressor.
- Updated: jQuery 3.7.1.
- Removed: the officeToHtml bundle (SheetJS, Handsontable, jQuery UI), WebODF (AGPL-3.0), `loading.gif`.
- No new runtime PHP dependency.

Commits: 73 (33 feat, 18 fix, 14 docs, 3 chore, 2 build, 2 test, 1 perf).

## 8. Release readiness

**Blockers**: none known in the code. The release waits only on the checks and approvals below.

**Before tagging**:

1. CI green on every job of `develop/v3`.
2. Maintainer review and merge into `master`.

**Recommended manual checks**:

- Firefox (see CI).
- One real phone.
- One real `.msg` file.
- If you advertise conversion: one real LibreOffice, FFmpeg and ImageMagick run each.
- One real S3 bucket with and without `use_temporary_urls`.
- Native-speaker review of the translations.

**Maintainer approvals needed**: merge, tag `3.0.0`, GitHub release, Packagist. The draft is in [release/RELEASE_NOTES_3.0.0.md](release/RELEASE_NOTES_3.0.0.md).

**Recommendation**: tag `3.0.0` once CI is green. If the conversion programs can't be tested against real installs first, keep the README's "What has been tested" notes, which already say they use stand-ins.
