<?php

namespace Vish4395\LaravelFileViewer\Tests\Feature;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Vish4395\LaravelFileViewer\Contracts\Renderer;
use Vish4395\LaravelFileViewer\Events\PreviewAuthorized;
use Vish4395\LaravelFileViewer\Events\PreviewDenied;
use Vish4395\LaravelFileViewer\Events\PreviewRequested;
use Vish4395\LaravelFileViewer\LaravelFileViewer;
use Vish4395\LaravelFileViewer\LaravelFileViewerFacade;
use Vish4395\LaravelFileViewer\PreviewFile;
use Vish4395\LaravelFileViewer\Renderers\RendererRegistry;
use Vish4395\LaravelFileViewer\Renderers\ViewRenderer;
use Vish4395\LaravelFileViewer\Tests\TestCase;

class ApiTest extends TestCase
{
    public function test_v2_show_call_still_works(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        $view = LaravelFileViewer::show(
            fileName: 'a.pdf',
            filePath: 'a.pdf',
            fileUrl: asset('storage/a.pdf'),
            disk: 'public',
            fileData: [['label' => 'Uploaded by', 'value' => 'Jane Doe']],
        );

        $data = $view->getData();
        $this->assertSame('laravel-file-viewer::previewFilePdf', $view->name());
        $this->assertSame('http://localhost/storage/a.pdf', $data['fileUrl']);
        $this->assertSame('application/pdf', $data['type']);
        $this->assertSame(['size' => strlen($this->pdfBytes())], $data['metadata']);
        $this->assertSame('fa-solid fa-file-pdf', $data['iconClass']);
        $this->assertSame([['label' => 'Uploaded by', 'value' => 'Jane Doe']], $data['fileData']);
        $this->assertStringContainsString('Uploaded by: Jane Doe', $view->render());
    }

    public function test_facade_proxies_to_the_class(): void
    {
        $this->putFile('a.txt', 'x');

        $this->assertSame('laravel-file-viewer::previewFileText', LaravelFileViewerFacade::show('a.txt', 'a.txt')->name());
        $this->assertInstanceOf(View::class, LaravelFileViewerFacade::disk('public')->file('a.txt')->render());
    }

    public function test_fluent_api(): void
    {
        $this->putFile('docs/report.pdf', $this->pdfBytes());

        $view = LaravelFileViewer::disk('public')
            ->file('docs/report.pdf')
            ->name('Annual Report')
            ->metadata(['Department' => 'Finance'])
            ->expiresIn(15)
            ->render();

        $data = $view->getData();
        $this->assertSame('Annual Report', $data['fileName']);
        $this->assertSame([['label' => 'Department', 'value' => 'Finance']], $data['fileData']);
        parse_str((string) parse_url($data['fileUrl'], PHP_URL_QUERY), $query);
        $this->assertEqualsWithDelta(now()->addMinutes(15)->getTimestamp(), (int) $query['expires'], 2);
    }

    public function test_fluent_api_uses_the_default_disk_and_base_name(): void
    {
        $this->putFile('img/photo.png', $this->pngBytes());

        $data = LaravelFileViewer::file('img/photo.png')->render()->getData();

        $this->assertSame('photo.png', $data['fileName']);
        $this->assertSame('public', $data['file']->disk);
    }

    public function test_pending_preview_can_be_returned_from_a_route(): void
    {
        $this->putFile('a.txt', 'hello');
        Route::get('/preview-test', fn () => LaravelFileViewer::file('a.txt'));

        $this->get('/preview-test')->assertOk()->assertSee('a.txt');
    }

    public function test_pending_preview_requires_a_file(): void
    {
        $this->expectException(\LogicException::class);

        LaravelFileViewer::disk('public')->render();
    }

    public function test_preview_url_serves_the_viewer_page(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        $url = LaravelFileViewer::disk('public')->file('a.pdf')->name('Report.pdf')->metadata(['Owner' => 'Ann'])->previewUrl();

        $this->get($url)->assertOk()->assertSee('Report.pdf')->assertSee('Owner: Ann')->assertSee('pdf.min.js');
        $this->get(str_replace('path=a.pdf', 'path=b.pdf', $url))->assertForbidden();
    }

    public function test_blade_component_embeds_a_signed_preview_iframe(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        $html = Blade::render('<x-laravel-file-viewer::viewer path="a.pdf" height="400px" class="rounded" />');

        $this->assertStringContainsString('<iframe src="http://localhost/laravel-file-viewer/preview?', $html);
        $this->assertStringContainsString('height:400px', $html);
        $this->assertStringContainsString('class="rounded"', $html);

        preg_match('/src="([^"]+)"/', $html, $m);
        $this->get(html_entity_decode($m[1]))->assertOk()->assertSee('a.pdf');
    }

