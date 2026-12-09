<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Files dropped into workbench/samples are listed on the demo page.
        config()->set('filesystems.disks.samples', [
            'driver' => 'local',
            'root' => dirname(__DIR__, 2).'/samples',
            'throw' => false,
        ]);
        config()->set('laravel-file-viewer.default_disk', 'samples');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(dirname(__DIR__, 2).'/resources/views', 'demo');
    }
}
