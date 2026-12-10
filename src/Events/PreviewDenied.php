<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Access was refused. $reason is one of the REASON_* constants; $context is "preview" or "stream".
 * Dispatched before the 403/404 response is sent.
 */
class PreviewDenied
{
    use Dispatchable;

    public const REASON_INVALID_PATH = 'invalid_path';

    public const REASON_DISK_NOT_ALLOWED = 'disk_not_allowed';

    public const REASON_UNAUTHORIZED = 'unauthorized';

    public const REASON_NOT_FOUND = 'not_found';

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $reason,
        public readonly string $context,
    ) {}
}