    public function test_docx_frame_sanitizes_the_document_before_showing_it(): void
    {
        $url = \URL::temporarySignedRoute('laravel-file-viewer.docx-frame', now()->addMinute(), ['url' => '/a.docx']);
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertStringContainsString('renderAltChunks: false', $html);
        $this->assertStringContainsString('purifier.sanitize(staging, PURIFY)', $html);
        $this->assertStringContainsString('vendor/laravel-file-viewer/dompurify/dist/purify.min.js', $html);
    }

    public function test_frame_routes_accept_only_signed_http_or_same_origin_urls(): void
    {
        $sign = fn (array $params) => \URL::temporarySignedRoute('laravel-file-viewer.docx-frame', now()->addMinute(), $params);

        $this->get($sign(['url' => 'https://cdn.example.com/a.docx']))->assertOk()->assertSee('docx-preview.min.js');
        $this->get($sign(['url' => '/storage/a.docx']))->assertOk();
        $this->get($sign(['url' => 'javascript:alert(1)']))->assertStatus(400);
        $this->get($sign(['url' => '//evil.example/a.docx']))->assertStatus(400);
        $this->get($sign([]))->assertStatus(400);
        $this->get('/laravel-file-viewer/docx-frame?url=https://cdn.example.com/a.docx')->assertForbidden();

        $odf = fn (array $params) => \URL::temporarySignedRoute('laravel-file-viewer.odf-frame', now()->addMinute(), $params);
        $this->get($odf(['url' => '/storage/a.odt', 'type' => 'odt']))->assertOk()->assertSee('odf-viewer.min.js');
        $this->get($odf(['url' => '/storage/a.odt', 'type' => 'exe']))->assertStatus(400);
    }

    public function test_routes_use_the_default_prefix(): void
    {
        $this->assertSame('laravel-file-viewer/file', Route::getRoutes()->getByName('laravel-file-viewer.file')->uri());
    }

    public function test_custom_renderer_can_be_registered_and_wins_by_priority(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());

        LaravelFileViewer::registerRenderer(new ViewRenderer('my-pdf', 'laravel-file-viewer::previewFileText', ['application/pdf'], [], 100));

