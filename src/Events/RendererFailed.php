<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A renderer threw while building the viewer. The exception is rethrown after this event.
 * Failures inside the browser (a damaged file the JavaScript library cannot read) happen
 * after the response is sent and are reported by the frontend "viewer:error" event instead.
 */
class RendererFailed
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $renderer,
        public readonly \Throwable $exception,
    ) {}
}
