<?php

use Vish4395\LaravelFileViewer\Conversion\FfmpegConverter;
use Vish4395\LaravelFileViewer\Conversion\ImageMagickConverter;
use Vish4395\LaravelFileViewer\Conversion\LibreOfficeConverter;

return [

    /*
     * Disk used when none is passed to show() or the fluent API.
     */
    'default_disk' => env('FILE_VIEWER_DISK', 'public'),

    /*
     * Lifetime, in minutes, of the signed URLs the package generates (file stream,
     * preview page, DOCX/ODF frames). A video can only be seeked while its URL is valid.
     */
    'url_expiry' => env('FILE_VIEWER_URL_EXPIRY', 60),

    /*
     * Files no renderer supports get a download page. Set this to true to send them to
     * the Google Docs viewer instead. That shares the file URL with Google, and only
     * works when the URL is publicly reachable.
     */
    'google_viewer_fallback' => env('FILE_VIEWER_GOOGLE_FALLBACK', false),

    /*
     * Package routes: /{prefix}/file, /preview, /docx-frame, /odf-frame. All are signed.
     * Keep "web" (or another group that starts the session) if you use the gate below.
     */
    'routes' => [
        'prefix' => env('FILE_VIEWER_ROUTE_PREFIX', 'laravel-file-viewer'),
        'middleware' => ['web'],
    ],

    /*
     * Name of a Gate ability checked before a file is previewed or streamed, on every
     * request. It receives ($user, string $disk, string $path). Null disables the check:
     * then a valid signed URL is enough to read the file until it expires.
     *
     * Gate::define('view-file', fn (?User $user, string $disk, string $path) => ...);
     */
    'authorization' => [
        'gate' => env('FILE_VIEWER_GATE'),
    ],

    'security' => [
        // Disks files may be previewed from. Empty (the default) allows every disk configured in
        // filesystems.disks; list disks, e.g. ['documents', 's3'], to refuse all others (404).
        'allowed_disks' => array_values(array_filter(explode(',', (string) env('FILE_VIEWER_ALLOWED_DISKS', '')))),

        // Refuse paths with a segment starting with a dot (.env, .git/config, ...).
        'deny_hidden_files' => true,

        // Refuse these extensions, whatever the disk.
        'denied_extensions' => ['env', 'pem', 'key', 'p12', 'pfx', 'jks', 'keystore', 'kdbx', 'ppk'],
    ],

    'stream' => [
        // For non-local disks that support it (S3, ...), redirect to a short-lived temporary
        // URL instead of streaming through PHP. Needs CORS on the bucket for the JS viewers.
        'use_temporary_urls' => env('FILE_VIEWER_USE_TEMPORARY_URLS', false),
        'temporary_url_expiry' => 5,
    ],

    /*
     * Other file sources.
     *
     * temporary_disk / temporary_directory: where LaravelFileViewer::fromFile() copies uploaded or
     * local files so the viewer can stream them after the request ends. Use a private disk; add it
     * to security.allowed_disks if you set that list. temporary_ttl: hours a copy is kept before
     * `php artisan file-viewer:clear-cache` (schedule it) deletes it.
     *
     * resolver: a class implementing Contracts\FileResolver, used by LaravelFileViewer::find($id).
     */
    'sources' => [
        'temporary_disk' => env('FILE_VIEWER_TEMP_DISK', 'local'),
        'temporary_directory' => 'laravel-file-viewer/tmp',
        'temporary_ttl' => (int) env('FILE_VIEWER_TEMP_TTL', 24),
        'resolver' => null,
    ],

    /*
     * Remote URLs (LaravelFileViewer::remote($url)): the server fetches the file and relays it, for
     * files on other servers that the browser cannot load directly (no CORS, or private to your network
     * edge). Off by default. When on, every URL and redirect is checked: http(s) only, allowed ports,
     * allowed_hosts when set ('docs.example.com', '*.example.com'; empty = any public host), and the
     * host must resolve to public addresses only (no localhost, private networks or cloud metadata).
     * Files are streamed in chunks and cut off at max_size bytes.
     */
    'remote' => [
        'enabled' => env('FILE_VIEWER_REMOTE_ENABLED', false),
        'allowed_hosts' => array_values(array_filter(explode(',', (string) env('FILE_VIEWER_REMOTE_HOSTS', '')))),
        'allowed_ports' => [80, 443],
        'max_size' => (int) env('FILE_VIEWER_REMOTE_MAX_SIZE', 50 * 1024 * 1024),
        'timeout' => 15,
        'max_redirects' => 3,
    ],

    /*
     * Optional server-side conversion, for formats browsers cannot show: legacy Office files (DOC, XLS,
     * PPT, RTF…) → PDF with LibreOffice, AVI/MKV/WMV… → MP4 and WMA/AMR… → MP3 with FFmpeg,
     * TIFF/HEIC/PSD → PNG with ImageMagick. Off by default; the programs are not bundled. Unavailable
     * converters are skipped and the download page is shown instead.
     *
     * Programs run without a shell, in a private temporary directory, with a timeout and a minimal
     * environment. command_prefix adds limits, e.g. ['nice', '-n', '10'] or
     * ['prlimit', '--as=2147483648', '--cpu=120', '--'] (Linux). Results are cached on cache_disk (use a
     * private disk) and served only through the original file's signed URL, after its gate passes.
     * queue: convert in a queue job and show a "preparing" page meanwhile (needs a queue worker).
     */
    'conversion' => [
        'enabled' => env('FILE_VIEWER_CONVERSION', false),
        'converters' => [
            LibreOfficeConverter::class,
            FfmpegConverter::class,
            ImageMagickConverter::class,
        ],
        'binaries' => [
            'libreoffice' => env('FILE_VIEWER_LIBREOFFICE', 'soffice'),
            'ffmpeg' => env('FILE_VIEWER_FFMPEG', 'ffmpeg'),
            'imagemagick' => env('FILE_VIEWER_IMAGEMAGICK', 'magick'),
            'pdftoppm' => env('FILE_VIEWER_PDFTOPPM', 'pdftoppm'),
        ],
        // Per converter, the extensions it handles; null keeps the built-in list.
        'extensions' => [
            'libreoffice' => null,
            'ffmpeg' => null,
            'imagemagick' => null,
        ],
        'timeout' => (int) env('FILE_VIEWER_CONVERSION_TIMEOUT', 120),
        'max_size' => (int) env('FILE_VIEWER_CONVERSION_MAX_SIZE', 100 * 1024 * 1024),
        'command_prefix' => [],
        'work_directory' => null, // default: the system temporary directory
        'queue' => env('FILE_VIEWER_CONVERSION_QUEUE', false),
        'queue_connection' => null,
        'cache_disk' => env('FILE_VIEWER_CACHE_DISK', 'local'),
        'cache_directory' => 'laravel-file-viewer/cache',
        // Hours a cached conversion or thumbnail is kept by `file-viewer:clear-cache` (schedule it).
        'cache_ttl' => (int) env('FILE_VIEWER_CACHE_TTL', 24 * 7),
    ],

    /*
     * Thumbnails (thumbnailUrl(), gallery file list). Images are resized with GD; PDF, video and document
     * thumbnails also need conversion.enabled and pdftoppm / FFmpeg / LibreOffice. Cached on
     * conversion.cache_disk; served only after the source file's gate passes.
     */
    'thumbnails' => [
        'enabled' => env('FILE_VIEWER_THUMBNAILS', true),
        'widths' => [160, 320, 640],
        'format' => 'webp', // falls back to jpg when GD has no WebP support
        'max_source_size' => 30 * 1024 * 1024,
        'max_pixels' => 50_000_000, // refuse images that decode to more pixels than this
    ],

    // 3D models (GLB, GLTF, OBJ, STL): files above max_size bytes or max_vertices are not rendered.
    // Files a model refers to (textures, .bin, .mtl) are never fetched; only embedded data is used.
    // draco: decode Draco-compressed models (KHR_draco_mesh_compression) with the vendored decoder
    // in resources/assets/extra-viewers/draco/, fetched from your own app only when such a model is
    // opened. Turn it off if your Content-Security-Policy forbids WebAssembly; Draco models then
    // show the error state instead of rendering.
    'model' => [
        'max_size' => (int) env('FILE_VIEWER_MODEL_MAX_SIZE', 100 * 1024 * 1024),
        'max_vertices' => 5_000_000,
        'draco' => env('FILE_VIEWER_MODEL_DRACO', true),
    ],

    /*
     * Maps (GeoJSON, GPX, KML). With no tile URL, shapes are drawn on a plain grid and coordinates
     * are never sent anywhere. Set tiles to an https template such as
     * 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' (and its attribution) to show a background map:
     * every viewer's browser then requests tiles for the areas in the file from that provider.
     */
    'maps' => [
        'tiles' => env('FILE_VIEWER_MAP_TILES'),
        'attribution' => env('FILE_VIEWER_MAP_ATTRIBUTION', ''),
        'max_size' => 20 * 1024 * 1024,
    ],

    'renderers' => [
        // Classes implementing Vish4395\LaravelFileViewer\Contracts\Renderer.
        'register' => [],

        // Names of built-in renderers to turn off, e.g. ['pptx'].
        'disable' => [],
    ],

    /*
     * Viewer appearance. theme: 'system' (follows the OS), 'light' or 'dark'.
     * Users can switch theme from the header; their choice is remembered in
     * the browser. accent: any hex colour, used for buttons and highlights.
     */
    'ui' => [
        'theme' => env('FILE_VIEWER_THEME', 'system'),
        'accent' => env('FILE_VIEWER_ACCENT', '#4f46e5'),
        'theme_switcher' => env('FILE_VIEWER_THEME_SWITCHER', true),
    ],

    'toolbar' => [
        'download' => env('FILE_VIEWER_TOOLBAR_DOWNLOAD', true),
        'open_in_new_tab' => env('FILE_VIEWER_TOOLBAR_NEW_TAB', true),
        'copy_link' => env('FILE_VIEWER_TOOLBAR_COPY_LINK', true),
        'fullscreen' => env('FILE_VIEWER_TOOLBAR_FULLSCREEN', true),
        // Print buttons (PDF). Turning this off also blanks the page when printed from the browser menu.
        'print' => env('FILE_VIEWER_TOOLBAR_PRINT', true),
    ],

    /*
     * Text drawn diagonally across every preview, e.g. 'Confidential · :name · :date'.
     * Placeholders: :name, :email (the logged-in user), :date, :time, :datetime, :app.
     * Null shows no watermark. Override per preview with ->watermark().
     * A watermark discourages sharing screenshots; it cannot prevent copying.
     */
    'watermark' => [
        'text' => env('FILE_VIEWER_WATERMARK'),
    ],

    // ZIP viewer limits. Archives larger than max_size (bytes) get a download page instead of a
    // listing; only the first max_entries entries are listed. 0 disables a limit.
    'archive' => [
        'max_size' => (int) env('FILE_VIEWER_ARCHIVE_MAX_SIZE', 200 * 1024 * 1024),
        'max_entries' => (int) env('FILE_VIEWER_ARCHIVE_MAX_ENTRIES', 5000),
    ],

    'csv_row_limit' => env('FILE_VIEWER_CSV_ROW_LIMIT', 5000),

    /*
     * PowerPoint viewer. Fonts embedded in a presentation are always used. google_fonts: also load
     * fonts a deck names but does not embed from Google Fonts (fonts.googleapis.com). Off by default:
     * when on, every viewer's browser requests those fonts from Google, which reveals their IP address
     * to Google, and a Content-Security-Policy on your app must allow fonts.googleapis.com and
     * fonts.gstatic.com.
     */
    'pptx' => [
        'google_fonts' => env('FILE_VIEWER_PPTX_GOOGLE_FONTS', false),
    ],

    // Deprecated since 3.0: slides now scale to fit the window. Kept so
    // existing published configs keep working; the value is ignored.
    'pptx_slides_scale' => env('FILE_VIEWER_PPTX_SLIDES_SCALE', '50%'),

    /*
     * Default Prism.js syntax-highlight theme for the code/text viewer.
     * 'auto' (the default) uses a light theme in light mode and a dark theme
     * in dark mode. Users can still pick a theme in the viewer.
     * Available values: prism, prism-dark, prism-okaidia, prism-tomorrow,
     * prism-twilight, prism-coy, prism-solarizedlight, prism-funky,
     * prism-atom-dark, prism-nord, prism-vsc-dark-plus, prism-dracula,
     * prism-one-dark, prism-material-dark
     */
    'code_theme' => env('FILE_VIEWER_CODE_THEME', 'auto'),
];
