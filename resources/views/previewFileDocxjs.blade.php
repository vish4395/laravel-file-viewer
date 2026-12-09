<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main"><div class="fv-stage">
        <iframe id="docx-frame"
                class="w-full h-full border-0 block"
                src="{{ URL::temporarySignedRoute('laravel-file-viewer.docx-frame', now()->addHour(), ['url' => $fileUrl]) }}"
                title="{{ $fileName }}">
        </iframe>
    </div></main>
</div>
@endsection
