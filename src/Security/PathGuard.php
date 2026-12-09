<?php

namespace Vish4395\LaravelFileViewer\Security;

class PathGuard
{
    /**
     * Normalize a disk-relative path, or return null if it must not be served:
     * traversal segments, null bytes, hidden files and denied extensions.
     */
    public static function check(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0")) {
            return null;
        }

        $normalized = trim(str_replace('\\', '/', $path), '/');
        $segments = array_values(array_filter(explode('/', $normalized), fn ($s) => $s !== '' && $s !== '.'));

        if ($segments === [] || in_array('..', $segments, true)) {
            return null;
        }

        if (config('laravel-file-viewer.security.deny_hidden_files', true)) {
            foreach ($segments as $segment) {
                if (str_starts_with($segment, '.')) {
                    return null;
                }
            }
        }

        $basename = strtolower(end($segments));
        $denied = array_map('strtolower', (array) config('laravel-file-viewer.security.denied_extensions', []));

        foreach ($denied as $extension) {
            $extension = ltrim($extension, '.');
            if ($extension !== '' && ($basename === $extension || str_ends_with($basename, '.'.$extension))) {
                return null;
            }
        }

        return implode('/', $segments);
    }
}
