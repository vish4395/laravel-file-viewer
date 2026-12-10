<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@php
    $alphaCapable = in_array(strtolower((string) $extension), ['png', 'gif', 'webp', 'svg', 'avif', 'ico', 'bmp'], true);
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/viewerjs/viewer.min.css') }}">
<style>
    #fv-image-stage .viewer-container { background: transparent; }
    #fv-image-stage .viewer-canvas > img { box-shadow: 0 12px 40px rgba(0, 0, 0, .45); }
    #fv-image-stage.fv-alpha .viewer-canvas > img {
        background-color: #fff;
        background-image: linear-gradient(45deg, #e5e7eb 25%, transparent 25%), linear-gradient(-45deg, #e5e7eb 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e5e7eb 75%), linear-gradient(-45deg, transparent 75%, #e5e7eb 75%);
        background-size: 16px 16px;
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
    }
    #fv-image-source { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div id="fv-image-stage" class="fv-stage fv-stage--media {{ $alphaCapable ? 'fv-alpha' : '' }}" aria-label="{{ __('Image preview') }}">
            <img id="fv-image-source" src="{{ $fileUrl }}" alt="{{ $fileName }}" decoding="async">

            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Image controls') }}" hidden>
                <button type="button" class="fv-tb-btn" data-img="zoom-out" aria-label="{{ __('Zoom out (-)') }}" data-tip="{{ __('Zoom out (-)') }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn fv-tb-label" data-img="actual" aria-label="{{ __('Actual size (1)') }}" data-tip="{{ __('Actual size (1)') }}"><span data-img-zoom aria-live="polite">100%</span></button>
                <button type="button" class="fv-tb-btn" data-img="zoom-in" aria-label="{{ __('Zoom in (+)') }}" data-tip="{{ __('Zoom in (+)') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-img="fit" aria-label="{{ __('Fit to screen (0)') }}" data-tip="{{ __('Fit to screen (0)') }}"><i class="fa-solid fa-expand" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-img="rotate-left" aria-label="{{ __('Rotate left (Shift+R)') }}" data-tip="{{ __('Rotate left (Shift+R)') }}"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-img="rotate-right" aria-label="{{ __('Rotate right (R)') }}" data-tip="{{ __('Rotate right (R)') }}"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-img="flip-h" aria-label="{{ __('Flip horizontally (H)') }}" data-tip="{{ __('Flip horizontally (H)') }}" aria-pressed="false"><i class="fa-solid fa-left-right" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-img="flip-v" aria-label="{{ __('Flip vertically (V)') }}" data-tip="{{ __('Flip vertically (V)') }}" aria-pressed="false"><i class="fa-solid fa-up-down" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-img="reset" aria-label="{{ __('Reset') }}" data-tip="{{ __('Reset') }}"><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i></button>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/viewerjs/viewer.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-image-stage');
    var source = document.getElementById('fv-image-source');
    var toolbar = stage.querySelector('.fv-toolbar');
    var zoomLabel = stage.querySelector('[data-img-zoom]');
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var viewer = null;
    var flip = { x: 1, y: 1 };
    var rotation = 0;

    UI.state(stage, 'loading', { title: @json(__('Loading image…')) });

    function fitRatio() {
        var d = viewer.imageData;
        var turned = Math.abs(rotation % 180) === 90;
        var w = turned ? d.naturalHeight : d.naturalWidth;
        var h = turned ? d.naturalWidth : d.naturalHeight;
        return Math.max(0.02, Math.min((stage.clientWidth - 2 * PAD) / w, (stage.clientHeight - PAD - TOOLBAR_SPACE) / h, 1));
    }

    // Keep the fitted image clear of the floating toolbar at the bottom.
    var PAD = 24;
    var TOOLBAR_SPACE = 84;

    function fit() {
        var ratio = fitRatio();
        viewer.zoomTo(ratio);
        var d = viewer.imageData;
        var centerY = PAD + (stage.clientHeight - PAD - TOOLBAR_SPACE) / 2;
        viewer.moveTo(stage.clientWidth / 2 - (d.naturalWidth * ratio) / 2, centerY - (d.naturalHeight * ratio) / 2);
    }

    function setPressed(name, on) {
        var btn = toolbar.querySelector('[data-img="' + name + '"]');
        if (btn) btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    }

    var actions = {
        'zoom-in': function () { viewer.zoom(0.2); },
        'zoom-out': function () { viewer.zoom(-0.2); },
        'actual': function () { viewer.zoomTo(1); },
        'fit': fit,
        'rotate-left': function () { rotation -= 90; viewer.rotate(-90); fit(); },
        'rotate-right': function () { rotation += 90; viewer.rotate(90); fit(); },
        'flip-h': function () { flip.x = -flip.x; viewer.scaleX(flip.x); setPressed('flip-h', flip.x < 0); },
        'flip-v': function () { flip.y = -flip.y; viewer.scaleY(flip.y); setPressed('flip-v', flip.y < 0); },
        'reset': function () {
            rotation = 0; flip = { x: 1, y: 1 };
            viewer.rotateTo(0); viewer.scale(1, 1);
            setPressed('flip-h', false); setPressed('flip-v', false);
            fit();
        }
    };

    function start() {
        var natural = { w: source.naturalWidth, h: source.naturalHeight };
        viewer = new Viewer(source, {
            inline: true,
            backdrop: false,
            button: false,
            navbar: false,
            title: false,
            toolbar: false,
            tooltip: false,
            keyboard: false,
            transition: false,
            zoomRatio: 0.2,
            minZoomRatio: 0.02,
            maxZoomRatio: 40,
            container: stage,
            viewed: function () {
                UI.state(stage, false);
                toolbar.hidden = false;
                fit();
            },
            zoomed: function (event) {
                zoomLabel.textContent = Math.round(event.detail.ratio * 100) + '%';
                UI.emit('zoom-change', { zoom: Math.round(event.detail.ratio * 100) / 100 });
            }
        });
        if (natural.w && natural.h) {
            UI.meta('dims', natural.w.toLocaleString() + ' × ' + natural.h.toLocaleString() + ' px');
        }
    }

    toolbar.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-img]');
        if (btn && viewer) actions[btn.getAttribute('data-img')]();
    });

    UI.keys({
        '+': actions['zoom-in'], '=': actions['zoom-in'],
        '-': actions['zoom-out'], '_': actions['zoom-out'],
        '0': actions.fit, '1': actions.actual,
        'r': actions['rotate-right'], 'R': actions['rotate-left'],
        'h': actions['flip-h'], 'v': actions['flip-v']
    });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () { if (viewer && viewer.ready) fit(); }, 120);
    });

    function failed() {
        UI.state(stage, 'error', {
            title: @json(__('This image could not be displayed')),
            text: @json(__('The file may be damaged, or your browser may not support this image format.')),
            retry: function () { window.location.reload(); },
            download: downloadUrl
        });
    }

    if (source.complete && source.naturalWidth) start();
    else if (source.complete) failed();
    else {
        source.addEventListener('load', start, { once: true });
        source.addEventListener('error', failed, { once: true });
    }
})();
</script>
@endpush
