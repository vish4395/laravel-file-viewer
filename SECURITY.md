# Security Policy

## Supported versions

| Version | Supported |
|---------|-----------|
| 3.x     | Yes       |
| 2.x     | Critical fixes only, best effort |
| < 2.0   | No        |

## Reporting a vulnerability

Please email **vishal@newai.in** instead of opening a public issue. Include the package version, Laravel and PHP versions, and steps to reproduce.

## Security model

- Files are served through package routes that are **signed** with the application key and **expire** (`url_expiry`, 60 minutes by default). Changing any parameter invalidates the signature.
- A signed URL works for anyone who has it until it expires. To re-check access on every request, set `authorization.gate`; the gate runs when the preview renders and on every file and preview request.
- Paths containing `..`, null bytes, hidden segments (`.env`, `.git/…`) or denied extensions (`security.denied_extensions`) are refused on every disk.
- Every streamed file except passive types (raster images, audio, video, PDF, plain text, CSV) is sent with `Content-Security-Policy: sandbox` and `X-Content-Type-Options: nosniff`, so opening the file URL directly cannot run scripts on your domain. ODF documents render in a sandboxed iframe without same-origin access. Text and CSV content is inserted as text, never as HTML.
- Document renderers are treated as untrusted. Spreadsheets (Luckysheet) run in an opaque-origin sandboxed frame. Word documents render off-page and are sanitized with DOMPurify, with embedded HTML disabled. PowerPoint slide HTML is sanitized with DOMPurify, and embedded fonts are registered under private names. Markdown is sanitized with DOMPurify. pdf.js runs with `isEvalSupported: false`. Remote images and media inside documents load only after the user consents or you opt in.
- Version 2.x and earlier versions of 3.0 previews were vulnerable to script injection from crafted DOCX, XLSX and PPTX files. Upgrade if users can upload documents.
- All viewer assets are self-hosted. No file or URL is sent to a third party unless you enable `google_viewer_fallback`, which shares the file URL with Google.
- Hiding the download button does not prevent downloading: anything the browser can display, the user can save.

### Remote URL sources

`LaravelFileViewer::remote()` makes the server fetch a URL, which is a classic server-side request
forgery (SSRF) risk, so it is off unless `remote.enabled` is true. When on, `Security\RemoteUrlGuard`
checks every URL and every redirect: http/https only, no credentials in the URL, allowed ports (80/443),
the optional host allowlist, and every DNS answer must be a public address (loopback, private,
link-local/cloud metadata, carrier-grade NAT, reserved, multicast and their IPv4-mapped/NAT64 forms are
refused). The cURL transport connects to the checked address (`CURLOPT_RESOLVE`), so DNS rebinding cannot
redirect it, with proxies and redirects disabled at the cURL level and TLS verified against the host
name. Bodies are relayed in chunks and cut off at `remote.max_size`. The response type comes from the
URL's extension, with `nosniff` and a sandbox CSP for active types, so a remote server cannot make its
file render as a page on your origin. Keep an allowlist of hosts when you can.

### Conversion and thumbnails

Converting untrusted files means feeding them to large native programs (LibreOffice, FFmpeg,
ImageMagick, poppler), so conversion is off by default. When on, programs run without a shell, with
fixed input names, in a private directory deleted afterwards, with a timeout, size limits and a minimal
environment. FFmpeg may only open the local input with one forced demuxer (no playlist formats);
ImageMagick reads with a coder forced from the extension and resource limits; LibreOffice uses a fresh
profile with macros disabled, untrusted links blocked and link updates off. These programs still have
bugs: run them with no network and limited CPU/memory (`conversion.command_prefix`, a separate user or a
container). Converted files and thumbnails are cached per source version and served only after the source
file's path rules and gate pass, with `Cache-Control: private`. Image thumbnails refuse images that decode
to more than `thumbnails.max_pixels` pixels.

### 3D models, email, EPUB and maps

- **3D models** load only data embedded in the file: every external reference (textures, `.bin` buffers,
  `.mtl` libraries) is replaced before any request is made, and models above `model.max_size` or
  `model.max_vertices` are not rendered.
- **Email** HTML is sanitized with DOMPurify (no scripts, forms, frames, event handlers or
  `javascript:` links) and shown in a sandboxed frame without `allow-scripts` and with a CSP that
  allows no scripts and, until the user asks, no remote images (tracking pixels, CSS images).
- **EPUB** chapters lose scripts, frames, forms, event handlers, `javascript:` links and every
  remote reference before rendering, get a strict CSP, and render with scripts disabled.
- **Maps** send no coordinates anywhere unless an operator sets `maps.tiles`; property values in
  popups and lists are inserted as text.

