# Tier D research: specialized formats, AI features, documentation site

Status: 2026-12-10. Tier D in `docs/planv3.md` is "research first". The 3D, email, EPUB and map viewers
were built (see the README); this note covers what was evaluated and not built, and why.

## Specialized formats (planv3 §22)

| Format | Options | Licence | Decision |
|---|---|---|---|
| PSD | ImageMagick (`psd:` coder, first layer composite); ag-psd / psd.js in the browser | Apache-2.0-style / MIT | **Covered** by the optional ImageMagick converter (PSD → PNG). A browser parser was rejected: large bundles, partial layer support. |
| AI (Illustrator) | Modern `.ai` files are PDF-compatible; Ghostscript or pdf.js can render them | Ghostscript AGPL-3.0 | **Not built.** Many `.ai` files open in pdf.js as-is. Recommend: a custom renderer that maps `ai` to the PDF viewer when the file starts with `%PDF`. Ghostscript is excluded (AGPL, and a long history of PostScript sandbox escapes). |
| EPS | Ghostscript, ImageMagick (delegates to Ghostscript) | AGPL-3.0 | **Not built.** Rendering EPS means running PostScript, which is code; keep it out of the default package. Apps that need it can add a `Contracts\Converter` running Ghostscript with `-dSAFER` in an isolated container. |
| DXF (CAD) | dxf-viewer (three.js-based) | MPL-2.0 | **Candidate for a later minor.** Reuses the three.js bundle; would need its own fonts and size limits. |
| DWG (CAD) | ODA libraries (commercial), LibreDWG (GPL-3.0) | Commercial / GPL | **Not built**: no permissively licensed, reliable reader. Suggest converting to DXF or PDF outside the package. |
| DICOM (medical) | dwv, Cornerstone3D | GPL-3.0 / MIT | **Not built.** Medical imaging has regulatory implications (diagnostic use) and large toolkits; better as a separate, clearly non-diagnostic extension package if there is demand. |

Constraint kept: none of these add size to the core package.

## AI features (planv3 §34)

Not implemented. The plan allows AI features only when the core is complete *and* they can be properly
tested; they cannot be tested without committing to a provider. A future `laravel-file-viewer-ai` package
could provide:

- A `DocumentTextExtractor` contract (pdf.js text and OCR in the browser, or Tesseract, or a provider API).
- `summarize()`, `ask()` and `translate()` over the extracted text behind a provider interface
  (local models through an OpenAI-compatible endpoint, or BYOK providers).
- Rules that must hold: off by default; never sends a file anywhere unless the application configures a
  provider; runs the package's gate before processing; events for audit (`AiRequested`, `AiCompleted`);
  per-disk opt-in so private disks can be excluded.

## Documentation site (planv3 §39)

Decision: **no separate site for 3.0.** The README covers installation, quick start, formats, private
files, configuration, viewer modes, custom renderers, conversion, security, events, the JavaScript API
and troubleshooting (`file-viewer:doctor`); `docs/integrations.md` covers frameworks, and `UPGRADING.md`
covers migration. The workbench demo is the runnable example. A VitePress site can be generated from these
Markdown files later without rewriting them, if the README becomes too long to navigate.

README screenshots in `docs/screenshots/` are captures of the current interface from the demo (no mock-ups).


## Decisions after 3.0 review (2026-12-11)

| Item | Decision | Notes |
|---|---|---|
| Gallery swipe between files | **Done** | Swipes are read inside each file's frame; viewers with their own gestures keep them |
| Plural forms (Russian, Arabic, …) | **Done** | `FileViewerUI.plural()` with `Intl.PluralRules`; keys like `one: file\|other: files` |
| Draco 3D models | **Done** | three.js gltf-variant Draco decoder vendored under `extra-viewers/draco/` (three 0.181.2, Apache-2.0), loaded on demand by `DRACOLoader`; `model.draco` turns it off. A strict app CSP needs `wasm-unsafe-eval` on the 3D page for the wasm build |
| KTX2 3D models | Future | Vendor the three.js KTX2/Basis decoder the same way, load on demand, allow `wasm-unsafe-eval` on the 3D page only |
| TAR / GZ listing | Future (good first issue) | Pure JavaScript, no new risk |
| `.ai` (PDF-compatible) | Future | Route files starting with `%PDF` to the PDF viewer |
| AI features | Future, separate package | Opt-in add-on so the core sends nothing to third parties |
| RAR / 7z listing | Kept out | unrar licence, native tools or large WASM ports |
| EPS | Kept out | Needs Ghostscript on the server |
| DWG / DXF | Kept out of core | DWG is closed; DXF could be a community renderer |
| DICOM | Kept out of core | Patient data in headers, clinical-use expectations |
