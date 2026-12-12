<?php

namespace Vish4395\LaravelFileViewer\Console;

use Illuminate\Console\Command;
use Vish4395\LaravelFileViewer\LaravelFileViewerServiceProvider;

class InstallCommand extends Command
{
    protected $signature = 'file-viewer:install
                            {--config : Also publish the config file}
                            {--views : Also publish the Blade views for customization}';

    protected $description = 'Publish the Laravel File Viewer assets (and optionally its config and views)';

    public function handle(): int
    {
        $provider = LaravelFileViewerServiceProvider::class;

        $this->call('vendor:publish', ['--provider' => $provider, '--tag' => 'assets', '--force' => true]);

        if ($this->option('config')) {
            $this->call('vendor:publish', ['--provider' => $provider, '--tag' => 'config']);
        }

        if ($this->option('views')) {
            $this->call('vendor:publish', ['--provider' => $provider, '--tag' => 'views']);
        }

        $this->components->info('Laravel File Viewer is installed. Re-run this command after every package update to refresh the assets.');
        $this->line('  If it saves you time, a star helps others find it: https://github.com/vish4395/laravel-file-viewer');

        return self::SUCCESS;
    }
}
