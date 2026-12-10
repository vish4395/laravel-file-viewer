# Laravel File Viewer v3.0.0 — Complete Package Modernization

## 0. Read First: Current State, Locked Decisions and Release Tiers

This brief is the full vision for 3.x. Nothing in it is dropped. This section tells the agent where the work stands, what has already been decided, and which tier each feature belongs to, so the work can proceed autonomously without re-deciding settled questions or shipping half-finished features. Where a later section conflicts with this one, this section wins. Notes marked **Correction** in later sections fix verified factual errors in the original text.

### 0.1 Where the work stands

Work happens on `develop/v3`. Progress, verification results and the next task are recorded in `docs/IMPLEMENTATION_STATUS.md`; read it before starting and update it after every milestone.

Already implemented and tested on `develop/v3` (Phase 1, secure foundation):

- Renderer registry (`Contracts\Renderer`, `Renderers\RendererRegistry`, `ViewRenderer`) with priorities; register, replace and disable renderers from code or config.
- `PreviewFile` DTO with MIME resolution that corrects generic sniffed types (`application/zip`, `text/plain`) from the extension.
- Signed, expiring stream route with Range/ETag on local disks, `Storage::response()` on others, optional `temporaryUrl()` redirect.
- Optional authorization gate `($user, $disk, $path)`, re-checked on every preview and stream request.
- `Security\PathGuard` (traversal, null bytes, hidden segments, denied extensions) and a CSP sandbox on every streamed type except an allowlist of passive ones.
- v2 `show()` kept; fluent `LaravelFileViewer::disk()->file()` (Responsable); `<x-laravel-file-viewer::viewer>` component; `file-viewer:install` and `file-viewer:formats` commands.
- PHPUnit + Testbench suite, CI matrix PHP 8.2–8.5 × Laravel 11–13 with prefer-lowest jobs, Pint, Testbench workbench demo.

Also implemented (Phase 2 and part of Phase 3):

- Shared viewer shell (`resources/assets/file-viewer/`): light/dark/system themes, accent colour, header and floating toolbars, loading and error states, keyboard shortcuts, responsive down to phone width.
- Rebuilt image, PDF (thumbnails, search, zoom, password prompt, `isEvalSupported: false`), PPTX (presenter around patched PPTXjs), CSV, code and archive viewers; DOCX/ODF frames on the shared shell.
- 86 tests; verified in Chromium on 31 real-world sample files.

Next: the remaining Tier A items listed under "Next" in `docs/IMPLEMENTATION_STATUS.md`. See section 41 for status per phase.

### 0.2 Locked decisions

Re-open these only with the maintainer.

