<?php
$page_title = $fileName;
$videoType = strtolower((string) strtok($type, ';'));
$videoType = $videoType === 'video/quicktime' ? 'video/mp4' : $videoType;
?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<link href="{{ asset('vendor/laravel-file-viewer/videojs/video-js.css') }}" rel="stylesheet">
<link href="{{ asset('vendor/laravel-file-viewer/videojs/themes/forest/index.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage fv-stage--media" id="fv-video-stage" style="display:flex;align-items:center;justify-content:center;padding:24px">
        <div style="width:min(1100px,100%)" id="fv-video-wrap">
            <video id="my-video"
                   class="video-js vjs-theme-forest vjs-big-play-centered"
                   controls
                   preload="metadata"
                   playsinline>
                <source src="{{ $fileUrl }}" type="{{ $videoType }}" />
                <p class="vjs-no-js">{{ __('To view this video, enable JavaScript.') }}</p>
            </video>
        </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
@php
    $fvVideoStrings = [];
    foreach (['Play', 'Pause', 'Replay', 'Current Time', 'Duration', 'Remaining Time', 'LIVE', 'Loaded', 'Progress', 'Progress Bar', 'Fullscreen', 'Exit Fullscreen', 'Mute', 'Unmute', 'Playback Rate', 'Subtitles', 'subtitles off', 'Captions', 'captions off', 'Chapters', 'Descriptions', 'descriptions off', 'Audio Track', 'Volume Level', 'Play Video', 'Close', 'Close Modal Dialog', 'Modal Window', 'Picture-in-Picture', 'Exit Picture-in-Picture', 'Video Player', 'Seek to live, currently behind live', 'Caption Settings Dialog', 'restore all settings to the default values', 'No compatible source was found for this media.', 'Stream Type', ', selected', ', opens subtitles settings dialog', ', opens captions settings dialog', 'This is a modal window.', 'Beginning of dialog window. Escape will cancel and close the window.', 'End of dialog window.'] as $fvKey) {
        $fvVideoStrings[$fvKey] = __($fvKey);
    }
@endphp
<script src="{{ asset('vendor/laravel-file-viewer/videojs/video.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-video-stage');
    var wrap = document.getElementById('fv-video-wrap');
    var type = @json($videoType);
    var unsupported = function () {
        wrap.hidden = true;
        UI.state(stage, 'error', {
            icon: 'fa-film',
            title: @json(__('Your browser cannot play this video')),
            text: @json(__('The format or codec of this file (:ext) is not supported by this browser. Download it to watch it in a video player.', ['ext' => strtoupper((string) $extension)])),
            download: @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null)
        });
    };
    // canPlayType() is '' when the browser certainly cannot play the type (e.g. MKV, AVI).
    var probe = document.createElement('video');
    if (type && probe.canPlayType && probe.canPlayType(type) === '') { unsupported(); return; }

    // Video.js control labels, translated with Laravel's __().
    var vjsLang = document.documentElement.lang || 'en';
    videojs.addLanguage(vjsLang, @json($fvVideoStrings));
    var player = videojs('my-video', {
        language: vjsLang,
        fluid: true,
        responsive: true,
        playbackRates: [0.5, 0.75, 1, 1.25, 1.5, 2],
        controlBar: { pictureInPictureToggle: true }
    });
    player.on('error', function () {
        var error = player.error();
        // 4 = MEDIA_ERR_SRC_NOT_SUPPORTED, 3 = decode error: the codec inside the file is unsupported.
        if (error && (error.code === 4 || error.code === 3)) { player.dispose(); unsupported(); }
    });
    UI.keys({ k: function () { player.paused() ? player.play() : player.pause(); } });
})();
</script>
@endpush
