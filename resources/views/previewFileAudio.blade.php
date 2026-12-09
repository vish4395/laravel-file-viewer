<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="flex flex-col h-screen">
    @include('laravel-file-viewer::previewFileDetails')

    <div class="flex-1 flex flex-col bg-slate-900 p-6 gap-5">
        <canvas id="audio-visualizer" class="w-full rounded-xl bg-slate-800" style="height:160px;display:block;"></canvas>
        <audio id="audio-player"
               controls
               class="w-full"
               src="{{ $fileUrl }}">
            Your browser does not support the <code>audio</code> element.
        </audio>
    </div>
</div>

<script>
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
