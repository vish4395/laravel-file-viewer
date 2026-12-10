<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A conversion failed; the viewer falls back to the download page. $reason is for logs, not users. */
class ConversionFailed
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $converter,
        public readonly string $reason,
    ) {}
}
