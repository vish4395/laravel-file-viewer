<?php

namespace Vish4395\LaravelFileViewer\Renderers;

use Vish4395\LaravelFileViewer\Contracts\Renderer;
use Vish4395\LaravelFileViewer\PreviewFile;

class RendererRegistry
{
    /** @var array<string, Renderer> */
    protected array $renderers = [];

    /** @var array<string, int> registration order, used to break priority ties */
    protected array $order = [];

    protected int $counter = 0;

    /**
     * Register a renderer. A renderer with the same name replaces the existing one.
     */
    public function register(Renderer $renderer): static
    {
        $name = $renderer->name();
        $this->renderers[$name] = $renderer;
        $this->order[$name] = $this->counter++;

        return $this;
    }

    public function remove(string $name): static
    {
        unset($this->renderers[$name], $this->order[$name]);

        return $this;
    }

    public function has(string $name): bool
    {
        return isset($this->renderers[$name]);
    }

    public function get(string $name): ?Renderer
    {
        return $this->renderers[$name] ?? null;
    }

    /**
     * All renderers, highest priority first.
     *
     * @return list<Renderer>
     */
    public function all(): array
    {
        $renderers = $this->renderers;

        uksort($renderers, function (string $a, string $b) use ($renderers) {
            return [$renderers[$b]->priority(), $this->order[$a]] <=> [$renderers[$a]->priority(), $this->order[$b]];
        });

        return array_values($renderers);
    }

    public function resolve(PreviewFile $file): ?Renderer
    {
        foreach ($this->all() as $renderer) {
            if ($renderer->supports($file)) {
                return $renderer;
            }
        }

        return null;
    }

    /**
     * The renderers shipped with the package.
     *
     * @return list<Renderer>
     */
    public static function defaults(): array
    {
        $ns = 'laravel-file-viewer::';

        return [
            new ViewRenderer('docx', $ns.'previewFileDocxjs',
                ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'], ['docx'], 90),
            new ViewRenderer('xlsx', $ns.'previewFileExcel',
                ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], ['xlsx'], 90),
            new ViewRenderer('pptx', $ns.'previewFilePptx',
                ['application/vnd.openxmlformats-officedocument.presentationml.presentation'], ['pptx'], 90),
            new ViewRenderer('odf', $ns.'previewFileOdf', [
                'application/vnd.oasis.opendocument.text',
                'application/vnd.oasis.opendocument.spreadsheet',
                'application/vnd.oasis.opendocument.presentation',
            ], ['odt', 'ods', 'odp'], 90),
            new ViewRenderer('pdf', $ns.'previewFilePdf', ['application/pdf'], ['pdf'], 80),
            new ViewRenderer('csv', $ns.'previewFileCsv', ['text/csv', 'application/csv'], ['csv'], 80),
            // Optional viewers (their scripts load only on their own pages); disable with renderers.disable.
            new ViewRenderer('epub', $ns.'previewFileEpub', ['application/epub+zip'], ['epub'], 75),
            new ViewRenderer('notebook', $ns.'previewFileNotebook', ['application/x-ipynb+json'], ['ipynb'], 75),
            new ViewRenderer('email', $ns.'previewFileEmail', ['message/rfc822', 'application/vnd.ms-outlook'], ['eml', 'msg'], 75),
            new ViewRenderer('model', $ns.'previewFile3d', ['model/gltf-binary', 'model/gltf+json', 'model/stl', 'model/obj'], ['glb', 'gltf', 'stl', 'obj'], 75),
            new ViewRenderer('map', $ns.'previewFileMap', ['application/geo+json', 'application/gpx+xml', 'application/vnd.google-earth.kml+xml'], ['geojson', 'gpx', 'kml'], 75),
            new ViewRenderer('archive', $ns.'previewFileArchive', ['application/zip', 'application/x-zip-compressed'], ['zip'], 70),
            new ViewRenderer('image', $ns.'previewFileImage', [
                'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'image/avif',
                'image/bmp', 'image/x-ms-bmp', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/apng',
            ], ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif', 'bmp', 'ico'], 60),
            new ViewRenderer('video', $ns.'previewFileVideo', ['video/*'], ['mp4', 'm4v', 'webm', 'ogv', 'mov'], 60),
            new ViewRenderer('audio', $ns.'previewFileAudio', ['audio/*'], ['mp3', 'wav', 'oga', 'm4a', 'aac', 'flac', 'opus'], 60),
            new ViewRenderer('text', $ns.'previewFileText', [
                'text/*', 'application/json', 'application/ld+json', 'application/x-ndjson', 'application/javascript',
                'application/xml', 'application/x-yaml', 'application/yaml', 'application/toml', 'application/sql',
                'application/x-sh', 'application/x-httpd-php', 'application/x-php',
            ], [
                'txt', 'log', 'md', 'markdown', 'json', 'xml', 'xsd', 'xsl', 'xslt', 'rss', 'atom', 'wsdl', 'plist', 'kml', 'gpx', 'yml', 'yaml', 'toml', 'ini', 'conf', 'properties',
                'js', 'mjs', 'cjs', 'ts', 'tsx', 'jsx', 'vue', 'html', 'htm', 'css', 'scss', 'less', 'php', 'py',
                'rb', 'go', 'rs', 'java', 'kt', 'swift', 'c', 'h', 'cpp', 'hpp', 'cs', 'sql', 'sh', 'bash', 'ps1',
            ], 50),
        ];
    }
}
