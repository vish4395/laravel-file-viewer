<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;

/**
 * Non-local disks, exercised with Flysystem's in-memory adapter: it is not a LocalFilesystemAdapter,
 * so requests take the same code path as S3, R2, MinIO, SFTP or any custom adapter.
 */
class StorageSourcesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::extend('memory', function ($app, array $config) {
            $adapter = new InMemoryFilesystemAdapter;

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
        config(['filesystems.disks.cloud' => ['driver' => 'memory']]);
        Storage::disk('cloud')->put('docs/report.pdf', $this->pdfBytes());
        Storage::disk('cloud')->put('media/clip.txt', '0123456789');
    }

    public function test_non_local_disks_stream_the_whole_file_with_validators(): void
    {
        $url = LaravelFileViewer::streamUrl('cloud', 'docs/report.pdf');
        $response = $this->get($url);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Accept-Ranges', 'bytes');
        $this->assertNotEmpty($response->headers->get('ETag'));
        $this->assertSame((string) strlen($this->pdfBytes()), $response->headers->get('Content-Length'));
        $this->assertSame($this->pdfBytes(), $this->body($response));
    }

    public function test_non_local_disks_serve_byte_ranges(): void
    {
        $url = LaravelFileViewer::streamUrl('cloud', 'media/clip.txt');

        $partial = $this->get($url, ['Range' => 'bytes=2-5']);
        $partial->assertStatus(206);
        $partial->assertHeader('Content-Range', 'bytes 2-5/10');
        $this->assertSame('2345', $this->body($partial));

        $suffix = $this->get($url, ['Range' => 'bytes=-3']);
        $this->assertSame('789', $this->body($suffix));

        $open = $this->get($url, ['Range' => 'bytes=7-']);
        $open->assertHeader('Content-Range', 'bytes 7-9/10');

        $this->get($url, ['Range' => 'bytes=20-30'])->assertStatus(416)->assertHeader('Content-Range', 'bytes */10');

        // Multiple ranges are not supported: the whole file is sent.
        $this->get($url, ['Range' => 'bytes=0-1,4-5'])->assertOk();
    }

    public function test_non_local_disks_answer_304_when_the_copy_is_current(): void
    {
        $url = LaravelFileViewer::streamUrl('cloud', 'media/clip.txt');
        $etag = $this->get($url)->headers->get('ETag');

        $this->get($url, ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_stale_if_range_sends_the_whole_file(): void
    {
        $url = LaravelFileViewer::streamUrl('cloud', 'media/clip.txt');

        $this->get($url, ['Range' => 'bytes=2-5', 'If-Range' => '"stale"'])->assertOk();
    }

    public function test_temporary_urls_redirect_to_the_storage_service(): void
    {
        Storage::disk('cloud')->buildTemporaryUrlsUsing(fn ($path, $expiration, $options) => 'https://bucket.example.com/'.$path.'?sig=1&type='.urlencode($options['ResponseContentType'] ?? ''));
        config(['laravel-file-viewer.stream.use_temporary_urls' => true]);

        $response = $this->get(LaravelFileViewer::streamUrl('cloud', 'docs/report.pdf', 'Report.pdf', true));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://bucket.example.com/docs/report.pdf?sig=1', $location);
        $this->assertStringContainsString('type=application%2Fpdf', $location);
    }

    public function test_previews_from_non_local_disks_use_the_signed_route(): void
    {
        $data = LaravelFileViewer::disk('cloud')->file('docs/report.pdf')->render()->getData();

        $this->assertStringContainsString('/laravel-file-viewer/file?', $data['fileUrl']);
        $this->assertSame('application/pdf', $data['type']);
        $this->assertSame(strlen($this->pdfBytes()), $data['metadata']['size']);
    }

    public function test_local_disks_answer_304_too(): void
    {
        $this->putFile('a.txt', 'hello');
        $url = LaravelFileViewer::streamUrl('public', 'a.txt');
        $etag = $this->get($url)->headers->get('ETag');

        $this->assertNotEmpty($etag);
        $this->get($url, ['If-None-Match' => $etag])->assertStatus(304);
    }
}
