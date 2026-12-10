<?php

namespace Vish4395\LaravelFileViewer\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Vish4395\LaravelFileViewer\Conversion\ConversionManager;
use Vish4395\LaravelFileViewer\Renderers\RendererRegistry;

/**
 * Checks the installation and prints a report. Never prints secrets: for disks it only
 * shows the name and driver, for the app key only whether one is set.
 */
class DoctorCommand extends Command
{
    protected $signature = 'file-viewer:doctor';

    protected $description = 'Check that Laravel File Viewer is installed and configured correctly';

    /** @var list<array{string, string, string}> */
    private array $rows = [];

    private int $errors = 0;

    private int $warnings = 0;

    public function handle(RendererRegistry $registry): int
    {
        $config = (array) config('laravel-file-viewer', []);

        $this->checkPlatform();
        $this->checkAppKey();
        $this->checkConfig($config);
        $this->checkAssets();
        $this->checkRoutes();
        $this->checkDisks($config);
        $this->checkGate($config);
        $this->checkRenderers($registry);
        $this->checkPrivacy($config);

        $this->table(['', 'Check', 'Result'], $this->rows);

        if ($this->errors > 0) {
            $this->components->error("{$this->errors} problem(s) found. Fix them, then run this command again.");

            return self::FAILURE;
        }

        $this->warnings > 0
            ? $this->components->warn("No problems, {$this->warnings} warning(s).")
            : $this->components->info('Everything looks good.');

        return self::SUCCESS;
    }

    private function pass(string $check, string $result): void
    {
        $this->rows[] = ['<fg=green>✔</>', $check, $result];
    }

    private function caution(string $check, string $result): void
    {
        $this->warnings++;
        $this->rows[] = ['<fg=yellow>!</>', $check, $result];
    }

    private function problem(string $check, string $result): void
    {
        $this->errors++;
        $this->rows[] = ['<fg=red>✘</>', $check, $result];
    }

    private function checkPlatform(): void
    {
        version_compare(PHP_VERSION, '8.2.0', '>=')
            ? $this->pass('PHP', PHP_VERSION)
            : $this->problem('PHP', PHP_VERSION.' (8.2 or later is required)');

        $laravel = $this->laravel->version();
        version_compare($laravel, '11.0.0', '>=')
            ? $this->pass('Laravel', $laravel)
            : $this->problem('Laravel', $laravel.' (11 or later is required)');

        // fileinfo detects MIME types; json and mbstring are used throughout.
        foreach (['fileinfo', 'json', 'mbstring'] as $extension) {
            extension_loaded($extension)
                ? $this->pass("PHP extension: {$extension}", 'loaded')
                : $this->problem("PHP extension: {$extension}", 'missing');
        }
    }

    private function checkAppKey(): void
    {
        filled(config('app.key'))
            ? $this->pass('APP_KEY', 'set (signed URLs can be created)')
            : $this->problem('APP_KEY', 'missing: signed preview URLs cannot be created. Run php artisan key:generate');
    }

    /** @param  array<string, mixed>  $config */
    private function checkConfig(array $config): void
    {
        file_exists(config_path('laravel-file-viewer.php'))
            ? $this->pass('Config file', 'published (config/laravel-file-viewer.php)')
            : $this->pass('Config file', 'not published, using package defaults');

        $expiry = $config['url_expiry'] ?? null;
        is_numeric($expiry) && (int) $expiry > 0
            ? $this->pass('url_expiry', (int) $expiry.' minutes')
            : $this->problem('url_expiry', 'must be a positive number of minutes');

        $theme = data_get($config, 'ui.theme', 'system');
        in_array($theme, ['light', 'dark', 'system'], true)
            ? $this->pass('ui.theme', (string) $theme)
            : $this->caution('ui.theme', 'unknown value, "system" is used instead');

        $middleware = (array) data_get($config, 'routes.middleware', []);
        if (filled(data_get($config, 'authorization.gate')) && ! in_array('web', $middleware, true)) {
            $this->caution('routes.middleware', 'a gate is set but the "web" group is not listed: make sure the session is started, or users will look logged out');
        }
    }

    private function checkAssets(): void
    {
        $source = dirname(__DIR__, 2).'/resources/assets';
        $target = public_path('vendor/laravel-file-viewer');

        if (! is_dir($target)) {
            $this->problem('Published assets', 'missing: run php artisan file-viewer:install');

            return;
        }

        // A stale copy (assets not republished after an update) is the most common cause of broken viewers.
        $stale = [];
        foreach (['file-viewer/viewer.js', 'file-viewer/viewer.css'] as $file) {
            if (! is_file("{$target}/{$file}") || md5_file("{$source}/{$file}") !== md5_file("{$target}/{$file}")) {
                $stale[] = $file;
            }
        }

        $missing = 0;
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (! file_exists($target.substr($file->getPathname(), strlen($source)))) {
                $missing++;
            }
        }

