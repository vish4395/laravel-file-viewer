<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A preview was asked for, before any check ran. $path is the normalized path, or the raw
 * input when it was refused as unsafe (see PreviewDenied).
 */
class PreviewRequested
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
    ) {}
}
