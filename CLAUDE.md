# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`vish4395/laravel-file-viewer` is a Laravel package (PHP ^8.2, Laravel 11/12/13; Laravel 13 needs PHP 8.3+) that renders a browser preview page for a file on a Laravel storage disk. It is a library: the repo contains no app of its own, only a Testbench workbench demo.

Ongoing 3.x work follows [docs/planv3.md](docs/planv3.md) (the full 3.x brief; read section 0 first for current state, locked decisions and release tiers). Progress is tracked in [docs/IMPLEMENTATION_STATUS.md](docs/IMPLEMENTATION_STATUS.md).

## Commands

```bash
composer test                                   # PHPUnit (Testbench)
vendor/bin/phpunit --filter test_fluent_api     # single test (or a class name)
composer lint                                   # Pint check; `composer format` fixes
composer analyse                                # PHPStan level 6 (Larastan) on src/ and routes/
(cd build/browser-tests && npm ci && npx playwright test)  # browser tests; copy tests/Browser/fixtures into workbench/samples first
composer serve                                  # workbench demo at http://127.0.0.1:8000, lists files in workbench/samples (git-ignored)
```

Compatibility: CI runs PHP 8.2–8.5 × Laravel 11–13 plus prefer-lowest jobs (`.github/workflows/tests.yml`). To test locally against another Laravel version, `composer require orchestra/testbench:^9.0 --dev -W` (^9 = L11, ^10 = L12, ^11 = L13) in a copy of the repo.

`composer serve` writes `APP_URL` into the Testbench skeleton's `.env`; tests pin the root URL in `tests/TestCase.php` so they don't depend on it.

## Architecture

**Request flow.** `LaravelFileViewer` (static methods, also behind the `LaravelFileViewer` facade):
1. `makeFile()` normalizes the path with `Security\PathGuard` (refuses `..`, null bytes, hidden segments, `security.denied_extensions`), runs the optional gate (`authorization.gate`, called as `($user, $disk, $path)`), checks existence, and builds a `PreviewFile` DTO. `PreviewFile::resolveMimeType()` replaces generic sniffed types (`application/zip`, `text/plain`, ...) with the extension's type for DOCX/XLSX/PPTX/ODF/CSV/JSON/SVG.
2. When the caller passes no `fileUrl`, `url` and `downloadUrl` are signed, expiring URLs to the `laravel-file-viewer.file` route (`Http\Controllers\FileController`). It re-runs PathGuard and the gate on every request and serves local disks with `BinaryFileResponse` (Range/ETag). Other disks use `Storage::response()`, or redirect to `temporaryUrl()` if `stream.use_temporary_urls` is set.
3. `render()` asks `Renderers\RendererRegistry` (singleton) for the highest-priority renderer whose `supports()` matches. No match → `previewFileOffice` (download page) or `previewFileGoogle` if `google_viewer_fallback`.

Entry points: `show()` (v2-compatible signature, `fileUrl` optional), the fluent `PendingPreview` (`disk()/file()`, Responsable), and the `<x-laravel-file-viewer::viewer>` component (`View\Components\Viewer`), which iframes the signed `laravel-file-viewer.preview` route.

**Renderers.** Built-ins are `ViewRenderer` instances defined in `RendererRegistry::defaults()` (name, view, MIME patterns, extensions, priority). Extension matches count as much as MIME matches, so priority decides conflicts: office/ODF 90, pdf/csv 80, archive 70, media 60, text 50. To add a format, add a `ViewRenderer` there plus a `resources/views/previewFile*.blade.php` view; a test row in `RendererResolutionTest::files()`; and a README row.

**Views and client-side rendering.** PHP never parses documents: every viewer view fetches `$fileUrl` in the browser and renders it with a vendored library. Views extend `layouts.blank_app_no_logo` (Tailwind + Font Awesome, `styles`/`scripts` stacks) and include `previewFileDetails` (header + toolbar). View data: `file, fileName, fileUrl, downloadUrl, type, extension, fileData, metadata['size'], iconClass, filesizebyteformat`. Use `$extension`, not the URL, for type decisions, because stream URLs have no extension. DOCX and ODF render inside iframes served by `FrameController` (signed `docx-frame`/`odf-frame` routes; the `url` must be http(s) or a same-origin path).

**Routes.** `routes/web.php`: all routes are in one group with `routes.prefix` and the `routes.middleware` group (`web` by default), with `signed` always appended. Route names are public API: don't rename them.

**Shared shell.** Every view extends `layouts.blank_app_no_logo`, which loads first-party `resources/assets/file-viewer/viewer.css` (design tokens as CSS variables, `[data-fv-theme]` light/dark/system, `.fv-*` components) and `viewer.js` (`window.FileViewerUI`: `state()`, `meta()`, `toast()`, `keys()`, `emit()`, `t()`, theme and fullscreen). `viewer.js`, `embed.js` (host-page `window.FileViewer`) and `types/*.d.ts` are **built** from TypeScript in `build/file-viewer/src` (`npm ci && npm run build` there; CI runs `npm run check`): never edit the built files. `viewer.css` is plain CSS. New viewers use `fv-app` > header > `fv-main` > `fv-stage`, show loading/error with `FileViewerUI.state()`, and hide controls with the `hidden` attribute until ready. Frames (`docxFrame`, `odfFrame`) include `partials.frame-theme` to follow the parent's theme.

**Assets.** `resources/assets/` holds vendored third-party builds (plus first-party `file-viewer/`), published to `public/vendor/laravel-file-viewer` by `php artisan file-viewer:install`. Don't hand-edit them; replace with an upstream release in its original folder layout (relative `url()`s in CSS depend on it). `tests/Unit/AssetsTest.php` fails if a view references a missing asset or vendored CSS points to a missing or remote file. PPTXjs carries documented local patches (`officetohtml/PPTXjs/PATCHES.md`, enforced by `AssetsTest`); re-apply them when upgrading it. pdf.js `getDocument()` calls must pass `isEvalSupported: false` (CVE-2024-4367, also enforced by a test). The ODF bundle `odf-viewer/odf-viewer.min.js` is generated from `build/odf-viewer/` (`npm ci && npm run build` there).

## Conventions

- SemVer: within 3.x, don't break `show()`, the fluent API, config keys, route names, view names or asset paths.
- Behaviour changes go in `README.md`, `CHANGELOG.md` (newest first) and, if users must act, `UPGRADING.md`.
- Pint excludes `resources/` (Blade files end in `.php`; don't run Pint on them).
- Commit messages use Conventional Commits with a scope, e.g. `fix(archive): ...`, `feat(text): ...`.
