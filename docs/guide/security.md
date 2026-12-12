[← Documentation](../README.md)

# Security and authorization

What protects a preview, what you need to set up, and what the package never does.

## Signed, expiring URLs

Every URL the package generates (preview page, file stream, downloads, thumbnails, document frames) is signed with your `APP_KEY` and expires after `url_expiry` minutes (60 by default; per preview with `->expiresIn()`). Nobody can change the path, disk or display options in a link, or use a link forever.

A signed link still works for **anyone who has it** until it expires. To make access depend on who is asking, add a gate.

> [!TIP]
> For sensitive files (contracts, medical or HR documents), use a short expiry such as 5 minutes: `FILE_VIEWER_URL_EXPIRY=5`, or `->expiresIn(5)` per preview. The preview page signs fresh URLs every time it loads, so signed-in users don't notice, and a leaked link stops working quickly.

## Authorization gate

```php
// AppServiceProvider::boot()
use Illuminate\Support\Facades\Gate;

Gate::define('view-file', function (?User $user, string $disk, string $path) {
    return $user !== null && $user->canSeeFile($disk, $path);
});
```

```env
FILE_VIEWER_GATE=view-file
```

The gate runs when the preview is rendered **and on every file, preview, frame and thumbnail request**, so revoked access takes effect at once, even for links that were already shared.

- Make `$user` nullable, or Laravel skips the gate for guests and denies them.
- The package routes use the `web` middleware group (`routes.middleware`), so the session user is available. If you change the group, keep one that starts the session.
- Remote URLs reach the gate as disk `'@remote'` with the full URL as the path, for the first URL and every redirect.
- Converted copies and thumbnails are served only after the original file's gate passes.

Still authorize in your own controller before rendering, as you would for any page: the gate protects the file, your controller protects your page.

## Path and file rules

These always apply, on every disk:

| Rule | Config |
|---|---|
| Paths with `..` or null bytes are refused (backslashes count as separators) | always |
| Segments starting with a dot (`.env`, `.git/config`) are refused | `security.deny_hidden_files` (default `true`) |
| Secret-looking extensions are never served: `env`, `pem`, `key`, `p12`, `pfx`, `jks`, `keystore`, `kdbx`, `ppk` | `security.denied_extensions` |
| Only listed disks can be previewed | `security.allowed_disks` (empty = all) |

Refused requests answer 404 (or 403 for the gate) and dispatch a `PreviewDenied` [event](events.md) with the reason.

## Nothing leaves your server unless you allow it

Every viewer script, style and font ships with the package. By default:

| Feature | Default | When turned on |
|---|---|---|
| Google Docs viewer fallback (`google_viewer_fallback`) | off | Unsupported files are sent to Google's viewer; the file URL must be public |
| PowerPoint Google Fonts (`pptx.google_fonts`) | off | Viewers' browsers request fonts from Google |
| Map tiles (`maps.tiles`) | none | Viewers' browsers request tiles for the file's area from your tile provider |
| Email remote images | blocked | Loaded only when the user clicks "Show images" |
| EPUB and 3D external resources | always blocked | |

## Untrusted content

Previewed files may come from anyone, so viewers treat them as hostile:

- **Email and EPUB HTML** is sanitized with DOMPurify and shown in sandboxed frames without scripts, with a restrictive Content-Security-Policy. **Markdown** is sanitized with DOMPurify before it is shown.
- **DOCX and ODF** render inside sandboxed frames served from signed routes.
- **PDF.js** runs with `isEvalSupported: false` (CVE-2024-4367).
- **SVG** is shown through an `<img>` tag, where its scripts never run.
- **ZIP archives** are listed in the browser and never extracted on the server; size and entry limits apply (`archive.*`).
- **Conversion** programs run without a shell, with fixed input names, in a private temporary folder, with a timeout and size limits. See [Conversion](conversion-and-thumbnails.md#how-conversion-is-isolated).

## Deterrents are not access control

Hiding the download button, disabling printing and adding a watermark make casual sharing harder and leave a trace on screenshots. They cannot stop a user who can view a file from copying it. Use them together with the gate, not instead of it.

## Audit trail

Listen to `PreviewOpened`, `FileStreamed`, `FileDownloaded` and `PreviewDenied` to log who saw what. See [Events](events.md). Event payloads never contain signed URLs.

## Reporting a vulnerability

Please email the maintainer instead of opening a public issue. See [SECURITY.md](../../SECURITY.md).

Next: [Supported formats](formats.md)
