<?php

namespace Vish4395\LaravelFileViewer;

use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Vish4395\LaravelFileViewer\Contracts\Renderer;
use Vish4395\LaravelFileViewer\Renderers\RendererRegistry;
use Vish4395\LaravelFileViewer\Security\PathGuard;

class LaravelFileViewer
{
    /** Disk name used for remote URL sources in events, the gate and preview URLs. */
    public const REMOTE = '@remote';

    /**
     * Render the preview page for a file on a storage disk.
     *
     * When $fileUrl is null the file is served through the package's signed stream route,
     * so private disks (local, S3, ...) work without a public URL.
     *
     * @param  array<int|string, mixed>  $fileData  Details shown in the header: a list of
     *                                              ['label' => ..., 'value' => ...] or a label => value map.
     */
    public static function show(string $fileName, string $filePath, ?string $fileUrl = null, ?string $disk = null, array $fileData = [], ?int $expiresInMinutes = null): View
    {
        $file = static::makeFile($fileName, $filePath, $fileUrl, $disk, $fileData, $expiresInMinutes);

        return static::render($file);
    }

    /**
     * Start a fluent preview on a disk: LaravelFileViewer::disk('s3')->file('a.pdf')->render().
     */
    public static function disk(?string $disk = null): PendingPreview
    {
        return (new PendingPreview)->disk($disk);
    }

    /**
     * Start a fluent preview on the default disk.
     */
    public static function file(string $path): PendingPreview
    {
        return (new PendingPreview)->file($path);
    }

    /**
     * Register a custom renderer, or replace a built-in one by using the same name.
     */
    /** @var (callable(mixed): mixed)|null Application code: its result is validated in find(). */
    protected static $fileResolver = null;

