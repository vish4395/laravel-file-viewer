# Implementation Status

Last updated: 2026-12-09 · Branch: `develop/v3` · Target: v3.0.0 (not tagged; release needs maintainer approval)

## v3.0.0 scope: done

| Area | What | Verified by |
|---|---|---|
| Private file streaming | Signed, expiring `laravel-file-viewer.file` route; range/ETag on local disks; optional temporary-URL redirect for S3-like disks; `nosniff` and a `sandbox` CSP for active types | `tests/Feature/StreamAndSecurityTest.php`; MP4 seek in a browser (range requests) |
| Authorization | `authorization.gate`, checked on render and on every file/preview request | `test_gate_is_checked_on_show_and_on_every_stream_request` |
| Path safety | `Security\PathGuard`: `..`, null bytes, hidden segments, denied extensions | `test_unsafe_paths_are_refused` (9 cases), `HelpersTest` |
| Renderer registry | `Contracts\Renderer`, `ViewRenderer`, `RendererRegistry`, config `renderers.register/disable`, `registerRenderer()` | `ApiTest` (custom, replace, disable, invalid class) |
| Format routing | MIME + extension detection; legacy Office and unsupported image types → download page | `RendererResolutionTest` (25 file types, each view rendered) |
| Fluent API | `disk()->file()->name()->url()->metadata()->expiresIn()->render()/previewUrl()/streamUrl()`; Responsable | `ApiTest` |
| Blade component | `<x-laravel-file-viewer::viewer>`; signed `preview` route; iframe isolation | `ApiTest`; browser: host page CSS unaffected |
| Commands | `file-viewer:install`, `file-viewer:formats` | `ApiTest` |
| Fixes from the `review-fixes` review | Prism languages, archive search, ZIP detection, Luckysheet assets and CDN font, audio CORS/loop, video type, localStorage, theme validation, `formatBytes` | Tests + browser |
| Asset hygiene | ~20 MB of unused vendored files removed; asset-integrity tests | `tests/Unit/AssetsTest.php` |
| Packaging | `.gitattributes` export-ignore, Pint config, CI workflow, workbench demo | `composer validate --strict`, `pint --test`, `composer audit` |
| Docs | README, CHANGELOG (history corrected), UPGRADING, SECURITY, CONTRIBUTING, CLAUDE.md, this file, `docs/planv3.md` | Review |

## Verification log (2026-12-09)

- PHPUnit: 77 tests passing on Laravel 13.46 / PHP 8.4, Laravel 13.46 / PHP 8.5, Laravel 12.76 / PHP 8.4, Laravel 11.57 / PHP 8.4, and lowest versions Laravel 11.0.3, 12.0.1 and 13.0.0. No deprecations from package code.
- Not run locally: PHP 8.2 and 8.3 (not installed). The CI matrix covers them.
- Browser (Chromium via Playwright, workbench demo) passed with no console errors and no external requests: PDF, DOCX, XLSX, PPTX, ODT, ODS, ODP, CSV, ZIP (nested search), JSON, PHP, Markdown and TXT highlighting, JPG, PNG, SVG, WAV, MP4 (seek), RAR → download page, embedded component.
- Not browser-tested: Firefox and Safari; mobile viewports; S3 temporary-URL redirect (unit-level only, no S3 bucket available).

## Known limitations (documented in the README)

- ODF previews keep content, not layout.
- Non-local disks stream through PHP without range support unless `stream.use_temporary_urls` is enabled.
- PPTXjs (needs jQuery) and Luckysheet appear inactive upstream (unverified): candidates for replacement in 3.x.
- A signed URL is valid for anyone holding it until it expires, unless a gate is configured.

## Release checklist (maintainer)

1. Review and merge `develop/v3` (via PR) into `master`. CI must be green on all matrix jobs.
2. Set the release date on `## [3.0.0]` in `CHANGELOG.md`.
3. Tag `3.0.0` (existing tags use no `v` prefix) and publish the GitHub release; Packagist picks the tag up.
4. Smoke-test in a fresh app: `composer require vish4395/laravel-file-viewer:^3.0 && php artisan file-viewer:install`, then preview a PDF from a private disk.

## Next

See `docs/planv3.md`, section 4 (M1: viewer UX hardening).
