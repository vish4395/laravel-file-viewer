# Implementation Status

Last updated: 2026-12-12 · Branch: `develop/v3` · Target: v3.0.0 (not tagged; release needs maintainer approval)

The brief is [`docs/planv3.md`](planv3.md). Read its section 0 first: it covers the current state, the decisions already made and the release tiers.

## Phase status

| Phase (planv3 §41) | Status | Notes |
|---|---|---|
| 0 Baseline and research | Verified | Audit findings fixed; see CHANGELOG 3.0.0 |
| 1 Secure foundation | Verified | Including the disk allowlist |
| 2 Modern frontend | Verified | Shell, themes, modal and in-page JS API, TypeScript + Vite build |
| 3 Core renderers | Verified | All Tier A renderers plus Tier B polish |
| 4 Extended features | Verified | Gallery, thumbnails, conversion, remote URLs, 3D, email, EPUB, maps (Tiers B–D as scoped) |
| 5 Documentation | Verified | README, `docs/guide/` (14 guides), ARCHITECTURE, DEPENDENCIES, PERFORMANCE, TESTING |
| 6 Quality | Implemented | PHPUnit, PHPStan, Pint, TS check, Playwright and coverage in CI; waiting for the first green CI run and coverage number |
| 7 Release | Pending | Maintainer actions: merge, tag `3.0.0`, GitHub release |

## Task tracker

