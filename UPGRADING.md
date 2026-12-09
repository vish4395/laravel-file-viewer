# Upgrading

## From 2.x to 3.0

Requirements are unchanged: PHP 8.2+ and Laravel 11, 12 or 13. Existing `LaravelFileViewer::show(...)` calls keep working without code changes.

### Required steps

1. Update the package:

   ```bash
   composer require vish4395/laravel-file-viewer:^3.0
   ```

2. Republish the assets. Several asset folders moved or were removed (Luckysheet layout, WebODF, the old officeToHtml bundle), so a stale copy breaks the Excel and ODF viewers:

   ```bash
   php artisan file-viewer:install
   ```

   You may delete `public/vendor/laravel-file-viewer` first to drop files that no longer exist in the package.

3. If you published the views (`resources/views/vendor/laravel-file-viewer`), compare them with the package's views and re-apply your changes, or delete them to use the new ones. Every view changed in 3.0 (new shared interface), and the layout now loads `file-viewer/viewer.css` and `file-viewer/viewer.js`.

4. If you published the config, the new keys work with their defaults and don't need to be added. Compare with `config/config.php` in the package to see the new options.

### Behaviour changes to check

| Change | Before | After | If you need the old behaviour |
|---|---|---|---|
| Legacy `.doc`, `.xls`, `.ppt` | Sent to viewers that cannot read them (broken preview) | Download page | Enable `google_viewer_fallback`, or register a renderer |
| Images browsers cannot show (TIFF, HEIC, PSD, …) | Image viewer (broken image) | Download page | Register a renderer |
| RAR, TAR, GZIP | Empty details header | Download page with a download button | n/a |
| Paths with a segment starting with `.` (`.env`, `.well-known/…`) | Previewed | 404 | `security.deny_hidden_files => false` |
| Extensions `env`, `pem`, `key`, `p12`, `pfx`, `jks`, `keystore`, `kdbx`, `ppk` | Previewed | 404 | Edit `security.denied_extensions` |
| Paths containing `..` | Passed to the disk | 404 | n/a |
| Package routes | Closures without middleware | Controllers in the `web` group, all signed | `routes.middleware` |
| Download button | Same URL as the preview | Forces a download for streamed files | n/a |
| Viewer look | Tailwind header, per-viewer styles | New shared interface with light/dark/system themes | `ui.theme => 'light'`, `ui.theme_switcher => false` |
| `code_theme` default | `prism-tomorrow` | `auto` (follows light/dark mode) | `FILE_VIEWER_CODE_THEME=prism-tomorrow` |
| `pptx_slides_scale` | Fixed slide scale | Ignored: slides scale to fit | n/a |

Route names (`laravel-file-viewer.docx-frame`, `laravel-file-viewer.odf-frame`) and their signed `url` parameter are unchanged. The ODF frame also takes a signed `type` parameter.

### Optional: switch to private streaming

In 2.x you had to pass a public `fileUrl`. In 3.0 you can drop it, and the package streams the file through a signed, expiring URL:

```php
// 2.x
return LaravelFileViewer::show($name, $path, asset('storage/'.$path), 'public');

// 3.0: works for private disks too
return LaravelFileViewer::show($name, $path, null, 's3');
// or
return LaravelFileViewer::disk('s3')->file($path)->name($name)->render();
```

To check access on every request, set `authorization.gate` (see the README section "Private files and authorization").

### Rolling back

`composer require vish4395/laravel-file-viewer:^2.0`, then republish the assets with `php artisan vendor:publish --tag=assets --force` and restore any views you re-published.
