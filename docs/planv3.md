# Laravel File Viewer 3.x: Instructions for Coding Agents

This file is the brief for a coding agent continuing work on the 3.x line of `vish4395/laravel-file-viewer`. It replaces the original v3 "complete modernization" prompt, whose problems are listed in the last section.

Read `CLAUDE.md` first (commands and architecture), then `docs/IMPLEMENTATION_STATUS.md` (what is done and what is next).

---

## 1. Ground rules

1. **Work in milestones and stop at each checkpoint.** Finish one milestone from section 4, run the checks in section 5, update `docs/IMPLEMENTATION_STATUS.md`, commit, and then stop and summarise for the maintainer. Do not start the next milestone until the maintainer says so.
2. **Do not decide product questions alone.** Public API names, removing or renaming config keys, changing defaults, adding a runtime dependency, or anything that could break a 3.x user: write the options and your recommendation in the status file, and ask.
3. **Never** push, tag, create a GitHub release, publish to Packagist, force-push, or rewrite history. The maintainer does all of these.
4. **Stay backward compatible within 3.x** (SemVer). Breaking changes wait for 4.0 and go into `docs/IMPLEMENTATION_STATUS.md` under "4.0 candidates".
5. **No placeholders.** Don't ship UI controls that do nothing, mock-only code, or features advertised in the README that aren't implemented and tested. If a feature can't be finished reliably, leave it out and record it as deferred.
6. **Verify, don't assume.** Check versions, licenses and APIs against the actual sources (`composer show`, `npm view`, the library's repository). Write "unverified" when you couldn't check. Never invent benchmark numbers, test results or compatibility claims.

---

## 2. Decisions already made (do not re-open without the maintainer)

| Topic | Decision |
|---|---|
| Rendering | Client-side, in the browser, with self-hosted libraries. PHP only resolves the file, checks access, and picks a renderer. |
| File delivery | When no `fileUrl` is given, files are streamed through the signed, expiring `laravel-file-viewer.file` route. App-supplied URLs are still supported. |
| Authorization | Optional gate (`authorization.gate`), receiving `($user, $disk, $path)`, checked on render and on every file/preview request. No closures are serialized into URLs. |
| Extensibility | `Contracts\Renderer` and `Renderers\RendererRegistry`; built-ins are `ViewRenderer` instances named `docx, xlsx, pptx, odf, pdf, csv, archive, image, video, audio, text`. |
| Public API | `LaravelFileViewer::show()` (v2 signature, `fileUrl` now optional), `LaravelFileViewer::disk()/file()` fluent builder, `<x-laravel-file-viewer::viewer>` component. Facade alias `LaravelFileViewer`. |
| External services | None by default. Google Docs viewer only with `google_viewer_fallback`. Office Online is not used. |
| Legacy Office (`.doc`, `.xls`, `.ppt`) | Download page. A conversion adapter (LibreOffice) is a 3.x candidate, never a default. |
| Frontend build | Vendored, prebuilt assets in `resources/assets/`. No Node.js needed by users. The only build step is `build/odf-viewer/` (officeParser bundle), run by maintainers. |
| Tests | PHPUnit + Orchestra Testbench; asset-integrity tests; CI matrix PHP 8.2–8.5 × Laravel 11–13 (Laravel 13 needs PHP 8.3+, Laravel 11 excludes 8.5). |
| Code style | Laravel Pint, `laravel` preset (matches StyleCI). Blade files are excluded from Pint. |

---

## 3. Constraints

- PHP `^8.2`, Laravel 11/12/13. No database, queue, Redis, Docker or Node.js required to *use* the package.
- New runtime PHP dependencies need maintainer approval. Prefer none.
- New JS libraries: permissive license (MIT/BSD/Apache-2.0), maintained, vendored into `resources/assets/<name>/` with their `LICENSE` file, loaded only by the view that needs them. Add the path to `tests/Unit/AssetsTest.php` coverage if it ships CSS.
- Vendored CSS must not reference remote URLs (enforced by `AssetsTest`).
- Each viewer runs in its own full page (or an iframe via the component). Don't add global CSS or JS to host pages.
- Keep `.gitattributes` export-ignore rules current, so the Composer package only ships `src`, `config`, `routes`, `resources` and the root docs.

