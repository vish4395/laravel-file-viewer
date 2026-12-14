[← Documentation](../README.md)

# Supported formats

The package picks a viewer from the file's type and extension. Everything in the first table renders in the browser with no server software.

Run `php artisan file-viewer:formats` to list the viewers active in your app.

## Built-in viewers

| Category | Extensions | Viewer and features |
|---|---|---|
| PDF | `pdf` | PDF.js: page thumbnails, outline, search, zoom, rotate, print |
| Word | `docx` | docx-preview, rendered in a sandboxed frame |
| Excel | `xlsx` | LuckyExcel + Luckysheet (read-only spreadsheet with sheet tabs); table view with sort and filter |
| PowerPoint | `pptx` | PPTXjs: slide thumbnails, speaker notes, presenter and slideshow mode with animations, embedded fonts |
| OpenDocument | `odt`, `ods`, `odp` | officeParser → HTML in a sandboxed frame (content-faithful, see below) |
| CSV | `csv` | Sortable, filterable table (first `csv_row_limit` rows) |
| Images | `jpg`, `jpeg`, `png`, `gif`, `webp`, `svg`, `avif`, `bmp`, `ico` | Viewer.js: zoom, rotate, flip, fit, transparency grid |
| Video | `mp4`, `webm`, `ogv`, `mov`, … (any `video/*`) | Video.js; playback depends on the browser's codecs |
| Audio | `mp3`, `wav`, `ogg`, `m4a`, `aac`, `flac`, `opus` | Native player with a visualizer |
| Code and text | `txt`, `md`, `json`, `yml`, `toml`, `ini`, `php`, `js`, `ts`, `py`, `sql`, `sh`, `css`, `html`, … | Prism.js highlighting with theme picker, line numbers, formatter (JSON/JS/HTML/CSS/XML); Markdown split view; JSON tree |
| Logs | `log` | Log entries with level filters and search |
| XML | `xml`, `xsd`, `xsl`, `rss`, `atom`, `wsdl`, `plist` | Collapsible tree with search, or highlighted source |
| ZIP | `zip` | File tree with search (JSZip), never extracted on the server |
| 3D models | `glb`, `gltf`, `obj`, `stl` | three.js: orbit, zoom, pan, auto-rotate, wireframe, lighting presets, background, animations, statistics. Draco-compressed GLB/GLTF is decoded with the vendored Draco decoder (loaded on demand; `model.draco` turns it off) |
| Email | `eml`, `msg` | postal-mime / msgreader: headers, sanitized HTML, plain text, attachments; remote images blocked until allowed |
| eBooks | `epub` | epub.js: contents, search, font size, light/sepia/dark, progress |
| Jupyter notebook | `ipynb` | Cells and outputs (Markdown, code, stream, error, HTML and images); output HTML is sanitized with DOMPurify and remote images wait for consent |
| Maps | `geojson`, `gpx`, `kml` | Leaflet: shapes and a feature list on a plain grid; a tile map only with `maps.tiles` |

## With conversion

With [conversion](conversion-and-thumbnails.md) turned on and the program installed, these are converted once, cached and then shown in the viewer above:

| Program | Extensions | Converted to |
|---|---|---|
| LibreOffice | `doc`, `dot`, `rtf`, `wpd`, `xls`, `xlt`, `ppt`, `pps`, `pot`, `odg`, `vsd`, `vsdx`, `pub` | PDF |
| FFmpeg | `avi`, `mkv`, `wmv`, `flv`, `mpg`, `mpeg`, `m2ts`, `mts`, `ts`, `3gp`, `vob`, `asf` | MP4 |
| FFmpeg | `wma`, `amr`, `ape`, `ra`, `ac3`, `aif`, `aiff` | MP3 |
| ImageMagick | `tif`, `tiff`, `heic`, `heif`, `psd`, `tga` | PNG |

## Everything else

Other files (`rar`, `7z`, `exe`, …, and the formats above when conversion is off) get a download page with the file's details. With `google_viewer_fallback` they go to the Google Docs viewer instead, which needs a public URL and shares it with Google.

## Limits and notes

| Viewer | Limit |
|---|---|
| CSV | `csv_row_limit` rows (5000) |
| ZIP | `archive.max_size` (200 MB) and `archive.max_entries` (5000) |
| 3D | `model.max_size` (100 MB) and `model.max_vertices` (5 million) |
| Maps | `maps.max_size` (20 MB) |

- **Legacy Office** (`.doc`, `.xls`, `.ppt`) is a binary format the browser libraries cannot read. Enable conversion to preview it.
- **ODF previews are content-faithful, not layout-faithful**: text, headings, formatting, lists, tables, images and cells come through; page size, margins, headers, footers, text boxes and positioned images do not. Use PDF when the exact layout matters.
- **3D models** use only data embedded in the file. Textures, `.bin` and `.mtl` files the model refers to are never fetched, so prefer GLB. The one exception is the package's own Draco decoder (`extra-viewers/draco/`), which the viewer fetches from your app only when the model uses `KHR_draco_mesh_compression`.
- **MSG** (Outlook) has not been tested with a real Outlook file yet. EML has.
- The 3D, email, eBook, notebook and map scripts load only on their own pages.

## Turning viewers off

```php
// config/laravel-file-viewer.php
'renderers' => [
    'disable' => ['pptx', 'model'],
],
```

Built-in names: `pdf`, `docx`, `xlsx`, `pptx`, `odf`, `csv`, `archive`, `image`, `video`, `audio`, `text`, `epub`, `notebook`, `email`, `model`, `map`. Disabled types get the download page. To change how a type is shown, see [Custom renderers](custom-renderers.md).

Next: [Conversion and thumbnails](conversion-and-thumbnails.md)
