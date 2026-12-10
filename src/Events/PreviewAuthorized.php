<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * The configured gate allowed access. Only dispatched when authorization.gate is set.
 * $context is "preview" (the viewer page) or "stream" (a file request).
 */
class PreviewAuthorized
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $context,
    ) {}
}
