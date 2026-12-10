<?php

namespace Vish4395\LaravelFileViewer\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

/**
 * <x-laravel-file-viewer::viewer path="docs/report.pdf" disk="s3" height="600px" />
 *
 * Embeds the preview page in an iframe, so the viewer's CSS and scripts never touch the host page.
 */
class Viewer extends Component
{
    public string $src;

    /**
     * @param  array<int|string, mixed>  $metadata
     */
    public function __construct(
        public string $path,
        public ?string $disk = null,
        public ?string $name = null,
        public string $height = '600px',
        public array $metadata = [],
        public ?int $expiresIn = null,
        public ?string $theme = null,
        public ?bool $downloadable = null,
        public ?bool $printable = null,
        public ?string $watermark = null,
        public ?string $locale = null,
    ) {
        $disk ??= (string) config('laravel-file-viewer.default_disk', 'public');
        $this->src = LaravelFileViewer::previewUrl($disk, $path, $name, $metadata, $expiresIn, [
            'theme' => $theme,
            'download' => $downloadable,
            'print' => $printable,
            'watermark' => $watermark,
            'locale' => $locale,
        ]);
    }

    public function render(): View
    {
        return view('laravel-file-viewer::components.viewer');
    }
}
