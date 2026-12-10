<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A conversion finished; the result is cached. $seconds is the time it took. */
class ConversionCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $converter,
        public readonly string $outputExtension,
        public readonly float $seconds,
    ) {}
}
