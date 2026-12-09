<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<link href="{{ asset('vendor/laravel-file-viewer/videojs/video-js.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/laravel-file-viewer/videojs/themes/forest/index.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage fv-stage--media" style="display:flex;align-items:center;justify-content:center;padding:24px">
        <div style="width:min(1100px,100%)">
            <video id="my-video"
                   class="video-js vjs-theme-forest vjs-big-play-centered"
                   controls
                   preload="auto"
                   data-setup='{"fluid": true, "responsive": true}'>
                <source src="{{ $fileUrl }}" type="{{ strtolower((string) strtok($type, ';')) === 'video/quicktime' ? 'video/mp4' : strtolower((string) strtok($type, ';')) }}" />
                <p class="vjs-no-js">
                    To view this video please enable JavaScript, and consider upgrading to a
                    web browser that <a href="https://videojs.com/html5-video-support/" target="_blank">supports HTML5 video</a>.
                </p>
            </video>
        </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/videojs/video.min.js') }}"></script>
@endpush
