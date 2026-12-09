<?php

namespace Vish4395\LaravelFileViewer\Renderers;

use Illuminate\Contracts\View\View;
use Vish4395\LaravelFileViewer\Contracts\Renderer;
use Vish4395\LaravelFileViewer\PreviewFile;

/**
 * A renderer that matches on MIME type or extension and renders a Blade view.
 */
class ViewRenderer implements Renderer
{
    /**
     * @param  list<string>  $mimeTypes  Exact types ("application/pdf") or wildcards ("image/*").
     * @param  list<string>  $extensions  Lower-case extensions without the dot.
     */
    public function __construct(
        protected string $name,
        protected string $view,
        protected array $mimeTypes = [],
        protected array $extensions = [],
        protected int $priority = 50,
    ) {}

    public function name(): string
    {
        return $this->name;
    }

    public function priority(): int
    {
        return $this->priority;
    }

    public function view(): string
    {
        return $this->view;
    }

    /**
     * @return list<string>
     */
    public function mimeTypes(): array
    {
        return $this->mimeTypes;
    }

    /**
     * @return list<string>
     */
    public function extensions(): array
    {
        return $this->extensions;
    }

    public function supports(PreviewFile $file): bool
    {
        if ($file->extension !== '' && in_array($file->extension, $this->extensions, true)) {
            return true;
        }

        $mime = $file->baseMimeType();

        foreach ($this->mimeTypes as $pattern) {
            if ($pattern === $mime) {
                return true;
            }
            if (str_ends_with($pattern, '/*') && str_starts_with($mime, substr($pattern, 0, -1))) {
                return true;
            }
        }

        return false;
    }

    public function render(PreviewFile $file, array $viewData): View
    {
        return view($this->view, $viewData);
    }
}
