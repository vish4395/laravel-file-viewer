<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vish4395\LaravelFileViewer\Contracts\FileResolver;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\PendingPreview;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class FileSourcesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        LaravelFileViewer::resolveFilesUsing(null);
        parent::tearDown();
    }

    public function test_an_upload_is_copied_to_the_temporary_disk_and_previewed(): void
    {
        $upload = UploadedFile::fake()->createWithContent('Quarterly report.pdf', $this->pdfBytes());

        $preview = LaravelFileViewer::fromFile($upload);
        $data = $preview->render()->getData();

        $this->assertSame('Quarterly report.pdf', $data['fileName']);
        $this->assertSame('application/pdf', $data['type']);
        $files = Storage::disk('local')->files('laravel-file-viewer/tmp');
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.pdf', $files[0]);
        $this->assertSame($this->pdfBytes(), Storage::disk('local')->get($files[0]));

        // The stream URL serves the copy after the request that received the upload.
        $this->assertSame($this->pdfBytes(), $this->body($this->get($data['fileUrl'])));
    }

    public function test_any_local_file_can_be_previewed(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'lfv').'.csv';
        file_put_contents($tmp, "a,b\n1,2\n");

        $data = LaravelFileViewer::fromFile(new \SplFileInfo($tmp), 'Export.csv')->render()->getData();

        $this->assertSame('Export.csv', $data['fileName']);
        $this->assertSame('csv', $data['extension']);
        @unlink($tmp);
    }

    public function test_denied_extensions_are_refused_for_uploads_too(): void
    {
        $upload = UploadedFile::fake()->createWithContent('server.key', 'secret');

        $this->expectException(HttpException::class);
        LaravelFileViewer::fromFile($upload);
    }

    public function test_missing_files_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LaravelFileViewer::fromFile(new \SplFileInfo('/nonexistent/file.pdf'));
    }

    public function test_clear_cache_deletes_old_copies_only(): void
    {
        $disk = Storage::disk('local');
        $disk->put('laravel-file-viewer/tmp/old.pdf', 'x');
        $disk->put('laravel-file-viewer/tmp/new.pdf', 'x');
        $disk->put('keep-me.txt', 'x');
        touch($disk->path('laravel-file-viewer/tmp/old.pdf'), now()->subHours(48)->getTimestamp());

        $this->artisan('file-viewer:clear-cache')->expectsOutputToContain('Deleted 1')->assertSuccessful();

        $this->assertFalse($disk->exists('laravel-file-viewer/tmp/old.pdf'));
        $this->assertTrue($disk->exists('laravel-file-viewer/tmp/new.pdf'));
        $this->assertTrue($disk->exists('keep-me.txt'));

        $this->artisan('file-viewer:clear-cache', ['--all' => true])->assertSuccessful();
        $this->assertFalse($disk->exists('laravel-file-viewer/tmp/new.pdf'));
        $this->assertTrue($disk->exists('keep-me.txt'));
    }

    public function test_find_resolves_identifiers_with_a_closure(): void
    {
        $this->putFile('docs/a.pdf', $this->pdfBytes());
        LaravelFileViewer::resolveFilesUsing(fn ($id) => $id === 7 ? ['disk' => 'public', 'path' => 'docs/a.pdf', 'name' => 'Contract.pdf'] : null);

        $data = LaravelFileViewer::find(7)->render()->getData();
        $this->assertSame('Contract.pdf', $data['fileName']);

        $this->expectException(HttpException::class);
        LaravelFileViewer::find(8);
    }

    public function test_find_uses_the_configured_resolver_class(): void
    {
        $this->putFile('docs/a.pdf', $this->pdfBytes());
        config(['laravel-file-viewer.sources.resolver' => TestDocumentResolver::class]);

        $preview = LaravelFileViewer::find('doc-1');

        $this->assertInstanceOf(PendingPreview::class, $preview);
        $this->assertStringContainsString('laravel-file-viewer/preview?', $preview->previewUrl());
    }

    public function test_find_without_a_resolver_explains_what_to_do(): void
    {
        $this->expectException(\LogicException::class);
        LaravelFileViewer::find(1);
    }
}

class TestDocumentResolver implements FileResolver
{
    public function resolve(mixed $identifier): PendingPreview|array|null
    {
        return $identifier === 'doc-1' ? LaravelFileViewer::disk('public')->file('docs/a.pdf') : null;
    }
}
