<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * The viewer page for a file was built and is being returned. Carries no URLs: signed URLs
 * grant access to the file and must not end up in logs.
 */
class PreviewOpened
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
        public readonly ?string $renderer,
    ) {}
}
