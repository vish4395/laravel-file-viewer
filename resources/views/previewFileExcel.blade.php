<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    .fv-xls-find { position: absolute; top: 8px; right: 16px; z-index: 5; display: flex; align-items: center; gap: 4px; padding: 5px; border-radius: 12px; background: var(--fv-surface); border: 1px solid var(--fv-border); box-shadow: var(--fv-shadow); }
    .fv-xls-find input { width: 220px; height: 32px; padding: 0 10px; border: 0; background: transparent; color: var(--fv-text); font: 14px var(--fv-font); outline: none; }
    .fv-xls-find .fv-count { min-width: 90px; font-size: 12px; color: var(--fv-muted); text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px; }
    .fv-xls-find .fv-btn { min-width: 32px; height: 32px; }
    .fv-xls-find-open { position: absolute; top: 4px; right: 12px; z-index: 5; background: var(--fv-surface); border: 1px solid var(--fv-border); }
    .fv-xls-table-open { position: absolute; top: 4px; right: 52px; z-index: 5; background: var(--fv-surface); border: 1px solid var(--fv-border); }
    .fv-xls-table-open[aria-pressed="true"] { background: var(--fv-accent); color: #fff; border-color: var(--fv-accent); }
    .fv-xls-table { position: absolute; inset: 0; z-index: 4; display: flex; flex-direction: column; background: var(--fv-surface); color: var(--fv-text); }
    .fv-xls-tbar { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding: 8px 100px 8px 12px; border-bottom: 1px solid var(--fv-border); font: 13px var(--fv-font); }
    .fv-xls-tbar select, .fv-xls-tbar input[type="search"] { height: 30px; padding: 0 10px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
    .fv-xls-tbar input[type="search"] { width: 220px; }
    .fv-xls-tbar label.fv-check { display: inline-flex; align-items: center; gap: 6px; color: var(--fv-muted); }
    .fv-xls-tcount { color: var(--fv-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
    .fv-xls-scroll { flex: 1; overflow: auto; }
    .fv-xls-grid { border-collapse: separate; border-spacing: 0; font: 13px/1.45 var(--fv-font); min-width: 100%; }
    .fv-xls-grid th, .fv-xls-grid td { padding: 6px 12px; border-bottom: 1px solid var(--fv-border); border-right: 1px solid var(--fv-border); white-space: pre-wrap; max-width: 420px; vertical-align: top; text-align: start; }
    .fv-xls-grid thead th { position: sticky; top: 0; z-index: 1; background: var(--fv-surface-2); font-weight: 600; }
    .fv-xls-grid thead th button { all: unset; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
    .fv-xls-grid thead th button:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 2px; }
    .fv-xls-grid thead th i { font-size: 10px; color: var(--fv-muted); }
    .fv-xls-grid .fv-rownum { width: 1%; white-space: nowrap; position: sticky; left: 0; background: var(--fv-surface-2); color: var(--fv-muted); text-align: end; font-variant-numeric: tabular-nums; user-select: none; }
    .fv-xls-grid thead .fv-rownum { z-index: 2; }
    .fv-xls-grid td.is-num { text-align: end; font-variant-numeric: tabular-nums; }
    .fv-xls-grid mark { background: rgba(250, 204, 21, .45); color: inherit; border-radius: 2px; }
    @media (max-width: 640px) { .fv-xls-tbar { padding-right: 12px; } .fv-xls-tbar input[type="search"] { width: 100%; } }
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
            <button type="button" class="fv-btn fv-xls-table-open" id="fv-xls-table-open" hidden aria-pressed="false" aria-controls="fv-xls-table" aria-label="{{ __('Table view: sort and filter (T)') }}" data-tip="{{ __('Table view: sort and filter (T)') }}"><i class="fa-solid fa-filter" aria-hidden="true"></i></button>
            <section class="fv-xls-table" id="fv-xls-table" hidden aria-label="{{ __('Table view') }}">
                <div class="fv-xls-tbar">
                    <label class="fv-sr-only" for="fv-xls-tsheet">{{ __('Sheet') }}</label>
                    <select id="fv-xls-tsheet"></select>
                    <label class="fv-check"><input type="checkbox" id="fv-xls-theader" checked> {{ __('First row is a header') }}</label>
                    <label class="fv-sr-only" for="fv-xls-tq">{{ __('Filter rows') }}</label>
                    <input type="search" id="fv-xls-tq" placeholder="{{ __('Filter rows') }}" autocomplete="off">
                    <span class="fv-xls-tcount" id="fv-xls-tcount" aria-live="polite"></span>
                </div>
                <div class="fv-xls-scroll" id="fv-xls-tscroll" tabindex="0"><table class="fv-xls-grid" id="fv-xls-grid"></table></div>
            </section>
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
        return '<!doctype html><html><head><meta charset="utf-8"><script>(' + storageShim.toString() + ')();<\/script>' + head + '<style>' + fontCss + 'html,body{margin:0;height:100%;}#luckysheet{position:absolute;inset:0;}<\/style><\/head>'
            + '<body><div id="luckysheet"></div>' + scripts + '<script>(' + boot.toString() + ')();<\/script><\/body><\/html>';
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
    function openFind() { if (frame.hidden || !document.getElementById('fv-xls-table').hidden) return; findOpen.hidden = true; findForm.hidden = false; findInput.focus(); findInput.select(); }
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


    /* ---------- Table view: sort and filter the parsed data (all text goes in as text) ---------- */
    var tableBtn = document.getElementById('fv-xls-table-open');
    var tablePane = document.getElementById('fv-xls-table');
    var tSheet = document.getElementById('fv-xls-tsheet');
    var tHeader = document.getElementById('fv-xls-theader');
    var tQuery = document.getElementById('fv-xls-tq');
    var tCount = document.getElementById('fv-xls-tcount');
    var tGrid = document.getElementById('fv-xls-grid');
    var tScroll = document.getElementById('fv-xls-tscroll');
    var TPAGE = 1000;
    var tt = { rows: @json(__('one: row|other: rows')), none: @json(__('No matches')), more: @json(__('Show :n more')), column: @json(__('Column :n')) };
    var grid = null, sortCol = -1, sortDir = 0, tShown = TPAGE, tq = '';

    function cellText(v) {
        if (v === null || v === undefined) return '';
        if (typeof v !== 'object') return String(v);
        if (v.m !== undefined && v.m !== null) return String(v.m);
        if (v.ct && Array.isArray(v.ct.s)) return v.ct.s.map(function (p) { return p && p.v !== undefined ? String(p.v) : ''; }).join('');
        return v.v !== undefined && v.v !== null ? String(v.v) : '';
    }
    function sheetGrid(sheet) {
        var rows = [], maxC = -1;
        (sheet.celldata || []).forEach(function (cell) {
            var text = cellText(cell.v);
            if (text === '') return;
            (rows[cell.r] = rows[cell.r] || [])[cell.c] = text;
            if (cell.c > maxC) maxC = cell.c;
        });
        var out = [];
        for (var r = 0; r < rows.length; r++) {
            var row = rows[r] || [], line = [];
            for (var c = 0; c <= maxC; c++) line.push(row[c] === undefined ? '' : row[c]);
            out.push({ n: r + 1, cells: line, lower: line.join('\u0001').toLowerCase() });
        }
        while (out.length && !out[out.length - 1].lower.replace(/\u0001/g, '')) out.pop();
        return { cols: maxC + 1, rows: out };
    }
    var NUM = /^-?[\d\s,]*\.?\d+(?:e[+-]?\d+)?%?$/i;
    function asNumber(s) { return NUM.test(s.trim()) ? parseFloat(s.replace(/[\s,%]/g, '')) : NaN; }

    function mark(td, text) {
        if (!tq) { td.textContent = text; return; }
        var lower = text.toLowerCase(), i = 0, at;
        while ((at = lower.indexOf(tq, i)) !== -1) {
            td.appendChild(document.createTextNode(text.slice(i, at)));
            var m = document.createElement('mark'); m.textContent = text.slice(at, at + tq.length); td.appendChild(m);
            i = at + tq.length;
        }
        td.appendChild(document.createTextNode(text.slice(i)));
    }

    function renderTable() {
        tGrid.textContent = '';
        if (!grid) return;
        var header = tHeader.checked && grid.rows.length ? grid.rows[0] : null;
        var body = header ? grid.rows.slice(1) : grid.rows.slice();
        if (tq) body = body.filter(function (r) { return r.lower.indexOf(tq) !== -1; });
        if (sortCol >= 0 && sortDir) {
            var numeric = body.every(function (r) { var v = r.cells[sortCol]; return v === '' || !isNaN(asNumber(v)); });
            var collator = new Intl.Collator(document.documentElement.lang || undefined, { numeric: true, sensitivity: 'base' });
            body.sort(function (a, b) {
                var x = a.cells[sortCol], y = b.cells[sortCol];
                if (x === '' || y === '') return x === y ? 0 : (x === '' ? 1 : -1); // blanks last
                return (numeric ? asNumber(x) - asNumber(y) : collator.compare(x, y)) * sortDir;
            });
        }
        tCount.textContent = body.length ? body.length.toLocaleString(document.documentElement.lang) + ' ' + window.FileViewerUI.plural(body.length, tt.rows) : tt.none;

        var thead = document.createElement('thead'), hr = document.createElement('tr');
        var corner = document.createElement('th'); corner.className = 'fv-rownum'; corner.textContent = '#'; hr.appendChild(corner);
        for (var c = 0; c < grid.cols; c++) {
            var th = document.createElement('th');
            th.setAttribute('aria-sort', sortCol === c && sortDir ? (sortDir > 0 ? 'ascending' : 'descending') : 'none');
            var b = document.createElement('button'); b.type = 'button'; b.setAttribute('data-col', c);
            b.appendChild(document.createTextNode((header && header.cells[c]) || tt.column.replace(':n', String.fromCharCode(65 + (c % 26)) + (c >= 26 ? Math.floor(c / 26) : ''))));
            var icon = document.createElement('i');
            icon.className = 'fa-solid ' + (sortCol === c && sortDir ? (sortDir > 0 ? 'fa-arrow-up' : 'fa-arrow-down') : 'fa-sort');
            icon.setAttribute('aria-hidden', 'true');
            b.appendChild(icon); th.appendChild(b); hr.appendChild(th);
        }
        thead.appendChild(hr); tGrid.appendChild(thead);

        var tbody = document.createElement('tbody'), frag = document.createDocumentFragment();
        body.slice(0, tShown).forEach(function (r) {
            var tr = document.createElement('tr');
            var num = document.createElement('td'); num.className = 'fv-rownum'; num.textContent = r.n; tr.appendChild(num);
            r.cells.forEach(function (text) {
                var td = document.createElement('td');
                if (text !== '' && !isNaN(asNumber(text))) td.className = 'is-num';
                mark(td, text);
                tr.appendChild(td);
            });
            frag.appendChild(tr);
        });
        tbody.appendChild(frag); tGrid.appendChild(tbody);
        if (body.length > tShown) {
            var more = document.createElement('button');
            more.type = 'button'; more.className = 'fv-btn fv-btn--outline'; more.style.margin = '12px';
            more.textContent = tt.more.replace(':n', Math.min(TPAGE, body.length - tShown).toLocaleString());
            more.addEventListener('click', function () { tShown += TPAGE; renderTable(); });
            var cap = document.createElement('caption'); cap.style.captionSide = 'bottom'; cap.style.textAlign = 'start'; cap.appendChild(more);
            tGrid.appendChild(cap);
        }
    }
    function loadSheet(i) { grid = sheetGrid(sheets[i]); sortCol = -1; sortDir = 0; tShown = TPAGE; renderTable(); tScroll.scrollTop = 0; }
    function setTable(open) {
        if (!sheets) return;
        if (open && !tSheet.options.length) {
            sheets.forEach(function (sh, i) { var o = document.createElement('option'); o.value = i; o.textContent = sh.name || ('Sheet ' + (i + 1)); tSheet.appendChild(o); });
            loadSheet(0);
        }
        tablePane.hidden = !open;
        tableBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
        findOpen.hidden = open || !findForm.hidden;
        if (open) { findForm.hidden = true; tQuery.focus(); }
    }
    tableBtn.addEventListener('click', function () { setTable(tablePane.hidden); });
    tSheet.addEventListener('change', function () { loadSheet(Number(tSheet.value)); });
    tHeader.addEventListener('change', function () { sortCol = -1; sortDir = 0; renderTable(); });
    var tTimer;
    tQuery.addEventListener('input', function () { clearTimeout(tTimer); tTimer = setTimeout(function () { tq = tQuery.value.trim().toLowerCase(); tShown = TPAGE; renderTable(); }, 200); });
    tGrid.addEventListener('click', function (e) {
        var b = e.target.closest('[data-col]');
        if (!b) return;
        var c = Number(b.getAttribute('data-col'));
        // Click cycles ascending → descending → original order.
        if (sortCol !== c) { sortCol = c; sortDir = 1; } else { sortDir = sortDir === 1 ? -1 : (sortDir === -1 ? 0 : 1); }
        renderTable();
    });
    UI.keys({ t: function () { if (!tableBtn.hidden) setTable(tablePane.hidden); } });

    window.addEventListener('message', function (event) {
        if (event.source !== frame.contentWindow || !event.data) return;
        if (event.data.type === 'fv-ready') { frameReady = true; deliver(); }
        if (event.data.type === 'fv-rendered') { UI.state(stage, false); frame.hidden = false; findOpen.hidden = false; tableBtn.hidden = false; }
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
            UI.meta('sheets', exportJson.sheets.length + ' ' + window.FileViewerUI.plural(exportJson.sheets.length, @json(__('one: sheet|other: sheets'))));
            // Structured clone keeps only plain data: nothing callable crosses into the frame.
            sheets = JSON.parse(JSON.stringify(exportJson.sheets));
            deliver();
        });
    }).catch(failed);

    setTimeout(function () { if (frame.hidden && !stage.querySelector('.fv-state--error:not([hidden]), .fv-state--empty:not([hidden])')) failed(); }, 60000);
});
</script>
@endpush