    /**
     * Preview a file that is not on a disk yet: an upload (UploadedFile) or any local file
     * (SplFileInfo). It is copied, as a stream, to sources.temporary_disk so the viewer can load it
     * after this request; `file-viewer:clear-cache` removes old copies.
     */
    public static function fromFile(\SplFileInfo $file, ?string $name = null): PendingPreview
    {
        $original = $name
            ?? ($file instanceof UploadedFile || $file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile ? $file->getClientOriginalName() : $file->getFilename());
        $original = trim(str_replace(["\0", '/', '\\'], '', (string) $original)) ?: 'file';

        $real = $file->getRealPath();
        if ($real === false || ! is_file($real) || ! is_readable($real)) {
            throw new \InvalidArgumentException('The file does not exist or cannot be read.');
        }

        // The copy keeps the original extension, so path rules (denied extensions) and type detection apply to it.
        $extension = PreviewFile::extensionOf($original);
        $extension = preg_match('/^[a-z0-9]{1,10}$/', $extension) ? $extension : '';
        $disk = (string) config('laravel-file-viewer.sources.temporary_disk', 'local');
        $directory = trim((string) config('laravel-file-viewer.sources.temporary_directory', 'laravel-file-viewer/tmp'), '/');
        $path = $directory.'/'.Str::ulid()->toBase32().($extension !== '' ? '.'.$extension : '');

        if (PathGuard::check($path) === null) {
            abort(404, __('file_not_found_or_deleted'));
        }

        $stream = fopen($real, 'rb');
        try {
            Storage::disk($disk)->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return static::disk($disk)->file($path)->name($original);
    }

    /**
     * Preview a file from a remote URL, fetched and relayed by the server. Requires remote.enabled;
     * see the remote config for the checks every URL passes. The gate receives ('@remote', $url).
     */
    public static function remote(string $url): PendingPreview
    {
        return static::disk(self::REMOTE)->file($url);
    }

    /**
     * @param  array<int|string, mixed>  $fileData
     */
    protected static function makeRemoteFile(string $fileName, string $url, array $fileData, ?int $expiresInMinutes): PreviewFile
    {
        Events\PreviewRequested::dispatch(self::REMOTE, $url);

        if (! Security\RemoteUrlGuard::enabled()) {
            Events\PreviewDenied::dispatch(self::REMOTE, $url, Events\PreviewDenied::REASON_DISK_NOT_ALLOWED, 'preview');
            abort(404, __('file_not_found_or_deleted'));
        }

        $target = app(Security\RemoteUrlGuard::class)->check($url);
        if ($target === null) {
            Events\PreviewDenied::dispatch(self::REMOTE, $url, Events\PreviewDenied::REASON_INVALID_PATH, 'preview');
            abort(404, __('file_not_found_or_deleted'));
        }

        // The gate decides on the canonical URL: exactly what will be fetched.
        static::authorize(self::REMOTE, $target['url'], 'preview');

        $info = app(Remote\RemoteSource::class)->inspect($url);
        if ($info === null) {
            Events\PreviewDenied::dispatch(self::REMOTE, $url, Events\PreviewDenied::REASON_NOT_FOUND, 'preview');
            abort(404, __('file_not_found_or_deleted'));
        }

        $max = (int) config('laravel-file-viewer.remote.max_size', 50 * 1024 * 1024);
        abort_if($max > 0 && $info['size'] > $max, 413);

        $urlPath = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        // No name given (the builder passes the URL's raw last segment): use the decoded file name.
        $rawBase = basename((string) parse_url($url, PHP_URL_PATH));
        $name = $fileName !== '' && $fileName !== $url && $fileName !== $rawBase ? $fileName : (basename($urlPath) ?: 'file');
        $typeSource = PreviewFile::extensionOf($urlPath) !== '' ? $urlPath : $name;

        return new PreviewFile(
            name: $name,
            path: $url,
            disk: self::REMOTE,
            url: static::remoteStreamUrl($url, $name, false, $expiresInMinutes),
            downloadUrl: static::remoteStreamUrl($url, $name, true, $expiresInMinutes),
            mimeType: PreviewFile::resolveMimeType(strtolower(trim((string) strtok((string) $info['type'], ';'))) ?: 'application/octet-stream', $typeSource),
            extension: PreviewFile::extensionOf($typeSource),
            size: $info['size'],
            lastModified: $info['lastModified'],
            fileData: self::normalizeFileData($fileData),
        );
    }

    public static function remoteStreamUrl(string $url, ?string $name = null, bool $download = false, ?int $expiresInMinutes = null): string
    {
        return URL::temporarySignedRoute('laravel-file-viewer.remote', self::expiry($expiresInMinutes), array_filter([
            'url' => $url,
            'name' => $name !== null && $name !== '' ? $name : null,
            'download' => $download ? 1 : null,
        ], fn ($value) => $value !== null));
    }

    /**
     * Register how application identifiers become files, for LaravelFileViewer::find($id).
     *
     * @param  callable(mixed): (PendingPreview|array{disk?: string|null, path: string, name?: string|null}|null)  $resolver
     */
    public static function resolveFilesUsing(?callable $resolver): void
    {
        static::$fileResolver = $resolver;
    }

    /**
     * Preview a file by an application identifier (a model, an ID…), using the resolver registered
     * with resolveFilesUsing() or the sources.resolver class. Unknown identifiers give a 404.
     */
    public static function find(mixed $identifier): PendingPreview
    {
        $resolver = static::$fileResolver;
        if ($resolver === null && is_string($class = config('laravel-file-viewer.sources.resolver')) && $class !== '') {
            $instance = app($class);
            if (! $instance instanceof Contracts\FileResolver) {
                throw new \InvalidArgumentException("[$class] must implement ".Contracts\FileResolver::class.'.');
            }
            $resolver = [$instance, 'resolve'];
        }

        if ($resolver === null) {
            throw new \LogicException('No file resolver: set sources.resolver or call LaravelFileViewer::resolveFilesUsing().');
        }

        $result = $resolver($identifier);

        if ($result instanceof PendingPreview) {
            return $result;
        }

        if (! is_array($result) || ! isset($result['path']) || ! is_string($result['path']) || $result['path'] === '') {
            abort(404, __('file_not_found_or_deleted'));
        }

        $preview = static::disk(isset($result['disk']) ? (string) $result['disk'] : null)->file($result['path']);

        return isset($result['name']) && $result['name'] !== '' ? $preview->name((string) $result['name']) : $preview;
    }

    public static function registerRenderer(Renderer $renderer): void
    {
        static::renderers()->register($renderer);
    }

    public static function renderers(): RendererRegistry
    {
        return app(RendererRegistry::class);
    }

    /**
     * Build the PreviewFile for a disk path, checking that it may be served and exists.
     *
     * @param  array<int|string, mixed>  $fileData
     */
    public static function makeFile(string $fileName, string $filePath, ?string $fileUrl = null, ?string $disk = null, array $fileData = [], ?int $expiresInMinutes = null): PreviewFile
    {
        $disk = $disk ?? (string) config('laravel-file-viewer.default_disk', 'public');

        if ($disk === self::REMOTE) {
            return static::makeRemoteFile($fileName, $filePath, $fileData, $expiresInMinutes);
        }

        $path = static::guard($disk, $filePath, 'preview');
        $storage = Storage::disk($disk);

        $lastModified = null;
        try {
            $lastModified = $storage->lastModified($path);
        } catch (\Throwable) {
            // Some adapters cannot report it; it is informational only.
        }

        return new PreviewFile(
            name: $fileName !== '' ? $fileName : basename($path),
            path: $path,
            disk: $disk,
            url: $fileUrl ?? static::streamUrl($disk, $path, $fileName, false, $expiresInMinutes),
            downloadUrl: $fileUrl ?? static::streamUrl($disk, $path, $fileName, true, $expiresInMinutes),
            mimeType: PreviewFile::resolveMimeType($storage->mimeType($path), $path),
            extension: PreviewFile::extensionOf($path),
            size: (int) $storage->size($path),
            lastModified: $lastModified,
            fileData: self::normalizeFileData($fileData),
        );
    }

    /**
     * @param  array<string, mixed>  $options  Display options, see ViewerOptions (theme, download, print, fullscreen, watermark).
     */
    public static function render(PreviewFile $file, array $options = []): View
    {
        $viewer = ViewerOptions::resolve($options);
        ViewerOptions::applyLocale($viewer);

        // Optional server-side conversion for formats the browser cannot show (off by default).
        if ($file->disk !== self::REMOTE && Conversion\ConversionManager::enabled()) {
            $converted = static::withConversion($file, $viewer);
            if ($converted instanceof View) {
                return $converted;
            }
            $file = $converted ?? $file;
        }

        $type = $file->mimeType;
        $viewData = [
            'viewer' => $viewer,
            'file' => $file,
            'fileName' => $file->name,
            'fileUrl' => $file->url,
            'downloadUrl' => $viewer['download'] ? ($file->downloadUrl ?? $file->url) : null,
            'type' => $type,
            'extension' => $file->extension,
            'fileData' => $file->fileData,
            'metadata' => ['size' => $file->size],
            'iconClass' => static::getIconClass($type),
            'filesizebyteformat' => static::formatBytes($file->size),
        ];

        $renderer = static::renderers()->resolve($file);
        $rendererName = $renderer?->name();

        Events\RendererResolved::dispatch($file->disk, $file->path, $type, $file->extension, $rendererName);

        if ($renderer !== null) {
            try {
                $view = $renderer->render($file, $viewData);
            } catch (\Throwable $e) {
                Events\RendererFailed::dispatch($file->disk, $file->path, $renderer->name(), $e);

                throw $e;
            }
        } else {
            $view = self::fallbackView($viewData);
        }

        Events\PreviewOpened::dispatch($file->disk, $file->path, $file->name, $type, $file->size, $rendererName);

        return $view;
    }

    /**
     * Runs every access check for a file (path safety, disk allowlist, gate, existence) and
     * dispatches the matching events. Returns the normalized path or aborts with 403/404.
     *
     * @param  string  $context  "preview" or "stream"
     */
    public static function guard(string $disk, string $rawPath, string $context = 'preview'): string
    {
        Events\PreviewRequested::dispatch($disk, $rawPath);

        $path = PathGuard::check($rawPath);

        if ($path === null) {
            Events\PreviewDenied::dispatch($disk, $rawPath, Events\PreviewDenied::REASON_INVALID_PATH, $context);
            abort(404, __('file_not_found_or_deleted'));
        }

        if (! PathGuard::allowsDisk($disk)) {
            Events\PreviewDenied::dispatch($disk, $path, Events\PreviewDenied::REASON_DISK_NOT_ALLOWED, $context);
            abort(404, __('file_not_found_or_deleted'));
        }

        static::authorize($disk, $path, $context);

        if (! Storage::disk($disk)->exists($path)) {
            Events\PreviewDenied::dispatch($disk, $path, Events\PreviewDenied::REASON_NOT_FOUND, $context);
            abort(404, __('file_not_found_or_deleted'));
        }

        return $path;
    }

    /**
     * Signed, expiring URL that streams a file through the package.
     */
    /**
     * @param  string|null  $variant  'converted' for the cached conversion of the file (served after the original's checks).
     */
    public static function streamUrl(string $disk, string $path, ?string $name = null, bool $download = false, ?int $expiresInMinutes = null, ?string $variant = null): string
    {
        $parameters = array_filter([
            'disk' => $disk,
            'path' => $path,
            'name' => $name !== null && $name !== '' && $name !== basename($path) ? $name : null,
            'download' => $download ? 1 : null,
            'variant' => $variant,
        ], fn ($value) => $value !== null);

        return URL::temporarySignedRoute('laravel-file-viewer.file', self::expiry($expiresInMinutes), $parameters);
    }

    /**
     * The PreviewFile to render for a convertible file: the converted copy, a "preparing" page while a
     * queued conversion runs, or null to render the original (no converter, or conversion failed).
     *
     * @param  array<string, mixed>  $viewer
     */
    protected static function withConversion(PreviewFile $file, array $viewer): PreviewFile|View|null
    {
        $manager = app(Conversion\ConversionManager::class);
        $converter = $manager->find($file);
        if ($converter === null) {
            return null;
        }

        if (config('laravel-file-viewer.conversion.queue', false)) {
            $result = $manager->cached($file);
            if ($result === null) {
                $lock = 'laravel-file-viewer:convert:'.$manager->cacheKey($file, $converter);
                if (Cache::add($lock, 1, (int) config('laravel-file-viewer.conversion.timeout', 120) + 60)) {
                    $job = new Conversion\ConvertFileJob($file->disk, $file->path);
                    if ($connection = config('laravel-file-viewer.conversion.queue_connection')) {
                        $job->onConnection((string) $connection);
                    }
                    dispatch($job);
                }

                return view('laravel-file-viewer::previewFileConverting', [
                    'viewer' => $viewer, 'file' => $file, 'fileName' => $file->name, 'fileUrl' => $file->url,
                    'downloadUrl' => $viewer['download'] ? ($file->downloadUrl ?? $file->url) : null,
                    'type' => $file->mimeType, 'extension' => $file->extension, 'fileData' => $file->fileData,
                    'metadata' => ['size' => $file->size], 'iconClass' => static::getIconClass($file->mimeType),
                    'filesizebyteformat' => static::formatBytes($file->size),
                ]);
            }
        } else {
            $result = $manager->convert($file);
        }

        if ($result === null) {
            return null;
        }

        $mime = Conversion\ConversionManager::mimeFor($result['extension']);

        return new PreviewFile(
            name: $file->name,
            path: $file->path,
            disk: $file->disk,
            url: static::streamUrl($file->disk, $file->path, $file->name, false, null, 'converted'),
            mimeType: $mime,
            extension: $result['extension'],
            size: (int) Storage::disk($result['disk'])->size($result['path']),
            lastModified: $file->lastModified,
            fileData: array_merge($file->fileData, [['label' => __('Preview'), 'value' => __('converted to :type', ['type' => strtoupper($result['extension'])])]]),
            downloadUrl: $file->downloadUrl,
        );
    }

    /**
     * Describe a disk file without access checks or events, for background work (queued conversion).
     */
    public static function describe(string $disk, string $path): ?PreviewFile
    {
        $storage = Storage::disk($disk);
        if (PathGuard::check($path) === null || ! $storage->exists($path)) {
            return null;
        }

        $lastModified = null;
        try {
            $lastModified = $storage->lastModified($path);
        } catch (\Throwable) {
        }

        return new PreviewFile(
            name: basename($path),
            path: $path,
            disk: $disk,
            url: '',
            mimeType: PreviewFile::resolveMimeType($storage->mimeType($path), $path),
            extension: PreviewFile::extensionOf($path),
            size: (int) $storage->size($path),
            lastModified: $lastModified,
        );
    }

    /**
     * Signed URL of a thumbnail of a disk file (width snapped to thumbnails.widths). The request
     * answers 404 when no thumbnail can be made; show a file-type icon then.
     */
    public static function thumbnailUrl(string $disk, string $path, int $width = 320, ?int $expiresInMinutes = null): string
    {
        return URL::temporarySignedRoute('laravel-file-viewer.thumbnail', self::expiry($expiresInMinutes), [
            'disk' => $disk,
            'path' => $path,
            'w' => Thumbnails\ThumbnailManager::width($width),
        ]);
    }

    /**
     * Signed, expiring URL of the full preview page, for links and iframes.
     *
     * @param  array<int|string, mixed>  $fileData
     * @param  array<string, mixed>  $options  Display options (see ViewerOptions).
     */
    public static function previewUrl(string $disk, string $path, ?string $name = null, array $fileData = [], ?int $expiresInMinutes = null, array $options = []): string
    {
        $normalized = self::normalizeFileData($fileData);
        $options = ViewerOptions::normalize($options);
        $parameters = array_filter([
            'disk' => $disk,
            'path' => $path,
            'name' => $name !== null && $name !== '' ? $name : null,
            'meta' => $normalized !== [] ? json_encode($normalized, JSON_UNESCAPED_UNICODE) : null,
            'expires_in' => $expiresInMinutes,
            'opts' => $options !== [] ? json_encode($options, JSON_UNESCAPED_UNICODE) : null,
        ], fn ($value) => $value !== null);

        return URL::temporarySignedRoute('laravel-file-viewer.preview', self::expiry($expiresInMinutes), $parameters);
    }

    /**
     * Whether the current user may preview a file: the same checks as guard() (path safety,
     * disk allowlist, gate and, unless $checkExists is false, existence), answered as a bool
     * instead of a 403/404 and without dispatching events. A storage error counts as false. Use it to show or hide links and
     * buttons; the preview and file routes still run guard() on every request.
     */
    public static function allows(string $disk, string $path, bool $checkExists = true): bool
    {
        $normalized = PathGuard::check($path);

        if ($normalized === null || ! PathGuard::allowsDisk($disk)) {
            return false;
        }

        $gate = config('laravel-file-viewer.authorization.gate');

        if (is_string($gate) && $gate !== '' && ! Gate::allows($gate, [$disk, $normalized])) {
            return false;
        }

        if (! $checkExists) {
            return true;
        }

        try {
            return Storage::disk($disk)->exists($normalized);
        } catch (\Throwable) {
            // A storage error (network, credentials, misconfigured disk) means the file cannot be shown.
            return false;
        }
    }

    /**
     * Apply the configured authorization gate. The gate receives ($user, $disk, $path).
     */
    public static function authorize(string $disk, string $path, string $context = 'preview'): void
    {
        $gate = config('laravel-file-viewer.authorization.gate');

        if (! is_string($gate) || $gate === '') {
            return;
        }

        if (! Gate::allows($gate, [$disk, $path])) {
            Events\PreviewDenied::dispatch($disk, $path, Events\PreviewDenied::REASON_UNAUTHORIZED, $context);
            abort(403);
        }

        Events\PreviewAuthorized::dispatch($disk, $path, $context);
    }

    private static function expiry(?int $minutes): \DateTimeInterface
    {
        $minutes ??= (int) config('laravel-file-viewer.url_expiry', 60);

        return now()->addMinutes(max(1, $minutes));
    }

    /**
     * @param  array<int|string, mixed>  $fileData
     * @return list<array{label: string, value: string}>
     */
    private static function normalizeFileData(array $fileData): array
    {
        $normalized = [];

        foreach ($fileData as $key => $item) {
            if (is_array($item) && array_key_exists('label', $item)) {
                $normalized[] = ['label' => (string) $item['label'], 'value' => (string) ($item['value'] ?? '')];
            } elseif (is_string($key) && (is_scalar($item) || $item instanceof \Stringable || $item === null)) {
                $normalized[] = ['label' => $key, 'value' => (string) $item];
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $viewdata
     */
    private static function fallbackView(array $viewdata): View
    {
        if (config('laravel-file-viewer.google_viewer_fallback', false)) {
            return view('laravel-file-viewer::previewFileGoogle', $viewdata);
        }

        return view('laravel-file-viewer::previewFileOffice', $viewdata);
    }

    public static function getIconClass(string $type): string
    {
        [$mainType, $rawSubtype] = explode('/', $type, 2) + ['', ''];
        $subtype = strtolower(trim((string) strtok($rawSubtype, ';')));

        return match (strtolower($mainType)) {
            'model' => 'fa-solid fa-cube',
            'message' => 'fa-solid fa-envelope',
            'video' => 'fa-solid fa-file-video',
            'audio' => 'fa-solid fa-file-audio',
            'text' => match (true) {
                $subtype === 'csv' => 'fa-solid fa-file-csv',
                $subtype === 'json' => 'fa-solid fa-file-code',
                default => 'fa-solid fa-file-lines',
            },
            'application' => match ($subtype) {
                'pdf' => 'fa-solid fa-file-pdf',
                'vnd.openxmlformats-officedocument.wordprocessingml.document',
                'msword', 'rtf',
                'vnd.oasis.opendocument.text' => 'fa-solid fa-file-word',
                'vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'vnd.ms-excel',
                'vnd.oasis.opendocument.spreadsheet' => 'fa-solid fa-file-excel',
                'vnd.openxmlformats-officedocument.presentationml.presentation',
                'vnd.ms-powerpoint',
                'vnd.oasis.opendocument.presentation' => 'fa-solid fa-file-powerpoint',
                'zip', 'x-zip-compressed',
                'x-rar-compressed', 'vnd.rar',
                'x-tar', 'gzip', 'x-gzip', 'x-7z-compressed' => 'fa-solid fa-file-zipper',
                'json', 'javascript', 'xml' => 'fa-solid fa-file-code',
                'epub+zip' => 'fa-solid fa-book',
                'vnd.ms-outlook' => 'fa-solid fa-envelope',
                'geo+json', 'gpx+xml', 'vnd.google-earth.kml+xml' => 'fa-solid fa-map-location-dot',
                default => 'fa-solid fa-file',
            },
            default => 'fa-solid fa-file',
        };
    }

    public static function formatBytes(int|float $size, int $precision = 2): string
    {
        if ($size <= 0) {
            return '0 '.__('bytes');
        }
        $base = log((float) $size) / log(1024);
        $index = (int) min(floor($base), 4); // cap at TB
        $suffixes = [' '.__('bytes'), ' KB', ' MB', ' GB', ' TB'];

        return round(pow(1024, $base - $index), $precision).$suffixes[$index];
    }
}
