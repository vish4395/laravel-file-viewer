<?php

namespace Vish4395\LaravelFileViewer\Tests\Unit;

use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\PreviewFile;
use Vish4395\LaravelFileViewer\Renderers\RendererRegistry;
use Vish4395\LaravelFileViewer\Renderers\ViewRenderer;
use Vish4395\LaravelFileViewer\Security\PathGuard;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class HelpersTest extends TestCase
{
    public function test_format_bytes(): void
    {
        $this->assertSame('0 bytes', LaravelFileViewer::formatBytes(0));
        $this->assertSame('512 bytes', LaravelFileViewer::formatBytes(512));
        $this->assertSame('1.5 KB', LaravelFileViewer::formatBytes(1536));
        $this->assertSame('1 MB', LaravelFileViewer::formatBytes(1024 ** 2));
        $this->assertSame('1 TB', LaravelFileViewer::formatBytes(1024 ** 4));
        $this->assertSame('1024 TB', LaravelFileViewer::formatBytes(1024 ** 5));
    }

    public function test_icon_classes(): void
    {
        $this->assertSame('fa-solid fa-file-pdf', LaravelFileViewer::getIconClass('application/pdf'));
        $this->assertSame('fa-solid fa-file-lines', LaravelFileViewer::getIconClass('text/plain; charset=UTF-8'));
        $this->assertSame('fa-solid fa-file-csv', LaravelFileViewer::getIconClass('text/csv'));
        $this->assertSame('fa-solid fa-file-word', LaravelFileViewer::getIconClass('application/vnd.oasis.opendocument.text'));
        $this->assertSame('fa-solid fa-file-zipper', LaravelFileViewer::getIconClass('application/x-7z-compressed'));
        $this->assertSame('fa-solid fa-file', LaravelFileViewer::getIconClass(''));
    }

    public function test_mime_resolution_uses_the_extension_only_for_generic_types(): void
    {
        $this->assertSame('application/vnd.oasis.opendocument.text', PreviewFile::resolveMimeType('application/zip', 'a.odt'));
        $this->assertSame('application/vnd.oasis.opendocument.text', PreviewFile::resolveMimeType('application/octet-stream', 'a.ODT'));
        $this->assertSame('text/csv', PreviewFile::resolveMimeType('text/plain', 'a.csv'));
        $this->assertSame('text/markdown', PreviewFile::resolveMimeType('text/html', 'README.md'));
        $this->assertSame('text/markdown', PreviewFile::resolveMimeType('text/plain', 'notes.markdown'));
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', PreviewFile::resolveMimeType('application/zip', 'a.docx'));
        $this->assertSame('application/pdf', PreviewFile::resolveMimeType('application/pdf', 'a.docx'));
        $this->assertSame('text/plain', PreviewFile::resolveMimeType('text/plain', 'a.txt'));
        $this->assertSame('application/octet-stream', PreviewFile::resolveMimeType(false, 'a.unknown'));
    }

    public function test_path_guard_normalizes_safe_paths(): void
    {
        $this->assertSame('docs/a.pdf', PathGuard::check('/docs//a.pdf'));
        $this->assertSame('docs/a.pdf', PathGuard::check('docs\\a.pdf'));
        $this->assertSame('docs/a.pdf', PathGuard::check('./docs/./a.pdf'));
        $this->assertSame('my file (1).pdf', PathGuard::check('my file (1).pdf'));
        $this->assertSame('keys.txt', PathGuard::check('keys.txt'));
        $this->assertNull(PathGuard::check('a/../b.pdf'));
        $this->assertNull(PathGuard::check('env'));

        config()->set('laravel-file-viewer.security.deny_hidden_files', false);
        $this->assertSame('.well-known/a.txt', PathGuard::check('.well-known/a.txt'));
    }

    public function test_registry_orders_by_priority_then_registration(): void
    {
        $registry = new RendererRegistry;
        $registry->register(new ViewRenderer('low', 'v', [], [], 10));
        $registry->register(new ViewRenderer('first', 'v', [], [], 50));
        $registry->register(new ViewRenderer('second', 'v', [], [], 50));
        $registry->register(new ViewRenderer('high', 'v', [], [], 90));

        $this->assertSame(['high', 'first', 'second', 'low'], array_map(fn ($r) => $r->name(), $registry->all()));

        $registry->remove('high');
        $this->assertFalse($registry->has('high'));
        $this->assertNull($registry->get('high'));
    }

    public function test_view_renderer_matching(): void
    {
        $renderer = new ViewRenderer('img', 'v', ['image/*', 'application/x-thing'], ['heic']);
        $file = fn (string $mime, string $ext) => new PreviewFile('n', 'p', 'd', 'u', $mime, $ext, 1);

        $this->assertTrue($renderer->supports($file('image/png', 'png')));
        $this->assertTrue($renderer->supports($file('IMAGE/PNG; q=1', '')));
        $this->assertTrue($renderer->supports($file('application/x-thing', '')));
        $this->assertTrue($renderer->supports($file('application/octet-stream', 'heic')));
        $this->assertFalse($renderer->supports($file('imagex/png', '')));
        $this->assertFalse($renderer->supports($file('application/pdf', 'pdf')));
    }
}
