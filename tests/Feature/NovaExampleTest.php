<?php

/*
 * Minimal stand-ins for the documented Laravel Nova 4/5 action API surface used by the
 * example in docs/integrations.md. laravel/nova is a paid package and is not installed
 * here, so these stubs mirror only the documented signatures (docs/v4 and docs/v5):
 * Action::make(), Action::openInNewTab($name, $url) as a static-action factory for
 * registration, ActionResponse::openInNewTab($url) / ::danger($message) as handle()
 * responses, and the showInline() / withoutConfirmation() / sole() registration methods.
 */

namespace Laravel\Nova\Actions {
    class Action
    {
        public $showInline = false;

        public $withoutConfirmation = false;

        public $sole = false;

        public $name = null;

        public $url = null;

        public static function make(mixed ...$args): static
        {
            return new static(...$args);
        }

        public static function openInNewTab(string $name, string $url): static
        {
            // Static-action factory used at registration time (name first, then URL).
            // It is not a handle() response; returning it is the old example's bug.
            $action = new static;
            $action->name = $name;
            $action->url = $url;

            return $action;
        }

        public function showInline(bool $showInline = true): static
        {
            $this->showInline = $showInline;

            return $this;
        }

        public function withoutConfirmation(): static
        {
            $this->withoutConfirmation = true;

            return $this;
        }

        public function sole(): static
        {
            $this->sole = true;

            return $this;
        }
    }

    class ActionResponse
    {
        public function __construct(
            public string $type,
            public ?string $url = null,
            public ?string $message = null,
        ) {}

        public static function openInNewTab(string $url): static
        {
            return new static('openInNewTab', url: $url);
        }

        public static function danger(string $message): static
        {
            return new static('danger', message: $message);
        }
    }
}

namespace Laravel\Nova\Fields {
    class ActionFields {}
}

namespace Vish4395\LaravelFileViewer\Tests\Feature {
    use Illuminate\Foundation\Auth\User;
    use Illuminate\Support\Facades\Gate;
    use Illuminate\Support\Facades\Storage;
    use Laravel\Nova\Actions\ActionResponse;
    use Laravel\Nova\Fields\ActionFields;
    use PHPUnit\Framework\Attributes\Test;
    use Symfony\Component\HttpKernel\Exception\HttpException;
    use Vish4395\LaravelFileViewer\Tests\TestCase;

    class NovaExampleDocument
    {
        public function __construct(
            public string $path,
            public string $name,
        ) {}
    }

    /**
     * Runs the Nova example exactly as documented in docs/integrations.md: the first
     * php block of the Nova section is extracted, placed in the App\Nova\Actions
     * namespace a real Nova action lives in, and executed against the stubs above.
     * Nova itself is not exercised (paid licence, not installed); the package side
     * (signed preview URL through the real preview route) is.
     */
    class NovaExampleTest extends TestCase
    {
        private ?string $novaSection = null;

        private function novaSection(): string
        {
            if ($this->novaSection === null) {
                $md = file_get_contents(__DIR__.'/../../docs/integrations.md');
                $start = strpos($md, '## Laravel Nova');
                $this->assertNotFalse($start, 'Nova section not found in docs/integrations.md');
                $rest = substr($md, $start);
                $next = strpos($rest, "\n## ", 1);
                $this->novaSection = $next === false ? $rest : substr($rest, 0, $next);
            }

            return $this->novaSection;
        }

        private function documentedActionClass(): string
        {
            $section = $this->novaSection();

            if (! preg_match('/```php\n(.*?)```/s', $section, $m)) {
                $this->fail('No php code block in the Nova section of docs/integrations.md');
            }

            if (! class_exists('App\Nova\Actions\PreviewFile', false)) {
                $file = tempnam(sys_get_temp_dir(), 'nova-example-');
                file_put_contents($file, "<?php\nnamespace App\\Nova\\Actions;\n\n".$m[1]);
                require $file;
                unlink($file);
            }

            return 'App\Nova\Actions\PreviewFile';
        }

