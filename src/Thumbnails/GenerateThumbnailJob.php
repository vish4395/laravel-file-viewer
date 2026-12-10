<?php

namespace Vish4395\LaravelFileViewer\Thumbnails;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

/** Makes a PDF, video or document thumbnail in the background (conversion.queue = true). */
class GenerateThumbnailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public function __construct(public readonly string $disk, public readonly string $path, public readonly int $width)
    {
        $this->timeout = max(1, (int) config('laravel-file-viewer.conversion.timeout', 120)) + 30;
    }

    public function handle(ThumbnailManager $thumbnails): void
    {
        $file = LaravelFileViewer::describe($this->disk, $this->path);
        if ($file !== null) {
            $thumbnails->get($file, $this->width, false);
        }
    }
}
