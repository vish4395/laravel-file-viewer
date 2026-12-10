<?php

namespace Vish4395\LaravelFileViewer\Console;

use Illuminate\Console\Command;
use Vish4395\LaravelFileViewer\Renderers\RendererRegistry;
use Vish4395\LaravelFileViewer\Renderers\ViewRenderer;

class FormatsCommand extends Command
{
    protected $signature = 'file-viewer:formats';

    protected $description = 'List the registered renderers and the file types they preview';

    public function handle(RendererRegistry $registry): int
    {
        $rows = [];

        foreach ($registry->all() as $renderer) {
            $isView = $renderer instanceof ViewRenderer;
            $rows[] = [
                $renderer->name(),
                $renderer->priority(),
                $isView ? implode(', ', $renderer->extensions()) : '(custom)',
                $isView ? implode(', ', $renderer->mimeTypes()) : '(custom)',
            ];
        }

        $this->table(['Renderer', 'Priority', 'Extensions', 'MIME types'], $rows);

        $fallback = config('laravel-file-viewer.google_viewer_fallback', false) ? 'Google Docs Viewer (external)' : 'download page';
        $this->line("Other files: {$fallback}.");

        return self::SUCCESS;
    }
}
