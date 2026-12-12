<?php

namespace Vish4395\LaravelFileViewer;

/**
 * Everything the package knows about a file being previewed.
 */
final class PreviewFile
{
    /**
     * Extensions whose content-sniffed MIME type is often generic (application/zip,
     * application/octet-stream, text/plain), mapped to their real type.
     */
    private const EXTENSION_MIME_TYPES = [
        'odt' => 'application/vnd.oasis.opendocument.text',
        'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'odp' => 'application/vnd.oasis.opendocument.presentation',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'csv' => 'text/csv',
        'json' => 'application/json',
        'svg' => 'image/svg+xml',
        'md' => 'text/markdown',
        'markdown' => 'text/markdown',
        'log' => 'text/plain',
        'epub' => 'application/epub+zip',
        'eml' => 'message/rfc822',
        'msg' => 'application/vnd.ms-outlook',
        'glb' => 'model/gltf-binary',
        'gltf' => 'model/gltf+json',
        'stl' => 'model/stl',
        'obj' => 'model/obj',
        'geojson' => 'application/geo+json',
        'gpx' => 'application/gpx+xml',
        'kml' => 'application/vnd.google-earth.kml+xml',
        'ipynb' => 'application/x-ipynb+json',
        'txt' => 'text/plain',
        'xml' => 'application/xml',
    ];

    private const GENERIC_MIME_TYPES = [
        '', 'application/zip', 'application/octet-stream', 'text/plain', 'application/x-empty', 'inode/x-empty',
    ];

    /**
     * @param  list<array{label: string, value: string}>  $fileData
     */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
        public readonly string $disk,
        public readonly string $url,
        public readonly string $mimeType,
        public readonly string $extension,
        public readonly int $size,
        public readonly ?int $lastModified = null,
        public readonly array $fileData = [],
        public readonly ?string $downloadUrl = null,
    ) {}

    /**
     * The MIME type without parameters ("text/plain; charset=UTF-8" becomes "text/plain").
     */
    public function baseMimeType(): string
    {
        return strtolower(trim((string) strtok($this->mimeType, ';')));
    }

    /**
     * Lower-case extension of a path or file name, without the dot.
     */
    public static function extensionOf(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    /**
     * Correct a content-sniffed MIME type using the file extension where the sniffed type is generic.
     * ODF extensions always win, because ODF files are ZIP containers.
     */
    public static function resolveMimeType(string|false|null $detected, string $path): string
    {
        $detected = (string) $detected;
        $extension = self::extensionOf($path);
        $known = self::EXTENSION_MIME_TYPES[$extension] ?? null;

        if ($known === null) {
            return $detected !== '' ? $detected : 'application/octet-stream';
        }

        $base = strtolower(trim((string) strtok($detected, ';')));

        // ODF files sniff as zip; Markdown, logs and text files that contain HTML tags sniff as text/html.
        // Always trust the extension for these, so a .log is never served or labelled as a web page.
        if (in_array($extension, ['odt', 'ods', 'odp', 'md', 'markdown', 'log', 'txt', 'epub', 'eml', 'msg', 'glb', 'gltf', 'stl', 'obj', 'geojson', 'gpx', 'kml', 'ipynb'], true) || in_array($base, self::GENERIC_MIME_TYPES, true)) {
            return $known;
        }

        return $detected;
    }
}
