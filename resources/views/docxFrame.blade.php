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
        html, body { margin: 0; padding: 0; min-height: 100%; }
        body { background: #3b3e44; }
        :root[data-fv-theme="dark"] body { background: #1b1d21; }
        @media (prefers-color-scheme: dark) { :root[data-fv-theme="system"] body { background: #1b1d21; } }
        #fv-docx-state { position: fixed; inset: 0; color: rgba(231, 233, 238, .75); }
        #fv-docx-state .fv-state-title { color: #fff; }
        .docx-wrapper { background: transparent !important; display: flex; flex-direction: column; align-items: center; gap: 16px; padding: 24px 12px 40px !important; }
        .docx-wrapper > section.docx { box-shadow: var(--fv-page-shadow) !important; margin-bottom: 0 !important; }
        @media (max-width: 860px) { .docx-wrapper > section.docx { zoom: .9; } }
    </style>
</head>
<body class="fv-body" style="background:transparent">
    <div id="fv-docx-state"></div>
    <div id="content"></div>

    <script src="{{ asset('vendor/laravel-file-viewer/docx-preview/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/laravel-file-viewer/docx-preview/docx-preview.min.js') }}"></script>
    <script src="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.js') }}"></script>
    <script>
    (function () {
        var UI = window.FileViewerUI;
        var url = @json($fileUrl);
        var container = document.getElementById('content');
        var stateBox = document.getElementById('fv-docx-state');
        var styleContainer = document.createElement('div');
        document.head.appendChild(styleContainer);

        UI.state(stateBox, 'loading', { title: @json(__('Rendering document…')) });

        fetch(url)
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.blob();
            })
            .then(function (blob) {
                return window.docx.renderAsync(blob, container, styleContainer, {
                    className: 'docx',
                    inWrapper: true,
                    ignoreWidth: false,
                    ignoreHeight: false,
                    ignoreFonts: false,
                    breakPages: true,
                    renderHeaders: true,
                    renderFooters: true,
                    renderFootnotes: true,
                    renderEndnotes: true,
                    useBase64URL: true,
                    experimental: false,
                    debug: false
                });
            })
            .then(function () {
                stateBox.remove();
                // Links inside the document open outside the preview frame.
                container.querySelectorAll('a[href]').forEach(function (a) {
                    if (/^https?:/i.test(a.getAttribute('href'))) { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
                });
            })
            .catch(function () {
                UI.state(stateBox, 'error', {
                    title: @json(__('This document could not be displayed')),
                    text: @json(__('The file may be damaged or use features the browser renderer does not support. You can still download it.')),
                    retry: function () { window.location.reload(); }
                });
            });
    })();
    </script>
</body>
</html>
