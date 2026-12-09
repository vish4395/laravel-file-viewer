<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-fv-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Document preview') }}</title>
    @include('laravel-file-viewer::partials.frame-theme')
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.css') }}">
    <style>
        html, body { margin: 0; padding: 0; height: 100%; }
        body { background: var(--fv-stage); }
        #loading { position: fixed; inset: 0; }
        #document { display: none; width: 100%; height: 100%; border: 0; background: #fff; }
    </style>
</head>
<body class="fv-body">
    <div id="loading"></div>
    <iframe id="document" sandbox="allow-scripts" title="{{ __('Document preview') }}"></iframe>

    <script src="{{ asset('vendor/laravel-file-viewer/odf-viewer/odf-viewer.min.js') }}"></script>
    <script src="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.js') }}"></script>
    <script>
    (function () {
        var url      = @json($fileUrl);
        var fileType = @json($fileType);
        var loading  = document.getElementById('loading');
        var frame    = document.getElementById('document');

        var UI = window.FileViewerUI;
        UI.state(loading, 'loading', { title: @json(__('Rendering document…')) });

        function fail(message) {
            UI.state(loading, 'error', {
                title: @json(__('This document could not be displayed')),
                text: message,
                retry: function () { window.location.reload(); }
            });
        }

        if (!window.OdfViewer) {
            fail(@json(__('The viewer script was not found. Publish the assets with: php artisan file-viewer:install')));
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
                loading.remove();
            })
            .catch(function () {
                fail(@json(__('The file may be damaged or use features the browser renderer does not support. You can still download it.')));
            });
    })();
    </script>
</body>
</html>
