<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@php
    $tiles = config('laravel-file-viewer.maps.tiles');
    $tiles = is_string($tiles) && preg_match('#^https://#i', $tiles) ? $tiles : null;
    $mapMax = (int) config('laravel-file-viewer.maps.max_size', 20 * 1024 * 1024);
    $tooBig = $mapMax > 0 && ($metadata['size'] ?? 0) > $mapMax;
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/extra-viewers/leaflet/leaflet.css') }}">
<style>
    #fv-map { position: absolute; inset: 0; }
    #fv-map.fv-map--blank { background-color: var(--fv-surface); background-image: linear-gradient(var(--fv-border) 1px, transparent 1px), linear-gradient(90deg, var(--fv-border) 1px, transparent 1px); background-size: 48px 48px; }
    .fv-map-list { width: 280px; padding: 8px 6px 88px; gap: 0; }
    .fv-map-list button { display: block; width: 100%; padding: 7px 10px; border: 0; border-radius: 7px; background: none; color: var(--fv-text); font: 13px/1.35 var(--fv-font); text-align: start; cursor: pointer; overflow-wrap: anywhere; }
    .fv-map-list button:hover { background: var(--fv-surface-2); }
    .fv-map-list small { color: var(--fv-muted); }
    .fv-map-pop { margin: 0; font: 12.5px/1.45 var(--fv-font); max-height: 260px; overflow: auto; }
    .fv-map-pop dt { font-weight: 600; } .fv-map-pop dd { margin: 0 0 6px; overflow-wrap: anywhere; }
    .fv-map-note { position: absolute; left: 12px; bottom: 76px; z-index: 500; padding: 6px 10px; border-radius: 8px; background: var(--fv-surface); border: 1px solid var(--fv-border); font: 12px var(--fv-font); color: var(--fv-muted); }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <nav class="fv-sidebar fv-map-list" id="fv-map-list" aria-label="{{ __('Features') }}" hidden></nav>
        <div class="fv-stage" id="fv-map-stage" aria-label="{{ __('Map') }}">
            <div id="fv-map" class="{{ $tiles ? '' : 'fv-map--blank' }}"></div>
            @unless ($tiles)
                <p class="fv-map-note">{{ __('No background map: coordinates are not sent to any map service.') }}</p>
            @endunless
            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Map controls') }}" hidden>
                <button type="button" class="fv-tb-btn" data-map="list" aria-pressed="false" aria-controls="fv-map-list" aria-label="{{ __('Feature list') }}" data-tip="{{ __('Feature list') }}"><i class="fa-solid fa-list" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-map="fit" aria-label="{{ __('Fit to data (0)') }}" data-tip="{{ __('Fit to data (0)') }}"><i class="fa-solid fa-expand" aria-hidden="true"></i></button>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/extra-viewers/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/extra-viewers/geo.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-map-stage');
    var list = document.getElementById('fv-map-list');
    var toolbar = stage.querySelector('.fv-toolbar');
    var fileUrl = @json($fileUrl);
    var ext = @json(strtolower((string) $extension));
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var tiles = @json($tiles);
    var attribution = @json((string) config('laravel-file-viewer.maps.attribution', ''));
    var MAX_FEATURES = 20000;
    var t = {
        loading: @json(__('Loading map data…')), failed: @json(__('This map file could not be displayed')),
        failedText: @json(__('The file may be damaged or not valid GeoJSON, GPX or KML. You can still download it.')),
        empty: @json(__('This file has no features with coordinates.')), tooBig: @json(__('This map file is too large to preview in the browser.')),
        features: @json(__('one: feature|other: features')), feature: @json(__('Feature')), more: @json(__('Only the first :n features are shown.'))
    };

    function fail(title, text) { UI.state(stage, 'error', { title: title || t.failed, text: text || t.failedText, download: downloadUrl, retry: function () { location.reload(); } }); }
    if (@json($tooBig)) { fail(t.tooBig, ''); return; }

    var map = L.map('fv-map', { zoomControl: true, attributionControl: !!tiles, preferCanvas: true, worldCopyJump: true });
    L.control.scale().addTo(map);
    if (tiles) L.tileLayer(tiles, { attribution: attribution, maxZoom: 19, referrerPolicy: 'no-referrer' }).addTo(map);

    function popup(props) {
        var dl = document.createElement('dl');
        dl.className = 'fv-map-pop';
        Object.keys(props || {}).slice(0, 50).forEach(function (k) {
            var v = props[k];
            if (v === null || v === undefined || typeof v === 'object') return;
            var dt = document.createElement('dt'); dt.textContent = k;
            var dd = document.createElement('dd'); dd.textContent = String(v);
            dl.appendChild(dt); dl.appendChild(dd);
        });
        return dl.childNodes.length ? dl : null; // DOM nodes: property values are never parsed as HTML
    }

    function toGeoJson(text) {
        if (ext === 'gpx' || ext === 'kml') {
            var doc = new DOMParser().parseFromString(text, 'application/xml');
            if (doc.getElementsByTagName('parsererror').length) throw new Error('XML');
            return window.FVGeo[ext](doc);
        }
        return JSON.parse(text);
    }

    var layer;
    UI.state(stage, 'loading', { title: t.loading });
    fetch(fileUrl)
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function (text) {
            var data = toGeoJson(text);
            if (data && data.type === 'Feature') data = { type: 'FeatureCollection', features: [data] };
            if (data && !data.features && data.type && data.coordinates) data = { type: 'FeatureCollection', features: [{ type: 'Feature', geometry: data, properties: {} }] };
            var features = (data && data.features || []).filter(function (f) { return f && f.geometry; });
            var truncated = features.length > MAX_FEATURES;
            features = features.slice(0, MAX_FEATURES);
            if (!features.length) { UI.state(stage, 'empty', { title: t.empty, icon: 'fa-map' }); return; }

            var accent = getComputedStyle(document.documentElement).getPropertyValue('--fv-accent').trim() || '#4f46e5';
            var items = [];
            layer = L.geoJSON({ type: 'FeatureCollection', features: features }, {
                style: function () { return { color: accent, weight: 3, opacity: .9, fillOpacity: .18 }; },
                pointToLayer: function (f, latlng) { return L.circleMarker(latlng, { radius: 6, color: '#fff', weight: 2, fillColor: accent, fillOpacity: 1 }); },
                onEachFeature: function (f, l) {
                    var content = popup(f.properties);
                    if (content) l.bindPopup(content, { maxWidth: 320 });
                    items.push({ layer: l, name: (f.properties && (f.properties.name || f.properties.title || f.properties.NAME)) || (t.feature + ' ' + (items.length + 1)), type: f.geometry.type });
                }
            }).addTo(map);
            map.fitBounds(layer.getBounds(), { padding: [32, 32], maxZoom: 16 });

            items.slice(0, 2000).forEach(function (it) {
                var b = document.createElement('button');
                b.type = 'button';
                b.appendChild(document.createTextNode(String(it.name)));
                var small = document.createElement('small'); small.textContent = ' · ' + it.type; b.appendChild(small);
                b.addEventListener('click', function () {
                    if (it.layer.getBounds) map.fitBounds(it.layer.getBounds(), { maxZoom: 17, padding: [32, 32] }); else map.setView(it.layer.getLatLng(), Math.max(map.getZoom(), 14));
                    if (it.layer.openPopup) it.layer.openPopup();
                });
                list.appendChild(b);
            });

            UI.state(stage, false);
            toolbar.hidden = false;
            UI.meta('features', features.length.toLocaleString(document.documentElement.lang) + ' ' + window.FileViewerUI.plural(features.length, t.features));
            if (truncated) UI.toast(t.more.replace(':n', MAX_FEATURES.toLocaleString()));
            if (window.innerWidth >= 1100 && items.length > 1) setList(true);
        })
        .catch(function () { fail(); });

    function setList(open) {
        list.hidden = !open;
        toolbar.querySelector('[data-map="list"]').setAttribute('aria-pressed', open ? 'true' : 'false');
        setTimeout(function () { map.invalidateSize(); }, 0);
    }
    function fit() { if (layer) map.fitBounds(layer.getBounds(), { padding: [32, 32], maxZoom: 16 }); }
    toolbar.addEventListener('click', function (e) {
        var b = e.target.closest('[data-map]');
        if (!b) return;
        if (b.dataset.map === 'list') setList(list.hidden);
        if (b.dataset.map === 'fit') fit();
    });
    new ResizeObserver(function () { map.invalidateSize(); }).observe(stage);
    UI.keys({ '0': fit });
})();
</script>
@endpush
