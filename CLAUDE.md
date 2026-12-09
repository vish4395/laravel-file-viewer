# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`vish4395/laravel-file-viewer` is a Laravel package (PHP ^8.2, Laravel 11/12/13) that renders an in-browser preview page for a file on a Laravel storage disk. It is a library, not an app: there is no host Laravel app in this repo. To try changes in a browser, require the package from a local host app (e.g. a Herd site) via a Composer `path` repository and publish the assets.

The planned v3 rewrite (renderer/plugin architecture, many new formats) is specified in [docs/planv3.md](docs/planv3.md). Read the relevant section before working on v3 tasks; the current code is still the v2 design described below.

## Commands

```bash
composer install
composer test                                   # vendor/bin/phpunit
vendor/bin/phpunit --filter SomeTest            # single test / method
composer test-coverage                          # HTML report in coverage/
```

There is currently no `tests/` directory and no `phpunit.xml`; the `Vish4395\LaravelFileViewer\Tests\` namespace is reserved in `autoload-dev` and Orchestra Testbench is the intended harness. CONTRIBUTING requires tests with every PR.

Code style is enforced by StyleCI with the `laravel` preset (`.styleci.yml`); Laravel Pint's default preset matches it if you want to format locally.

## Architecture

**Single entry point.** `LaravelFileViewer::show($fileName, $filePath, $fileUrl, $disk = null, $fileData = [])` (static, in `src/LaravelFileViewer.php`) does everything:
1. Checks the file exists on the disk (`config('laravel-file-viewer.default_disk')` if none given), 404s otherwise.
2. Resolves the MIME type via `Storage::mimeType()`, with an extension override in `resolveMimeType()` for ODF files (content sniffing reports them as `application/zip`).
3. Dispatches on main type / subtype (MIME parameters stripped) to one Blade view `laravel-file-viewer::previewFileX`. Unknown types go to `fallbackView()` → Google Docs viewer if `google_viewer_fallback` is on, else the Office Online viewer.

Adding or rerouting a format means touching the `switch` in `show()`, `getIconClass()` (Font Awesome class per MIME), and usually a new `resources/views/previewFile*.blade.php`. Only real ZIPs go to the archive viewer because it reads entries client-side with JSZip; RAR/TAR/GZIP go to the details-only view.

**Rendering is client-side.** PHP only picks a view and passes `$fileUrl`; every viewer view fetches the file from that URL in the browser and renders it with a bundled JS library (pdf.js, docx-preview, LuckyExcel/Luckysheet, officeParser (ODF), Prism + js-beautify, video.js, viewer.js). So `$fileUrl` must be reachable by the browser — the package never streams file bytes itself.

**Views.** All viewer views `@extends('laravel-file-viewer::layouts.blank_app_no_logo')` (loads Tailwind + Font Awesome, exposes `styles`/`scripts` stacks) and `@include('laravel-file-viewer::previewFileDetails')` for the shared details/metadata panel and toolbar. View data: `fileName, fileUrl, type, fileData, metadata['size'], iconClass, filesizebyteformat`. Toolbar buttons, CSV row limit, PPTX scale and Prism theme come from `config/config.php` (published as `config/laravel-file-viewer.php`).

**Iframe frame routes.** DOCX and ODF are rendered inside an iframe served by the package's own routes in `routes/web.php` (`laravel-file-viewer.docx-frame`, `laravel-file-viewer.odf-frame`). The parent views link to them with `URL::temporarySignedRoute(..., now()->addHour(), ['url' => $fileUrl])`, and the routes use the `signed` middleware so the `?url=` parameter can't be tampered with. Keep any new frame route signed.

**Assets.** `resources/assets/` contains vendored, minified third-party libraries. Host apps publish them to `public/vendor/laravel-file-viewer` (`--tag=assets`), and views reference them via `asset('vendor/laravel-file-viewer/...')`. Don't hand-edit these files; replace them with an upstream release. A path you add under `resources/assets/` must match the `asset()` path in the view. The ODF bundle `resources/assets/odf-viewer/odf-viewer.min.js` is generated from `build/odf-viewer/` (`npm ci && npm run build` there) — rebuild it rather than editing it.

**Service provider** (`LaravelFileViewerServiceProvider`): loads views (namespace `laravel-file-viewer`) and routes, merges config, binds the `laravel-file-viewer` singleton behind the `LaravelFileViewer` facade, and registers publish tags `config`, `views`, `assets`. Auto-discovered via `composer.json` `extra.laravel`.

## Conventions

- Follow SemVer; don't break the public `show()` signature or published view/asset paths outside a major release.
- Document behaviour changes in `README.md` (parameters, config, env vars tables) and `CHANGELOG.md`.
- Commit messages use Conventional Commits with a scope, e.g. `fix(archive): ...`, `feat(text): ...`.
