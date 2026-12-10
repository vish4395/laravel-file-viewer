<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Vish4395\LaravelFileViewer\Events\FileDownloaded;
use Vish4395\LaravelFileViewer\Events\FileStreamed;
use Vish4395\LaravelFileViewer\Events\PreviewAuthorized;
use Vish4395\LaravelFileViewer\Events\PreviewDenied;
use Vish4395\LaravelFileViewer\Events\PreviewOpened;
use Vish4395\LaravelFileViewer\Events\PreviewRequested;
use Vish4395\LaravelFileViewer\Events\RendererResolved;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class EventsTest extends TestCase
{
    public function test_a_successful_preview_dispatches_requested_resolved_and_opened(): void
    {
        Event::fake();
        $this->putFile('docs/report.pdf', $this->pdfBytes());

        LaravelFileViewer::show('Report.pdf', 'docs/report.pdf', null, 'public');

        Event::assertDispatched(PreviewRequested::class, fn ($e) => $e->disk === 'public' && $e->path === 'docs/report.pdf');
        Event::assertDispatched(RendererResolved::class, fn ($e) => $e->renderer === 'pdf' && $e->extension === 'pdf');
        Event::assertDispatched(PreviewOpened::class, fn ($e) => $e->name === 'Report.pdf' && $e->mimeType === 'application/pdf' && $e->renderer === 'pdf');
        Event::assertNotDispatched(PreviewDenied::class);
        Event::assertNotDispatched(PreviewAuthorized::class); // no gate configured
    }

    public function test_payloads_carry_no_signed_urls(): void
    {
        Event::fake();
        $this->putFile('a.pdf', $this->pdfBytes());

        LaravelFileViewer::show('a.pdf', 'a.pdf');

        foreach (Event::dispatchedEvents() as $class => $events) {
            foreach ($events as [$event]) {
                $this->assertStringNotContainsString('signature', serialize(get_object_vars($event)), $class);
            }
        }
    }

    public function test_unknown_types_resolve_to_no_renderer(): void
    {
        Event::fake();
        $this->putFile('data.bin', "\x00\x01\x02");

        LaravelFileViewer::show('data.bin', 'data.bin');

        Event::assertDispatched(RendererResolved::class, fn ($e) => $e->renderer === null);
        Event::assertDispatched(PreviewOpened::class, fn ($e) => $e->renderer === null);
    }

    public function test_denials_carry_a_reason(): void
    {
        Event::fake([PreviewDenied::class]);
        $this->putFile('a.pdf', $this->pdfBytes());

        $this->expectAbort(fn () => LaravelFileViewer::show('x', '../etc/passwd'));
        $this->expectAbort(fn () => LaravelFileViewer::show('x', 'missing.pdf'));
        config(['laravel-file-viewer.security.allowed_disks' => ['other']]);
        $this->expectAbort(fn () => LaravelFileViewer::show('a', 'a.pdf', null, 'public'));
        config(['laravel-file-viewer.security.allowed_disks' => []]);
        Gate::define('view-file', fn ($user = null) => false);
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->expectAbort(fn () => LaravelFileViewer::show('a', 'a.pdf'));

        $reasons = Event::dispatched(PreviewDenied::class)->map(fn ($args) => $args[0]->reason)->all();
        $this->assertSame([
            PreviewDenied::REASON_INVALID_PATH,
            PreviewDenied::REASON_NOT_FOUND,
            PreviewDenied::REASON_DISK_NOT_ALLOWED,
            PreviewDenied::REASON_UNAUTHORIZED,
        ], $reasons);
    }

    public function test_gate_success_is_reported_for_preview_and_stream(): void
    {
        Gate::define('view-file', fn ($user = null) => true);
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->putFile('a.pdf', $this->pdfBytes());
        $url = LaravelFileViewer::show('a.pdf', 'a.pdf')->getData()['fileUrl'];

        Event::fake([PreviewAuthorized::class]);
        LaravelFileViewer::show('a.pdf', 'a.pdf');
        $this->get($url)->assertOk();

        Event::assertDispatched(PreviewAuthorized::class, fn ($e) => $e->context === 'preview');
        Event::assertDispatched(PreviewAuthorized::class, fn ($e) => $e->context === 'stream');
    }

    public function test_streams_and_downloads_are_reported_once_per_view(): void
    {
        $this->putFile('v.pdf', $this->pdfBytes());
        $data = LaravelFileViewer::show('v.pdf', 'v.pdf')->getData();

        Event::fake([FileStreamed::class, FileDownloaded::class]);
        $this->get($data['fileUrl'])->assertOk();
        $this->get($data['fileUrl'], ['Range' => 'bytes=0-99']);
        $this->get($data['fileUrl'], ['Range' => 'bytes=100-199']); // seeking: not a new view
        $this->get($data['downloadUrl'])->assertOk();

        Event::assertDispatchedTimes(FileStreamed::class, 2);
        Event::assertDispatchedTimes(FileDownloaded::class, 1);
    }

    private function expectAbort(callable $call): void
    {
        try {
            $call();
            $this->fail('Expected an HTTP abort.');
        } catch (HttpException) {
            // expected
        }
    }
}
