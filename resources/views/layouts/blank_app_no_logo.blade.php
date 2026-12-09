@php
    $fvTheme = config('laravel-file-viewer.ui.theme', 'system');
    $fvTheme = in_array($fvTheme, ['system', 'light', 'dark'], true) ? $fvTheme : 'system';
    $fvAccent = (string) config('laravel-file-viewer.ui.accent', '#4f46e5');
    $fvAccent = preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $fvAccent) ? $fvAccent : '#4f46e5';
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-fv-theme="{{ $fvTheme }}" style="--fv-accent: {{ $fvAccent }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ (isset($page_title) ? $page_title . ' - ' : '') . config('app.name', 'Laravel') }}</title>
    @if (config('laravel-file-viewer.ui.theme_switcher', true))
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
</head>
<body class="fv-body">
    @yield('content')
    <script src="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.js') }}"></script>
    @stack('scripts')
</body>
</html>
