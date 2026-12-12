[← Documentation](../README.md)

# Configuration reference

Publish the config file with:

```bash
php artisan file-viewer:install --config
```

It is written to `config/laravel-file-viewer.php`. Most options also have an environment variable, so you rarely need to publish it. Options not in your published file use the package defaults.

## General

| Key | Env | Default | Description |
|---|---|---|---|
| `default_disk` | `FILE_VIEWER_DISK` | `public` | Disk used when none is given |
| `url_expiry` | `FILE_VIEWER_URL_EXPIRY` | `60` | Minutes signed URLs stay valid. A video can only be seeked while its URL is valid |
| `google_viewer_fallback` | `FILE_VIEWER_GOOGLE_FALLBACK` | `false` | Send unsupported files to the Google Docs viewer (shares the URL with Google; needs a public URL) |

## Routes

| Key | Env | Default | Description |
|---|---|---|---|
| `routes.prefix` | `FILE_VIEWER_ROUTE_PREFIX` | `laravel-file-viewer` | URL prefix of the package routes |
| `routes.middleware` | | `['web']` | Middleware group; `signed` is always added. Keep one that starts the session if you use a gate |

Route names (`laravel-file-viewer.file`, `.preview`, `.docx-frame`, `.odf-frame`, `.thumbnail`, `.remote`) are stable public API.

## Security

| Key | Env | Default | Description |
|---|---|---|---|
| `authorization.gate` | `FILE_VIEWER_GATE` | `null` | Gate ability checked on every request: `($user, string $disk, string $path)` |
| `security.allowed_disks` | `FILE_VIEWER_ALLOWED_DISKS` (comma-separated) | `[]` | Disks that may be previewed; empty allows all |
| `security.deny_hidden_files` | | `true` | Refuse dot-files and dot-directories |
| `security.denied_extensions` | | `env, pem, key, p12, pfx, jks, keystore, kdbx, ppk` | Never served |

## Streaming

| Key | Env | Default | Description |
|---|---|---|---|
| `stream.use_temporary_urls` | `FILE_VIEWER_USE_TEMPORARY_URLS` | `false` | On S3-like disks, redirect to the service's temporary URL instead of streaming through PHP (needs CORS) |
| `stream.temporary_url_expiry` | | `5` | Minutes those temporary URLs are valid |

## Sources

| Key | Env | Default | Description |
|---|---|---|---|
| `sources.temporary_disk` | `FILE_VIEWER_TEMP_DISK` | `local` | Where `fromFile()` copies uploads |
| `sources.temporary_directory` | | `laravel-file-viewer/tmp` | Folder on that disk |
| `sources.temporary_ttl` | `FILE_VIEWER_TEMP_TTL` | `24` | Hours before `file-viewer:clear-cache` deletes a copy |
| `sources.resolver` | | `null` | `Contracts\FileResolver` class used by `find()` |

## Remote URLs

| Key | Env | Default | Description |
|---|---|---|---|
| `remote.enabled` | `FILE_VIEWER_REMOTE_ENABLED` | `false` | Allow `LaravelFileViewer::remote()` |
| `remote.allowed_hosts` | `FILE_VIEWER_REMOTE_HOSTS` (comma-separated) | `[]` | `docs.example.com`, `*.example.com`; empty allows any public host |
| `remote.allowed_ports` | | `[80, 443]` | |
| `remote.max_size` | `FILE_VIEWER_REMOTE_MAX_SIZE` | 50 MB | Cut-off in bytes |
| `remote.timeout` | | `15` | Seconds |
| `remote.max_redirects` | | `3` | Each redirect is checked again |

## Conversion and thumbnails

