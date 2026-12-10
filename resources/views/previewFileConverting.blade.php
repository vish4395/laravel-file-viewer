@extends('laravel-file-viewer::layouts.blank_app_no_logo', ['page_title' => $fileName])

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-converting-stage"></div>
    </main>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-converting-stage');
    var started = Date.now();
    UI.state(stage, 'loading', { title: @json(__('Preparing a preview…')) });
    var text = document.createElement('p');
    text.className = 'fv-state-text';
    text.textContent = @json(__('This file is being converted for your browser. The page reloads when it is ready.'));
    stage.querySelector('.fv-state').appendChild(text);

    // Reload until the conversion is cached; give up after five minutes.
    function check() {
        if (Date.now() - started > 5 * 60 * 1000) {
            UI.state(stage, 'error', {
                title: @json(__('The preview is taking too long')),
                text: @json(__('Try again later, or download the file.')),
                retry: function () { window.location.reload(); },
                download: @json(($viewer['download'] ?? true) ? ($downloadUrl ?? null) : null)
            });
            return;
        }
        window.location.reload();
    }
    setTimeout(check, 4000);
})();
</script>
@endpush
