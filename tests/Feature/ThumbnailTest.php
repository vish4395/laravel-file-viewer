<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;
use Vish4395\LaravelFileViewer\Thumbnails\GenerateThumbnailJob;
use Vish4395\LaravelFileViewer\Thumbnails\ThumbnailManager;

class ThumbnailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD is not installed.');
        }
    }

    /** A valid one-page PDF with an xref table. */
    private function onePagePdf(): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 200] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length 44 >>\nstream\nBT /F1 24 Tf 40 90 Td (Thumbnail) Tj ET\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function png(int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 90));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    public function test_image_thumbnails_are_resized_and_cached_privately(): void
    {
        $this->putFile('photos/big.png', $this->png(1200, 800));

        $url = LaravelFileViewer::disk('public')->file('photos/big.png')->thumbnailUrl(300);
        $this->assertStringContainsString('w=320', $url); // snapped to an allowed width

        $response = $this->get($url);
        $response->assertOk();
        $this->assertContains($response->headers->get('Content-Type'), ['image/webp', 'image/jpeg']);
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        [$w, $h] = getimagesizefromstring($response->getContent());
        $this->assertSame([320, 213], [$w, $h]);

        $this->assertCount(1, Storage::disk('local')->allFiles('laravel-file-viewer/cache/thumbnails'));
        $this->get($url, ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
    }

    public function test_a_changed_file_gets_a_new_thumbnail(): void
    {
        $this->putFile('a.png', $this->png(400, 400));
        $this->get(LaravelFileViewer::thumbnailUrl('public', 'a.png'))->assertOk();
        touch(Storage::disk('public')->path('a.png'), time() + 60);
        $this->get(LaravelFileViewer::thumbnailUrl('public', 'a.png'))->assertOk();

        $this->assertCount(2, Storage::disk('local')->allFiles('laravel-file-viewer/cache/thumbnails'));
    }

    public function test_thumbnails_respect_the_gate_and_path_rules(): void
    {
        $this->putFile('a.png', $this->png(100, 100));
        $url = LaravelFileViewer::thumbnailUrl('public', 'a.png');

        Gate::define('view-file', fn ($user = null) => false);
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->get($url)->assertForbidden();

        config(['laravel-file-viewer.authorization.gate' => null]);
        $this->get(LaravelFileViewer::thumbnailUrl('public', '../a.png'))->assertNotFound();
    }

    public function test_decompression_bombs_and_unsupported_types_give_404(): void
    {
        config(['laravel-file-viewer.thumbnails.max_pixels' => 10_000]);
        $this->putFile('bomb.png', $this->png(200, 200)); // 40,000 pixels > limit
        $this->get(LaravelFileViewer::thumbnailUrl('public', 'bomb.png'))->assertNotFound();

        $this->putFile('notes.txt', 'hello');
        $this->get(LaravelFileViewer::thumbnailUrl('public', 'notes.txt'))->assertNotFound();

        // PDFs need conversion to be enabled.
        $this->putFile('a.pdf', $this->pdfBytes());
        $this->get(LaravelFileViewer::thumbnailUrl('public', 'a.pdf'))->assertNotFound();
    }

    public function test_thumbnails_can_be_turned_off(): void
    {
        config(['laravel-file-viewer.thumbnails.enabled' => false]);
        $this->putFile('a.png', $this->png(100, 100));
        $this->get(LaravelFileViewer::thumbnailUrl('public', 'a.png'))->assertNotFound();
    }

    public function test_pdf_first_page_with_pdftoppm_when_conversion_is_enabled(): void
    {
        $pdftoppm = (new ExecutableFinder)->find('pdftoppm');
        if ($pdftoppm === null) {
            $this->markTestSkipped('pdftoppm is not installed.');
        }
        config(['laravel-file-viewer.conversion.enabled' => true, 'laravel-file-viewer.conversion.binaries.pdftoppm' => $pdftoppm]);
        $this->putFile('a.pdf', $this->onePagePdf());

        $response = $this->get(LaravelFileViewer::thumbnailUrl('public', 'a.pdf', 160));

        $response->assertOk();
        $this->assertSame(160, getimagesizefromstring($response->getContent())[0]);
    }

    public function test_the_gallery_lists_lazy_thumbnails_with_an_icon_fallback(): void
    {
        $this->putFile('a.png', $this->png(100, 100));
        $this->putFile('b.txt', 'x');

        $html = LaravelFileViewer::disk('public')->gallery(['a.png', 'b.txt'])->render()->render();

        $this->assertSame(2, substr_count($html, 'loading="lazy"'));
        $this->assertStringContainsString('laravel-file-viewer/thumbnail?', $html);
        $this->assertStringContainsString('onerror="this.replaceWith(', $html);
    }

    public function test_converters_outside_the_allowlist_are_never_used(): void
    {
        config([
            'laravel-file-viewer.conversion.enabled' => true,
            'laravel-file-viewer.conversion.converters' => [],
            'laravel-file-viewer.conversion.binaries.ffmpeg' => PHP_BINARY, // "installed", but not allowed
        ]);
        $this->putFile('clip.mp4', 'x');

        $this->get(LaravelFileViewer::thumbnailUrl('public', 'clip.mp4'))->assertNotFound();
    }

    public function test_queued_mode_never_runs_programs_in_the_request(): void
    {
        $pdftoppm = (new ExecutableFinder)->find('pdftoppm');
        if ($pdftoppm === null) {
            $this->markTestSkipped('pdftoppm is not installed.');
        }
        Queue::fake();
        config([
            'cache.default' => 'array',
            'laravel-file-viewer.conversion.enabled' => true,
            'laravel-file-viewer.conversion.queue' => true,
            'laravel-file-viewer.conversion.binaries.pdftoppm' => $pdftoppm,
        ]);
        $this->putFile('a.pdf', $this->onePagePdf());
        $url = LaravelFileViewer::thumbnailUrl('public', 'a.pdf', 160);

        $this->get($url)->assertNotFound();
        $this->get($url)->assertNotFound();
        Queue::assertPushed(GenerateThumbnailJob::class, 1);

        (new GenerateThumbnailJob('public', 'a.pdf', 160))->handle(app(ThumbnailManager::class));
        $this->get($url)->assertOk();
    }

    public function test_size_caps_apply_to_every_type(): void
    {
        $pdftoppm = (new ExecutableFinder)->find('pdftoppm');
        if ($pdftoppm === null) {
            $this->markTestSkipped('pdftoppm is not installed.');
        }
        config(['laravel-file-viewer.conversion.enabled' => true, 'laravel-file-viewer.conversion.max_size' => 100, 'laravel-file-viewer.conversion.binaries.pdftoppm' => $pdftoppm]);
        $this->putFile('a.pdf', $this->onePagePdf());

        $this->get(LaravelFileViewer::thumbnailUrl('public', 'a.pdf'))->assertNotFound();
    }
}
