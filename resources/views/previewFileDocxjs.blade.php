<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main"><div class="fv-stage">
        <iframe id="docx-frame"
                class="w-full h-full border-0 block"
                src="{{ URL::temporarySignedRoute('laravel-file-viewer.docx-frame', now()->addHour(), ['url' => $fileUrl, 'locale' => app()->getLocale()]) }}"
                title="{{ $fileName }}">
        </iframe>
    </div></main>
</div>
@endsection

@push('scripts')
<script>
// Ctrl/Cmd+F on the viewer page opens the search inside the document frame.
document.addEventListener('keydown', function (e) {
    if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'f') return;
    var frame = document.getElementById('docx-frame');
    var api = frame && frame.contentWindow && frame.contentWindow.FileViewerDocx;
    if (api) { e.preventDefault(); api.openFind(); }
});
</script>
@endpush
