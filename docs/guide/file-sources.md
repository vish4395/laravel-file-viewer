[← Documentation](../README.md)

# File sources and storage

Where previews can come from and how the file reaches the browser.

| Source | API | Notes |
|---|---|---|
| Disk and path | `LaravelFileViewer::disk('s3')->file($path)` | Any Laravel disk. Checked by path rules, the disk allowlist and the gate |
| Upload or local file | `LaravelFileViewer::fromFile($request->file('doc'))` | Any `SplFileInfo`. Copied to a temporary disk |
| Your own identifiers | `LaravelFileViewer::find($document)` | Resolved by a callback or resolver class |
| Remote URL | `LaravelFileViewer::remote('https://…')` | **Off by default.** The server fetches and relays the file |
| Your own URL | `->url($publicUrl)` | The browser loads your URL directly; the package does not fetch it |

## Disks

Any disk in `config/filesystems.php` works: local, S3, Cloudflare R2, MinIO, DigitalOcean Spaces, SFTP, FTP, Azure, Google Cloud Storage or a custom Flysystem adapter.

Limit which disks can be previewed:

```env
FILE_VIEWER_ALLOWED_DISKS=documents,s3
```

An empty list (the default) allows every configured disk. Other disks get a 404.

### How files are served

| Disk | How |
|---|---|
| Local | `BinaryFileResponse` with range requests (video seeking), `ETag` and `Last-Modified` (304 replies) |
| Others | Streamed in chunks through PHP with `ETag`/`Last-Modified`, and range requests when the adapter's stream can seek |
| Others, with `stream.use_temporary_urls` | Redirect to the storage service's own short-lived URL (`stream.temporary_url_expiry` minutes, default 5) |

The temporary-URL redirect is the better choice for large videos **and large PDFs** on S3-like storage, because PHP does not relay the bytes. Streams from S3-style adapters usually can't seek, so through PHP the whole file is sent (`Accept-Ranges: none`) and a PHP worker is busy for the whole transfer; with the redirect, the storage service answers range requests itself, so PDF.js can load just the pages it needs. The bucket then needs a CORS rule that allows your app's origin, since the viewers fetch the file with JavaScript.

> [!NOTE]
> Local disks and the non-local code path (with Flysystem's in-memory adapter) are covered by the test suite. Real S3, R2, MinIO, SFTP, FTP, Azure and GCS have not been integration-tested; they go through the same Laravel filesystem API, so check your own setup.

## Uploads and local files

```php
public function preview(Request $request)
{
    $request->validate(['doc' => 'required|file|max:20480']);

    return LaravelFileViewer::fromFile($request->file('doc'))->render();
}
```

The file is copied as a stream to `sources.temporary_disk` (default `local`) under `sources.temporary_directory`, so the viewer can load it after the request ends. Pass a display name as the second argument: `fromFile($file, 'Contract.pdf')`.

Schedule the clean-up:

```php
// routes/console.php
Schedule::command('file-viewer:clear-cache')->hourly();
```

It deletes copies older than `sources.temporary_ttl` hours (24 by default). If you set `security.allowed_disks`, include the temporary disk.

## Your own identifiers

Register how your models map to files once:

```php
// AppServiceProvider::boot()
LaravelFileViewer::resolveFilesUsing(fn (Document $doc) => [
    'disk' => 's3',
    'path' => $doc->path,
    'name' => $doc->original_name,
]);
```

Then:

```php
return LaravelFileViewer::find($document)->render();
```

Or implement `Vish4395\LaravelFileViewer\Contracts\FileResolver` and set its class in `sources.resolver`.

## Remote URLs

For files on other servers that the browser cannot load directly (no CORS headers, or the other server is only reachable from yours).

```env
FILE_VIEWER_REMOTE_ENABLED=true
FILE_VIEWER_REMOTE_HOSTS=docs.example.com,*.cdn.example.com
```

```php
return LaravelFileViewer::remote('https://docs.example.com/files/report.pdf')->render();
```

Every URL and every redirect is checked before it is fetched:

- `http` and `https` only, no `user:password@`, ports 80 and 443 (`remote.allowed_ports`)
- the host must match `remote.allowed_hosts` when set (strongly recommended)
- the host must resolve **only** to public addresses: localhost, private networks, link-local, cloud metadata (`169.254.169.254`), carrier-grade NAT, numeric host tricks and their IPv6 forms are refused
- the connection goes to the exact address that was checked, so a DNS answer that changes in between cannot reach your internal network
- up to `remote.max_redirects` redirects (3), each checked again, including by the gate

The file is relayed in chunks (never loaded into memory), cut off at `remote.max_size` (50 MB), with a `remote.timeout` of 15 seconds. Its type comes from the extension, never from the remote server's claim alone. The [gate](security.md#authorization-gate) receives `'@remote'` as the disk and the URL as the path. Requires the `curl` PHP extension.

## Your own URL

```php
return LaravelFileViewer::disk('public')->file($path)->url(Storage::disk('public')->url($path))->render();
```

The browser loads the file from that URL directly. Use it for files already behind your own CDN. The viewers need the URL to allow your app's origin (CORS) when it is on another domain.

Next: [Security and authorization](security.md)
