<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A renderer was chosen for a file. $renderer is null when none matched and the fallback
 * page (download, or Google viewer if enabled) is used.
 */
class RendererResolved
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $mimeType,
        public readonly string $extension,
        public readonly ?string $renderer,
    ) {}
}
