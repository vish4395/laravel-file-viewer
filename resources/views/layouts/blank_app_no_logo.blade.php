@php
    $fvTheme = $viewer['theme'] ?? config('laravel-file-viewer.ui.theme', 'system');
    $fvPrintable = $viewer['print'] ?? config('laravel-file-viewer.toolbar.print', true);
    $fvWatermark = $viewer['watermark'] ?? null;
    $fvLocale = str_replace('_', '-', app()->getLocale());
    $fvDir = in_array(strtolower(strtok($fvLocale, '-')), ['ar', 'he', 'fa', 'ur', 'ps', 'sd', 'ug', 'yi', 'dv', 'ckb'], true) ? 'rtl' : 'ltr';
    $fvJsStrings = [];
    foreach (['Theme: system', 'Theme: light', 'Theme: dark', 'Link copied', 'Could not copy the link', 'Fullscreen is not available here', 'Exit fullscreen (F)', 'Fullscreen (F)', 'Preview failed', 'Loading…', 'Try again', 'Download file'] as $fvKey) {
        $fvJsStrings[$fvKey] = __($fvKey);
    }
    $fvTheme = in_array($fvTheme, ['system', 'light', 'dark'], true) ? $fvTheme : 'system';
    $fvAccent = (string) config('laravel-file-viewer.ui.accent', '#4f46e5');
    $fvAccent = preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $fvAccent) ? $fvAccent : '#4f46e5';
@endphp
<!doctype html>
<html lang="{{ $fvLocale }}" dir="{{ $fvDir }}" data-fv-theme="{{ $fvTheme }}" data-fv-print="{{ $fvPrintable ? 'on' : 'off' }}" style="--fv-accent: {{ $fvAccent }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ (isset($page_title) ? $page_title . ' - ' : '') . config('app.name', 'Laravel') }}</title>
    @if (config('laravel-file-viewer.ui.theme_switcher', true) && empty($viewer['theme_forced']))
    <script>
        (function () {
            try {
                var t = localStorage.getItem('laravel-file-viewer:theme');
                if (t === 'light' || t === 'dark' || t === 'system') document.documentElement.setAttribute('data-fv-theme', t);
            } catch (e) {}
        })();
    </script>
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/tailwind/tailwind.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.css') }}">
    @stack('styles')
    @unless ($fvPrintable)
    <style>@media print { body { display: none !important; } }</style>
    @endunless
</head>
<body class="fv-body">
    @yield('content')
    @if ($fvWatermark)
        @php
            $fvMark = e($fvWatermark);
            $fvSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="420" height="260"><text x="210" y="130" text-anchor="middle" dominant-baseline="middle" transform="rotate(-30 210 130)" font-family="Inter,Segoe UI,Arial,sans-serif" font-size="18" font-weight="600" fill="currentColor">'.$fvMark.'</text></svg>';
        @endphp
        <div class="fv-watermark" aria-hidden="true" data-fv-watermark style="--fv-watermark: url('data:image/svg+xml;base64,{{ base64_encode($fvSvg) }}')"></div>
    @endif
    <script>window.FileViewerI18n = @json($fvJsStrings);</script>
    <script src="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.js') }}"></script>
    @stack('scripts')
</body>
</html>
