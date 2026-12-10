<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage fv-stage--media" style="display:flex;align-items:center;justify-content:center;padding:24px">
            <div style="width:min(760px,100%);display:flex;flex-direction:column;gap:20px;padding:28px;border-radius:20px;background:linear-gradient(160deg,#1c1f26,#121419);border:1px solid rgba(255,255,255,.06);box-shadow:0 30px 80px rgba(0,0,0,.45)">
                <div style="display:flex;align-items:center;gap:14px">
                    <div class="fv-badge" data-kind="audio" style="width:48px;height:48px;border-radius:14px;font-size:20px" aria-hidden="true"><i class="fa-solid fa-music"></i></div>
                    <div style="min-width:0">
                        <p style="margin:0;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $fileName }}</p>
                        <p style="margin:2px 0 0;font-size:12px;color:rgba(231,233,238,.6)">{{ $filesizebyteformat }}</p>
                    </div>
                </div>
                <canvas id="audio-visualizer" aria-hidden="true" style="width:100%;height:150px;display:block;border-radius:12px;background:rgba(255,255,255,.03)"></canvas>
                <audio id="audio-player" controls preload="metadata" style="width:100%" src="{{ $fileUrl }}">
                    {{ __('Your browser does not support the audio element.') }}
                </audio>
                <div style="display:flex;justify-content:flex-end;align-items:center;gap:8px;font-size:12.5px;color:rgba(231,233,238,.7)">
                    <label for="fv-audio-speed">{{ __('Speed') }}</label>
                    <select id="fv-audio-speed" style="height:30px;padding:0 8px;border-radius:7px;border:1px solid rgba(255,255,255,.14);background:rgba(255,255,255,.06);color:#fff;font:13px var(--fv-font)">
                        <option value="0.75">0.75×</option><option value="1" selected>1×</option><option value="1.25">1.25×</option><option value="1.5">1.5×</option><option value="2">2×</option>
                    </select>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
(function () {
    var UI = window.FileViewerUI;
    var audioEl = document.getElementById('audio-player');
    var card = audioEl.parentElement;
    var unsupported = function () {
        card.hidden = true;
        UI.state(card.parentElement, 'error', {
            icon: 'fa-music',
            title: @json(__('Your browser cannot play this audio file')),
            text: @json(__('The format or codec of this file (:ext) is not supported by this browser. Download it to listen in an audio player.', ['ext' => strtoupper((string) $extension)])),
            download: @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null)
        });
    };
    var audioType = @json(strtolower((string) strtok($type, ';')));
    if (audioType && audioEl.canPlayType && audioEl.canPlayType(audioType) === '' && audioType !== 'audio/x-wav' && audioType !== 'audio/wave') { unsupported(); return; }
    audioEl.addEventListener('error', function () {
        if (audioEl.error && (audioEl.error.code === 4 || audioEl.error.code === 3)) unsupported();
    });
    document.getElementById('fv-audio-speed').addEventListener('change', function () { audioEl.playbackRate = parseFloat(this.value); });
})();
(function () {
    var audio     = document.getElementById('audio-player');
    var canvas    = document.getElementById('audio-visualizer');
    var canvasCtx = canvas.getContext('2d');
    var analyser  = null;
    var dataArray = null;
    var started   = false;

    // Web Audio silences cross-origin media served without CORS headers, so the
    // visualizer is only wired up for same-origin files; others just play.
    var sameOrigin = new URL(audio.currentSrc || audio.src, window.location.href).origin === window.location.origin;
    var AudioContextClass = window.AudioContext || window.webkitAudioContext;

    function setup() {
        if (analyser || !sameOrigin || !AudioContextClass) return null;
        var audioCtx = new AudioContextClass();
        var source = audioCtx.createMediaElementSource(audio);
        analyser = audioCtx.createAnalyser();
        analyser.fftSize = 256;
        source.connect(analyser);
        analyser.connect(audioCtx.destination);
        dataArray = new Uint8Array(analyser.frequencyBinCount);
        return audioCtx;
    }

    function draw() {
        requestAnimationFrame(draw);
        analyser.getByteFrequencyData(dataArray);
        canvasCtx.clearRect(0, 0, canvas.width, canvas.height);

        var barWidth = (canvas.width / dataArray.length) * 2.5;
        var x = 0;
        for (var i = 0; i < dataArray.length; i++) {
            var barHeight = dataArray[i];
            canvasCtx.fillStyle = 'rgb(' + Math.round(barHeight * 0.8 + 40) + ',80,' + Math.round(200 - barHeight * 0.5) + ')';
            canvasCtx.fillRect(x, canvas.height - barHeight / 2, Math.max(barWidth - 1, 1), barHeight / 2);
            x += barWidth + 1;
        }
    }

    var audioCtx = null;
    audio.addEventListener('play', function () {
        audioCtx = audioCtx || setup();
        if (!audioCtx) return;
        audioCtx.resume().then(function () {
            if (!started) { started = true; draw(); }
        });
    });
})();
</script>
@endsection
