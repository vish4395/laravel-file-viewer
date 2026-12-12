[← Documentation](../README.md)

# Troubleshooting

Start with:

```bash
php artisan file-viewer:doctor
```

and the browser's developer console on the preview page.

## The page is unstyled or a viewer never loads

The published assets are missing or older than the package.

```bash
php artisan file-viewer:install
```

Run it after every `composer update`. Behind a CDN or with long cache headers, purge `/vendor/laravel-file-viewer/`.

## 403 "Invalid signature"

- **`APP_URL` or the proxy.** Behind a load balancer or proxy, Laravel must know the real scheme and host, or the signature is computed for the wrong URL. Configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) and set `APP_URL`.
- **The link expired.** Increase `url_expiry` or `->expiresIn()`. A video that is paused longer than its URL lifetime cannot seek any more; reload the page.
- **`APP_KEY` changed** between generating and opening the link.
- **Something rewrote the query string** (a tracking parameter, a URL shortener). Signed URLs must arrive unchanged.

## 403 without "Invalid signature"

The [gate](security.md#authorization-gate) refused. Check that:

- `$user` is nullable in the gate if guests should get through;
- the routes still run in a middleware group with the session (`routes.middleware`), or `$user` is always `null`;
- your gate logic receives `($user, $disk, $path)`: the path is normalized (no leading slash, forward slashes).

Listen to `PreviewDenied` to see the reason.

## 404 "File not found"

- The path is relative to the disk root, not `storage/app/...`.
- The disk is not in `security.allowed_disks` (when set).
- The path has a hidden segment (`.something/`) or a denied extension (`.env`, `.key`, …).
- For `fromFile()` copies: the temporary copy was deleted by `file-viewer:clear-cache`.

## Files on S3 don't load with `use_temporary_urls`

The viewers fetch files with JavaScript, so the bucket needs a CORS rule for your app's origin, for `GET` and `HEAD`, exposing `Content-Length`, `Content-Range` and `Accept-Ranges`. Without `use_temporary_urls`, files stream through your app and no CORS is needed.

## Videos can't seek

Local disks support range requests. Other disks support them when the storage adapter's stream can seek; otherwise use `stream.use_temporary_urls`. Some formats also play only if the browser has the codec: convert them with [FFmpeg](conversion-and-thumbnails.md).

## A DOC, XLS or PPT shows the download page

Old binary Office formats need [conversion](conversion-and-thumbnails.md) with LibreOffice. Check `FILE_VIEWER_CONVERSION=true` and that `file-viewer:doctor` finds `soffice`.

## Conversion is slow or times out

The first conversion of a file can take several seconds (LibreOffice starts up each time). Turn on `FILE_VIEWER_CONVERSION_QUEUE=true` with a queue worker, and raise `conversion.timeout` for large files. Later views use the cache.

## Content-Security-Policy errors

The viewer pages use inline scripts and styles, web workers and `blob:`/`data:` URLs, all from your own origin. If your app adds a strict Content-Security-Policy to every response, either leave the package routes out of it (they run in the `routes.middleware` group, so you can give them their own group), or allow those sources there. External hosts are needed only if you turned on Google Fonts (`fonts.googleapis.com`, `fonts.gstatic.com`) or map tiles (your tile host).

Draco-compressed 3D models additionally compile WebAssembly in a worker, which a strict policy blocks unless `script-src` also allows `'wasm-unsafe-eval'` (for example `script-src 'self' 'wasm-unsafe-eval'`). That allowance is only needed on the 3D preview route. If you cannot allow it, set `model.draco` to `false` and Draco models show the error state instead.

## Thumbnails return 404

That is the expected answer when no thumbnail can be made: show an icon. For PDFs, videos and documents, conversion must be on and `pdftoppm`, FFmpeg or LibreOffice installed. With `conversion.queue`, the first request queues the work and the thumbnail appears once the job has run.

## Still stuck?

[Open an issue](https://github.com/vish4395/laravel-file-viewer/issues) with the `file-viewer:doctor` output, the file type, the disk driver and any console errors. Never paste signed URLs: they grant access to the file.