| Topic | Decision | Why |
|---|---|---|
| Rendering | Client-side in the browser with self-hosted libraries. PHP resolves the file, checks access and picks a renderer; it never parses documents. | No server dependencies; works on shared hosting. |
| File delivery | With no `fileUrl`, files stream through the signed `laravel-file-viewer.file` route. App-supplied URLs remain supported. | Private disks work by default. |
| Authorization | Gate checked on render and on every stream/preview request. No closures serialized into URLs. | Section 10 and 27 requirement. |
| Remote/S3 authorization | Streaming through PHP re-checks the gate on every request. `stream.use_temporary_urls` trades that for offloading: the gate is checked only when the temporary URL is issued. Document this trade-off wherever temporary URLs are mentioned. | A storage-signed URL cannot call back into Laravel. |
| Public names | Keep `LaravelFileViewer` (class and facade), `show()`, `disk()/file()`, `<x-laravel-file-viewer::viewer>`, route names and view names. Names such as `FileViewer::` and `<x-file-viewer>` in later sections are illustrative; adding them as aliases is allowed, renaming is not. | SemVer within 3.x. |
| External services | None by default. Google viewer only with `google_viewer_fallback`. Office Online is not used. | Privacy; section 27. |
| Legacy Office (`.doc`, `.xls`, `.ppt`) | Download page by default; optional conversion adapter (section 29) later. Never routed to the OOXML renderers. | Section 12. |
| Frontend delivery | Users never need Node.js. Built JavaScript and CSS are committed under `resources/assets/` and published by `file-viewer:install`. First-party viewer code lives in `resources/assets/file-viewer/`; vendored libraries keep their upstream folder layout and `LICENSE`. | Section 7: "no Node.js on production servers" means committed build output. |
| Host isolation | Each viewer renders as its own page, or inside an iframe via the component, so viewer CSS (including Tailwind's reset) can never leak into the host app. A future in-page JavaScript API (section 10) must use scoped CSS with no global reset. | Section 25. |
| Tags | Git tags have no `v` prefix (existing tags: `1.0.0` … `2.0.0`), so the release tag is `3.0.0`. The release title may still read "v3.0.0". No `version` field in `composer.json`. | Matches existing history and Packagist. |

### 0.3 Release tiers

Every feature in this brief stays in scope for 3.x. Tiers decide the order and what blocks the `3.0.0` tag. A feature that cannot be made reliable moves to a later tier and is documented; it is never shipped half-working (section 45).

| Tier | Blocks 3.0.0? | Contents |
|---|---|---|
| **A: 3.0.0 core** | Yes | Sections 7–11 foundation (done); section 23–24 shell (layout, header, global toolbar, light/dark/system themes, responsive, keyboard, focus, loading and error states); renderers for PDF, images, text/code, JSON, CSV, XLSX, DOCX, PPTX, ODF, audio, video, ZIP (sections 13–20, core features of each); security (section 27 except watermarking); install and formats commands; README, CHANGELOG, UPGRADING, SECURITY; CI. |
| **B: 3.x minor releases** | No | PDF search/outline/print polish; image gallery and slideshow; spreadsheet sorting/filtering/virtualization; Markdown and XML viewers; log viewer; `file-viewer:doctor`; watermarking; events (section 31); i18n (section 33); in-page JavaScript API and modal mode; framework examples (section 32); TypeScript + Vite build for first-party code. |
| **C: optional adapters** | No | Conversion engine (section 29), thumbnails and gallery (section 30), caching, remote URL source with SSRF protection (section 27). |
| **D: backlog, research first** | No | 3D models, email, eBook, geographic and professional formats (sections 21–22), AI features (section 34), documentation website (section 39). |

## 1. Role and Responsibilities

Act as a highly experienced:

- Principal Software Architect
- Senior Laravel Package Developer
- Frontend and TypeScript Engineer
- UI/UX Designer
- Application Security Engineer
- Performance Optimization Engineer
- QA Automation Engineer
- DevOps Engineer
- Open Source Package Maintainer
- Technical Documentation Writer

You are responsible for reviewing, researching, redesigning, refactoring, enhancing, implementing, testing and preparing the existing Laravel File Viewer package for a production-ready major release.

Do not limit your work to recommendations or planning. Implement the improvements directly in the repository.

---

## 2. Project Information

- Repository: https://github.com/vish4395/laravel-file-viewer
- Composer package: `vish4395/laravel-file-viewer`
- Product name: Laravel File Viewer
- Target release: `v3.0.0`
- Proposed development branch: `develop/v3`
- License: MIT
- Tagline: One Package. Every File.
- Release title: Laravel File Viewer 3.0 — Universal File Viewer

Verify existing branches, tags, releases and Packagist versions before proceeding. If the target version already exists, document the conflict and do not overwrite an existing release.

> **Correction:** the repository tags releases without a `v` prefix (`2.0.0`, `1.0.5`, …). Tag this release `3.0.0`; "v3.0.0" is fine in titles and prose. `develop/v3` now exists.

### Product vision

Build a modern, secure, lightweight, extensible, self-hosted universal file viewer for Laravel applications.

The package should provide a developer-friendly alternative to Google Drive Preview, Dropbox Preview, Microsoft Office Online Viewer and other third-party file preview services wherever technically feasible.

Target applications include:

- CRM and ERP systems
- Document management systems
- Customer portals
- SaaS applications
- Learning management systems
- E-commerce platforms
- HR management systems
- Admin dashboards
- Surveying and construction platforms
- Healthcare and legal document platforms
- Multi-tenant applications

The package must remain easy to install and integrate.

### Core principles

1. Secure by design.
2. Self-hosted by default.
3. Lightweight and performant.
4. Extensible architecture.
5. Modern and intuitive interface.
6. Developer-friendly integration.
7. Backward compatibility where reasonably possible.
8. Minimal mandatory dependencies.
9. Accessible and responsive.
10. Production-ready documentation and testing.

---

## 3. Autonomous Working Instructions

Before changing any code:

1. Read the entire repository.
2. Inspect AGENTS.md, CLAUDE.md and other repository-specific instructions if present.
3. Review the current Git branch and working tree.
4. Preserve existing uncommitted changes.
5. Review Git history, tags, releases, issues and pull requests where accessible.
6. Review Composer dependencies and frontend dependencies.
7. Inspect all PHP classes, Blade templates, JavaScript, CSS, configuration, routes and bundled assets.
8. Understand the complete existing public API.
9. Identify existing features that must be preserved.
10. Establish a baseline by running existing tests and quality checks.

After reviewing the repository:

- Prepare a comprehensive technical audit.
- Research appropriate technologies.
- Prepare the target architecture.
- Create a prioritized implementation roadmap.
- Break the roadmap into independently testable milestones.
- Start implementation immediately after planning.
- Continue working through all milestones.
- Update documentation as implementation progresses.
- Run relevant tests after every significant change.
- Fix discovered regressions before moving forward.

Do not stop after producing a plan.

Make reasonable engineering decisions independently and document the reasoning.

Only request human input when blocked by missing permissions, credentials, significant unresolved product decisions or potentially destructive operations.

Do not:

- Force-push branches.
- Delete existing releases or tags.
- Overwrite unrelated user changes.
- Commit credentials or secrets.
- Publish releases without explicit maintainer approval.
- Silently remove existing functionality.
- Claim implementation is complete when tests have not passed.
- Introduce unnecessary paid services.

Create or reuse a safe development branch without disturbing the default branch.

Use logical, incremental commits when Git permissions and repository instructions permit.

---

## 4. Persistent Project Documentation

Create or update the following files as appropriate:

```text
AGENTS.md
CLAUDE.md
README.md
CHANGELOG.md
CONTRIBUTING.md
SECURITY.md
UPGRADING.md

docs/
  AUDIT.md
  ARCHITECTURE.md
  ROADMAP.md
  IMPLEMENTATION_PLAN.md
  IMPLEMENTATION_STATUS.md
  SUPPORTED_FORMATS.md
  SECURITY.md
  PERFORMANCE.md
  TESTING.md
  DEPENDENCIES.md
  MIGRATION_V3.md
  RELEASE_CHECKLIST.md
  DECISIONS.md
  API_REFERENCE.md
  CONFIGURATION.md
  CUSTOM_RENDERERS.md
  STORAGE_INTEGRATION.md
  FRAMEWORK_INTEGRATIONS.md
```

Avoid duplicating documentation unnecessarily. Preserve useful existing content.

> **Correction:** the list above duplicates two documents. Keep one source for each: the root `SECURITY.md` (GitHub reads it from the root), and the root `UPGRADING.md` as the migration guide (section 40). Do not create `docs/SECURITY.md` or `docs/MIGRATION_V3.md` as copies; link to the root files instead. Create the remaining `docs/` files only when they would hold real content; short topics can live in the README.

AGENTS.md and CLAUDE.md must contain concise repository-specific instructions, architecture conventions, development commands, testing requirements and references to the primary documentation.

### Implementation tracking

Maintain a task tracker containing:

- Task ID
- Module
- Description
- Priority
- Dependencies
- Status
- Acceptance criteria
- Files changed
- Tests added
- Verification results
- Known limitations
- Outstanding work

Use the following statuses:

- Pending
- In Progress
- Implemented
- Testing
- Verified
- Blocked
- Deferred

Update IMPLEMENTATION_STATUS.md after each milestone.

The documentation must allow another coding agent to resume development without needing the previous conversation history.

---

## 5. Existing Package Technical Audit

Investigate the following potential issues identified during the preliminary repository review:

- Hardcoded nested MIME-type switch statements.
- File path and preview URL supplied independently.
- External Microsoft Office Viewer used as a default fallback.
- Signed routes without explicit resource-level authorization.
- Legacy DOC files routed to DOCX rendering.
- Legacy jQuery-based PowerPoint renderer.
- Outdated JavaScript libraries.
- Unused or duplicated bundled assets.
- Incorrect or inconsistent documentation.
- Missing or incomplete automated tests.
- Missing or incomplete CI/CD workflows.
- Unsafe HTML and SVG rendering.
- Potential XSS vulnerabilities.
- Potential SSRF vulnerabilities.
- Potential path traversal vulnerabilities.
- Incorrect MIME-type detection.
- Excessive memory consumption.
- Large-file handling limitations.
- Remote storage compatibility.
- Private file access limitations.
- Inconsistent error handling.
- Limited frontend extensibility.
- Limited configuration.
- Accessibility issues.
- Mobile responsiveness issues.
- Content Security Policy compatibility.
- Dependency licensing and supply-chain risks.

These are preliminary findings to investigate, not automatically confirmed vulnerabilities.

For each confirmed issue, document:

- Severity
- Description
- Evidence
- Affected files
- Technical impact
- Recommended solution
- Implementation status
- Verification method

Identify additional issues independently.

Perform an initial and final security audit.

---

## 6. Research and Technology Evaluation

Research current maintained open-source technologies using official documentation and source repositories where available.

Review existing file preview solutions, including:

- Google Drive Preview
- Dropbox Preview
- macOS Quick Look
- Nextcloud Files
- Microsoft Office Online
- PDF.js
- FilePond
- Viewer.js
- ONLYOFFICE
- Collabora Online
- Existing Laravel file preview packages

Research their:

- User experience
- File format support
- Rendering architecture
- Integration patterns
- Performance
- Security model
- Licensing
- Extensibility
- Browser compatibility

Evaluate potential frontend libraries, including:

- PDF.js
- docx-preview
- Mammoth
- SheetJS Community Edition
- ExcelJS
- Papa Parse
- Viewer.js
- PhotoSwipe
- Video.js
- WaveSurfer.js
- Highlight.js
- Shiki
- CodeMirror
- Marked
- DOMPurify
- JSZip
- Three.js
- model-viewer
- EPUB.js

Treat this list as candidates, not mandatory dependencies.

For each selected dependency, verify:

- Current stable version
- Maintenance status
- Security vulnerabilities
- License compatibility
- Commercial-use restrictions
- Bundle size
- Browser compatibility
- Offline support
- Accessibility
- Performance
- Required dependencies

Prefer permissively licensed, actively maintained libraries.

Do not include multiple libraries that unnecessarily provide the same functionality.

Avoid requiring external CDNs or paid services for core functionality.

Document library selection decisions and alternatives in `docs/DEPENDENCIES.md`.

If online research is unavailable, document the limitation and avoid inventing current version numbers or research findings.

---

## 7. PHP and Laravel Compatibility

Target the following framework versions:

- Laravel 11
- Laravel 12
- Laravel 13

Evaluate support for:

- PHP 8.2
- PHP 8.3
- PHP 8.4
- PHP 8.5

Verify official framework requirements and use only valid PHP/Laravel combinations.

Do not advertise a compatibility combination that cannot be installed and tested successfully.

> **Correction (verified against framework requirements):** the valid combinations are:
>
> | Laravel | PHP |
> |---|---|
> | 11 | 8.2, 8.3, 8.4 |
> | 12 | 8.2, 8.3, 8.4, 8.5 |
> | 13 | 8.3, 8.4, 8.5 (Laravel 13 requires PHP 8.3+) |
>
> CI tests exactly this matrix, plus prefer-lowest jobs. Testbench 9/10/11 map to Laravel 11/12/13.

Review compatibility with:

- Blade
- Livewire
- Inertia.js
- Vue.js
- React
- Alpine.js
- Filament
- Laravel Nova
- Custom admin panels
- Multi-tenant applications

### Installation requirements

The basic package must:

- Install through Composer.
- Support Laravel package auto-discovery.
- Not require a database.
- Not require Redis.
- Not require a queue worker.
- Not require Docker.
- Not require Node.js on production servers.
- Not require React or Vue.
- Not require third-party service accounts.
- Work with precompiled frontend assets.
- Work with local filesystem storage.

Advanced features may introduce optional requirements.

Clearly separate mandatory and optional dependencies.

---

## 8. Architecture Redesign

Replace tightly coupled file-type detection and rendering with a modular, extensible architecture.

Consider the following structure and improve it where appropriate:

```text
laravel-file-viewer/
├── src/
│   ├── Contracts/
│   ├── Concerns/
│   ├── DTOs/
│   ├── Enums/
│   ├── Exceptions/
│   ├── Facades/
│   ├── Renderers/
│   ├── Registry/
│   ├── Services/
│   ├── Sources/
│   ├── Security/
│   ├── Conversion/
│   ├── Events/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── View/
│   │   └── Components/
│   ├── Console/
│   │   └── Commands/
│   ├── Support/
│   ├── LaravelFileViewer.php
│   └── LaravelFileViewerServiceProvider.php
├── resources/
│   ├── views/
│   │   ├── components/
│   │   ├── layouts/
│   │   └── renderers/
│   ├── js/
│   │   ├── core/
│   │   ├── components/
│   │   ├── renderers/
│   │   ├── plugins/
│   │   └── utilities/
│   ├── css/
│   ├── lang/
│   └── assets/
├── config/
├── routes/
├── tests/
│   ├── Unit/
│   ├── Feature/
│   ├── Browser/
│   └── Fixtures/
├── docs/
├── examples/
├── .github/
│   └── workflows/
├── composer.json
├── package.json
└── vite.config.js
```

Implement clear separation of concerns for:

- File source resolution
- Storage abstraction
- File metadata
- MIME detection
- File format capabilities
- Renderer registration
- Renderer resolution
- Preview conversion
- Preview caching
- Authorization
- Secure URL generation
- File streaming
- Download management
- Asset management
- Viewer configuration
- Toolbar management
- Theme management
- Error handling
- Event dispatching

Use modern PHP features, typed properties, appropriate enums and DTOs.

Use Laravel service container integration and dependency injection.

Apply SOLID principles without unnecessary abstraction or overengineering.

Keep the package maintainable by a small open-source development team.

---

## 9. Renderer and Plugin Architecture

Create an extensible renderer registry.

Each renderer should declare its:

- Name
- Supported MIME types
- Supported extensions
- Capabilities
- Required frontend assets
- Required backend dependencies
- Maximum recommended file size
- Rendering strategy
- Fallback strategy
- Configuration options

Potential renderer classes:

```text
PdfRenderer
ImageRenderer
SvgRenderer
WordRenderer
SpreadsheetRenderer
PresentationRenderer
CsvRenderer
TextRenderer
CodeRenderer
JsonRenderer
XmlRenderer
MarkdownRenderer
VideoRenderer
AudioRenderer
ArchiveRenderer
ModelRenderer
EmailRenderer
EbookRenderer
MetadataRenderer
UnsupportedRenderer
```

Create a renderer contract that supports custom third-party implementations.

Allow developers to:

- Register a new renderer.
- Override an existing renderer.
- Disable a renderer.
- Define renderer priority.
- Configure MIME mappings.
- Define extension mappings.
- Add custom toolbar actions.
- Add custom metadata providers.
- Provide custom Blade views.

Do not create unnecessary renderer classes for file formats that share identical rendering behavior.

Design the frontend renderer interface with lifecycle methods for initialization, loading, cleanup and disposal.

Prevent memory leaks when switching between files or closing modal viewers.

---

## 10. Public API and Developer Experience

Preserve the existing API where reasonably possible:

```php
LaravelFileViewer::show(
    fileName: $fileName,
    filePath: $filePath,
    fileUrl: $fileUrl,
    disk: 'public',
    fileData: []
);
```

Preserve existing namespaces and facade aliases where feasible.

Document any necessary breaking changes.

Introduce a modern fluent API.

### Basic example

```php
return FileViewer::disk('public')
    ->file('documents/report.pdf')
    ->render();
```

### Private storage example

```php
return FileViewer::disk('s3')
    ->file($document->path)
    ->name($document->name)
    ->authorizeUsing('document-preview', $document->id)
    ->render();
```

### Customized viewer

```php
return FileViewer::disk('local')
    ->file('documents/report.pdf')
    ->name('Annual Report')
    ->theme('auto')
    ->downloadable(false)
    ->printable(false)
    ->fullscreen(true)
    ->watermark('Confidential')
    ->metadata([
        'Uploaded by' => 'Administrator',
        'Department' => 'Finance',
    ])
    ->render();
```

### Gallery mode

```php
return FileViewer::disk('public')
    ->gallery([
        'documents/report.pdf',
        'images/photo.jpg',
        'documents/invoice.xlsx',
    ])
    ->render();
```

### Custom renderer registration

```php
FileViewer::registerRenderer(
    'application/custom-format',
    CustomFileRenderer::class
);
```

### Blade component

```html
<x-file-viewer
    disk="public"
    path="documents/report.pdf"
    theme="auto"
    height="600px"
/>
```

### JavaScript integration

Provide an optional framework-independent JavaScript interface similar to:

```javascript
const viewer = FileViewer.create({
    container: '#preview',
    source: previewUrl,
    theme: 'auto',
    toolbar: {
        download: true,
        fullscreen: true
    }
});

viewer.open();
viewer.close();
viewer.destroy();
```

These APIs are illustrative. Refine naming and implementation according to Laravel conventions.

Do not implement authorization by serializing arbitrary PHP closures into preview URLs.

Authorization must be independently re-evaluated during protected preview, stream and download requests.

Provide clear, discoverable, typed APIs and complete usage documentation.

---

## 11. File Sources and Storage Integration

> **Status (2026-12-10): done.** Disk + path, `fromFile()` (UploadedFile/SplFileInfo), `find()` with a resolver, and remote URLs behind an off-by-default SSRF-safe relay. Local and non-local disk paths are tested (Flysystem in-memory adapter); real S3/R2/MinIO/SFTP/FTP/Azure/GCS are not integration-tested and the README says so.

Support Laravel filesystem disks.

### Mandatory storage support

- Local filesystem
- Public disk
- Private disk
- Amazon S3-compatible storage

### Additional storage compatibility

Where supported through Laravel filesystem adapters:

- DigitalOcean Spaces
- Cloudflare R2
- MinIO
- SFTP
- FTP
- Azure Blob Storage
- Google Cloud Storage
- Custom Laravel storage adapters

Do not claim adapters have been integration-tested unless verification has occurred.

Support the following file source types where appropriate:

- Laravel disk and relative path
- UploadedFile
- SplFileInfo
- Secure temporary URLs
- Registered application file identifiers
- Remote URLs through an explicitly enabled adapter

Remote URL support must be disabled by default.

Implement:

- File existence checks
- MIME-type detection
- File size
- Last modified date
- File extension
- Display name
- Secure streaming
- Temporary preview URLs
- Temporary download URLs
- HTTP range support where applicable
- Conditional requests and ETag support where appropriate

Never assume that a file is publicly accessible.

Avoid downloading entire remote files into PHP memory.

---

## 12. Supported File Formats

Build an accurate, capability-based file format registry.

### Images

Target:

- JPEG/JPG
- PNG
- GIF
- WebP
- SVG
- AVIF
- BMP
- ICO
- TIFF
- HEIC/HEIF

### Documents

- PDF
- DOCX
- DOC
- RTF
- ODT

### Spreadsheets

- XLSX
- XLS
- CSV
- TSV
- ODS

### Presentations

- PPTX
- PPT
- ODP

### Video

- MP4
- WebM
- OGG/OGV
- MOV
- MKV
- AVI
- M4V

### Audio

- MP3
- WAV
- OGG
- AAC
- FLAC
- M4A
- OPUS

### Programming files

- PHP
- JavaScript
- TypeScript
- JSX
- TSX
- HTML
- CSS
- SCSS
- Python
- Java
- Kotlin
- Swift
- Go
- Rust
- C
- C++
- C#
- Ruby
- SQL
- Shell scripts
- PowerShell
- Dockerfile

### Configuration and data

- JSON
- XML
- YAML
- TOML
- INI
- Properties files

Sensitive configuration files such as `.env` must be denied by default.

### Text

- TXT
- Markdown
- LOG

### Archives

- ZIP
- RAR
- TAR
- GZ
- 7Z

### 3D models

- GLB
- GLTF
- OBJ
- STL

### Email

- EML
- MSG

### eBooks

- EPUB

### Design and professional formats

Investigate:

- PSD
- AI
- EPS
- DICOM
- DXF
- DWG
- GeoJSON
- KML
- GPX

Treat professional, specialized and proprietary formats as optional extensions or future roadmap items if reliable support is not feasible.

### Capability classification

Every file format must be classified as:

1. Native browser preview
2. Client-side rendering
3. Server-side conversion
4. Optional adapter
5. Metadata-only preview
6. Unsupported

For each supported format, document:

- Extensions
- MIME types
- Renderer
- Features available
- Required dependencies
- Browser requirements
- Security considerations
- Maximum file size
- Known limitations
- Test coverage

Do not advertise unsupported file types as working previews.

Video and audio support depends on codecs, not only file extensions.

Legacy Office document support must not be assumed from DOCX, XLSX or PPTX support.

Never execute uploaded code, macros or scripts.

---

## 13. Advanced PDF Viewer

Implement a modern self-hosted PDF viewer using PDF.js or a better verified alternative.

Target functionality:

- Multi-page rendering
- Page navigation
- Page number input
- Page count
- Zoom in and out
- Custom zoom percentage
- Fit width
- Fit page
- Actual size
- Rotate pages
- Continuous scroll
- Single-page mode
- Thumbnail sidebar
- Table of contents
- Bookmarks
- Text search
- Search result highlighting
- Text selection
- Fullscreen
- Presentation mode
- Print
- Download
- Keyboard shortcuts
- Password-protected PDF handling
- Lazy page rendering
- Loading progress
- Error handling

Where practical, support:

- Text extraction
- Document metadata
- Annotations
- Highlighting
- PDF form display

Advanced annotations and editing must remain optional.

Do not allow PDF JavaScript or untrusted document actions to execute automatically.

Use range requests and lazy rendering to improve large PDF performance.

> **Correction (security, release-blocking):** the vendored pdf.js is 3.11.174, which is affected by CVE-2024-4367 (arbitrary JavaScript execution through a crafted font). Until pdf.js is upgraded to 4.2.67 or later, every `getDocument()` call must pass `isEvalSupported: false`. Never enable pdf.js scripting. Add a test that fails if a view calls `getDocument` without that option.

---

## 14. Advanced Image Viewer

Implement:

- Zoom
- Pan
- Rotate left and right
- Horizontal and vertical flip
- Fit to screen
- Actual size
- Reset transformations
- Fullscreen
- Image gallery
- Previous and next image
- Thumbnail navigation
- Slideshow
- Touch gestures
- Pinch to zoom
- Keyboard navigation
- Image dimensions
- File size
- Optional EXIF information
- Transparent image background
- Animated image support

Consider optional features:

- Side-by-side image comparison
- Before/after comparison slider
- Image annotations
- Region selection
- Image metadata extraction

Handle SVG securely.

Do not expose sensitive EXIF location information unless explicitly configured.

Large images must not unnecessarily consume excessive memory.

---

## 15. Word Document Viewer

Implement reliable DOCX preview using a maintained rendering library.

Support where technically feasible:

- Text formatting
- Images
- Tables
- Page breaks
- Headers and footers
- Lists
- Hyperlinks
- Embedded fonts
- Document structure
- Page navigation
- Zoom
- Fullscreen
- Text search
- Print
- Download

Disable unsafe embedded content and active document behavior.

For DOC, RTF and ODT:

- Evaluate optional conversion.
- Use a safe metadata fallback if conversion is unavailable.
- Document rendering differences and limitations.

Provide an optional high-fidelity conversion adapter for organizations requiring accurate document layouts.

---

## 16. Spreadsheet Viewer

Build a modern read-only spreadsheet interface.

Target features:

- XLSX
- XLS
- CSV
- TSV
- ODS where supported
- Multiple worksheet tabs
- Cell formatting
- Row and column headings
- Frozen headers
- Search
- Column filtering
- Sorting
- Cell selection
- Copy selected data
- Copy rows
- Resizable columns
- Horizontal and vertical scrolling
- Virtualized rendering
- Large worksheet support
- Formula display
- Cached formula value display
- Merged cell support where feasible
- Date and number formatting
- Empty-state handling
- Download original spreadsheet

Do not execute untrusted spreadsheet formulas or macros.

Do not promise full Excel calculation-engine compatibility.

For CSV files:

- Detect delimiters.
- Support quoted values.
- Support UTF-8 BOM.
- Support common encodings where feasible.
- Handle multiline cell values.
- Stream or progressively parse large files.
- Prevent spreadsheet formula injection when exporting generated CSV data.

---

## 17. Presentation Viewer

Replace or modernize the legacy PowerPoint rendering implementation.

Evaluate current maintained rendering libraries and server-side conversion alternatives.

Target features:

- PPTX preview
- Slide navigation
- Slide thumbnails
- Fullscreen slideshow
- Zoom
- Slide count
- Keyboard navigation
- Slide text and images
- Basic shapes
- Basic tables and charts where supported
- Loading indicators
- Error states
- Download original presentation

Investigate optional support for:

- PPT
- ODP
- Speaker notes
- High-fidelity PDF conversion

Remove jQuery dependencies where practical without introducing rendering regressions.

If a modern browser-based renderer cannot provide acceptable reliability, prefer an optional conversion adapter over false compatibility claims.

> **Note (current state):** PPTX renders with the vendored PPTXjs (jQuery-based, MIT). No maintained jQuery-free PPTX renderer with comparable shape, table and chart coverage was verified, so PPTXjs stays as the rendering engine for now. Its built-in slide UI (`divs2slides`) is replaced by the package's own presenter: slides scaled to fit, thumbnail rail, keyboard and swipe navigation, fullscreen slideshow. jQuery is loaded only on the PPTX page. Re-evaluate the engine before 4.0.

---

## 18. Developer File Viewer

Create an advanced code and text viewer.

Support:

- Syntax highlighting
- Language detection
- Line numbers
- Word wrap
- Search
- Case-sensitive search
- Line navigation
- Copy selected text
- Copy full content
- Font-size controls
- Light and dark themes
- Code folding where supported
- Large-file handling
- Read-only rendering

### JSON viewer

Provide:

- Formatted view
- Raw view
- Collapsible object tree
- Expand all
- Collapse all
- Search keys and values
- Syntax highlighting
- Invalid JSON error handling

### XML viewer

Provide:

- Formatted XML
- Syntax highlighting
- Collapsible structure where feasible
- Safe parsing
- Invalid XML error handling

Disable external XML entity resolution.

### Markdown viewer

Provide:

- Rendered preview
- Raw source
- Tables
- Code blocks
- Headings
- Lists
- Safe links
- Sanitized HTML
- Optional table of contents

Never execute scripts embedded within Markdown or HTML.

### Log viewer

Provide:

- Line numbers
- Search
- Log level highlighting
- Error and warning filters where feasible
- Pagination or virtualized rendering
- Optional reverse-order display

Do not automatically expose application logs or sensitive server files.

All file access must remain explicitly authorized by the integrating application.

---

## 19. Video and Audio Viewer

Use native browser playback where sufficient.

### Video features

- Play and pause
- Seek
- Volume control
- Playback speed
- Fullscreen
- Picture-in-picture
- Keyboard shortcuts
- Subtitle support
- Duration display
- Loading progress
- Error handling
- Responsive player

### Audio features

- Play and pause
- Seek
- Volume control
- Playback speed
- Duration display
- Optional waveform visualization
- Optional track information
- Accessible controls

Implement:

- HTTP range requests where supported.
- Lazy loading.
- Proper MIME handling.
- Browser codec compatibility detection.
- Graceful fallback for unsupported codecs.

Optional server-side transcoding may use FFmpeg through a separately configured adapter.

Do not require FFmpeg for basic package installation.

Avoid autoplay with sound by default.

---

## 20. Archive Explorer

Implement safe archive browsing.

Prioritize ZIP support.

Target features:

- Archive contents
- Folder tree
- File names
- File sizes
- Compressed sizes
- Compression ratio
- File count
- Search
- Sort
- Preview supported internal files
- Download individual files when authorized
- Nested folder navigation

Investigate additional support for TAR, GZ, RAR and 7Z through optional adapters.

Security requirements:

- ZIP Slip prevention
- Path traversal prevention
- Archive bomb protection
- Maximum entry count
- Maximum decompressed size
- Maximum compression ratio
- Maximum nesting depth
- Symlink handling
- Resource limits
- Safe temporary directory cleanup

Do not automatically extract archives into public directories.

Do not execute any extracted content.

Never allow an archive entry to access files outside the permitted extraction boundary.

---

## 21. 3D Model Viewer

> **Status (2026-12-10): done** for GLB, GLTF, OBJ and STL with all target features except per-material information (counts only). Draco/KTX2-compressed glTF is not supported (it needs WASM decoders); such files show the error page.

Implement an optional 3D model renderer using Three.js, model-viewer or a suitable alternative.

Prioritize:

- GLB
- GLTF
- OBJ
- STL

Target features:

- Orbit controls
- Zoom
- Pan
- Rotate
- Reset camera
- Fullscreen
- Automatic rotation
- Background color
- Lighting presets
- Wireframe mode where supported
- Model metadata
- Loading progress

Consider:

- Bounding box information
- Vertex count
- Polygon count
- Material information
- Animation playback
- Model dimensions

Apply resource limits for textures, geometry and model size.

Do not automatically fetch arbitrary external assets referenced by 3D model files.

Handle unsupported model features gracefully.

Load 3D-specific assets only when required.

---

## 22. Additional Renderers

> **Status (2026-12-10):** email (EML/MSG), EPUB and map (GeoJSON/GPX/KML) viewers are done. MSG is implemented but not tested with a real Outlook file. PSD and TIFF/HEIC go through the optional ImageMagick converter. AI, EPS, CAD and medical imaging are researched in `docs/research/tier-d.md` and not implemented.

Evaluate optional support for the following modules.

### Email viewer

- EML
- MSG
- Sender and recipients
- Subject
- Date
- Plain text
- Sanitized HTML
- Attachment listing
- Attachment preview where authorized

Disable remote email tracking pixels and external resources by default.

### eBook viewer

- EPUB
- Chapter navigation
- Table of contents
- Font size
- Reading themes
- Progress navigation
- Search where supported

Treat EPUB content as untrusted HTML.

### Geographic file viewer

- GeoJSON
- KML
- GPX

Evaluate a map-based renderer with configurable tile providers and offline or no-map fallback modes.

Do not send private geographic coordinates to external services without explicit configuration.

### Specialized file viewers

Investigate PSD, AI, EPS, CAD and medical imaging formats.

Keep these optional and document limitations.

Do not let specialized renderers increase the mandatory core package size.

---

## 23. Modern UI/UX Design

Completely review and modernize the user interface.

Take design inspiration from:

- Google Drive
- Dropbox
- macOS Quick Look
- Linear
- Notion
- Modern document management systems

Do not copy proprietary branding or assets.

### Design principles

- Minimal
- Professional
- Clean
- Responsive
- Accessible
- Fast
- Context-aware
- Suitable for enterprise applications

### Layout

Create a unified viewer layout containing:

1. Header
2. Global toolbar
3. Renderer-specific toolbar
4. Main preview canvas
5. Optional navigation sidebar
6. Optional file metadata sidebar
7. Status and progress indicators
8. Error and fallback states

Example:

```text
┌────────────────────────────────────────────────────────┐
│ File icon  Document.pdf  2.4 MB     Download  More  Close│
├────────────────────────────────────────────────────────┤
│ Search    Previous    Page 1/12    Next    Zoom    Fit │
├────────────┬──────────────────────────────┬────────────┤
│            │                              │            │
│ Thumbnails │                              │ File       │
│            │         File Preview         │ Details    │
│ Navigation │                              │            │
│            │                              │ Metadata   │
│            │                              │            │
├────────────┴──────────────────────────────┴────────────┤
│ Ready                                      100% Zoom  │
└────────────────────────────────────────────────────────┘
```

### Viewer modes

Support:

- Standalone full-page viewer
- Embedded viewer
- Modal preview
- Fullscreen preview
- Multiple file gallery
- Optional thumbnail preview

### Theme support

Implement:

- Light theme
- Dark theme
- System theme
- Custom brand colors
- CSS variables
- Customizable background
- Customizable typography
- Customizable toolbar appearance

### Responsive behavior

Ensure proper behavior on:

- Desktop
- Laptop
- Tablet
- Android mobile devices
- iPhone
- Landscape orientation
- Portrait orientation

On smaller screens:

- Collapse sidebars.
- Use compact toolbars.
- Provide touch-friendly controls.
- Avoid unintended horizontal page overflow.
- Preserve the document's zoom and scrolling behavior.

### Accessibility

Target WCAG 2.2 AA where feasible.

Implement:

- Semantic HTML
- Accessible button labels
- Keyboard navigation
- Visible focus states
- ARIA attributes where appropriate
- Screen-reader announcements
- Focus management
- Modal focus trapping
- Reduced-motion support
- Sufficient contrast
- Accessible error messages

Do not claim formal accessibility compliance without a completed assessment.

---

## 24. Unified Toolbar System

Implement a modular and context-aware toolbar.

### Global actions

- Download
- Open in new tab
- Copy link
- Fullscreen
- Print
- File information
- Close
- Share, when explicitly enabled

### Renderer-specific actions

- Zoom
- Rotate
- Search
- Previous/next page
- Previous/next file
- Fit width
- Fit height
- Page thumbnails
- Sheet selection
- Slideshow
- Playback controls
- Expand/collapse
- Word wrap
- Theme selection

Allow developers to:

- Enable or disable individual actions.
- Reorder actions.
- Register custom actions.
- Configure toolbar position.
- Configure responsive behavior.
- Provide custom labels and icons.

Actions must automatically adapt to renderer capabilities.

Do not show non-functional toolbar buttons.

Disabling a toolbar action is not a replacement for server-side authorization.

---

## 25. Frontend Architecture and Assets

Prefer a lightweight framework-independent frontend.

Recommended baseline:

- Blade
- TypeScript
- Vite
- Scoped CSS
- CSS custom properties

Evaluate Tailwind CSS or Alpine.js only if they materially improve maintainability.

Avoid requiring React or Vue for the core viewer.

Implement:

- Modular frontend architecture
- Lazy loading
- Dynamic imports
- Renderer-specific code splitting
- CSS scoping
- Multiple viewer instance support
- Unique DOM identifiers
- Proper event cleanup
- Loading and error states
- Browser compatibility checks
- Compiled production assets
- Source maps for development
- Predictable asset versioning

Avoid global JavaScript variables and CSS collisions.

The viewer must not modify the host application's global CSS or reset existing styling.

Avoid CDN dependencies in production defaults.

Remove outdated or unused assets only after verifying that they are not required.

Ensure Composer installations include the production assets required to run the viewer.

> **Decision:** first-party viewer CSS and JavaScript live in `resources/assets/file-viewer/` (`viewer.css`, `viewer.js`) as committed, readable files with no build step, exposed through a single `window.FileViewerUI` namespace. A TypeScript + Vite pipeline for this code is Tier B: introduce it once the first-party code is large enough to benefit, and commit its build output (section 0.2, frontend delivery). Every viewer page renders in its own document or iframe, so the Tailwind build the views use cannot affect the host application.

Document the asset build and publishing process.

---

## 26. Configuration System

Provide comprehensive but understandable configuration.

Consider a structure similar to:

```php
return [
    'default_disk' => 'public',

    'viewer' => [
        'theme' => 'auto',
        'layout' => 'full-page',
        'locale' => null,
        'show_metadata' => true,
    ],

    'storage' => [
        'allowed_disks' => [],
        'temporary_url_expiry' => 15,
    ],

    'security' => [
        'remote_urls_enabled' => false,
        'external_viewers_enabled' => false,
        'signed_urls' => true,
        'allowed_mime_types' => [],
        'denied_extensions' => [
            'env',
            'key',
            'pem',
        ],
    ],

    'limits' => [
        'max_file_size' => null,
        'max_text_preview_size' => null,
        'max_archive_entries' => null,
    ],

    'toolbar' => [
        'download' => true,
        'print' => true,
        'copy_link' => false,
        'fullscreen' => true,
    ],

    'renderers' => [
        // Renderer-specific configuration.
    ],

    'conversion' => [
        'enabled' => false,
        'driver' => null,
    ],

    'cache' => [
        'enabled' => false,
        'store' => null,
    ],
];
```

This is illustrative.

> **Correction:** the illustrative config above conflicts with keys that already ship in 3.0 and are now public API: `google_viewer_fallback`, `url_expiry`, `routes.*`, `authorization.gate`, `security.deny_hidden_files`, `security.denied_extensions`, `stream.use_temporary_urls`, `stream.temporary_url_expiry`, `renderers.register/disable`, `toolbar.download/open_in_new_tab/copy_link/fullscreen`, `csv_row_limit`, `pptx_slides_scale`, `code_theme`. Keep them all, with their current defaults (`toolbar.copy_link` stays `true`). New keys are additive, for example `ui.theme` (`system`, `light`, `dark`) and `ui.accent`. The theme value is `system`, not `auto`.

Choose safe, documented defaults.

Define empty allowlist behavior explicitly.

Set meaningful resource limits rather than leaving expensive operations unlimited.

Support configuration overrides at:

- Application level
- Renderer level
- Viewer instance level

Prevent per-instance configuration from weakening mandatory server-side security policies.

Validate invalid configuration and provide meaningful exceptions.

Maintain backward-compatible configuration aliases where appropriate.

---

## 27. Security Architecture

Security is a release-blocking requirement.

### Authorization

Implement authorization through suitable Laravel mechanisms:

- Gates
- Policies
- Middleware
- Registered authorization callbacks or resolvers
- Application-specific resource identifiers

Authorization must apply to:

- Preview
- Streaming
- Downloading
- Thumbnail generation
- File conversion
- Archive entry access
- Metadata access
- Cached derivative access

Re-evaluate authorization on protected requests.

A valid signed URL alone must not bypass required resource-level authorization.

Support explicitly configured capability-based share links as a separate access mode.

> **Note (implemented):** signed, expiring URLs carry the disk and path, and the gate is re-run on every request, so a leaked signed URL alone does not bypass the gate. Exception: with `stream.use_temporary_urls`, the browser fetches directly from the storage provider, and the gate runs only when the temporary URL is issued. Keep that expiry short (`stream.temporary_url_expiry`, default 5 minutes) and document the trade-off.

### File access protection

Implement:

- Path normalization
- Disk allowlists
- Path traversal prevention
- Safe filename handling
- Symlink considerations
- MIME validation
- Extension validation
- Hidden file protection
- Sensitive file restrictions
- Safe Content-Disposition headers
- Appropriate Content-Type headers
- X-Content-Type-Options protections

### XSS protection

- Escape metadata and file names.
- Sanitize untrusted HTML.
- Treat SVG as potentially active content.
- Sanitize Markdown output.
- Sandbox document rendering.
- Prevent unsafe URL schemes.
- Avoid unsafe DOM insertion.
- Prevent script execution in uploaded files.
- Avoid unsafe inline JavaScript where possible.

### SSRF protection

If remote URL support is implemented:

- Disable it by default.
- Restrict protocols.
- Support domain allowlists.
- Block private, loopback, link-local and reserved addresses.
- Block cloud metadata endpoints.
- Validate redirect destinations.
- Address DNS rebinding.
- Set connection and read timeouts.
- Restrict response size.
- Do not forward sensitive credentials to arbitrary hosts.

### External viewers

External services must be opt-in only.

Before enabling external viewing, document:

- What file URL or data is shared.
- Privacy implications.
- Authentication limitations.
- Third-party service dependencies.

Never silently send private documents or signed private URLs to external viewers.

### Watermarking

Support optional watermarks using:

- User name
- User email
- Organization
- Timestamp
- Custom text

Document that client-side watermarks and disabled download controls cannot prevent screenshots, browser inspection or determined copying.

### Logging

Support optional events or logging for:

- Preview opened
- File downloaded
- Authorization denied
- Renderer failed
- Conversion completed
- Unsupported file requested

Do not log:

- File contents
- Sensitive tokens
- Signed URL credentials
- Private storage credentials
- Unnecessary personal information

Avoid database dependencies for core logging.

---

## 28. Performance and Large File Handling

Optimize backend and frontend performance.

Implement where appropriate:

- Streaming responses
- HTTP range requests
- Lazy rendering
- Virtualized lists
- Progressive rendering
- Chunked parsing
- Web workers
- Code splitting
- Asset lazy loading
- Metadata caching
- Preview caching
- Thumbnail caching
- Conditional HTTP requests
- ETag support
- Resource cleanup

Avoid:

- Loading entire large files into PHP memory.
- Converting large files synchronously without limits.
- Loading all renderer libraries on every preview.
- Repeatedly fetching identical metadata.
- Rendering thousands of spreadsheet cells simultaneously.
- Creating unnecessary DOM nodes.
- Unbounded archive extraction.
- Unbounded browser resource consumption.

Establish measurable performance budgets based on the repository baseline.

Measure:

- Core JavaScript bundle size
- Renderer-specific bundle sizes
- Initial viewer load
- Time to first preview
- PHP peak memory
- Browser memory where measurable
- Large PDF behavior
- Large CSV behavior
- Large spreadsheet behavior
- Multiple viewer instances
- Mobile responsiveness

Use representative fixtures and repeatable benchmarks.

Document test hardware, environment and methodology.

Do not invent benchmark results.

---

## 29. Optional Conversion Engine

> **Status (2026-12-10): done.** Off by default; LibreOffice, FFmpeg and ImageMagick converters behind `Contracts\Converter`, with the security requirements below implemented (network isolation is the operator's `command_prefix`/container). Licensing: the programs are installed separately and not bundled (LibreOffice MPL-2.0, FFmpeg LGPL/GPL by build, ImageMagick Apache-2.0-style, poppler GPL).

Design an optional conversion architecture for formats that are not reliably supported by native or client-side rendering.

Potential conversion providers:

- LibreOffice headless
- FFmpeg
- ImageMagick
- libvips
- Approved custom conversion services

Evaluate licensing, maintenance and deployment requirements.

Support a configurable conversion contract.

Implement where appropriate:

- Document-to-PDF conversion
- Presentation-to-PDF conversion
- Legacy document conversion
- Image format conversion
- Thumbnail generation
- Optional media transcoding

Conversion must be disabled by default.

Security requirements:

- No unsafe shell command interpolation.
- Explicit command argument handling.
- Isolated temporary directories.
- Network isolation where practical.
- Process timeouts.
- CPU and memory limits.
- File size limits.
- Cleanup after completion or failure.
- Protection against malicious documents.
- Authorization on converted files.
- Cache isolation between users or tenants when required.

Queue-based conversion may be provided as an optional feature.

Do not require queue workers for native preview functionality.

If required conversion software is unavailable, display a useful fallback rather than failing the application.

---

## 30. Thumbnail Generation and Gallery Mode

> **Status (2026-12-10): done.** Image, PDF, video-poster and document thumbnails, cached per source version and served behind the source's gate; gallery mode with lazy thumbnails, keyboard navigation and previous/next. Touch swipe between files was added on 2026-12-11: the gallery listens inside each file's frame and ignores swipes the viewer owns (slides, 3D, maps, zoomed images, sideways scrolling, pinch zoom).

Implement a configurable thumbnail and gallery system.

Potential capabilities:

- Image thumbnails
- PDF first-page thumbnails
- Video poster images
- Document preview thumbnails
- File-type placeholder icons
- Previous/next file navigation
- Mixed file-type galleries
- Lazy thumbnail loading
- Keyboard navigation
- Touch gestures

Thumbnail generation must respect access permissions.

Ensure cached thumbnails cannot expose private source files to unauthorized users.

Cache keys must consider source identity, modification time, renderer version and relevant transformation options.

Provide safe cache invalidation.

---

## 31. Events and Extensibility

Provide useful Laravel events.

Consider:

```text
PreviewRequested
PreviewAuthorized
PreviewDenied
PreviewOpened
FileStreamed
FileDownloaded
RendererResolved
RendererFailed
ConversionStarted
ConversionCompleted
ConversionFailed
ThumbnailGenerated
```

Provide frontend events where useful:

```text
viewer:ready
viewer:loading
viewer:loaded
viewer:error
viewer:close
viewer:destroy
viewer:page-change
viewer:zoom-change
viewer:file-change
```

Document event payloads.

Avoid exposing sensitive data through event payloads.

Allow applications to integrate analytics, audit logs and custom UI without modifying core package code.

Do not introduce unnecessary persistent event logging.

---

## 32. Framework and Ecosystem Integrations

Make the core package framework-independent on the frontend.

Provide verified examples for:

- Standard Laravel Blade
- Livewire
- Inertia with Vue
- Inertia with React
- Filament
- Laravel Nova

Examples should cover:

- Full-page preview
- Embedded preview
- Modal preview
- Private file preview
- File manager integration
- Custom toolbar options
- Authorization

Dedicated integration packages may be created later if there is a genuine need.

Avoid adding mandatory framework dependencies to the core package.

Clearly distinguish fully tested integrations from illustrative integration examples.

---

## 33. Internationalization

> **Status (2026-12-11): done.** Every interface string goes through Laravel's translator; the 10 most-spoken languages ship (en, zh_CN, hi, es, ar, fr, bn, pt_BR, ru, id), with closest-locale matching and right-to-left layout. `TranslationsTest` enforces complete files with matching placeholders. Counts use the browser's plural rules (`FileViewerUI.plural()`, CLDR categories), so Russian and Arabic get correct forms; strings drawn inside third-party libraries (for example Luckysheet menus) stay in English.

Implement multilingual support through Laravel translations.

Provide translations for:

- Toolbar labels
- Loading messages
- Error messages
- File details
- Unsupported file messages
- Download labels
- Navigation
- Accessibility announcements

Provide English as the default language.

Consider Hindi and additional languages where accurate translations are available.

Support:

- Application locale
- Viewer-level locale override
- Custom translation files
- Locale-sensitive numbers and dates
- RTL layout compatibility where feasible

Avoid hardcoded user-facing strings in JavaScript or Blade templates.

---

## 34. Optional AI Features and Future Roadmap

> **Decisions on the items left out of 3.0 (2026-12-11).** Done in 3.0: gallery swipe and plural forms. Future (3.x, if users ask): Draco/KTX2-compressed 3D models (WASM decoders, loaded only when needed); TAR and GZ listings in the archive viewer (a good first issue); `.ai` files that are PDF-compatible shown by the PDF viewer; an AI add-on as a separate, opt-in package (summaries, document Q&A) so the core stays private by default. Kept out of the core: RAR and 7z listings (licensing and native tools), EPS (needs Ghostscript), DWG (closed format; DXF could be a community renderer plugin), DICOM (patient data and clinical expectations; a separate add-on at most). Reasons in `docs/research/tier-d.md`.

> **Status (2026-12-10): documented as a future extension** (`docs/research/tier-d.md`), as this section allows: none of it can be properly tested without choosing a provider, and nothing is added to the core.

Evaluate AI capabilities as a separate, optional extension.

Potential features:

- OCR
- Document text extraction
- Document summarization
- Ask questions about documents
- Translation
- Invoice information extraction
- Document classification
- Image descriptions
- Semantic search

Consider local models and BYOK providers.

Do not introduce AI dependencies into the core package.

Do not automatically send documents to external AI services.

Require explicit application configuration and appropriate authorization before processing sensitive files.

AI features are lower priority than stable rendering, security, performance and developer experience.

Implement only if the core release is complete and the optional feature can be properly tested. Otherwise, document it as a future extension.

---

## 35. Automated Testing

Build a comprehensive automated testing strategy.

Use appropriate tools such as:

- PHPUnit or Pest
- Orchestra Testbench
- Playwright
- Vitest
- PHPStan/Larastan
- Laravel Pint
- ESLint
- TypeScript compiler
- Prettier

Evaluate existing repository conventions before selecting or adding tools.

### Unit tests

Cover:

- MIME detection
- MIME normalization
- Extension resolution
- Renderer registration
- Renderer priority
- Renderer fallback
- File metadata
- File size formatting
- Configuration resolution
- Toolbar capabilities
- URL generation
- Path normalization
- File source resolution
- Security validators

### Feature tests

Cover:

- Package installation
- Auto-discovery
- Service provider
- Facade
- Existing show() API
- New fluent API
- Blade component
- Published configuration
- Published assets
- Public file preview
- Private file preview
- Missing files
- Unsupported files
- Invalid storage disks
- Authorization failures
- Authorized streaming
- Unauthorized streaming
- Download permissions
- Expired signed URLs
- Invalid signatures
- Range requests
- Gallery mode
- Multiple viewer instances

### Security tests

Cover:

- Path traversal
- Encoded traversal
- Unauthorized cross-user file access
- Cross-tenant file access
- File URL substitution
- Signed URL manipulation
- Expired links
- Unsafe file names
- XSS in metadata
- Unsafe SVG
- Unsafe HTML
- Unsafe Markdown
- Remote URL restrictions
- SSRF protection
- Archive traversal
- Archive decompression limits
- Sensitive file restrictions
- Unsafe conversion arguments

Use harmless controlled test fixtures.

### Browser tests

Cover:

- PDF rendering
- PDF page navigation
- PDF search
- Image zoom
- Spreadsheet preview
- CSV preview
- DOCX preview
- Presentation preview
- Code viewer
- JSON viewer
- Markdown preview
- Audio player
- Video player
- Archive explorer
- 3D viewer where implemented
- Light and dark themes
- Fullscreen
- Modal viewer
- Gallery navigation
- Mobile layout
- Keyboard navigation
- Viewer disposal
- Error states

### Browser compatibility

Test Chromium, Firefox and WebKit where feasible.

### File fixtures

Create or obtain legally redistributable test files for implemented formats.

Include:

- Normal files
- Empty files
- Corrupted files
- Large files
- Complex documents
- Password-protected PDFs
- Unicode filenames
- Filenames containing spaces
- Invalid extensions
- MIME mismatches
- Multiple spreadsheet worksheets
- Large CSV datasets
- Nested archives

Do not include private customer documents or copyrighted files without permission.

### Coverage

Establish meaningful test coverage targets.

Aim for at least 85% backend coverage where practical, with stronger coverage for critical security and authorization paths.

Do not increase meaningless coverage by testing trivial implementation details.

Document actual measured coverage.

---

## 36. Code Quality and Engineering Standards

Implement a consistent coding standard.

### PHP

- PSR-12
- Laravel conventions
- Strict typing where appropriate
- Explicit return types
- Typed properties
- Meaningful names
- Small focused methods
- Dependency injection
- Clear exception handling

### JavaScript and TypeScript

- Strict TypeScript where practical
- Modular implementation
- Consistent formatting
- No unsafe use of dynamic HTML
- Explicit lifecycle management
- Proper cleanup
- Accessible interactions

### Quality tools

Configure appropriate tools:

- Laravel Pint
- PHPStan
- Larastan
- ESLint
- Prettier
- TypeScript checks
- Composer validation
- Dependency auditing

Avoid adding tools that duplicate existing checks unnecessarily.

Provide reproducible development commands.

Ensure the repository contains no debug statements, commented-out obsolete implementations, unnecessary binary files or accidental secrets.

---

## 37. CI/CD and GitHub Actions

Create a complete GitHub Actions setup.

Suggested workflows:

```text
.github/workflows/
  tests.yml
  code-quality.yml
  frontend.yml
  browser-tests.yml
  security.yml
  release.yml
```

Consolidate workflows where beneficial.

### PHP CI

- Test valid PHP/Laravel version combinations.
- Test supported dependency ranges.
- Include lowest-supported dependencies where feasible.
- Validate Composer configuration.
- Run unit and feature tests.
- Run static analysis.
- Run formatting checks.

### Frontend CI

- Install locked dependencies.
- Run lint checks.
- Run TypeScript checks.
- Run frontend tests.
- Build production assets.
- Verify required compiled assets.

### Browser CI

- Run browser integration tests.
- Upload screenshots or traces on failure.
- Test representative desktop and mobile viewports.

### Security CI

- Composer dependency audit.
- JavaScript dependency audit.
- Secret scanning where available.
- Dependency update configuration.
- License review where feasible.

Use minimal GitHub Actions permissions.

Do not run untrusted pull request code with privileged credentials.

Pin third-party actions appropriately.

### Release workflow

Prepare a release workflow that supports:

- Version validation
- Test execution
- Asset generation
- Changelog validation
- Release artifact verification
- GitHub release preparation

Do not create or publish the actual v3.0.0 release without explicit maintainer approval.

---

## 38. Artisan Commands

Consider developer-friendly commands such as:

```bash
php artisan file-viewer:install
php artisan file-viewer:doctor
php artisan file-viewer:formats
php artisan file-viewer:clear-cache
```

### Install command

Where implemented:

- Publish configuration.
- Publish production assets.
- Optionally publish views.
- Detect missing mandatory requirements.
- Provide clear completion messages.

### Doctor command

Check:

- PHP version
- Laravel version
- Package configuration
- Published assets
- Available renderers
- Storage disk configuration
- Optional conversion dependencies
- Required PHP extensions

Do not expose credentials.

### Formats command

Display:

- File extension
- MIME type
- Renderer
- Capability status
- Optional requirements

### Cache command

Clear only package-owned cache entries and files.

Never delete unrelated application cache or storage files.

Commands must be useful and tested, not merely placeholders.

---

## 39. Documentation Website and Demo

> **Status (2026-12-10): done without a separate site.** The README covers every listed topic, with framework examples in `docs/integrations.md`; the workbench demo (`composer serve`) covers every viewer, gallery, modal, dark theme, embedding and the unsupported-file fallback. A static site was judged unnecessary for now (see `docs/research/tier-d.md`). README screenshots (`docs/screenshots/`) are captured from the demo.

Improve the existing README substantially.

Include:

- Product overview
- Installation
- Quick start
- Screenshots
- Supported file formats
- Feature matrix
- Private file handling
- Configuration
- Viewer modes
- Custom renderers
- Framework integrations
- Security considerations
- Performance guidance
- Troubleshooting
- Migration from previous versions
- Contribution guidelines
- License information

Create a runnable demonstration application or example environment.

The demo should include:

- PDF viewer
- Image viewer
- Word viewer
- Spreadsheet viewer
- Presentation viewer
- CSV viewer
- JSON viewer
- Markdown viewer
- Code viewer
- Audio viewer
- Video viewer
- Archive explorer
- 3D viewer where implemented
- Gallery mode
- Modal mode
- Dark theme
- Embedded preview
- Unsupported file fallback

Provide sample files that are safe and redistributable.

Consider a static documentation site using VitePress, Docusaurus or a simpler suitable solution.

Do not overengineer the documentation platform.

Create updated screenshots from the actual implemented interface.

Do not use fabricated screenshots as evidence of completed features.

Provide a visually polished GitHub README suitable for an established open-source package.

---

## 40. Backward Compatibility and Migration

Review existing package versions, public classes, facades, routes, configuration, views and asset publishing conventions.

Preserve where feasible:

- Composer package name
- Existing namespace
- Existing facade aliases
- Existing show() method
- Existing named parameters
- Existing configuration keys
- Existing publishing tags
- Existing view override conventions

If an existing behavior introduces a security risk, prioritize security and provide a documented migration path.

Implement compatibility wrappers or deprecation notices where appropriate.

Create:

```text
UPGRADING.md
```

> **Correction:** one migration guide only, the root `UPGRADING.md` (it already exists for 2.x → 3.0). See the note in section 4.

Include:

- Supported upgrade paths
- Breaking changes
- Deprecated APIs
- Removed dependencies
- Configuration changes
- Route changes
- Authorization changes
- Storage behavior changes
- Asset publishing changes
- Before-and-after code examples
- Troubleshooting
- Rollback guidance

Do not silently retain insecure behavior solely for compatibility.

---

## 41. Implementation Priorities

Execute development in the following order.

### Phase 0 — Repository baseline and research

**Status: done.** Audit findings and fixes are in `CHANGELOG.md` and `docs/IMPLEMENTATION_STATUS.md`.

- Inspect repository.
- Verify release history.
- Review existing functionality.
- Run existing tests.
- Research dependencies.
- Prepare audit.
- Prepare architecture.
- Create task tracker.

### Phase 1 — Secure foundation

**Status: done** (see section 0.1), including the disk allowlist (`security.allowed_disks`).

- Refactor core architecture.
- Create file source abstraction.
- Create renderer registry.
- Implement reliable MIME resolution.
- Implement authorization.
- Implement secure streaming.
- Implement safe fallback behavior.
- Preserve legacy API where possible.
- Add foundational tests.

### Phase 2 — Modern frontend

**Status: done.** Shared shell, themes, toolbar, states, responsive layout, modal and embedded modes (`window.FileViewer`, `<dialog>` with focus return), frontend events and the TypeScript + Vite build (`build/file-viewer`) are in place.

- Introduce frontend build tooling.
- Build shared viewer layout.
- Implement toolbar system.
- Implement light and dark themes.
- Implement responsive layout.
- Implement modal and embedded modes.
- Implement accessibility foundations.
- Implement renderer lifecycle.

### Phase 3 — Core renderers

**Status: done.** All ten renderers have their Tier A features; Tier B polish (PDF outline/print, spreadsheet table view, XML tree, log viewer) is done too.

Prioritize:

1. PDF
2. Images
3. Text and source code
4. JSON and XML
5. CSV
6. Excel
7. DOCX
8. PPTX
9. Audio
10. Video

Ensure previously supported file types retain working functionality or have a clearly documented migration path.

### Phase 4 — Advanced features

**Status: done (2026-12-11).** Gallery mode, archive explorer, Markdown, events, thumbnails, conversion adapters, remote URLs, 3D models, email, EPUB and maps are done. AI, EPS, CAD and medical formats were researched and not implemented (`docs/research/tier-d.md`).

- Gallery mode
- Thumbnail generation
- Archive explorer
- Markdown
- 3D models
- Additional formats
- Optional conversion adapters
- Events and plugin extensions

### Phase 5 — Ecosystem and documentation

**Status: done (2026-12-11).** README, CHANGELOG, UPGRADING, SECURITY, CONTRIBUTING, AGENTS.md, framework examples (`docs/integrations.md`), 14 guides in `docs/guide/`, and `docs/ARCHITECTURE.md`, `DEPENDENCIES.md`, `PERFORMANCE.md` and `TESTING.md`. No separate website (section 39).

- Blade integration
- Livewire examples
- Inertia examples
- Filament examples
- Nova examples
- API reference
- Demo application
- Migration guide
- Documentation improvements

### Phase 6 — Testing and stabilization

**Status: partly done.** PHPUnit suite, CI matrix, PHPStan level 6 (Larastan) and the TypeScript check run in CI; WebKit was verified locally. Browser tests (Playwright: Chromium, Firefox, WebKit, iPhone profile) and PHP line coverage (PCOV, `coverage` job) run in CI. No coverage threshold is enforced yet: set one after the first measured run.

- Complete automated tests.
- Run compatibility matrix.
- Run security tests.
- Run browser tests.
- Fix regressions.
- Review accessibility.
- Measure performance.
- Audit dependencies.
- Remove unused assets.
- Review package distribution.

### Phase 7 — Release preparation

**Status: pending.** Tag, GitHub release and Packagist update are maintainer actions (section 3).

- Finalize version strategy.
- Update CHANGELOG.md.
- Prepare migration documentation.
- Prepare release notes.
- Verify Composer installation.
- Verify production assets.
- Verify CI workflows.
- Complete release checklist.
- Prepare release candidate.

Prioritize quality over feature count.

If a feature cannot be implemented reliably, move it to the documented backlog instead of adding incomplete or insecure functionality.

---

## 42. Acceptance Criteria

Laravel File Viewer v3.0.0 is ready for maintainer review only when the following requirements are satisfied.

### Core package

- Installs successfully using Composer.
- Supports verified Laravel and PHP combinations.
- Auto-discovery works.
- Existing public API works or has a documented migration path.
- New public API works.
- Renderer registration works.
- Configuration works.
- Production assets are included.
- Basic usage does not require Node.js or a database.

### Rendering

- Core file formats are previewed successfully.
- Unsupported formats display useful fallback states.
- Corrupted files fail gracefully.
- File capabilities are documented accurately.
- No unsupported format is falsely advertised.

### Security

- Private files require appropriate authorization.
- Protected preview and download routes enforce access checks.
- Path traversal protections are tested.
- Sensitive file restrictions are enforced.
- External viewers are disabled by default.
- Remote URL access is disabled by default.
- Active untrusted content is not executed.
- No unresolved critical security findings remain.

### User experience

- Responsive layout works.
- Light and dark modes work.
- Contextual toolbars work.
- Keyboard navigation works.
- Loading and error states work.
- Fullscreen works where supported.
- Modal and embedded viewer modes work.
- Multiple viewer instances do not conflict.

### Quality

- Required automated tests pass.
- Static analysis passes at the established level.
- Frontend build passes.
- Formatting checks pass.
- Dependency issues are resolved or documented.
- Performance benchmarks are documented.
- Major regressions are resolved.

### Documentation

- README is complete.
- Supported format matrix is accurate.
- Configuration reference is complete.
- API examples are verified.
- Migration guide is complete.
- Security guidance is complete.
- Demo application is runnable.

### Release

- v3.0.0 does not conflict with existing versions.
- Changelog is complete.
- Release notes are prepared.
- Release checklist is complete.
- Package installation is verified from a clean environment.
- Actual release publishing remains subject to maintainer approval.

---

## 43. Release Notes Preparation

Prepare professional release notes for:

# Laravel File Viewer v3.0.0

## One Package. Every File.

Include:

- Release overview
- Major new features
- Architecture improvements
- Security improvements
- UI/UX improvements
- New renderer capabilities
- Performance improvements
- Developer experience improvements
- Supported Laravel versions
- Supported PHP versions
- Breaking changes
- Deprecated features
- Upgrade instructions
- Known limitations
- Future roadmap
- Contributor acknowledgments

Only include features that have actually been implemented and verified.

Prepare a GitHub release draft and proposed Packagist publishing instructions, but do not publish automatically.

Use semantic versioning.

Verify whether the project uses Git tags rather than a hardcoded Composer version field.

Do not add a Composer version field unnecessarily.

---

## 44. Final Technical Report

At the end of development, provide a comprehensive final report containing:

### Executive summary

- What was improved.
- What was implemented.
- What was preserved.
- What remains incomplete.

### Architecture

- Old architecture versus new architecture.
- Major design decisions.
- Public API changes.
- New extension points.

### Features

- Implemented features.
- Verified file formats.
- Optional features.
- Unsupported formats.
- Deferred functionality.

### Security

- Confirmed original findings.
- Fixes implemented.
- Security tests.
- Remaining risks.
- Operational recommendations.

### Performance

- Baseline measurements.
- Final measurements.
- Bundle size comparison.
- Memory usage comparison.
- Known performance limitations.

### Testing

- Tests added.
- Tests executed.
- Tests passed.
- Tests failed.
- Tests skipped.
- Coverage.
- PHP/Laravel compatibility matrix.
- Browser compatibility results.

### Repository changes

- Files created.
- Files modified.
- Files removed.
- Dependencies added.
- Dependencies removed.
- Git branch.
- Commit summary.

### Release readiness

- Release blockers.
- Remaining tasks.
- Required manual verification.
- Required maintainer approvals.
- Recommended release candidate status.

Do not report the package as production-ready if release-blocking requirements remain incomplete.

---

## 45. Definition of Done

A task is complete only when:

1. Implementation is present.
2. Relevant tests have been added.
3. Relevant tests have been executed.
4. Security implications have been considered.
5. Performance implications have been considered.
6. Documentation is updated.
7. Known limitations are documented.
8. No unrelated functionality is broken.
9. Implementation status is updated.
10. The change meets its acceptance criteria.

Avoid placeholders, mock-only implementations and non-functional UI controls.

If an optional feature remains incomplete, disable it and document the limitation.

Never hide failing tests or remove security checks merely to make the test suite pass.

---

## 46. Final Execution Instructions

Start now.

First inspect the repository, current branch, existing versions, project structure, source code, frontend assets, configuration and test setup.

Then:

1. Establish the baseline.
2. Perform the complete technical audit.
3. Research the necessary technologies.
4. Create the architecture and implementation roadmap.
5. Create persistent progress documentation.
6. Implement the secure foundation.
7. Implement the modern viewer interface.
8. Implement and improve renderers.
9. Implement the new developer APIs.
10. Add automated tests.
11. Execute all available quality checks.
12. Fix regressions.
13. Complete documentation.
14. Prepare the v3.0.0 release candidate.
15. Produce the final technical report.

Continue autonomously through the milestones.

Do not stop after a repository review, plan, mockup or partial implementation.

If context limits or execution limits require multiple sessions, maintain complete progress in `docs/IMPLEMENTATION_STATUS.md`, so the next session can resume from the first incomplete task.

Prioritize security, reliability, performance and developer experience over maximizing the number of features.

The final deliverable must be a working, maintainable, tested, documented open-source Laravel package prepared for the Laravel File Viewer v3.0.0 major release.

Do not publish the release until the maintainer explicitly approves it.