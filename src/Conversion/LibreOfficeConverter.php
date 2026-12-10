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

    /**
     * Settings written into each job's fresh profile: macros never run, linked content from untrusted
     * places is blocked, and links in documents are not updated (no reads of other files or URLs while
     * converting). These are defence in depth: also run LibreOffice without network access, e.g.
     * conversion.command_prefix = ['unshare', '-n', '--'] or ['firejail', '--quiet', '--net=none', '--'].
     */
    private const PROFILE = <<<'XCU'
<?xml version="1.0" encoding="UTF-8"?>
<oor:items xmlns:oor="http://openoffice.org/2001/registry" xmlns:xs="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="MacroSecurityLevel" oor:op="fuse"><value>3</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="DisableMacrosExecution" oor:op="fuse"><value>true</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Security/Scripting"><prop oor:name="BlockUntrustedRefererLinks" oor:op="fuse"><value>true</value></prop></item>
<item oor:path="/org.openoffice.Office.Calc/Content/Update"><prop oor:name="Link" oor:op="fuse"><value>1</value></prop></item>
<item oor:path="/org.openoffice.Office.Writer/Content/Update"><prop oor:name="Link" oor:op="fuse"><value>1</value></prop></item>
<item oor:path="/org.openoffice.Office.Common/Misc"><prop oor:name="UseOpenCL" oor:op="fuse"><value>false</value></prop></item>
</oor:items>
XCU;

    public function convert(string $input, string $workDir, PreviewFile $file): string
    {
        $out = $workDir.'/out';
        @mkdir($out, 0700);
        @mkdir($workDir.'/profile/user', 0700, true);
        file_put_contents($workDir.'/profile/user/registrymodifications.xcu', self::PROFILE);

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