        private function document(string $path = 'report.pdf', string $name = 'Report.pdf'): NovaExampleDocument
        {
            return new NovaExampleDocument($path, $name);
        }

        #[Test]
        public function test_documented_nova_example_authenticates_and_opens_the_signed_preview(): void
        {
            Storage::fake('s3');
            Storage::disk('s3')->put('report.pdf', $this->pdfBytes());

            $allowed = false;
            Gate::define('view', function ($user, $document) use (&$allowed) {
                return $allowed && $document instanceof NovaExampleDocument;
            });
            $this->actingAs(new User);

            $class = $this->documentedActionClass();
            $action = new $class;

            // Without the view ability, handle() must refuse before issuing a URL.
            try {
                $action->handle(new ActionFields, collect([$this->document()]));
                $this->fail('Expected a 403 HttpException for an unauthorized document');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }

            $allowed = true;
            $response = $action->handle(new ActionFields, collect([$this->document()]));

            $this->assertInstanceOf(ActionResponse::class, $response);
            $this->assertSame('openInNewTab', $response->type);
            $this->assertNotNull($response->url);
            $this->assertStringContainsString('/laravel-file-viewer/preview?', (string) $response->url);
            parse_str((string) parse_url((string) $response->url, PHP_URL_QUERY), $query);
            $this->assertSame('s3', $query['disk'] ?? null);
            $this->assertSame('report.pdf', $query['path'] ?? null);
            $this->assertSame('Report.pdf', $query['name'] ?? null);
            $this->assertNotEmpty($query['signature'] ?? null);

            // The URL Nova would open in the new tab serves the real preview page.
            $this->get($response->url)->assertOk()->assertSee('Report.pdf');
        }

        #[Test]
        public function test_documented_nova_example_refuses_zero_or_multiple_models(): void
        {
            Gate::define('view', fn ($user, $document) => true);
            $this->actingAs(new User);

            $class = $this->documentedActionClass();
            $action = new $class;

            foreach ([collect([]), collect([$this->document(), $this->document('other.pdf', 'Other.pdf')])] as $models) {
                $response = $action->handle(new ActionFields, $models);
                $this->assertInstanceOf(ActionResponse::class, $response);
                $this->assertSame('danger', $response->type);
                $this->assertNull($response->url);
            }
        }

        #[Test]
        public function test_documented_nova_registration_is_inline_sole_and_without_confirmation(): void
        {
            $section = $this->novaSection();

            // The handle() response is ActionResponse::openInNewTab($url); the
            // Action::openInNewTab($name, $url) static-action factory is for
            // registration only and must not be returned from handle().
            $this->assertStringContainsString('use Laravel\Nova\Actions\ActionResponse;', $section);
            $this->assertStringContainsString('ActionResponse::openInNewTab(', $section);
            $this->assertStringNotContainsString('return Action::openInNewTab(', $section);
            $this->assertStringContainsString('use Vish4395\LaravelFileViewer\LaravelFileViewer;', $section);

            // Registration: inline on the row, no confirmation modal, single file only.
            $this->assertStringContainsString('Actions\PreviewFile::make()->showInline()->withoutConfirmation()->sole()', $section);

            $class = $this->documentedActionClass();
            $action = $class::make()->showInline()->withoutConfirmation()->sole();
            $this->assertTrue($action->showInline);
            $this->assertTrue($action->withoutConfirmation);
            $this->assertTrue($action->sole);
        }

        #[Test]
        public function test_nova_status_is_honest_about_not_being_run_in_a_licensed_app(): void
        {
            $md = file_get_contents(__DIR__.'/../../docs/integrations.md');
            $this->assertStringContainsString('Laravel Nova 4/5', $md);
            $this->assertMatchesRegularExpression('/\| Laravel Nova 4\/5 \|[^|]*\|[^|]*not run in a licensed Nova app/', $md);
        }
    }
}
