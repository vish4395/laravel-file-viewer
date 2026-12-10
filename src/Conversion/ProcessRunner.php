<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Runs an external program safely: an argument array (never a shell string), the job's private
 * directory as working directory with HOME and TMPDIR pointing there, a minimal environment (no
 * secrets or proxies from the web server), the configured timeout, and conversion.command_prefix
 * (e.g. ['nice', '-n', '10'] or ['prlimit', '--as=2147483648', '--cpu=120', '--']) for CPU and memory limits.
 */
final class ProcessRunner
{
    /**
     * @param  list<string>  $arguments
     *
     * @throws \RuntimeException when the program fails or times out
     */
    public static function run(string $binary, array $arguments, string $workDir, string $label): void
    {
        $prefix = array_values(array_map('strval', (array) config('laravel-file-viewer.conversion.command_prefix', [])));
        $process = new Process(
            array_merge($prefix, [$binary], $arguments),
            $workDir,
            ['HOME' => $workDir, 'TMPDIR' => $workDir, 'LANG' => 'C.UTF-8', 'PATH' => (string) getenv('PATH'),
                'http_proxy' => '', 'https_proxy' => '', 'HTTP_PROXY' => '', 'HTTPS_PROXY' => '', 'no_proxy' => '*'],
            null,
            (float) max(1, (int) config('laravel-file-viewer.conversion.timeout', 120)),
        );
        $process->setIdleTimeout(null);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new \RuntimeException($label.' timed out.');
        }

        if (! $process->isSuccessful()) {
            throw new \RuntimeException($label.' failed (exit '.$process->getExitCode().'): '.mb_substr(trim($process->getErrorOutput()), 0, 500));
        }
    }

    public static function available(string $binary): bool
    {
        if ($binary === '') {
            return false;
        }

        return str_contains($binary, DIRECTORY_SEPARATOR)
            ? is_file($binary) && is_executable($binary)
            : (new ExecutableFinder)->find($binary) !== null;
    }
}
