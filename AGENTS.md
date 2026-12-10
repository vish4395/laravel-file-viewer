# AGENTS.md

Instructions for coding agents working in this repository.

- **Read first:** [CLAUDE.md](CLAUDE.md) (commands, architecture, conventions), then [docs/planv3.md](docs/planv3.md) section 0 (current state, locked decisions, release tiers) and [docs/IMPLEMENTATION_STATUS.md](docs/IMPLEMENTATION_STATUS.md) (task tracker; continue from its "Next" list).
- **Checks before every commit:** `composer test`, `composer lint` and `composer analyse` must pass. For viewer changes, also open the affected files in the workbench demo (`composer serve`, samples in `workbench/samples`) and check the browser console.
- **Security rules:**
  - Never insert file-derived HTML without sanitizing it.
  - pdf.js `getDocument()` needs `isEvalSupported: false`.
  - Remote resources load only with the user's consent or an opt-in config.
  - Keep PPTXjs patches documented in `resources/assets/officetohtml/PPTXjs/PATCHES.md` (enforced by `tests/Unit/AssetsTest.php`).
- **Built files:** `resources/assets/file-viewer/viewer.js`, `embed.js` and `types/` come from `build/file-viewer/src/*.ts`. Edit the TypeScript and run `npm run build` there; `npm run check` must pass.
- **Compatibility:** within 3.x, don't rename public API: `show()`, the fluent API, config keys, route names, view names, asset paths.
- **Never** push, tag, publish a release or rewrite history without the maintainer's approval.
- **Commits:** Conventional Commits with a scope, e.g. `fix(pptx): ...`. Update `CHANGELOG.md` for behaviour changes and `IMPLEMENTATION_STATUS.md` after each milestone.
