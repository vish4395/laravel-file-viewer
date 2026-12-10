<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    .fv-xls-find { position: absolute; top: 8px; right: 16px; z-index: 5; display: flex; align-items: center; gap: 4px; padding: 5px; border-radius: 12px; background: var(--fv-surface); border: 1px solid var(--fv-border); box-shadow: var(--fv-shadow); }
    .fv-xls-find input { width: 220px; height: 32px; padding: 0 10px; border: 0; background: transparent; color: var(--fv-text); font: 14px var(--fv-font); outline: none; }
    .fv-xls-find .fv-count { min-width: 90px; font-size: 12px; color: var(--fv-muted); text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px; }
    .fv-xls-find .fv-btn { min-width: 32px; height: 32px; }
    .fv-xls-find-open { position: absolute; top: 4px; right: 12px; z-index: 5; background: var(--fv-surface); border: 1px solid var(--fv-border); }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-excel-stage" style="background:#fff">
            {{--
                Luckysheet builds its interface by inserting cell text as HTML, so a crafted workbook could run
                script. It therefore runs in a sandboxed frame with an opaque origin (no allow-same-origin): it
                cannot reach this page, the host application or its cookies. This page parses the workbook
                (LuckyExcel reads data only) and passes the result in with postMessage.
            --}}
            <form class="fv-xls-find" id="fv-xls-find" role="search" hidden>
                <label for="fv-xls-q" class="fv-sr-only">{{ __('Find in workbook') }}</label>
                <input id="fv-xls-q" type="search" placeholder="{{ __('Find in workbook') }}" autocomplete="off">
                <span class="fv-count" id="fv-xls-count" aria-live="polite"></span>
                <button type="button" class="fv-btn" data-xfind="prev" aria-label="{{ __('Previous match') }}"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></button>
                <button type="submit" class="fv-btn" aria-label="{{ __('Next match') }}"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
                <button type="button" class="fv-btn" data-xfind="close" aria-label="{{ __('Close search') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </form>
            <button type="button" class="fv-btn fv-xls-find-open" id="fv-xls-find-open" hidden aria-label="{{ __('Find in workbook (Ctrl+F)') }}" data-tip="{{ __('Find (Ctrl+F)') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
            <iframe id="fv-excel-frame" sandbox="allow-scripts" title="{{ $fileName }}" hidden
                    style="position:absolute;inset:0;width:100%;height:100%;border:0;background:#fff"></iframe>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/luckyexcel/luckyexcel.umd.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-excel-stage');
    var frame = document.getElementById('fv-excel-frame');
    var fileUrl = @json($fileUrl);
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var assets = {
        css: [
            @json(asset('vendor/laravel-file-viewer/luckysheet/plugins/css/pluginsCss.css')),
            @json(asset('vendor/laravel-file-viewer/luckysheet/plugins/plugins.css')),
            @json(asset('vendor/laravel-file-viewer/luckysheet/css/luckysheet.css')),
            @json(asset('vendor/laravel-file-viewer/luckysheet/assets/iconfont/iconfont.css'))
        ],
        js: [
            @json(asset('vendor/laravel-file-viewer/luckysheet/plugins/js/plugin.js')),
            @json(asset('vendor/laravel-file-viewer/luckysheet/luckysheet.umd.js'))
        ],
        fonts: [
            ['iconfont', @json(asset('vendor/laravel-file-viewer/luckysheet/assets/iconfont/iconfont.woff2'))],
            ['FontAwesome', @json(asset('vendor/laravel-file-viewer/luckysheet/fonts/fontawesome-webfont.woff2'))]
        ]
    };
    UI.state(stage, 'loading', { title: @json(__('Loading spreadsheet…')) });

    function failed() {
        frame.hidden = true;
        UI.state(stage, 'error', {
            title: @json(__('This spreadsheet could not be displayed')),
            text: @json(__('The file may be damaged or use features the browser renderer does not support. You can still download it.')),
            retry: function () { window.location.reload(); },
            download: downloadUrl
        });
    }

    function escapeAttr(value) { return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }

    // The opaque-origin frame cannot load cross-origin fonts without CORS headers, so Luckysheet's
    // icon fonts are passed in as data: URLs.
    function fontCss(family, url) {
        return fetch(url).then(function (r) { return r.ok ? r.blob() : null; }).then(function (blob) {
            if (!blob) return '';
            return new Promise(function (resolve) {
                var reader = new FileReader();
                reader.onload = function () { resolve('@font-face{font-family:"' + family + '";src:url(' + reader.result + ') format("woff2");}'); };
                reader.onerror = function () { resolve(''); };
                reader.readAsDataURL(blob);
            });
        }).catch(function () { return ''; });
    }
    function iconFontCss() {
        return Promise.all(assets.fonts.map(function (f) { return fontCss(f[0], f[1]); })).then(function (parts) { return parts.join(''); });
    }

    function frameDocument(fontCss) {
        var head = assets.css.map(function (href) { return '<link rel="stylesheet" href="' + escapeAttr(href) + '">'; }).join('');
        var scripts = assets.js.map(function (src) { return '<script src="' + escapeAttr(src) + '"><\/script>'; }).join('');
        var boot = function () {
            window.addEventListener('message', function (event) {
                if (event.source !== window.parent || !event.data) return;
                var ls = window.luckysheet;
                if (event.data.type === 'fv-find') {
                    var results = [], query = String(event.data.q || '');
                    if (query) (ls.getAllSheets() || []).forEach(function (sheet) {
                        if (results.length >= 1000) return;
                        try {
                            (ls.find(query, { order: sheet.order }) || []).forEach(function (cell) {
                                if (results.length < 1000) results.push({ order: sheet.order, sheet: String(sheet.name), r: cell.row, c: cell.column });
                            });
                        } catch (e) { /* sheet not loaded yet */ }
                    });
                    window.parent.postMessage({ type: 'fv-found', q: query, results: results }, '*');
                    return;
                }
                if (event.data.type === 'fv-goto') {
                    var target = event.data;
                    try {
                        var active = (ls.getAllSheets() || []).filter(function (s) { return s.status == 1; })[0];
                        if (!active || active.order !== target.order) ls.setSheetActive(target.order);
                        ls.setRangeShow({ row: [target.r, target.r], column: [target.c, target.c] });
                        ls.scroll({ targetRow: target.r, targetColumn: target.c });
                    } catch (e) { /* ignore */ }
                    return;
                }
                if (event.data.type !== 'fv-sheets') return;
                try {
                    window.luckysheet.create({
                        container: 'luckysheet', data: event.data.sheets, title: 'Spreadsheet', lang: 'en',
                        showtoolbar: false, showinfobar: false, showstatisticBar: false, sheetBottomConfig: false,
                        allowEdit: false, enableAddRow: false, enableAddCol: false, showsheetbar: true,
                        showConfigWindowResize: false
                    });
                    window.parent.postMessage({ type: 'fv-rendered' }, '*');
                } catch (e) {
                    window.parent.postMessage({ type: 'fv-failed' }, '*');
                }
            });
            window.parent.postMessage({ type: 'fv-ready' }, '*');
        };
        // Opaque-origin frames have no storage; Luckysheet only caches in it, so give it memory storage.
        var storageShim = function () {
            function memory() {
                var data = {};
                return {
                    getItem: function (k) { return Object.prototype.hasOwnProperty.call(data, k) ? data[k] : null; },
                    setItem: function (k, v) { data[k] = String(v); },
                    removeItem: function (k) { delete data[k]; },
                    clear: function () { data = {}; },
                    key: function (i) { return Object.keys(data)[i] || null; },
                    get length() { return Object.keys(data).length; }
                };
            }
            ['localStorage', 'sessionStorage'].forEach(function (name) {
                try { window[name].getItem('x'); } catch (e) { Object.defineProperty(window, name, { value: memory(), configurable: true }); }
            });
        };
        return '<!doctype html><html><head><meta charset="utf-8"><script>(' + storageShim.toString() + ')();<\/script>' + head + '<style>' + fontCss + 'html,body{margin:0;height:100%;}#luckysheet{position:absolute;inset:0;}</style></head>'
            + '<body><div id="luckysheet"></div>' + scripts + '<script>(' + boot.toString() + ')();<\/script></body></html>';
    }

    var sheets = null, frameReady = false;
    function deliver() {
        if (!sheets || !frameReady) return;
        frame.contentWindow.postMessage({ type: 'fv-sheets', sheets: sheets }, '*');
    }

    // ── Find (runs inside the sandbox; results come back as plain cell positions) ──────────────
    var findForm = document.getElementById('fv-xls-find');
    var findInput = document.getElementById('fv-xls-q');
    var findCount = document.getElementById('fv-xls-count');
    var findOpen = document.getElementById('fv-xls-find-open');
    var hits = [], hitIndex = -1, lastQuery = '';
    function step(d) {
        if (!hits.length) return;
        hitIndex = (hitIndex + d + hits.length) % hits.length;
        var hit = hits[hitIndex];
        findCount.textContent = (hitIndex + 1) + ' / ' + hits.length + (hits.length >= 1000 ? '+' : '') + ' · ' + hit.sheet;
        frame.contentWindow.postMessage({ type: 'fv-goto', order: hit.order, r: hit.r, c: hit.c }, '*');
    }
    function search(q) {
        lastQuery = q.trim();
        hits = []; hitIndex = -1;
        findCount.textContent = lastQuery ? '…' : '';
        if (lastQuery) frame.contentWindow.postMessage({ type: 'fv-find', q: lastQuery }, '*');
    }
    function openFind() { if (frame.hidden) return; findOpen.hidden = true; findForm.hidden = false; findInput.focus(); findInput.select(); }
    function closeFind() { findForm.hidden = true; findOpen.hidden = false; findInput.value = ''; lastQuery = ''; findCount.textContent = ''; }
    var findTimer;
    findInput.addEventListener('input', function () { clearTimeout(findTimer); findTimer = setTimeout(function () { search(findInput.value); }, 300); });
    findForm.addEventListener('submit', function (e) { e.preventDefault(); if (findInput.value.trim() !== lastQuery) search(findInput.value); else step(1); });
    findInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); closeFind(); }
        if (e.key === 'Enter' && e.shiftKey) { e.preventDefault(); step(-1); }
    });
    findForm.addEventListener('click', function (e) {
        var b = e.target.closest('[data-xfind]');
        if (!b) return;
        if (b.getAttribute('data-xfind') === 'prev') step(-1); else closeFind();
    });
    findOpen.addEventListener('click', openFind);
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') { e.preventDefault(); openFind(); }
    });

    window.addEventListener('message', function (event) {
        if (event.source !== frame.contentWindow || !event.data) return;
        if (event.data.type === 'fv-ready') { frameReady = true; deliver(); }
        if (event.data.type === 'fv-rendered') { UI.state(stage, false); frame.hidden = false; findOpen.hidden = false; }
        if (event.data.type === 'fv-found' && event.data.q === lastQuery) {
            hits = Array.isArray(event.data.results) ? event.data.results : [];
            hitIndex = -1;
            if (!hits.length) { findCount.textContent = @json(__('No matches')); return; }
            step(1);
        }
        if (event.data.type === 'fv-failed') failed();
    });

    Promise.all([
        fetch(fileUrl).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.arrayBuffer(); }),
        iconFontCss()
    ]).then(function (results) {
        frame.srcdoc = frameDocument(results[1]);
        var file = new File([results[0]], 'spreadsheet.xlsx', { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        LuckyExcel.transformExcelToLucky(file, function (exportJson) {
            if (!exportJson || !exportJson.sheets || !exportJson.sheets.length) {
                UI.state(stage, 'empty', { title: @json(__('This spreadsheet has no sheets.')), icon: 'fa-table' });
                return;
            }
            UI.meta('sheets', exportJson.sheets.length + ' ' + (exportJson.sheets.length === 1 ? @json(__('sheet')) : @json(__('sheets'))));
            // Structured clone keeps only plain data: nothing callable crosses into the frame.
            sheets = JSON.parse(JSON.stringify(exportJson.sheets));
            deliver();
        });
    }).catch(failed);

    setTimeout(function () { if (frame.hidden && !stage.querySelector('.fv-state--error:not([hidden]), .fv-state--empty:not([hidden])')) failed(); }, 60000);
});
</script>
@endpush
