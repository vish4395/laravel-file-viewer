<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Vish4395\LaravelFileViewer\LaravelFileViewer;

/**
 * Converts a file in the background (conversion.queue = true). The preview page shows a "preparing"
 * state and reloads until the result is cached. Carries only the disk and path.
 */
class ConvertFileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public function __construct(public readonly string $disk, public readonly string $path)
    {
        $this->timeout = max(1, (int) config('laravel-file-viewer.conversion.timeout', 120)) + 30;
    }

    public function handle(ConversionManager $manager): void
    {
        $file = LaravelFileViewer::describe($this->disk, $this->path);
        if ($file !== null) {
            $manager->convert($file);
        }
    }
}
