<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage">
            <iframe id="google"
                    class="w-full h-full border-0 block"
                    src="https://docs.google.com/viewer?url={{ urlencode($fileUrl) }}&embedded=true"
                    title="{{ $fileName }}"
                    allow="fullscreen">
            </iframe>
        </div>
    </main>
</div>
@endsection
