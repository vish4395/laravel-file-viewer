<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Vish4395\LaravelFileViewer\Contracts\Converter;
use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Base for converters that run a program. Commands are argument arrays (no shell), run in the job's
 * private directory with HOME and TMPDIR pointing there, a minimal environment, the configured timeout
 * and an optional prefix such as ['nice', '-n', '10'] or ['prlimit', '--as=2147483648', '--'] for CPU and
 * memory limits.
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
        $binary = $this->binary();
        if ($binary === '') {
            return false;
        }

        return str_contains($binary, DIRECTORY_SEPARATOR)
            ? is_file($binary) && is_executable($binary)
            : (new ExecutableFinder)->find($binary) !== null;
    }

    /**
     * @param  list<string>  $arguments  Arguments after the program, one per element.
     */
    protected function run(array $arguments, string $workDir): void
    {
        $prefix = array_values(array_map('strval', (array) config('laravel-file-viewer.conversion.command_prefix', [])));
        $process = new Process(
            array_merge($prefix, [$this->binary()], $arguments),
            $workDir,
            // A minimal environment: nothing from the web server (secrets, proxies) leaks into the tool.
            ['HOME' => $workDir, 'TMPDIR' => $workDir, 'LANG' => 'C.UTF-8', 'PATH' => (string) getenv('PATH'),
                'http_proxy' => '', 'https_proxy' => '', 'HTTP_PROXY' => '', 'HTTPS_PROXY' => '', 'no_proxy' => '*'],
            null,
            (float) max(1, (int) config('laravel-file-viewer.conversion.timeout', 120)),
        );
        $process->setIdleTimeout(null);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException($this->name().' failed (exit '.$process->getExitCode().'): '.mb_substr(trim($process->getErrorOutput()), 0, 500));
        }
    }
}
