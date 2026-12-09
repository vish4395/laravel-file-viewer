<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class StreamAndSecurityTest extends TestCase
{
    public function test_show_without_url_serves_the_file_through_a_signed_route(): void
    {
        $this->putFile('docs/report.pdf', $this->pdfBytes());

        $view = LaravelFileViewer::show('report.pdf', 'docs/report.pdf', null, 'public');
        $url = $view->getData()['fileUrl'];

        $this->assertStringStartsWith('http://localhost/laravel-file-viewer/file?', $url);
        $this->assertStringContainsString('signature=', $url);

        $response = $this->get($url);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertSame($this->pdfBytes(), $this->body($response));
    }

    public function test_download_url_forces_an_attachment(): void
    {
        $this->putFile('docs/report.pdf', $this->pdfBytes());

        $view = LaravelFileViewer::show('Annual report.pdf', 'docs/report.pdf');
        $response = $this->get($view->getData()['downloadUrl']);

        $response->assertOk();
        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Annual report.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_app_provided_url_is_used_as_is(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        $data = LaravelFileViewer::show('a.pdf', 'a.pdf', 'https://cdn.example.com/a.pdf')->getData();

        $this->assertSame('https://cdn.example.com/a.pdf', $data['fileUrl']);
        $this->assertSame('https://cdn.example.com/a.pdf', $data['downloadUrl']);
    }

    public function test_non_ascii_file_names_get_a_valid_disposition(): void
    {
        $this->putFile('r.pdf', $this->pdfBytes());

        $url = LaravelFileViewer::streamUrl('public', 'r.pdf', 'Résumé 2026.pdf');
        $response = $this->get($url);

        $response->assertOk();
        $this->assertStringContainsString("filename*=utf-8''R%C3%A9sum%C3%A9%202026.pdf", $response->headers->get('Content-Disposition'));
    }

    public function test_range_requests_are_supported_on_local_disks(): void
    {
        $this->putFile('clip.txt', 'abcdefghij');

        $response = $this->get(LaravelFileViewer::streamUrl('public', 'clip.txt'), ['Range' => 'bytes=2-5']);

        $response->assertStatus(206);
        $response->assertHeader('Content-Range', 'bytes 2-5/10');
        $this->assertSame('cdef', $this->body($response));
    }

    public function test_only_passive_types_are_served_without_a_sandbox(): void
    {
        $sandboxed = [
            'page.html' => '<script>alert(1)</script>',
            'logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'feed.xml' => '<?xml version="1.0"?><rss><script>alert(1)</script></rss>',
            'style.xsl' => '<?xml version="1.0"?><xsl:stylesheet xmlns:xsl="http://www.w3.org/1999/XSL/Transform" version="1.0"/>',
            'data.json' => '{"a":1}',
            'app.js' => 'alert(1)',
            'blob.bin' => random_bytes(32),
        ];
        $passive = [
            'a.pdf' => $this->pdfBytes(),
            'a.png' => $this->pngBytes(),
            'notes.txt' => 'hello',
            'data.csv' => "a,b\n1,2\n",
        ];

        foreach ($sandboxed + $passive as $path => $contents) {
            $this->putFile($path, $contents);
            $csp = $this->get(LaravelFileViewer::streamUrl('public', $path))->headers->get('Content-Security-Policy');

            if (isset($sandboxed[$path])) {
                $this->assertStringStartsWith('sandbox;', (string) $csp, $path);
            } else {
                $this->assertNull($csp, $path);
            }
        }
    }

    public function test_tampered_signed_url_is_rejected(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());
        $this->putFile('secret.pdf', $this->pdfBytes());

        $url = LaravelFileViewer::streamUrl('public', 'a.pdf');

        $this->get(str_replace('path=a.pdf', 'path=secret.pdf', $url))->assertForbidden();
        $this->get('/laravel-file-viewer/file?disk=public&path=a.pdf')->assertForbidden();
    }

    public function test_expired_url_is_rejected(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        $url = LaravelFileViewer::streamUrl('public', 'a.pdf', null, false, 5);

        $this->travel(6)->minutes();

        $this->get($url)->assertForbidden();
    }

    public function test_url_expiry_is_configurable(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());
        config()->set('laravel-file-viewer.url_expiry', 10);

        parse_str((string) parse_url(LaravelFileViewer::streamUrl('public', 'a.pdf'), PHP_URL_QUERY), $query);

        $this->assertEqualsWithDelta(now()->addMinutes(10)->getTimestamp(), (int) $query['expires'], 2);
    }

    public function test_gate_is_checked_on_show_and_on_every_stream_request(): void
    {
        $this->putFile('private/a.pdf', $this->pdfBytes());
        config()->set('laravel-file-viewer.authorization.gate', 'view-file');

        $allowed = true;
        $calls = [];
        Gate::define('view-file', function (?Authenticatable $user, string $disk, string $path) use (&$allowed, &$calls) {
            $calls[] = [$disk, $path];

            return $allowed;
        });

        $url = LaravelFileViewer::show('a.pdf', 'private/a.pdf')->getData()['fileUrl'];
        $this->get($url)->assertOk();
        $this->assertSame([['public', 'private/a.pdf'], ['public', 'private/a.pdf']], $calls);

        // Access revoked after the URL was issued: the signed URL alone is not enough.
        $allowed = false;
        $this->get($url)->assertForbidden();

        $this->expectException(HttpException::class);
        LaravelFileViewer::show('a.pdf', 'private/a.pdf');
    }

    public static function refusedPaths(): array
    {
        return [
            'traversal' => ['../outside.pdf'],
            'nested traversal' => ['docs/../../outside.pdf'],
            'backslash traversal' => ['docs\\..\\..\\outside.pdf'],
            'env file' => ['.env'],
            'hidden directory' => ['.git/config'],
            'denied extension' => ['keys/server.pem'],
            'denied extension upper case' => ['keys/SERVER.KEY'],
            'null byte' => ["a.pdf\0.txt"],
            'empty' => [''],
        ];
    }

    #[DataProvider('refusedPaths')]
    public function test_unsafe_paths_are_refused(string $path): void
    {
        try {
            LaravelFileViewer::show('x', $path);
            $this->fail("Path [$path] was not refused.");
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        // Even with a valid signature, the stream route refuses the path.
        $this->get(LaravelFileViewer::streamUrl('public', $path))->assertNotFound();
    }

    public function test_missing_file_is_a_404(): void
    {
        $this->expectException(HttpException::class);

        LaravelFileViewer::show('nope.pdf', 'nope.pdf');
    }

    public function test_denied_extensions_are_configurable(): void
    {
        config()->set('laravel-file-viewer.security.denied_extensions', ['pdf']);
        $this->putFile('a.pdf', $this->pdfBytes());

        $this->get(LaravelFileViewer::streamUrl('public', 'a.pdf'))->assertNotFound();
    }

    public function test_metadata_is_escaped(): void
    {
        $this->putFile('a.txt', 'x');

        $html = LaravelFileViewer::show('<img src=x onerror=alert(1)>.txt', 'a.txt', null, null, [
            ['label' => '<b>Owner</b>', 'value' => '<script>alert(1)</script>'],
        ])->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_disks_outside_the_allowlist_are_refused(): void
    {
        Storage::fake('documents');
        config()->set('filesystems.disks.documents', ['driver' => 'local', 'root' => storage_path('framework/testing/disks/documents')]);
        Storage::disk('documents')->put('a.txt', 'secret');
        $this->putFile('b.txt', 'public');

        config()->set('laravel-file-viewer.security.allowed_disks', ['documents']);

        $this->assertSame(6, LaravelFileViewer::show('a.txt', 'a.txt', disk: 'documents')->getData()['file']->size);

        try {
            LaravelFileViewer::show('b.txt', 'b.txt', disk: 'public');
            $this->fail('A disk outside the allowlist was previewed.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function test_stream_route_rechecks_the_allowlist(): void
    {
        $this->putFile('a.txt', 'hello');
        $url = LaravelFileViewer::streamUrl('public', 'a.txt', 'a.txt');

        $this->get($url)->assertOk();

        config()->set('laravel-file-viewer.security.allowed_disks', ['documents']);
        $this->get($url)->assertNotFound();
    }

    public function test_unknown_disks_are_a_404_not_a_server_error(): void
    {
        try {
            LaravelFileViewer::show('a.txt', 'a.txt', disk: 'does-not-exist');
            $this->fail('An unknown disk did not abort.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        $this->get(LaravelFileViewer::streamUrl('does-not-exist', 'a.txt', 'a.txt'))->assertNotFound();
    }
}
