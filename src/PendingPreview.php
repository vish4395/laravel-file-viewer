<?php

namespace Vish4395\LaravelFileViewer;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Fluent builder: LaravelFileViewer::disk('s3')->file($path)->name('Report')->render().
 */
class PendingPreview implements Responsable
{
    protected ?string $disk = null;

    protected ?string $path = null;

    protected ?string $name = null;

    protected ?string $url = null;

    /** @var array<int|string, mixed> */
    protected array $fileData = [];

    protected ?int $expiresInMinutes = null;

    /** @var array<string, mixed> */
    protected array $options = [];

    /** @var list<array{path: string, name: ?string}>|null */
    protected ?array $gallery = null;

    public function disk(?string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function file(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    /**
     * Display name. Defaults to the file's base name.
     */
    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Use your own URL for the file instead of the package's signed stream route.
     * The URL must be reachable by the browser.
     */
    public function url(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Details shown in the header, as label => value pairs.
     *
     * @param  array<int|string, mixed>  $metadata
     */
    public function metadata(array $metadata): static
    {
        $this->fileData = $metadata;

        return $this;
    }

    /**
     * Lifetime of the signed URLs, in minutes. Defaults to the url_expiry config value.
     */
    public function expiresIn(int $minutes): static
    {
        $this->expiresInMinutes = $minutes;

        return $this;
    }

    /**
     * Colour theme for this preview: 'system', 'light' or 'dark'.
     */
    public function theme(string $theme): static
    {
        $this->options['theme'] = $theme;

        return $this;
    }

    /**
     * Show or hide the download, open-in-new-tab and copy-link buttons. Hiding them does not
     * make the file private: anyone who can view it can still save it.
     */
    public function downloadable(bool $downloadable = true): static
    {
        $this->options['download'] = $downloadable;

        return $this;
    }

    /**
     * Show or hide print buttons; when hidden, printing from the browser menu prints a blank page.
     */
    public function printable(bool $printable = true): static
    {
        $this->options['print'] = $printable;

        return $this;
    }

    /**
     * Show or hide the fullscreen button.
     */
    public function fullscreen(bool $fullscreen = true): static
    {
        $this->options['fullscreen'] = $fullscreen;

        return $this;
    }

    /**
     * Text drawn across the preview. Placeholders: :name, :email, :date, :time, :datetime, :app.
     * Pass an empty string to turn off a watermark set in the config.
     */
    public function watermark(string $text): static
    {
        $this->options['watermark'] = $text;

        return $this;
    }

    /**
     * Language of the viewer's interface for this preview (e.g. 'hi'), instead of the app locale.
     */
    public function locale(string $locale): static
    {
        $this->options['locale'] = $locale;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return ViewerOptions::normalize($this->options);
    }

    /**
     * Preview several files on one page, with a file list and previous/next navigation.
     * Each entry is a path, or ['path' => ..., 'name' => ...]. Files the user may not open
     * (gate, path rules, missing files) are left out; if none remain the page is a 404.
     *
     * @param  iterable<int, string|array{path: string, name?: string}>  $files
     */
    public function gallery(iterable $files): static
    {
        $this->gallery = [];

        foreach ($files as $file) {
            $path = is_array($file) ? $file['path'] : (string) $file;
            if ($path !== '') {
                $this->gallery[] = ['path' => $path, 'name' => is_array($file) && isset($file['name']) ? (string) $file['name'] : null];
            }
        }

        return $this;
    }

    public function toFile(): PreviewFile
    {
        return LaravelFileViewer::makeFile(
            $this->name ?? basename($this->requirePath()),
            $this->requirePath(),
            $this->url,
            $this->resolvedDisk(),
            $this->fileData,
            $this->expiresInMinutes,
        );
    }

    public function render(): View
    {
        if ($this->gallery !== null) {
            return $this->renderGallery();
        }

        return LaravelFileViewer::render($this->toFile(), $this->options);
    }

    protected function renderGallery(): View
    {
        $disk = $this->resolvedDisk();
        $items = [];
        ViewerOptions::applyLocale(ViewerOptions::resolve($this->options));

        foreach ($this->gallery as $entry) {
            try {
                $path = LaravelFileViewer::guard($disk, $entry['path'], 'preview');
            } catch (HttpException) {
                continue;
            }

            $name = $entry['name'] ?? basename($path);
            $mime = PreviewFile::resolveMimeType((string) Storage::disk($disk)->mimeType($path), $path);
            $items[] = [
                'name' => $name,
                'extension' => PreviewFile::extensionOf($path),
                'iconClass' => LaravelFileViewer::getIconClass($mime),
                'url' => LaravelFileViewer::previewUrl($disk, $path, $name, $this->fileData, $this->expiresInMinutes, $this->options),
                'thumbnail' => LaravelFileViewer::thumbnailUrl($disk, $path, 160, $this->expiresInMinutes),
            ];
        }

        abort_if($items === [], 404, __('file_not_found_or_deleted'));

        $viewer = ViewerOptions::resolve($this->options);
        $viewer['watermark'] = null; // each file's page draws its own

        return view('laravel-file-viewer::previewGallery', [
            'items' => $items,
            'viewer' => $viewer,
            'title' => $this->name,
        ]);
    }

    /**
     * Signed URL of the preview page, for links and iframes.
     */
    public function previewUrl(): string
    {
        return LaravelFileViewer::previewUrl($this->resolvedDisk(), $this->requirePath(), $this->name, $this->fileData, $this->expiresInMinutes, $this->options);
    }

    /**
     * Signed URL of a thumbnail (404 when none can be made: show an icon instead).
     */
    public function thumbnailUrl(int $width = 320): string
    {
        return LaravelFileViewer::thumbnailUrl($this->resolvedDisk(), $this->requirePath(), $width, $this->expiresInMinutes);
    }

    /**
     * Signed URL that streams the file itself.
     */
    public function streamUrl(bool $download = false): string
    {
        return LaravelFileViewer::streamUrl($this->resolvedDisk(), $this->requirePath(), $this->name, $download, $this->expiresInMinutes);
    }

    public function toResponse($request): Response
    {
        return new Response($this->render()->render());
    }

    protected function resolvedDisk(): string
    {
        return $this->disk ?? (string) config('laravel-file-viewer.default_disk', 'public');
    }

    protected function requirePath(): string
    {
        if ($this->path === null || $this->path === '') {
            throw new \LogicException('No file given: call ->file($path) before rendering.');
        }

        return $this->path;
    }
}