---

## 4. Roadmap (one milestone per checkpoint, in this order)

Each milestone lists its acceptance criteria. "Browser-verified" means opened in the workbench demo (`composer serve`) with a real sample file, no console errors, and no failed or external network requests.

### M1: Viewer UX hardening (3.1)
- Translatable strings: move user-facing text in views to `__()` with an English `resources/lang/en` file; publish tag `lang`.
- Large-file guard: config `limits.max_text_preview_bytes` (default 5 MB) and `limits.max_client_render_bytes` (default 50 MB) → show the download page with a message instead of freezing the browser.
- Accessible toolbar: `aria-label` on icon buttons, visible focus styles, `Escape` exits fullscreen.
- Acceptance: feature tests for limits; browser-verified on desktop and a 390 px-wide viewport.

### M2: Markdown and JSON views (3.2)
- Markdown: rendered view (sanitized, e.g. marked + DOMPurify), with a source toggle.
- JSON: collapsible tree with expand/collapse all, falling back to text for invalid JSON.
- Acceptance: XSS fixtures (script tags, `javascript:` links, `onerror` attributes) proven inert by a browser check; unit tests for routing.

### M3: Dark theme (3.3)
- `viewer.theme` config: `light` | `dark` | `auto`, via CSS variables on the layout. Every built-in view readable in both themes.
- Acceptance: browser-verified screenshots of each viewer in both themes.

### M4: Optional LibreOffice conversion adapter (3.4)
- `conversion.enabled` (default false), `conversion.binary`. Converts DOC/XLS/PPT/RTF to PDF in an isolated temp dir with a timeout, using `Symfony\Component\Process\Process` with an argument array (no shell strings); results cached per `disk + path + lastModified`, still authorized through the gate.
- Acceptance: tests with a fake binary for argument handling, timeout and cleanup; documented install steps; disabled by default.

### Candidates needing a maintainer decision before planning
Gallery mode, thumbnails, PPTX renderer replacement (PPTXjs needs jQuery), Luckysheet replacement (check upstream maintenance status first), 3D/email/eBook/GIS renderers, Livewire/Inertia/Filament examples, a documentation site, AI features. Do not start these without approval.

---

## 5. Checks before every checkpoint

```bash
composer test          # all green, no warnings
composer lint          # Pint
composer validate --strict
composer audit
```

Also:
- Run the suite on the lowest Laravel version too: `composer require orchestra/testbench:^9.0 --dev -W && composer update --prefer-lowest`, then restore.
- Browser-verify every viewer you touched (section 4 definition).
- Update `README.md` (features, config table, supported formats), `CHANGELOG.md` (`[Unreleased]` section at the top), `UPGRADING.md` if behaviour changed, and `docs/IMPLEMENTATION_STATUS.md`.

---

## 6. What was wrong with the original v3 prompt (kept for context)

- It ordered the agent to work through 46 sections without stopping, with no review points, while leaving many product decisions (API names, defaults, breaking changes) to the agent.
- Its Definition of Done required everything (20+ renderers, 3D, email, eBook, GIS, AI, conversion, docs site, demo app, framework integrations, 85% coverage, three-browser E2E) for a three-class package, with no v3.0 scope line.
- It contradicted itself: "preserve existing config keys" vs a sample config that dropped `google_viewer_fallback` and flipped `copy_link`; "never assume files are public" vs keeping `fileUrl` without saying what happens to it; "don't change host CSS" while the layout loads a full Tailwind reset; duplicate documents (`SECURITY.md` twice, `UPGRADING.md` and `MIGRATION_V3.md`).
- It omitted decisions it depended on: how re-checking authorization works for S3 files (streaming through PHP vs temporary URLs), that Laravel 13 requires PHP 8.3, and that "no Node.js in production" means committed build output.
- It was out of date with the repository (named a `develop/v3` branch that did not exist yet; listed issues already fixed).

v3.0.0 was scoped and delivered as described in `docs/IMPLEMENTATION_STATUS.md`. This file covers 3.x from there.
