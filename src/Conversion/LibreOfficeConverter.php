<?php

namespace Vish4395\LaravelFileViewer\Conversion;

use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * Legacy and other office formats → PDF with LibreOffice in headless mode. Each job gets its own
 * LibreOffice profile inside the work directory, so jobs never share state or macros settings.
 * LibreOffice (MPL-2.0) is installed separately; it is not bundled.
 */
class LibreOfficeConverter extends ProcessConverter
{
    protected array $extensions = ['doc', 'dot', 'rtf', 'wpd', 'xls', 'xlt', 'ppt', 'pps', 'pot', 'odg', 'vsd', 'vsdx', 'pub'];

    public function name(): string
    {
        return 'libreoffice';
    }

    protected function binaryKey(): string
    {
        return 'libreoffice';
    }

    protected function defaultBinary(): string
    {
        return 'soffice';
    }

    public function outputExtension(PreviewFile $file): string
    {
        return 'pdf';
    }

    public function convert(string $input, string $workDir, PreviewFile $file): string
    {
        $out = $workDir.'/out';
        @mkdir($out, 0700);

        $this->run([
            '--headless', '--invisible', '--norestore', '--nologo', '--nodefault', '--nolockcheck', '--nofirststartwizard',
            '-env:UserInstallation=file://'.str_replace(' ', '%20', $workDir).'/profile',
            '--convert-to', 'pdf', '--outdir', $out, $input,
        ], $workDir);

        $result = $out.'/'.pathinfo($input, PATHINFO_FILENAME).'.pdf';
        if (! is_file($result)) {
            throw new \RuntimeException('libreoffice produced no PDF.');
        }

        return $result;
    }
}
