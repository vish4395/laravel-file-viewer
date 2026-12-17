# Plan: `vish4395/laravel-file-viewer-filament` (Filament 4 and 5 plugin)

## Context
`docs/integrations.md` has an untested Filament 3 snippet (a table action with an iframe in a modal). Users want a supported, tested way to preview files in Filament panels. It ships as a **separate Composer package**, so core keeps no Filament dependency. It adds no security of its own: it only creates signed `previewUrl()` links, and core's `PreviewController`/`FileController` re-run PathGuard and the gate on every request.

**Status (2026-12-15):** implemented. Core `allows()` is on branch `feat/filament-support`; the plugin is in the sibling folder `laravel-file-viewer-filament`. Filament 4 minimum raised to 4.15 (older 4.x fails in tests). Not done yet: Playwright browser test, translations beyond English.

## Package shape (new repo `laravel-file-viewer-filament`)
- `composer.json`: `php ^8.2`, `filament/filament ^4.15|^5.0`, `vish4395/laravel-file-viewer ^3.1` (the version that adds `allows()`, below). Dev: Testbench, Pest/PHPUnit, Livewire testing, Larastan, Pint.
- Namespace `Vish4395\LaravelFileViewerFilament\`.
- `FileViewerServiceProvider` loads the views (namespace `laravel-file-viewer-filament`) and translations.
- Optional `FileViewerPlugin` (`implements Filament\Contracts\Plugin`) for panel-wide defaults: disk, theme, modal width, height. Each component setting overrides it.

## Components
1. **`Actions\PreviewFileAction`** (`Filament\Actions\Action`). Filament 4 merged table, page and record actions, so one class covers all of them.
   - `PreviewFileAction::make()->disk('s3')->path(fn ($record) => $record->file_path)->fileName(fn ($record) => $record->original_name)`
   - Also: `->theme()`, `->downloadable()`, `->printable()`, `->watermark()` (closures allowed, e.g. `fn () => auth()->user()->email`), `->locale()`, `->expiresIn()`, `->height()`, `->openInNewTab()` (a link to `previewUrl()` instead of the modal).
   - Modal: `slideOver()`/`modalWidth` (`7xl` by default), no submit button, Close label. Its content is the view `filament.preview-frame`, an `<iframe>` like the one in the Viewer component (`allow="fullscreen"`, title set). The URL is built only when the modal opens, so table rows don't sign URLs they never use.
   - Hidden when the file can't be previewed: empty path, or `LaravelFileViewer::allows()` is false. Filament's own `->authorize()`/policies still apply on top.
2. **`Infolists\FilePreviewEntry`** (extends `Filament\Infolists\Components\Entry`). The state is the path, and it uses the same fluent options. It renders the iframe inline (`->height('600px')`), or, with `->asLink()`/`->asModal()`, a button that opens the action above.
3. *(Optional, same release)* a `Tables\Columns\FileThumbnailColumn` that uses core's `thumbnailUrl()`, available when thumbnails are enabled.

All three share one `Concerns\ConfiguresPreview` trait. It turns the options into `LaravelFileViewer::disk($d)->file($p)->name(..)->theme(..)...->previewUrl()` through the fluent `PendingPreview` (`src/PendingPreview.php`). No URL is built by hand. Options go through `ViewerOptions::normalize()` via core.

## Core change needed (this repo, 3.x minor, non-breaking)
`LaravelFileViewer::authorize()` (`src/LaravelFileViewer.php:486`) calls `abort(403)`, so it can't decide whether to show an action. Add:
- `LaravelFileViewer::allows(string $disk, string $path): bool`. It runs `PathGuard` + the gate without aborting and without dispatching `PreviewDenied`, and is used for visibility only.
- A README/CHANGELOG entry, and a unit test next to the existing gate tests.

Without it the plugin would have to copy the gate logic and could drift from core, so it is worth the small addition.

## Version compatibility
- Filament 4 and 5 share the actions/schemas API (5 mainly moves to Livewire 4). Code against the shared surface. Check each `Filament\...` class used against both before coding, and put any difference behind a small version check.
- CI matrix: PHP 8.2–8.5 × Laravel 11–13 × Filament 4/5, with impossible combinations excluded (check Filament 5's PHP/Laravel minimums), plus prefer-lowest.

## Tests
- Livewire tests on a Testbench panel with a fake resource: the action is visible/hidden by gate, its modal contains an iframe whose `src` is a valid signed `laravel-file-viewer.preview` URL, and the options appear in `opts`. The infolist entry renders an iframe or a link.
- Security: a tampered or expired URL gets 403 from the core route; a path with `..` hides the action.
- A browser test (Playwright, reusing core's fixtures): the modal opens and the PDF renders inside it.

## Docs
- The new repo's README covers install, panel plugin registration, action/entry/column examples, and gate plus temporary-URL notes (copy core's trade-off wording).
- In this repo, `docs/integrations.md` replaces the Filament 3 section with a pointer to the plugin and keeps a short manual example for Filament 3. Add a README "Integrations" link and update `docs/IMPLEMENTATION_STATUS.md` (B-12 follow-up).

## Release order
1. Core `3.x` minor with `allows()`.
2. Plugin `1.0.0` (tags with no `v`, as in core).
3. Submit it to the Filament plugins directory.

## Verification (when implemented)
- Core: `composer test`, `composer analyse`, `composer lint`.
- Plugin: `composer test` across the matrix, a Playwright run, and a manual check in a Testbench Filament panel with local and S3 (MinIO) disks, the gate both on and off, and light and dark panel themes.