        if ($stale || $missing) {
            $this->problem('Published assets', ($missing ? "{$missing} file(s) missing" : 'out of date').': run php artisan file-viewer:install');
        } else {
            $this->pass('Published assets', 'up to date (public/vendor/laravel-file-viewer)');
        }
    }

    private function checkRoutes(): void
    {
        $missing = array_filter(
            ['laravel-file-viewer.file', 'laravel-file-viewer.preview', 'laravel-file-viewer.docx-frame', 'laravel-file-viewer.odf-frame'],
            fn (string $name) => ! Route::has($name)
        );

        $missing
            ? $this->problem('Routes', 'not registered: '.implode(', ', $missing).' (is the route cache stale? run php artisan route:clear)')
            : $this->pass('Routes', 'registered under /'.trim((string) config('laravel-file-viewer.routes.prefix'), '/'));
    }

    /** @param  array<string, mixed>  $config */
    private function checkDisks(array $config): void
    {
        $disks = (array) config('filesystems.disks', []);
        $allowed = (array) data_get($config, 'security.allowed_disks', []);
        $default = (string) ($config['default_disk'] ?? '');

        if (! array_key_exists($default, $disks)) {
            $this->problem('default_disk', "\"{$default}\" is not defined in config/filesystems.php");
        } elseif ($allowed && ! in_array($default, $allowed, true)) {
            $this->caution('default_disk', "\"{$default}\" is not in security.allowed_disks, so previews without a disk are refused");
        } else {
            $this->pass('default_disk', $default.' ('.($disks[$default]['driver'] ?? '?').')');
        }

        if (! $allowed) {
            $this->caution('security.allowed_disks', 'empty: every disk can be previewed. List the disks users may open files from');
        } else {
            $unknown = array_diff($allowed, array_keys($disks));
            $unknown
                ? $this->problem('security.allowed_disks', 'unknown disk(s): '.implode(', ', $unknown))
                : $this->pass('security.allowed_disks', implode(', ', $allowed));
        }

        $temp = (string) data_get($config, 'sources.temporary_disk', 'local');
        if (! array_key_exists($temp, $disks)) {
            $this->problem('sources.temporary_disk', "\"{$temp}\" is not defined: LaravelFileViewer::fromFile() cannot store copies");
        } elseif ($allowed && ! in_array($temp, $allowed, true)) {
            $this->caution('sources.temporary_disk', "\"{$temp}\" is not in security.allowed_disks, so fromFile() previews are refused");
        }

        if (data_get($config, 'stream.use_temporary_urls')) {
            $this->pass('stream.use_temporary_urls', 'on: non-local disks redirect to temporary URLs (the bucket needs CORS for the JavaScript viewers)');
        }
    }

    /** @param  array<string, mixed>  $config */
    private function checkGate(array $config): void
    {
        $gate = data_get($config, 'authorization.gate');

        if (blank($gate)) {
            $this->caution('authorization.gate', 'not set: anyone with a valid signed URL can open the file until it expires');
        } elseif (! Gate::has((string) $gate)) {
            $this->problem('authorization.gate', "\"{$gate}\" is not defined: every preview will be refused. Define it with Gate::define()");
        } else {
            $this->pass('authorization.gate', (string) $gate);
        }
    }

    private function checkRenderers(RendererRegistry $registry): void
    {
        $names = array_map(fn ($renderer) => $renderer->name(), $registry->all());

        $names
            ? $this->pass('Renderers', count($names).': '.implode(', ', $names))
            : $this->problem('Renderers', 'none registered: every file gets the download page');

        $manager = app(ConversionManager::class);
        if (! ConversionManager::enabled()) {
            $this->pass('Conversion', 'off (all built-in formats render in the browser)');
        } else {
            foreach ($manager->converters() as $converter) {
                $converter->available()
                    ? $this->pass('Converter: '.$converter->name(), 'installed')
                    : $this->caution('Converter: '.$converter->name(), 'not found: its formats get the download page. Install it or set conversion.binaries');
            }
            if (config('laravel-file-viewer.conversion.queue')) {
                $this->caution('conversion.queue', 'on: make sure a queue worker is running');
            }
        }
    }

    /** @param  array<string, mixed>  $config */
    private function checkPrivacy(array $config): void
    {
        if (! empty($config['google_viewer_fallback'])) {
            $this->caution('google_viewer_fallback', 'on: unsupported files are sent to Google; their URLs must be public');
        }

        if (data_get($config, 'remote.enabled')) {
            if (! function_exists('curl_init')) {
                $this->problem('remote.enabled', 'remote sources need the curl PHP extension');
            } elseif (! array_filter((array) data_get($config, 'remote.allowed_hosts', []))) {
                $this->caution('remote.enabled', 'on without remote.allowed_hosts: any public host can be fetched. List the hosts you trust');
            } else {
                $this->pass('remote.enabled', 'on, hosts: '.implode(', ', (array) data_get($config, 'remote.allowed_hosts')));
            }
        }

        if (data_get($config, 'pptx.google_fonts')) {
            $this->caution('pptx.google_fonts', 'on: viewers\' IP addresses are sent to Google Fonts');
        }
    }
}