        $this->assertSame('laravel-file-viewer::previewFileText', LaravelFileViewer::show('a.pdf', 'a.pdf')->name());
    }

    public function test_custom_renderer_contract(): void
    {
        $this->putFile('model.xyz', 'custom');

        LaravelFileViewer::registerRenderer(new class implements Renderer
        {
            public function name(): string
            {
                return 'xyz';
            }

            public function priority(): int
            {
                return 10;
            }

            public function supports(PreviewFile $file): bool
            {
                return $file->extension === 'xyz';
            }

            public function render(PreviewFile $file, array $viewData): View
            {
                return view('laravel-file-viewer::previewFileOffice', $viewData + ['custom' => true]);
            }
        });

        $this->assertTrue(LaravelFileViewer::show('model.xyz', 'model.xyz')->getData()['custom']);
    }

    public function test_renderer_with_same_name_replaces_the_built_in_one(): void
    {
        $this->putFile('a.csv', "a,b\n");

        LaravelFileViewer::registerRenderer(new ViewRenderer('csv', 'laravel-file-viewer::previewFileText', ['text/csv'], ['csv'], 80));

        $this->assertSame('laravel-file-viewer::previewFileText', LaravelFileViewer::show('a.csv', 'a.csv')->name());
        $this->assertCount(count(RendererRegistry::defaults()), LaravelFileViewer::renderers()->all());
    }

    public function test_renderers_can_be_disabled_and_registered_from_config(): void
    {
        $this->app['config']->set('laravel-file-viewer.renderers.disable', ['pdf']);
        $this->app['config']->set('laravel-file-viewer.renderers.register', [ConfigRegisteredRenderer::class]);
        $this->app->forgetInstance(RendererRegistry::class);

        $registry = LaravelFileViewer::renderers();
        $this->assertFalse($registry->has('pdf'));
        $this->assertTrue($registry->has('config-renderer'));

        $this->putFile('a.pdf', $this->pdfBytes());
        $this->assertSame('laravel-file-viewer::previewFileOffice', LaravelFileViewer::show('a.pdf', 'a.pdf')->name());
    }

    public function test_invalid_configured_renderer_class_is_reported(): void
    {
        $this->app['config']->set('laravel-file-viewer.renderers.register', [\stdClass::class]);
        $this->app->forgetInstance(RendererRegistry::class);

        $this->expectException(\InvalidArgumentException::class);
        LaravelFileViewer::renderers();
    }

    public function test_formats_command_lists_renderers(): void
    {
        $this->artisan('file-viewer:formats')
            ->expectsOutputToContain('application/pdf')
            ->doesntExpectOutputToContain('(custom)')
            ->assertSuccessful();
    }

    public function test_install_command_publishes_assets(): void
    {
        $published = public_path('vendor/laravel-file-viewer');
        $existed = is_dir($published); // the workbench demo shares this skeleton; keep its assets
        $target = $published.'/prism/prism.min.js';
        if (! $existed) {
            @unlink($target);
        }

        $this->artisan('file-viewer:install')->assertSuccessful();

        $this->assertFileExists($target);
        $this->assertFileExists($published.'/file-viewer/viewer.js');
        if (! $existed) {
            $this->app['files']->deleteDirectory($published);
        }
    }

    public function test_doctor_passes_on_a_good_install_without_printing_secrets(): void
    {
        $published = public_path('vendor/laravel-file-viewer');
        $existed = is_dir($published);
        $this->artisan('file-viewer:install')->assertSuccessful();

        config([
            'filesystems.disks.s3' => ['driver' => 's3', 'key' => 'AKIA-SECRET-KEY', 'secret' => 'super-secret-value'],
            'laravel-file-viewer.security.allowed_disks' => ['public', 's3', 'local'],
        ]);
        Gate::define('view-file', fn ($user = null) => true);
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);

        $this->artisan('file-viewer:doctor')
            ->expectsOutputToContain('Published assets')
            ->expectsOutputToContain('Everything looks good')
            ->doesntExpectOutputToContain('AKIA-SECRET-KEY')
            ->doesntExpectOutputToContain('super-secret-value')
            ->assertSuccessful();

        if (! $existed) {
            $this->app['files']->deleteDirectory($published);
        }
    }

    public function test_allows_answers_the_access_checks_without_aborting(): void
    {
        $this->putFile('a.pdf', $this->pdfBytes());
        $this->putFile('secret.pdf', $this->pdfBytes());
        $events = [PreviewRequested::class, PreviewAuthorized::class, PreviewDenied::class];
        Event::fake($events);

        $this->assertTrue(LaravelFileViewer::allows('public', 'a.pdf'));
        $this->assertFalse(LaravelFileViewer::allows('public', 'missing.pdf'));
        $this->assertTrue(LaravelFileViewer::allows('public', 'missing.pdf', checkExists: false));
        $this->assertFalse(LaravelFileViewer::allows('public', '../a.pdf'));
        $this->assertFalse(LaravelFileViewer::allows('public', '.env'));

        Gate::define('view-file', fn ($user, string $disk, string $path) => $path !== 'secret.pdf');
        config(['laravel-file-viewer.authorization.gate' => 'view-file']);
        $this->be(new User);

        $this->assertTrue(LaravelFileViewer::allows('public', 'a.pdf'));
        $this->assertFalse(LaravelFileViewer::allows('public', 'secret.pdf'));

        foreach ($events as $event) {
            Event::assertNotDispatched($event);
        }
    }

    public function test_allows_is_false_when_the_storage_check_fails(): void
    {
        $disk = \Mockery::mock(Filesystem::class);
        $disk->shouldReceive('exists')->andThrow(new \RuntimeException('S3 unreachable'));
        Storage::set('public', $disk);

        $this->assertFalse(LaravelFileViewer::allows('public', 'a.pdf'));
        $this->assertTrue(LaravelFileViewer::allows('public', 'a.pdf', checkExists: false));
    }

    public function test_doctor_fails_on_an_undefined_gate_and_unknown_disk(): void
    {
        config([
            'laravel-file-viewer.authorization.gate' => 'no-such-ability',
            'laravel-file-viewer.security.allowed_disks' => ['public', 'missing-disk'],
        ]);

        $this->artisan('file-viewer:doctor')
            ->expectsOutputToContain('no-such-ability')
            ->expectsOutputToContain('missing-disk')
            ->assertFailed();
    }
}

class ConfigRegisteredRenderer extends ViewRenderer
{
    public function __construct()
    {
        parent::__construct('config-renderer', 'laravel-file-viewer::previewFileText', ['application/x-config-test']);
    }
}
