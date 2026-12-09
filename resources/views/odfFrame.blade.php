<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        html, body { margin: 0; padding: 0; height: 100%; background: #f8f8f8; }
        #loading {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            font-family: sans-serif;
            color: #888;
            font-size: 14px;
        }
        #document { display: none; width: 100%; height: 100%; border: 0; }
    </style>
</head>
<body>
    <div id="loading">Rendering document…</div>
    <iframe id="document" sandbox="allow-scripts" title="Document preview"></iframe>

    <script src="{{ asset('vendor/laravel-file-viewer/odf-viewer/odf-viewer.min.js') }}"></script>
    <script>
    (function () {
        var url      = @json($fileUrl);
        var fileType = @json($fileType);
        var loading  = document.getElementById('loading');
        var frame    = document.getElementById('document');

        function fail(message) {
            loading.textContent = 'Failed to render: ' + message;
            loading.style.color = '#f88';
        }

        if (!window.OdfViewer) {
            fail('viewer script not found. Publish the assets: php artisan vendor:publish --tag=assets --force');
            return;
        }

        fetch(url)
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.arrayBuffer();
            })
            .then(function (buffer) {
                return window.OdfViewer.toHtml(buffer, fileType);
            })
            .then(function (result) {
                // The converted document runs in a sandbox without allow-same-origin:
                // its own scripts (sheet tabs, column resizing) work, but it cannot
                // reach this page, the host app or its cookies.
                frame.srcdoc = result.html;
                frame.style.display = 'block';
                loading.style.display = 'none';
            })
            .catch(function (err) {
                fail(err && err.message ? err.message : String(err));
            });
    })();
    </script>
</body>
</html>
