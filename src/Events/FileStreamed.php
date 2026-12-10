<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * The file route served a file for viewing. Follow-up HTTP range requests (video seeking,
 * partial PDF loading) do not dispatch it again, so one view gives one event.
 */
class FileStreamed
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $mimeType,
    ) {}
}
