<?php

namespace Vish4395\LaravelFileViewer;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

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
        return LaravelFileViewer::render($this->toFile());
    }

    /**
     * Signed URL of the preview page, for links and iframes.
     */
    public function previewUrl(): string
    {
        return LaravelFileViewer::previewUrl($this->resolvedDisk(), $this->requirePath(), $this->name, $this->fileData, $this->expiresInMinutes);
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
