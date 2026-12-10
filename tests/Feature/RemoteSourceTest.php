<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vish4395\LaravelFileViewer\Events\PreviewDenied;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Remote\RemoteResponse;
use Vish4395\LaravelFileViewer\Remote\RemoteTransport;
use Vish4395\LaravelFileViewer\Security\RemoteUrlGuard;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class RemoteSourceTest extends TestCase
{
    /** @var array<string, list<string>> */
    private array $dns = [
        'files.example.com' => ['93.184.216.34'],
        'cdn.example.com' => ['93.184.216.35'],
        'rebind.example.com' => ['93.184.216.36', '10.0.0.5'],
        'internal.example.com' => ['127.0.0.1'],
        'v6.example.com' => ['2606:2800:220:1:248:1893:25c8:1946'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['laravel-file-viewer.remote.enabled' => true]);
        $this->app->bind(RemoteUrlGuard::class, fn () => new RemoteUrlGuard(fn (string $host) => $this->dns[$host] ?? []));
        $this->transport = new FakeTransport;
        $this->app->instance(RemoteTransport::class, $this->transport);
    }

    private FakeTransport $transport;

    /** @param  array<string, string>  $headers */
    private function respond(string $host, int $status, string $body = '', array $headers = []): void
    {
        $this->transport->routes[$host] = [$status, $body, $headers];
    }

    private function guard(): RemoteUrlGuard
    {
        return $this->app->make(RemoteUrlGuard::class);
    }

    public static function refused(): array
    {
        return [
            'file scheme' => ['file:///etc/passwd'],
            'ftp' => ['ftp://files.example.com/a.pdf'],
            'gopher' => ['gopher://files.example.com/'],
            'credentials' => ['https://user:pass@files.example.com/a.pdf'],
            'odd port' => ['https://files.example.com:8443/a.pdf'],
            'localhost name' => ['http://internal.example.com/a.pdf'],
            'loopback literal' => ['http://127.0.0.1/a.pdf'],
            'private 10/8' => ['http://10.1.2.3/a.pdf'],
            'private 192.168' => ['http://192.168.1.10/a.pdf'],
            'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'],
            'cgnat' => ['http://100.64.0.1/a.pdf'],
            'zero' => ['http://0.0.0.0/a.pdf'],
            'ipv6 loopback' => ['http://[::1]/a.pdf'],
            'ipv6 unique local' => ['http://[fd00::1]/a.pdf'],
            'ipv6 link local' => ['http://[fe80::1]/a.pdf'],
            'ipv4-mapped private' => ['http://[::ffff:10.0.0.1]/a.pdf'],
            'nat64 private' => ['http://[64:ff9b::7f00:1]/a.pdf'],
            'one private answer' => ['https://rebind.example.com/a.pdf'],
            'unresolvable' => ['https://nowhere.example.com/a.pdf'],
            'control characters' => ["https://files.example.com/a.pdf\r\nX: y"],
            'backslash authority trick' => ['https://files.example.com\\@127.0.0.1/a.pdf'],
            'underscore host' => ['https://bad_host.example.com/a.pdf'],
            'percent-encoded host' => ['https://files%2eexample.com/a.pdf'],
            'decimal ip host' => ['http://2130706433/a.pdf'],
            'short ip host' => ['http://127.1/a.pdf'],
            'hex ip host' => ['http://0x7f.0x0.0x0.0x1/a.pdf'],
            'octal ip host' => ['http://0177.0.0.1/a.pdf'],
            'hex label' => ['http://0x7f.example.com/a.pdf'],
        ];
    }

    #[DataProvider('refused')]
    public function test_unsafe_urls_are_refused(string $url): void
    {
        $this->assertNull($this->guard()->check($url));
    }

    public function test_public_hosts_pass_and_are_pinned(): void
    {
        $this->assertSame('93.184.216.34', $this->guard()->check('https://files.example.com/a.pdf')['ip']);
        $this->assertNotNull($this->guard()->check('https://v6.example.com/a.pdf'));
        $this->assertNotNull($this->guard()->check('http://93.184.216.34/a.pdf'));
    }

    public function test_remote_sources_are_off_by_default(): void
    {
        config(['laravel-file-viewer.remote.enabled' => false]);
        $this->assertNull($this->guard()->check('https://files.example.com/a.pdf'));

        Event::fake([PreviewDenied::class]);
        try {
            LaravelFileViewer::remote('https://files.example.com/a.pdf')->render();
            $this->fail('Expected 404');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        Event::assertDispatched(PreviewDenied::class, fn ($e) => $e->reason === PreviewDenied::REASON_DISK_NOT_ALLOWED);
    }

    public function test_the_host_allowlist_is_enforced(): void
    {
        config(['laravel-file-viewer.remote.allowed_hosts' => ['*.example.com']]);
        $this->assertNotNull($this->guard()->check('https://cdn.example.com/a.pdf'));

        config(['laravel-file-viewer.remote.allowed_hosts' => ['files.example.com']]);
        $this->assertNull($this->guard()->check('https://cdn.example.com/a.pdf'));
        $this->assertNull($this->guard()->check('https://files.example.com.evil.test/a.pdf'));
    }

    public function test_a_remote_pdf_is_previewed_and_relayed(): void
    {
        $this->respond('files.example.com', 200, $this->pdfBytes(), ['Content-Type' => 'application/pdf', 'Content-Length' => (string) strlen($this->pdfBytes())]);

        $data = LaravelFileViewer::remote('https://files.example.com/reports/Q3%20report.pdf')->render()->getData();

        $this->assertSame('Q3 report.pdf', $data['fileName']);
        $this->assertSame('application/pdf', $data['type']);
        $this->assertStringContainsString('/laravel-file-viewer/remote?', $data['fileUrl']);

        $response = $this->get($data['fileUrl']);
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($this->pdfBytes(), $response->streamedContent());
        // Every request went to the checked address of the host.
        $this->assertSame(['93.184.216.34'], array_values(array_unique(array_column($this->transport->sent, 'ip'))));
    }

    public function test_redirects_into_private_networks_are_refused(): void
    {
        $this->respond('files.example.com', 302, '', ['Location' => 'http://169.254.169.254/latest/meta-data/']);
        $this->respond('169.254.169.254', 200, 'SECRET');

        try {
            LaravelFileViewer::remote('https://files.example.com/a.pdf')->render();
            $this->fail('Expected 404');
        } catch (HttpException) {
            $this->assertNotContains('169.254.169.254', array_column($this->transport->sent, 'host'));
        }
    }

    public function test_safe_redirects_are_followed(): void
    {
        $this->respond('files.example.com', 301, '', ['Location' => '/elsewhere/../a.pdf']);
        $this->transport->routes['files.example.com/elsewhere/../a.pdf'] = [301, '', ['Location' => 'https://cdn.example.com/a.pdf']];
        $this->respond('cdn.example.com', 200, '', ['Content-Type' => 'application/pdf', 'Content-Length' => '10']);

        $this->assertSame('application/pdf', LaravelFileViewer::remote('https://files.example.com/a.pdf')->render()->getData()['type']);
    }

    public function test_files_over_the_size_limit_are_refused(): void
    {
        config(['laravel-file-viewer.remote.max_size' => 100]);
        $this->respond('files.example.com', 200, '', ['Content-Type' => 'application/pdf', 'Content-Length' => '5000']);

        try {
            LaravelFileViewer::remote('https://files.example.com/a.pdf')->render();
            $this->fail('Expected 413');
        } catch (HttpException $e) {
            $this->assertSame(413, $e->getStatusCode());
        }
    }

    public function test_the_remote_server_cannot_make_the_file_html(): void
    {
        $this->respond('files.example.com', 200, '<script>alert(1)</script>', ['Content-Type' => 'text/html']);

        $url = LaravelFileViewer::remoteStreamUrl('https://files.example.com/download?id=7', 'notes');
        $response = $this->get($url);

        $response->assertOk();
        $this->assertNotSame('text/html', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_the_stream_route_rechecks_the_url_and_the_gate(): void
    {
        $url = LaravelFileViewer::remoteStreamUrl('http://127.0.0.1/admin');
        $this->get($url)->assertNotFound();

        Gate::define('view-file', fn (?User $user, $disk, $path) => $disk === '@remote' && str_contains($path, 'allowed'));
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->respond('files.example.com', 200, 'x');

        $this->get(LaravelFileViewer::remoteStreamUrl('https://files.example.com/secret.pdf'))->assertForbidden();
        $this->get(LaravelFileViewer::remoteStreamUrl('https://files.example.com/allowed.pdf'))->assertOk();
    }

    public function test_previews_of_remote_files_travel_through_the_signed_preview_url(): void
    {
        $this->respond('files.example.com', 200, '', ['Content-Type' => 'image/png', 'Content-Length' => '10']);

        $previewUrl = LaravelFileViewer::remote('https://files.example.com/photo.png')->previewUrl();
        $html = $this->get($previewUrl)->assertOk()->getContent();

        $this->assertStringContainsString('photo.png', $html);
        $this->assertStringContainsString('laravel-file-viewer/remote?', $html);
    }

    public function test_body_is_cut_off_at_the_limit_when_the_size_is_not_announced(): void
    {
        config(['laravel-file-viewer.remote.max_size' => 10]);
        $this->respond('files.example.com', 200, str_repeat('A', 100));

        $response = $this->get(LaravelFileViewer::remoteStreamUrl('https://files.example.com/big.bin'));

        $this->assertLessThanOrEqual(10, strlen($response->streamedContent()));
    }

    public function test_ranges_are_relayed(): void
    {
        $this->respond('files.example.com', 206, '2345', ['Content-Range' => 'bytes 2-5/10', 'Content-Length' => '4']);

        $response = $this->get(LaravelFileViewer::remoteStreamUrl('https://files.example.com/clip.mp4'), ['Range' => 'bytes=2-5']);

        $response->assertStatus(206)->assertHeader('Content-Range', 'bytes 2-5/10');
        $this->assertSame('bytes=2-5', end($this->transport->sent)['headers']['Range'] ?? null);
    }

    public function test_the_canonical_url_is_requested_not_the_callers_string(): void
    {
        $this->respond('files.example.com', 200, '', ['Content-Type' => 'application/pdf', 'Content-Length' => '10']);

        LaravelFileViewer::remote('HTTPS://FILES.EXAMPLE.COM./docs/a.pdf?x=1#frag')->render();

        $this->assertSame('https://files.example.com/docs/a.pdf?x=1', $this->transport->sent[0]['url']);
    }

    public function test_the_gate_is_checked_for_every_redirect_target(): void
    {
        Gate::define('view-file', fn (?User $user, $disk, $path) => ! str_contains($path, 'cdn.example.com'));
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->respond('files.example.com', 302, '', ['Location' => 'https://cdn.example.com/private.pdf']);
        $this->respond('cdn.example.com', 200, 'SECRET', ['Content-Type' => 'application/pdf']);

        try {
            LaravelFileViewer::remote('https://files.example.com/a.pdf')->render();
            $this->fail('Expected 403');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertNotContains('cdn.example.com', array_column($this->transport->sent, 'host'));
    }

    public function test_metadata_and_redirect_bodies_are_read_only_briefly(): void
    {
        $this->respond('files.example.com', 302, str_repeat('R', 100000), ['Location' => 'https://cdn.example.com/a.pdf']);
        $this->respond('cdn.example.com', 200, '', ['Content-Type' => 'application/pdf', 'Content-Length' => '10']);

        LaravelFileViewer::remote('https://files.example.com/a.pdf')->render();

        $this->assertLessThanOrEqual(8192 + 3, $this->transport->bytesRead);
    }

    public function test_the_gate_sees_the_canonical_url(): void
    {
        $seen = [];
        Gate::define('view-file', function (?User $user, $disk, $path) use (&$seen) {
            $seen[] = $path;

            return true;
        });
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->respond('files.example.com', 200, '', ['Content-Type' => 'application/pdf', 'Content-Length' => '10']);

        LaravelFileViewer::remote('HTTPS://Files.Example.COM./a.pdf#x')->render();

        $this->assertContains('https://files.example.com/a.pdf', $seen);
        $this->assertNotContains('HTTPS://Files.Example.COM./a.pdf#x', $seen);
    }
}

/** Records requests; answers from $routes keyed by "host" or "host/path". */
class FakeTransport implements RemoteTransport
{
    /** @var array<string, array{int, string, array<string, string>}> */
    public array $routes = [];

    /** @var list<array{method: string, url: string, host: string, ip: string, headers: array<string, string>}> */
    public array $sent = [];

    public int $bytesRead = 0;

    public function send(string $method, string $url, array $headers, array $target, int $timeout): ?RemoteResponse
    {
        $this->sent[] = ['method' => $method, 'url' => $url, 'host' => $target['host'], 'ip' => $target['ip'], 'headers' => $headers];
        $path = (string) parse_url($url, PHP_URL_PATH);
        [$status, $body, $resHeaders] = $this->routes[$target['host'].$path] ?? $this->routes[$target['host']] ?? [404, '', []];
        $lower = array_change_key_case($resHeaders, CASE_LOWER);

        return new RemoteResponse($status, $lower, function () use ($method, $body) {
            // (bytesRead counts what the consumer actually pulled)
            if ($method !== 'HEAD' && $body !== '') {
                foreach (str_split($body, 3) as $chunk) {
                    $this->bytesRead += strlen($chunk);
                    yield $chunk;
                }
            }
        });
    }
}
