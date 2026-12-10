[← Documentation](../README.md)

# Conversion and thumbnails

Optional server-side features. The core viewers need neither.

## Conversion

Conversion turns formats browsers cannot show into ones they can:

| Program | Converts | To |
|---|---|---|
| LibreOffice | DOC, DOT, RTF, WPD, XLS, XLT, PPT, PPS, POT, ODG, VSD, VSDX, PUB | PDF |
| FFmpeg | AVI, MKV, WMV, FLV, MPG/MPEG, M2TS/MTS/TS, 3GP, VOB, ASF | MP4 |
| FFmpeg | WMA, AMR, APE, RA, AC3, AIF/AIFF | MP3 |
| ImageMagick | TIFF, HEIC/HEIF, PSD, TGA | PNG |

### 1. Install the programs

Install only what you need:

| Program | macOS | Ubuntu / Debian |
|---|---|---|
| LibreOffice | `brew install --cask libreoffice` | `apt install libreoffice` |
| FFmpeg | `brew install ffmpeg` | `apt install ffmpeg` |
| ImageMagick | `brew install imagemagick` | `apt install imagemagick` |
| poppler (`pdftoppm`, for PDF and document thumbnails) | `brew install poppler` | `apt install poppler-utils` |

In Docker, add the same packages to your PHP image. On a minimal server, `libreoffice-core libreoffice-writer libreoffice-calc libreoffice-impress` is smaller than the full `libreoffice` package.

### 2. Turn it on

```env
FILE_VIEWER_CONVERSION=true

# Only when the programs are not on PATH:
FILE_VIEWER_LIBREOFFICE=/usr/bin/soffice
FILE_VIEWER_FFMPEG=/usr/bin/ffmpeg
FILE_VIEWER_IMAGEMAGICK=/usr/bin/magick
FILE_VIEWER_PDFTOPPM=/usr/bin/pdftoppm
```

All three converters are listed in `conversion.converters` by default; remove one to turn it off. Converters whose program is missing are skipped and the download page is shown instead. Check with:

```bash
php artisan file-viewer:doctor
```

### 3. Queue large conversions (recommended)

```env
FILE_VIEWER_CONVERSION_QUEUE=true
```

The first visitor then sees a "preparing preview" page that refreshes when the queued job has finished, instead of waiting for the conversion inside the request. This needs a running queue worker (`php artisan queue:work`). Pick a connection with `conversion.queue_connection`.

### Caching

The converted copy is stored on `conversion.cache_disk` (default `local`; use a private disk) under `conversion.cache_directory`. The cache key includes the file's disk, path, size, modification time and the converter's version, so a changed file is converted again. Copies older than `conversion.cache_ttl` hours (one week) are deleted by:

```php
// routes/console.php
Schedule::command('file-viewer:clear-cache')->hourly();
```

The converted copy is served only through the original file's signed URL, after its gate passes. Downloads always give the original file.

### Settings

| Key | Env | Default | Description |
|---|---|---|---|
| `conversion.enabled` | `FILE_VIEWER_CONVERSION` | `false` | Master switch |
| `conversion.converters` | | all three | Converter classes, tried in order |
| `conversion.binaries.*` | `FILE_VIEWER_LIBREOFFICE`, `_FFMPEG`, `_IMAGEMAGICK`, `_PDFTOPPM` | names on `PATH` | Program paths |
| `conversion.extensions.*` | | `null` | Per converter, the extensions it handles; `null` keeps the built-in list |
| `conversion.timeout` | `FILE_VIEWER_CONVERSION_TIMEOUT` | `120` | Seconds before a conversion is stopped |
| `conversion.max_size` | `FILE_VIEWER_CONVERSION_MAX_SIZE` | 100 MB | Larger files are not converted |
| `conversion.command_prefix` | | `[]` | Command put in front of every program, for limits (see below) |
| `conversion.work_directory` | | system temp | Where private job folders are created |
| `conversion.queue` / `queue_connection` | `FILE_VIEWER_CONVERSION_QUEUE` | `false` / default | Convert in a queue job |
| `conversion.cache_disk` / `cache_directory` | `FILE_VIEWER_CACHE_DISK` | `local` / `laravel-file-viewer/cache` | Where results and thumbnails are stored |
| `conversion.cache_ttl` | `FILE_VIEWER_CACHE_TTL` | `168` | Hours results are kept |

