<?php

namespace Vish4395\LaravelFileViewer\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A file is being converted for preview ($converter: libreoffice, ffmpeg, imagemagick, …). */
class ConversionStarted
{
    use Dispatchable;

    public function __construct(
        public readonly string $disk,
        public readonly string $path,
        public readonly string $converter,
    ) {}
}