See [Conversion and thumbnails](conversion-and-thumbnails.md#settings) for `conversion.*` and `thumbnails.*`.

## Viewers

| Key | Env | Default | Description |
|---|---|---|---|
| `renderers.register` | | `[]` | Extra renderer classes |
| `renderers.disable` | | `[]` | Built-in renderer names to turn off |
| `csv_row_limit` | `FILE_VIEWER_CSV_ROW_LIMIT` | `5000` | Rows shown in the CSV viewer |
| `archive.max_size` | `FILE_VIEWER_ARCHIVE_MAX_SIZE` | 200 MB | Larger ZIPs get a download page (`0` = no limit) |
| `archive.max_entries` | `FILE_VIEWER_ARCHIVE_MAX_ENTRIES` | `5000` | Entries listed (`0` = no limit) |
| `model.max_size` | `FILE_VIEWER_MODEL_MAX_SIZE` | 100 MB | 3D models above this are not rendered |
| `model.max_vertices` | | 5,000,000 | |
| `model.draco` | `FILE_VIEWER_MODEL_DRACO` | `true` | Decode Draco-compressed models (`KHR_draco_mesh_compression`) with the vendored decoder, loaded only for such models. `false` makes them show the error state |
| `maps.tiles` | `FILE_VIEWER_MAP_TILES` | `null` | Tile URL template, e.g. `https://tile.openstreetmap.org/{z}/{x}/{y}.png`; none = plain grid, nothing sent anywhere |
| `maps.attribution` | `FILE_VIEWER_MAP_ATTRIBUTION` | `''` | Tile attribution (required by most providers) |
| `maps.max_size` | | 20 MB | |
| `pptx.google_fonts` | `FILE_VIEWER_PPTX_GOOGLE_FONTS` | `false` | Load fonts a deck names but doesn't embed from Google Fonts (sends viewers' IPs to Google; CSP must allow it) |
| `code_theme` | `FILE_VIEWER_CODE_THEME` | `auto` | `auto`, `prism`, `prism-dark`, `prism-okaidia`, `prism-tomorrow`, `prism-twilight`, `prism-coy`, `prism-solarizedlight`, `prism-funky`, `prism-atom-dark`, `prism-nord`, `prism-vsc-dark-plus`, `prism-dracula`, `prism-one-dark`, `prism-material-dark` |
| `pptx_slides_scale` | `FILE_VIEWER_PPTX_SLIDES_SCALE` | `50%` | Deprecated, ignored |

## Appearance

| Key | Env | Default | Description |
|---|---|---|---|
| `ui.theme` | `FILE_VIEWER_THEME` | `system` | `system`, `light` or `dark` |
| `ui.theme_switcher` | `FILE_VIEWER_THEME_SWITCHER` | `true` | Theme button in the header |
| `ui.accent` | `FILE_VIEWER_ACCENT` | `#4f46e5` | Accent colour |
| `toolbar.download` | `FILE_VIEWER_TOOLBAR_DOWNLOAD` | `true` | |
| `toolbar.open_in_new_tab` | `FILE_VIEWER_TOOLBAR_NEW_TAB` | `true` | |
| `toolbar.copy_link` | `FILE_VIEWER_TOOLBAR_COPY_LINK` | `true` | |
| `toolbar.fullscreen` | `FILE_VIEWER_TOOLBAR_FULLSCREEN` | `true` | |
| `toolbar.print` | `FILE_VIEWER_TOOLBAR_PRINT` | `true` | Off also blanks pages printed from the browser menu |
| `watermark.text` | `FILE_VIEWER_WATERMARK` | `null` | See [watermark placeholders](display-options.md#watermark) |

## A production example

```env
FILE_VIEWER_DISK=s3
FILE_VIEWER_GATE=view-file
FILE_VIEWER_ALLOWED_DISKS=s3,local
FILE_VIEWER_URL_EXPIRY=30
FILE_VIEWER_USE_TEMPORARY_URLS=true
FILE_VIEWER_WATERMARK="Confidential · :email · :date"
FILE_VIEWER_CONVERSION=true
FILE_VIEWER_CONVERSION_QUEUE=true
```

Next: [Artisan commands](artisan-commands.md)
