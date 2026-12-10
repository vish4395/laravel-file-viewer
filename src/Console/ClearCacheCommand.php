<?php

namespace Vish4395\LaravelFileViewer\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes temporary copies made by LaravelFileViewer::fromFile(). Schedule it, e.g. hourly:
 * Schedule::command('file-viewer:clear-cache')->hourly();
 */
class ClearCacheCommand extends Command
{
    protected $signature = 'file-viewer:clear-cache
                            {--hours= : Delete copies older than this many hours (default: sources.temporary_ttl)}
                            {--all : Delete every temporary copy}';

    protected $description = 'Delete old temporary file copies made for previews';

    public function handle(): int
    {
        $disk = Storage::disk((string) config('laravel-file-viewer.sources.temporary_disk', 'local'));
        $directory = trim((string) config('laravel-file-viewer.sources.temporary_directory', 'laravel-file-viewer/tmp'), '/');

        if ($directory === '') {
            $this->components->error('sources.temporary_directory is empty; refusing to clear the disk root.');

            return self::FAILURE;
        }

        $hours = $this->option('hours') ?? config('laravel-file-viewer.sources.temporary_ttl', 24);
        $cutoff = now()->subHours(max(0, (int) $hours))->getTimestamp();
        $deleted = 0;

        foreach ($disk->files($directory) as $path) {
            try {
                $old = $this->option('all') || $disk->lastModified($path) <= $cutoff;
            } catch (\Throwable) {
                $old = true;
            }
            if ($old && $disk->delete($path)) {
                $deleted++;
            }
        }

        $this->components->info("Deleted {$deleted} temporary file(s).");

        return self::SUCCESS;
    }
}
