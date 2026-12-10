<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    #fv-csv-stage { background: var(--fv-surface); }
    .fv-csv-bar { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-bottom: 1px solid var(--fv-border); background: var(--fv-surface); flex-wrap: wrap; }
    .fv-csv-bar .fv-search { position: relative; }
    .fv-csv-bar .fv-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px; color: var(--fv-muted); }
    .fv-csv-bar input { height: 32px; width: 240px; padding: 0 10px 0 30px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
    .fv-csv-bar input:focus { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    .fv-csv-info { font-size: 12px; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-csv-notice { margin-left: auto; font-size: 12px; color: #b45309; background: color-mix(in srgb, #f59e0b 14%, transparent); padding: 5px 10px; border-radius: 999px; }
    .fv-csv-scroll { position: absolute; inset: 49px 0 0 0; overflow: auto; }
    .fv-csv-table { border-collapse: separate; border-spacing: 0; font-size: 13px; min-width: 100%; color: var(--fv-text); }
    .fv-csv-table th, .fv-csv-table td { padding: 7px 14px; white-space: nowrap; max-width: 420px; overflow: hidden; text-overflow: ellipsis; border-bottom: 1px solid var(--fv-border); border-right: 1px solid var(--fv-border); text-align: left; }
    .fv-csv-table thead th { position: sticky; top: 0; z-index: 2; background: var(--fv-surface-2); font-weight: 600; font-size: 12px; color: var(--fv-text); cursor: pointer; user-select: none; }
    .fv-csv-table thead th:hover { background: var(--fv-surface-3); }
    .fv-csv-table thead th .fv-sort { margin-left: 6px; font-size: 10px; color: var(--fv-muted); }
    .fv-csv-table thead th[aria-sort="ascending"] .fv-sort, .fv-csv-table thead th[aria-sort="descending"] .fv-sort { color: var(--fv-accent); }
    .fv-csv-table .fv-rownum { position: sticky; left: 0; z-index: 1; background: var(--fv-surface-2); color: var(--fv-muted); text-align: right; font-variant-numeric: tabular-nums; font-size: 11px; min-width: 44px; cursor: default; }
    .fv-csv-table thead .fv-rownum { z-index: 3; }
    .fv-csv-table tbody tr:hover td { background: color-mix(in srgb, var(--fv-accent) 6%, transparent); }
    .fv-csv-table td.is-num { text-align: right; font-variant-numeric: tabular-nums; }
    .fv-csv-table mark { background: rgba(250, 204, 21, .45); color: inherit; border-radius: 2px; }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-csv-stage">
            <div class="fv-csv-bar" id="fv-csv-bar" hidden>
                <label class="fv-search">
                    <span class="fv-sr-only">{{ __('Filter rows') }}</span>
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="fv-csv-q" placeholder="{{ __('Filter rows') }}" autocomplete="off">
                </label>
                <span class="fv-csv-info" id="fv-csv-info" aria-live="polite"></span>
                <span class="fv-csv-notice" id="fv-csv-notice" hidden></span>
            </div>
            <div class="fv-csv-scroll" id="fv-csv-scroll" hidden>
                <table class="fv-csv-table" id="fv-csv-table"></table>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var UI = window.FileViewerUI;
    var ROW_LIMIT = @json((int) config('laravel-file-viewer.csv_row_limit', 5000));
    var stage = document.getElementById('fv-csv-stage');
    var table = document.getElementById('fv-csv-table');
    var bar = document.getElementById('fv-csv-bar');
    var scroller = document.getElementById('fv-csv-scroll');
    var input = document.getElementById('fv-csv-q');
    var info = document.getElementById('fv-csv-info');
    var notice = document.getElementById('fv-csv-notice');
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var t = {
        rows: @json(__('one: row|other: rows')), columns: @json(__('one: column|other: columns')), of: @json(__('of')),
        empty: @json(__('This CSV file is empty.')),
        truncated: @json(__('Showing the first :n rows')),
        sortBy: @json(__('Sort by'))
    };

    UI.state(stage, 'loading', { title: @json(__('Loading table…')) });

    function detectDelimiter(text) {
        var sample = text.slice(0, 20000).split(/\r?\n/).slice(0, 20);
        var best = ',', bestScore = 0;
        [',', ';', '\t', '|'].forEach(function (d) {
            var counts = sample.map(function (line) { return line.split(d).length - 1; }).filter(function (n) { return n > 0; });
            if (!counts.length) return;
            var consistent = counts.filter(function (n) { return n === counts[0]; }).length;
            var score = consistent * counts[0];
            if (score > bestScore) { bestScore = score; best = d; }
        });
        return best;
    }

    function parse(text, d) {
        var rows = [], row = [], field = '', q = false;
        for (var i = 0; i < text.length; i++) {
            var ch = text[i];
            if (q) {
                if (ch === '"') { if (text[i + 1] === '"') { field += '"'; i++; } else { q = false; } }
                else field += ch;
            } else if (ch === '"' && field === '') { q = true; }
            else if (ch === d) { row.push(field); field = ''; }
            else if (ch === '\n' || ch === '\r') {
                if (ch === '\r' && text[i + 1] === '\n') i++;
                row.push(field); rows.push(row); row = []; field = '';
                if (rows.length > ROW_LIMIT + 1) return { rows: rows, more: true };
            } else field += ch;
        }
        if (field !== '' || row.length) { row.push(field); rows.push(row); }
        while (rows.length && rows[rows.length - 1].every(function (f) { return f === ''; })) rows.pop();
        return { rows: rows, more: false };
    }

    var header = [], body = [], view = [], sortCol = -1, sortDir = 1, numericCols = [];

    function isNumber(v) { return v !== '' && !isNaN(Number(String(v).replace(/[, ]/g, ''))); }

    function render() {
        var term = input.value.trim().toLowerCase();
        view = body.map(function (r, i) { return { r: r, n: i + 1 }; });
        if (term) view = view.filter(function (o) { return o.r.some(function (c) { return String(c).toLowerCase().indexOf(term) !== -1; }); });
        if (sortCol >= 0) {
            var num = numericCols[sortCol];
            view.sort(function (a, b) {
                var x = a.r[sortCol] || '', y = b.r[sortCol] || '';
                if (num) { x = Number(String(x).replace(/[, ]/g, '')) || 0; y = Number(String(y).replace(/[, ]/g, '')) || 0; return (x - y) * sortDir; }
                return String(x).localeCompare(String(y), undefined, { numeric: true, sensitivity: 'base' }) * sortDir;
            });
        }

        var tbody = document.createElement('tbody');
        var frag = document.createDocumentFragment();
        view.forEach(function (o) {
            var tr = document.createElement('tr');
            var rn = document.createElement('td');
            rn.className = 'fv-rownum';
            rn.textContent = o.n;
            tr.appendChild(rn);
            for (var c = 0; c < header.length; c++) {
                var td = document.createElement('td');
                var value = o.r[c] === undefined ? '' : o.r[c];
                if (numericCols[c]) td.className = 'is-num';
                td.title = value;
                if (term && value.toLowerCase().indexOf(term) !== -1) {
                    var at = value.toLowerCase().indexOf(term);
                    td.appendChild(document.createTextNode(value.slice(0, at)));
                    var mark = document.createElement('mark');
                    mark.textContent = value.slice(at, at + term.length);
                    td.appendChild(mark);
                    td.appendChild(document.createTextNode(value.slice(at + term.length)));
                } else {
                    td.textContent = value;
                }
                tr.appendChild(td);
            }
            frag.appendChild(tr);
        });
        tbody.appendChild(frag);
        var old = table.querySelector('tbody');
        if (old) table.replaceChild(tbody, old); else table.appendChild(tbody);
        info.textContent = (term ? view.length.toLocaleString() + ' ' + t.of + ' ' : '') + body.length.toLocaleString() + ' ' + window.FileViewerUI.plural(body.length, t.rows) + ' · ' + header.length + ' ' + window.FileViewerUI.plural(header.length, t.columns);
    }

    function buildHeader() {
        var thead = document.createElement('thead');
        var tr = document.createElement('tr');
        var corner = document.createElement('th');
        corner.className = 'fv-rownum';
        corner.setAttribute('aria-label', '#');
        corner.textContent = '#';
        tr.appendChild(corner);
        header.forEach(function (name, c) {
            var th = document.createElement('th');
            th.scope = 'col';
            th.tabIndex = 0;
            th.setAttribute('aria-sort', 'none');
            th.title = t.sortBy + ' ' + name;
            th.appendChild(document.createTextNode(name || '—'));
            var icon = document.createElement('i');
            icon.className = 'fa-solid fa-sort fv-sort';
            icon.setAttribute('aria-hidden', 'true');
            th.appendChild(icon);
            var sort = function () {
                if (sortCol === c) sortDir = -sortDir; else { sortCol = c; sortDir = 1; }
                thead.querySelectorAll('th[aria-sort]').forEach(function (h) {
                    h.setAttribute('aria-sort', 'none');
                    h.querySelector('.fv-sort').className = 'fa-solid fa-sort fv-sort';
                });
                th.setAttribute('aria-sort', sortDir > 0 ? 'ascending' : 'descending');
                icon.className = 'fa-solid fv-sort ' + (sortDir > 0 ? 'fa-sort-up' : 'fa-sort-down');
                render();
            };
            th.addEventListener('click', sort);
            th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); sort(); } });
            tr.appendChild(th);
        });
        thead.appendChild(tr);
        table.appendChild(thead);
    }

    fetch(@json($fileUrl))
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
        .then(function (text) {
            if (text.charCodeAt(0) === 0xFEFF) text = text.slice(1);
            var parsed = parse(text, detectDelimiter(text));
            if (!parsed.rows.length) {
                UI.state(stage, 'empty', { title: t.empty, icon: 'fa-table' });
                return;
            }
            header = parsed.rows[0];
            body = parsed.rows.slice(1, ROW_LIMIT + 1);
            var width = Math.max.apply(null, parsed.rows.map(function (r) { return r.length; }));
            while (header.length < width) header.push('');
            numericCols = header.map(function (_, c) {
                var sample = body.slice(0, 200).map(function (r) { return r[c]; }).filter(function (v) { return v !== undefined && v !== ''; });
                return sample.length > 0 && sample.every(isNumber);
            });
            if (parsed.more || parsed.rows.length - 1 > ROW_LIMIT) {
                notice.textContent = t.truncated.replace(':n', ROW_LIMIT.toLocaleString());
                notice.hidden = false;
            }
            buildHeader();
            render();
            UI.meta('rows', body.length.toLocaleString() + (parsed.more ? '+' : '') + ' ' + window.FileViewerUI.plural(body.length, t.rows));
            UI.state(stage, false);
            bar.hidden = false;
            scroller.hidden = false;
        })
        .catch(function () {
            UI.state(stage, 'error', {
                title: @json(__('This file could not be displayed')),
                text: @json(__('The CSV file could not be read. You can still download it.')),
                retry: function () { window.location.reload(); },
                download: downloadUrl
            });
        });

    var timer;
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(render, 150); });
})();
</script>
@endpush
