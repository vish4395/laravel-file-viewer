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

