<?php

namespace Vish4395\LaravelFileViewer\Contracts;

use Illuminate\Contracts\View\View;
use Vish4395\LaravelFileViewer\PreviewFile;

interface Renderer
{
    /**
     * Unique name, used to override or disable the renderer.
     */
    public function name(): string;

    /**
     * Higher priority renderers are asked first.
     */
    public function priority(): int;

    public function supports(PreviewFile $file): bool;

    /**
     * @param  array<string, mixed>  $viewData  The standard view data (fileName, fileUrl, type, ...).
     */
    public function render(PreviewFile $file, array $viewData): View;
}
