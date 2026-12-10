[← Documentation](../README.md)

# Using it with AI coding agents

Claude Code, Cursor, GitHub Copilot, Codex and similar agents can add file previews to your app for you. This page helps them use the package correctly.

## Laravel Boost (automatic)

The package ships [Laravel Boost](https://laravel.com/docs/boost) guidelines in `resources/boost/guidelines/core.blade.php`. If your app uses Boost:

```bash
composer require vish4395/laravel-file-viewer
php artisan boost:install    # select laravel-file-viewer when asked
```

Boost adds the guidelines to your agent's instructions. They cover what the package does, when to use it (instead of making files public or wiring viewers by hand), the main API and the security rules. In a non-interactive install, third-party packages may be skipped, so select the package explicitly.

## Without Boost

Paste this into your project's `CLAUDE.md`, `AGENTS.md`, `.cursor/rules/*.mdc` or `.github/copilot-instructions.md`:

```md
## File previews
Use vish4395/laravel-file-viewer to show stored files in the browser; never make files public just to preview them.
- Controller: `return LaravelFileViewer::disk($disk)->file($path)->name($originalName)->render();`
- Blade: `<x-laravel-file-viewer::viewer path="..." disk="..." height="600px" />`
- Several files: `->gallery([...])`; uploads: `LaravelFileViewer::fromFile($request->file('doc'))`
- Signed URLs for links and lists: `->previewUrl()`, `->streamUrl()`, `->thumbnailUrl(320)`
- JS modal: `@fileViewerScripts` in the layout, then `<a href="{{ $previewUrl }}" data-file-viewer>` or `FileViewer.open(url)`
- Access: authorize first, and set `authorization.gate` so every file request is checked.
- After installing or updating: `php artisan file-viewer:install`; check with `php artisan file-viewer:doctor`.
- Docs: https://github.com/vish4395/laravel-file-viewer/blob/master/docs/README.md
```

The repository also has an [`llms.txt`](../../llms.txt) summary for tools that read it.

## Prompts that work well

Adding previews:

- *"Add a Preview button to each row of the documents table that opens the file in a modal using laravel-file-viewer. Only show it to users who can view the document."*
- *"Show a support ticket's attachments as a gallery with thumbnails on the ticket page."*
- *"Add a Filament table action that previews the record's `file_path` on the `s3` disk in a modal."*
- *"Let users preview an upload before submitting the form."*

Security and compliance:

- *"Define a `view-file` gate that lets users see files under `users/{id}/` only for their own id, and configure laravel-file-viewer to use it."*
- *"Add a watermark with the user's email and the date to all previews, and hide the download button for the `viewer` role."*
- *"Write every PreviewOpened, FileDownloaded and PreviewDenied event to the activity log."*

Operations:

- *"Add `file-viewer:install` and `file-viewer:doctor` to the deploy script and schedule `file-viewer:clear-cache` hourly."*
- *"Enable LibreOffice conversion in a queue for legacy Office files in the Docker image."*

## What to check in the agent's work

- It authorizes before rendering **and** configures the gate; it does not make the disk public.
- It uses `previewUrl()` for links rather than building package URLs by hand (they are signed).
- It does not edit files in `public/vendor/laravel-file-viewer`; those are replaced on every install.
