<?php

namespace Vish4395\LaravelFileViewer\Contracts;

use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Converts a file the browser cannot show into one it can (DOC → PDF, AVI → MP4, TIFF → PNG…).
 * Used only when conversion.enabled is true. Implementations run external programs: pass every
 * argument separately (never build a shell string) and write only inside $workDir.
 */
interface Converter
{
    /** Short, stable name; part of the cache key. */
    public function name(): string;

    /** Bump when the output changes, so cached results are rebuilt. */
    public function version(): string;

    /** Whether the program it needs is installed. */
    public function available(): bool;

    public function supports(PreviewFile $file): bool;

    /** Extension of the converted file, without the dot (pdf, mp4, png…). */
    public function outputExtension(PreviewFile $file): string;

    /**
     * Converts $input (inside $workDir) and returns the path of the result, also inside $workDir.
     *
     * @throws \RuntimeException when the conversion fails
     */
    public function convert(string $input, string $workDir, PreviewFile $file): string;
}
