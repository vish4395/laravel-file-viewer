<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Vish4395\LaravelFileViewer\Contracts\Converter;
use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Base for converters that run a program (see ProcessRunner for how programs are run).
 */
abstract class ProcessConverter implements Converter
{
    /** @var list<string> */
    protected array $extensions = [];

    /** Config key under conversion.binaries, and the default program name. */
    abstract protected function binaryKey(): string;

    abstract protected function defaultBinary(): string;

    public function version(): string
    {
        return '1';
    }

    public function supports(PreviewFile $file): bool
    {
        $extensions = config('laravel-file-viewer.conversion.extensions.'.$this->name());

        return in_array($file->extension, is_array($extensions) ? $extensions : $this->extensions, true);
    }

    public function binary(): string
    {
        return (string) config('laravel-file-viewer.conversion.binaries.'.$this->binaryKey(), $this->defaultBinary());
    }

    public function available(): bool
    {
        return ProcessRunner::available($this->binary());
    }

    /**
     * @param  list<string>  $arguments  Arguments after the program, one per element.
     */
    protected function run(array $arguments, string $workDir): void
    {
        ProcessRunner::run($this->binary(), $arguments, $workDir, $this->name());
    }
}
