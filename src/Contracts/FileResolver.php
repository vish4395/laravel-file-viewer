<?php

namespace Vish4395\LaravelFileViewer\Contracts;

use Vish4395\LaravelFileViewer\PendingPreview;

/**
 * Turns an application identifier (a model, an ID, a UUID…) into a preview, so callers can write
 * LaravelFileViewer::find($document). Register a class in sources.resolver or a closure with
 * LaravelFileViewer::resolveFilesUsing(). Return null when the identifier is unknown (404).
 *
 * Authorize here or before calling find(): the package's gate still runs on every request.
 */
interface FileResolver
{
    /**
     * @return PendingPreview|array{disk?: string|null, path: string, name?: string|null}|null
     */
    public function resolve(mixed $identifier): PendingPreview|array|null;
}
