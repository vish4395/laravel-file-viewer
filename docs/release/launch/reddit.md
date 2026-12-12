## r/laravel

**Title:** Laravel File Viewer 3.0: preview any file, private S3, no Google viewer

I maintain a package that shows files from a Laravel disk as a preview page, and 3.0 is out.

    return LaravelFileViewer::disk('s3')->file($path)->render();

- PDF, DOCX, XLSX, PPTX, images, video, code, Markdown, ZIP, 3D, email, EPUB, maps
- Files are served through signed, expiring URLs; your gate runs on every request
- All viewer scripts are self-hosted
- Rendering happens in the browser, so PHP never parses documents

Honest limits: legacy .doc/.xls/.ppt need LibreOffice conversion (optional), OpenDocument keeps content rather than exact layout, and I have not yet tested it against real cloud storage such as S3 or R2.

Demo GIF: https://raw.githubusercontent.com/vish4395/laravel-file-viewer/master/docs/screenshots/demo.gif
Repo: https://github.com/vish4395/laravel-file-viewer

What format or integration is missing for you?

## r/PHP

**Title:** Previewing Office, PDF and 3D files in a PHP app without a third-party viewer

Same body, with this first line: "This is a Laravel package. The approach: PHP only authorizes and streams the file, and the browser renders it with vendored JavaScript libraries."