### How conversion is isolated

Converting files uploaded by users means running complex programs on untrusted input. The package:

- runs programs **without a shell**, with fixed input names, so file names never reach a command line;
- uses a **private temporary folder** per job, deleted afterwards, and a minimal environment;
- stops programs after `conversion.timeout` seconds and skips files over `conversion.max_size`;
- gives **LibreOffice** a fresh profile per job with macros disabled and link updates off;
- lets **FFmpeg** read only the local input, with the one demuxer its extension implies (no playlists or network protocols);
- forces **ImageMagick** to the coder the extension implies, with resource limits.

For more isolation, add limits with `conversion.command_prefix`:

```php
'command_prefix' => ['prlimit', '--as=2147483648', '--cpu=120', '--'],   // memory and CPU limits (Linux)
'command_prefix' => ['unshare', '-n', '--'],                             // no network (Linux)
'command_prefix' => ['firejail', '--quiet', '--net=none', '--'],
'command_prefix' => ['nice', '-n', '10'],
```

or run the queue worker in a locked-down container.

### When it fails

A missing program, a timeout or a damaged file shows the normal download page and dispatches a `ConversionFailed` [event](events.md). `ConversionStarted` and `ConversionCompleted` are dispatched around successful runs.

### Your own converter

Implement `Vish4395\LaravelFileViewer\Contracts\Converter` (`name()`, `version()`, `available()`, `supports(PreviewFile $file)`, `outputExtension(PreviewFile $file)`, `convert(string $input, string $workDir, PreviewFile $file)`), returning the path of the output inside `$workDir`, and add the class to `conversion.converters`.

> [!NOTE]
> **What has been tested**: image thumbnails (GD) and PDF thumbnails (`pdftoppm`) against the real tools; the LibreOffice and FFmpeg converters with stand-in programs that check arguments, isolation, timeouts and clean-up. Real LibreOffice, FFmpeg and ImageMagick runs have not been part of the test suite yet.

## Thumbnails

```php
$url = LaravelFileViewer::disk('s3')->file($path)->thumbnailUrl(320);
```

```blade
<img src="{{ $url }}" alt="" loading="lazy" onerror="this.hidden = true; this.nextElementSibling.hidden = false">
<span class="file-icon" hidden>📄</span>
```

A signed URL to a small image of the file. Widths snap to the nearest of `thumbnails.widths` (160, 320, 640). The URL answers 404 when no thumbnail can be made, so show an icon then. [Galleries](usage.md#gallery) use thumbnails automatically.

| File type | Needs |
|---|---|
| Images | PHP `gd` |
| PDF (first page) | conversion enabled + `pdftoppm` |
| Video (poster frame) | conversion enabled + FFmpeg |
| Office documents (first page) | conversion enabled + LibreOffice + `pdftoppm` |

| Key | Env | Default | Description |
|---|---|---|---|
| `thumbnails.enabled` | `FILE_VIEWER_THUMBNAILS` | `true` | Turn thumbnails on or off |
| `thumbnails.widths` | | `[160, 320, 640]` | Allowed widths |
| `thumbnails.format` | | `webp` | Falls back to `jpg` when GD has no WebP |
| `thumbnails.max_source_size` | | 30 MB | Larger sources get no thumbnail |
| `thumbnails.max_pixels` | | 50 million | Images that decode to more pixels are refused (decompression bombs) |

Thumbnails are cached like conversions, served with `Cache-Control: private`, and checked against the source file's gate. With `conversion.queue` on, slow thumbnails are made in a queue job and the URL answers 404 until they are ready.

Next: [JavaScript API](javascript-api.md)