| ID | Module | Task | Status | Verified by |
|---|---|---|---|---|
| F-01 | Streaming | Signed, expiring file route; range/ETag on local disks; temporary-URL redirect; `nosniff`; `sandbox` CSP except passive types | Verified | `StreamAndSecurityTest`; MP4 seek in a browser |
| F-02 | Authorization | Gate on render and on every file/preview request | Verified | `test_gate_is_checked_on_show_and_on_every_stream_request` |
| F-03 | Path safety | `PathGuard`: `..`, null bytes, hidden segments, denied extensions | Verified | `test_unsafe_paths_are_refused` (9 cases) |
| F-04 | Registry | Renderer contract, registry, config register/disable | Verified | `ApiTest` |
| F-05 | API | `show()` (v2), fluent builder, Blade component, commands | Verified | `ApiTest` |
| F-06 | Path safety | Disk allowlist `security.allowed_disks`; unknown disks 404 | Verified | 3 tests in `StreamAndSecurityTest` |
| U-01 | Shell | `file-viewer/viewer.css` + `viewer.js`: tokens, header, toolbar, tooltips, toast, states, keyboard helper | Verified | `ViewerUiTest`; browser sweep of 31 files |
| U-02 | Themes | Light/dark/system, remembered switcher, accent colour, frames follow parent | Verified | `ViewerUiTest` (incl. invalid values); browser |
| U-03 | Image | Zoom, 1:1, fit (clear of toolbar), rotate, flip, reset, dimensions, alpha checkerboard, keys | Verified | Browser (JPG 3840×2560, transparent PNG, SVG) |
| U-04 | PDF | Thumbnails, page input, zoom presets, Ctrl+wheel, rotate, search + highlight, text layer, HiDPI, lazy render, progress, password prompt, `isEvalSupported: false` | Verified | `AssetsTest::test_pdf_views_disable_eval_in_pdfjs`; browser (14- and 23-page PDFs, search "trace tree" → 39 matches) |
| U-05 | PPTX | Presenter (fit scaling, thumbnails, zoom, keys, swipe, slideshow), PPTXjs patches 1–3 | Verified | `AssetsTest::test_pptxjs_carries_the_documented_local_patches`; browser (5 Apache POI decks, generated 8-slide deck with chart, table, images) |
| U-12 | PPTX extras | Presentation order (patch 7), shape ids (patch 8), notes panel, grid overview, hidden slides, slideshow transitions and builds, auto-advance, opt-in Google Fonts | Verified | `ViewerUiTest`; browser: generated animated deck (builds step-by-step, hidden slide skipped, push/wipe/zoom transitions) and 7 real decks in the slideshow without errors |
| U-06 | CSV | Delimiter detection, BOM, sort, filter, row numbers, sticky header | Verified | Browser |
| U-07 | Code | Line numbers, wrap, copy, auto theme, 1 MB highlight limit | Verified | `RendererResolutionTest`; browser |
| U-11 | Markdown | Code/Split/Preview, synced scroll, marked + DOMPurify, remote images on consent, heading anchors | Verified | `ViewerUiTest` (2 tests), `HelpersTest`; browser XSS fixture (script, onerror, javascript:, iframe, style, form, svg onload all neutralised) |
| U-08 | Archive | Collapsible tree, type icons, folder count from tree | Verified | Browser (nested.zip) |
| U-09 | DOCX/ODF/Office/Google | Shell, states, theme-aware frames, Office font fallbacks | Verified | Browser (calibre demo.docx, POI sample.docx, ODT/ODS/ODP) |
| U-10 | Demo | Product-style home page, host-app embed page | Verified | Browser screenshots at 1440×900 |
| U-13 | JSON | Tree/Code modes, lazy nodes, expand/collapse all, search, invalid-JSON message | Verified | `ViewerUiTest`; browser (nested API sample, HTML-looking values stay text, broken.json) |
| U-16 | XLSX find | Search all sheets via the sandbox, jump to sheet and cell | Verified | `ViewerUiTest`; browser (POI workbook, 3 matches across 2 sheets) |
| F-08 | XLSX isolation | Luckysheet in an opaque-origin sandbox (srcdoc, allow-scripts only), data via postMessage, memory storage shim, icon fonts as data: URLs | Verified | `ViewerUiTest`; browser (POI workbook renders; attack workbook payloads inert, cannot reach the page) |
| U-15 | DOCX | Zoom, find with highlights, sanitized rendering (altChunk off, DOMPurify) | Verified | `ApiTest`; browser (calibre demo, attack DOCX with javascript: link and HTML altChunk neutralised) |
| U-14 | Video/audio | Speed, picture-in-picture, unsupported-codec page | Verified | Browser (MP4, WAV, AVI) |
| F-07 | Archive limits | `archive.max_size`, `archive.max_entries` | Verified | `ViewerUiTest`; browser |
| B-01 | PDF | Outline panel (nested, named and XYZ destinations, safe external links) and full-document print at 150 dpi (`Ctrl`+`P`) | Verified | `ViewerUiTest::test_pdf_viewer_has_outline_and_print`; browser (generated outline PDF with script-title and javascript: entry; print of 1-, 14- and 23-page PDFs) |
| B-02 | Commands | `file-viewer:doctor`: platform, extensions, APP_KEY, stale/missing assets, routes, disks and allowlist, gate defined, renderers, privacy options; non-zero exit on problems; no credentials | Verified | `ApiTest` (2 doctor tests incl. secret values not printed); run against the workbench |
| B-03 | Events | Server events: requested, authorized, denied (reason), renderer resolved/failed, opened, streamed (once per view), downloaded; no signed URLs in payloads; shared `LaravelFileViewer::guard()` for preview and stream checks | Verified | `EventsTest` (6 tests) |
| B-04 | Options and watermark | `ViewerOptions`: theme, downloadable, printable, fullscreen, watermark with user/date placeholders; fluent API, component, signed `opts` in preview URL; watermark follows fullscreen and prints | Verified | `ViewerOptionsTest` (10 tests incl. escaping and signature tamper); browser (PDF, PPTX, fullscreen move) |
| B-05 | JS API and modal | `embed.js` (`FileViewer.create/open`, `data-file-viewer` links, gallery, `<dialog>` modal with focus return, `setTheme`, `close`, `destroy`), `@fileViewerScripts`; frontend events from viewer pages (same-origin postMessage) | Verified | `ViewerUiTest` (2 tests); browser `/js-api` demo (events, theme command, gallery 1/5→2/5, Esc closes and restores focus, destroy removes iframe) |
| B-06 | Gallery | `->gallery()` page (`previewGallery` view): list, prev/next, keys incl. from inside the file, per-file guard, 404 when empty, no double watermark | Verified | `ViewerOptionsTest` (2 tests); browser `/gallery` (unsafe and missing entries dropped, 4 files navigated) |
| B-07 | i18n | All `__()` strings + viewer.js strings via `window.FileViewerI18n`; `en.json`, full `hi.json`; `->locale()` and component `locale`, applied before formatting and passed to DOCX/ODF frames; video.js labels; RTL `dir` with bidi isolation; publishable `lang` tag | Verified | `TranslationsTest` (every key translated, placeholders match); browser Hindi sweep of 14 viewers, RTL check |
| B-08 | Log viewer | Entry parsing (Laravel/Monolog, ISO, syslog, plain lines), level chips, search, order, stack traces, raw mode, 8 MB tail; `.log`/`.txt` forced to text/plain | Verified | `ViewerUiTest`, `RendererResolutionTest`; browser (240-entry log with `<script>` in messages) |
| B-09 | XML viewer | XML → tree (attributes, text, CDATA, repeated tags), shared JSON tree UI, clean parser errors, extra XML extensions routed | Verified | `ViewerUiTest`, `RendererResolutionTest`; browser (catalog.xml, broken.xml) |
| B-10 | Spreadsheet sort/filter | Table view from parsed workbook: sheet select, header toggle, numeric/locale sort, filter + highlight, sticky header, 1,000-row pages | Verified | `ViewerUiTest`; browser (1,500-row generated workbook: sort asc/desc, filter 257 rows, HTML-looking cell stays text, show more → 1,500) |
| B-11 | TypeScript build | `build/file-viewer`: TS sources (viewer, embed, viewer-api, protocol), Vite IIFE build (ES2017, unminified, banner kept, no extra globals), `.d.ts` typings, `npm run check` + CI `frontend` job | Verified | `npm run check`; PHPUnit; browser sweep 58 samples (3 expected error pages) + `/js-api` |
| B-12 | Framework examples | `docs/integrations.md`: Blade (verified), Livewire, Inertia Vue/React, Filament, Nova (docs-checked, not run in a licensed Nova app); full page, embed, modal, private files, file manager, toolbar options, authorization. Nova example corrected against the official Nova 4/5 docs: `ActionResponse::openInNewTab()` returned from `handle()` (not the `Action::openInNewTab($name, $url)` registration factory), missing `LaravelFileViewer` import added, fluent registration (`showInline()`/`withoutConfirmation()`/`sole()`) instead of property declarations, single-model guard | Implemented | Review; Blade examples match the workbench demo; Nova example docs-checked against the official Nova 4/5 docs (not run in a licensed Nova app) |
| B-12a | Filament plugin | Separate package `vish4395/laravel-file-viewer-filament` (sibling repo): `PreviewFileAction`, `FilePreviewEntry`, `FileThumbnailColumn`, `FileViewerPlugin`. Core adds `LaravelFileViewer::allows()` (bool access check, no events). 10 plugin tests on Filament 5.12 and 4.15–4.17 (4.0–4.14 fail inside Livewire's test renderer, so the minimum is 4.15) | Implemented | Release core 3.1 first, then drop the CI core checkout and tag plugin 1.0.0 |
| F-09 | Storage streaming | Non-local disks: chunked stream, ETag/Last-Modified/304, ranges when seekable, 416; local 304; temporary-URL redirect tested | Verified | `StorageSourcesTest` (7, in-memory Flysystem adapter) |
| F-10 | File sources | `fromFile()` (UploadedFile/SplFileInfo → temporary disk), `find()` + `FileResolver`, `file-viewer:clear-cache`, doctor checks | Verified | `FileSourcesTest` (8) |
| F-11 | Remote URLs | Off by default; `RemoteUrlGuard` (schemes, credentials, ports, allowlist, public IPs incl. IPv6/mapped/NAT64), redirect re-checks, IP pinning (cURL transport), chunked relay, size cap, extension-derived type, gate `@remote`, signed `laravel-file-viewer.remote` route | Verified | `RemoteSourceTest` (32); real fetch of the pdf.js TraceMonkey PDF (HEAD, range 206, browser preview 14 pages) |
| Q-01 | Static analysis | PHPStan level 6 + Larastan on `src/`, `routes/`; CI step; fixed private `static::` calls, dead code, types | Verified | `composer analyse` (no errors) |
| F-12 | Remote hardening | Gate on every redirect target, capped metadata/redirect reads + HEAD timeout, canonical URL rebuilt from strict host rules, connected-IP check | Verified | `RemoteSourceTest` (38); real fetch re-check |
| C-01 | Conversion engine | `Contracts\Converter`, `ConversionManager`, LibreOffice/FFmpeg/ImageMagick converters, `ProcessRunner` (no shell, minimal env, timeout, prefix), cache keyed on version, `variant=converted` behind original's gate, queue job + preparing page, events, doctor, clear-cache; FFmpeg forced demuxer, LibreOffice hardened profile | Verified (stand-in programs) | `ConversionTest` (10); real LibreOffice/FFmpeg/ImageMagick not run |
| C-02 | Thumbnails | `ThumbnailManager` (GD + pixel limit; pdftoppm / FFmpeg / LibreOffice when conversion is on), signed route behind the gate, private caching, ETag, gallery thumbnails | Verified | `ThumbnailTest` (7, real GD and pdftoppm) |
| Q-02 | Browser tests in CI | `build/browser-tests` (Playwright 1.64): 12 fixtures (committed, generated), viewer smoke tests + PDF outline/find, table view, log filter, Markdown sanitizing, options/Hindi, upload, remote refusal; Chromium, Firefox, WebKit, iPhone profile; CI `browser` job | Verified | 56 passed locally (Chromium, WebKit, mobile); Firefox runs in CI only |
| D-03 | 3D viewer | three.js bundle; GLB/GLTF/OBJ/STL; orbit/zoom/pan, reset, auto-rotate, wireframe, lighting, background, animations, stats, progress; external refs blocked; size/vertex limits | Verified | `RendererResolutionTest`; browser Chromium + WebKit (generated models, blocked texture counted) |
| D-08 | 3D Draco | Draco decoder vendored from three.js 0.181.2 (gltf variant, `extra-viewers/draco/`, Apache-2.0); `DRACOLoader` wired into `previewFile3d` with the decoder path allowlisted in the URL modifier; `model.draco` toggle (default on); decoder loads only for `KHR_draco_mesh_compression` models | Verified | `AssetsTest` (decoder vendored, fixture is Draco-compressed), `ViewerUiTest::test_3d_viewer_wires_the_vendored_draco_decoder`; browser `cube-draco.glb` test (Chromium locally; Firefox/WebKit in CI) |
| D-04 | Email viewer | EML (postal-mime) and MSG (msgreader); sanitized HTML in sandboxed frame + CSP; remote images on request; cid images; attachments | Verified (EML) | Browser: EML with pixel, script, form, js link, inline image, attachment. MSG not tested with a real file |
| D-05 | EPUB reader | epub.js bundle; TOC, search, themes, font size, progress; chapter sanitizing + CSP via content hook | Verified | Browser: 3-chapter EPUB with script and remote image (no request, no dialog) |
| D-06 | Map viewer | Leaflet + togeojson; GeoJSON/GPX/KML; no tiles by default (`maps.tiles` opt-in); feature list; text popups | Verified | Browser: GeoJSON with HTML property, GPX track, KML with script description |
| D-07 | Research | `docs/research/tier-d.md`: specialized formats, AI extension, docs site | Done | Review |
| D-02 | Docs | `AGENTS.md` | Implemented | Review |
| D-01 | Docs | README, CHANGELOG, UPGRADING, CLAUDE.md, planv3 §0 | Implemented | Review |

## Verification log (2026-12-10)

- PHPUnit: 129 tests, 666 assertions passing (Laravel 13 / PHP 8.4). `composer lint` passes. `npm run check` in `build/file-viewer` passes.
- Browser sweep of all 58 workbench samples: **Chromium** and **WebKit** (Playwright 1.64, the engine behind Safari) give identical results, 55 clean and 3 expected error pages (the AVI "cannot play" page, the truncated deck's error screen, and the blocked script inside the attack workbook). WebKit interactions also pass: PDF search (39 matches) and End key, slide navigation, image zoom, the JS API modal gallery with Esc, and spreadsheet table sorting.
- **Firefox could not be tested locally**: the installed Playwright Firefox build exits with "Could not find profile folder" on this macOS version, inside and outside the sandbox. Test it in CI or by hand.
- Hindi interface sweep of 14 viewers; RTL layout checked with `locale=ar`.

## Verification log (2026-12-09)

- PHPUnit: 86 tests, 248 assertions passing on Laravel 13 / PHP 8.4, Laravel 12 / PHP 8.4, and Laravel 11.0.3 (lowest) / PHP 8.4. Deprecation notices come only from vendor packages.
- Earlier in the session the full matrix also passed (Laravel 13 on PHP 8.5; lowest 12.0.1 and 13.0.0). PHP 8.2 and 8.3 were not run locally; CI covers them.
- Browser (Chromium via Playwright, workbench demo): 31 sample files opened with no console errors and no failed requests. Samples include real-world files: the pdf.js TraceMonkey paper (14 pages), TAMReview.pdf, the calibre DOCX demo, Apache POI test decks, documents and spreadsheets, Unsplash photos and Wikimedia SVG/PNG. Light and dark mode both checked.
- Not browser-tested: Firefox and Safari; real touch devices (swipe and pinch were coded but only tested with mouse and keyboard); S3 temporary-URL redirect.

## Known limitations

- PDF search highlights the whole text run that contains the match, not just the matched characters.
- PPTX rendering fidelity is limited by PPTXjs: chart colours use nvd3 defaults, and speaker notes, animations and SmartArt are not shown.
- PPTX fonts: embedded fonts are decoded (MicroType Express → TrueType) and used; fonts that are neither embedded nor installed use a same-kind fallback, and overflowing text is shrunk to fit.
- Tested with 5 SlidesCarnival (Canva) templates (1.5–24 MB, 19–25 slides each): all render in 0.6–2 s; 28 embedded fonts across 4 decks decode and load. One downloaded template was truncated at the source and correctly shows the error screen. Re-evaluate the engine before 4.0 (planv3 §17 note).
- The spreadsheet viewer (Luckysheet) keeps its own light UI in dark mode.
- ODF previews keep content, not layout.
- Non-local disks stream through PHP without range support unless `stream.use_temporary_urls` is enabled.
- A signed URL is valid for anyone holding it until it expires, unless a gate is configured.

## Release checklist (maintainer)

1. Review and merge `develop/v3` (via PR) into `master`. CI must be green on all matrix jobs.
2. Set the release date on `## [3.0.0]` in `CHANGELOG.md`.
3. Tag `3.0.0` (existing tags use no `v` prefix) and publish the GitHub release; Packagist picks the tag up.
4. Smoke-test in a fresh app: `composer require vish4395/laravel-file-viewer:^3.0 && php artisan file-viewer:install`, then preview a PDF from a private disk.
5. Take README screenshots from the workbench demo (`composer serve`).

## Next

Done after the 3.0 review: gallery swipe and plural forms. Future and kept-out items are recorded in `docs/research/tier-d.md` and planv3 §34.

All tiers (as scoped in planv3) are implemented. The final report is [FINAL_REPORT.md](FINAL_REPORT.md) and the release draft is [release/RELEASE_NOTES_3.0.0.md](release/RELEASE_NOTES_3.0.0.md). Remaining:

1. CI green on every job (tests matrix, quality, frontend, browser incl. Firefox, coverage); record the coverage number and set a threshold.
2. Manual checks: a real phone, a real `.msg`, real LibreOffice/FFmpeg/ImageMagick, a real S3 bucket, native-speaker review of the translations, a licensed Nova app for the Nova example (docs-checked only so far).
3. Maintainer: merge `develop/v3` → `master`, date the changelog, tag `3.0.0`, publish the release.
