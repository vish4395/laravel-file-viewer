<?php

namespace Vish4395\LaravelFileViewer;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Vish4395\LaravelFileViewer\Contracts\Renderer;
use Vish4395\LaravelFileViewer\Renderers\RendererRegistry;

class LaravelFileViewerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'laravel-file-viewer');

        $this->app->singleton('laravel-file-viewer', fn () => new LaravelFileViewer);
        $this->app->bindIf(Remote\RemoteTransport::class, Remote\CurlTransport::class);

        $this->app->singleton(RendererRegistry::class, function ($app) {
            $registry = new RendererRegistry;

            foreach (RendererRegistry::defaults() as $renderer) {
                $registry->register($renderer);
            }

            foreach ((array) config('laravel-file-viewer.renderers.register', []) as $class) {
                $renderer = $app->make($class);

                if (! $renderer instanceof Renderer) {
                    throw new \InvalidArgumentException("[$class] must implement ".Renderer::class.'.');
                }

                $registry->register($renderer);
            }

            foreach ((array) config('laravel-file-viewer.renderers.disable', []) as $name) {
                $registry->remove($name);
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'laravel-file-viewer');
        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // <script> for the in-page JavaScript API (window.FileViewer): modal, embeds, gallery, events.
        Blade::directive('fileViewerScripts', fn () => '<script src="<?php echo e(asset(\'vendor/laravel-file-viewer/file-viewer/embed.js\')); ?>" defer></script>');

        Blade::componentNamespace('Vish4395\\LaravelFileViewer\\View\\Components', 'laravel-file-viewer');

        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\InstallCommand::class,
                Console\FormatsCommand::class,
                Console\DoctorCommand::class,
                Console\ClearCacheCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/config.php' => config_path('laravel-file-viewer.php'),
            ], 'config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/laravel-file-viewer'),
            ], 'views');

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->langPath('vendor/laravel-file-viewer'),
            ], 'lang');

            $this->publishes([
                __DIR__.'/../resources/assets' => public_path('vendor/laravel-file-viewer'),
            ], 'assets');
        }
    }
}
