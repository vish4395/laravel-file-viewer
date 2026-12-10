<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    #fv-epub-stage { background: var(--fv-epub-bg, #fff); }
    #fv-epub-view { position: absolute; inset: 12px 56px 76px; }
    .fv-epub-nav { position: absolute; top: 50%; z-index: 4; transform: translateY(-50%); width: 40px; height: 64px; border: 0; border-radius: 10px; background: color-mix(in srgb, var(--fv-surface) 85%, transparent); color: var(--fv-text); cursor: pointer; font-size: 18px; }
    .fv-epub-nav:hover { background: var(--fv-surface-2); }
    .fv-epub-nav:focus-visible, .fv-epub-toc button:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 2px; }
    .fv-epub-prev { left: 8px; } .fv-epub-next { right: 8px; }
    .fv-epub-toc { width: 280px; padding: 10px 8px 88px; gap: 0; }
    .fv-epub-toc ul { list-style: none; margin: 0; padding: 0; }
    .fv-epub-toc ul ul { padding-left: 14px; }
    .fv-epub-toc button { display: block; width: 100%; padding: 7px 10px; border: 0; border-radius: 7px; background: none; color: var(--fv-text); font: 13px/1.35 var(--fv-font); text-align: start; cursor: pointer; }
    .fv-epub-toc button:hover, .fv-epub-toc button[aria-current="true"] { background: var(--fv-surface-2); }
    .fv-epub-results { margin-top: 10px; border-top: 1px solid var(--fv-border); padding-top: 8px; }
    .fv-epub-results p { margin: 4px 10px; font-size: 12px; color: var(--fv-muted); }
    .fv-epub-results mark { background: rgba(250, 204, 21, .45); color: inherit; }
    .fv-epub-search { display: flex; gap: 6px; padding: 4px 4px 10px; }
    .fv-epub-search input { flex: 1; min-width: 0; height: 32px; padding: 0 10px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
    .fv-epub-progress { width: 160px; accent-color: var(--fv-accent); }
    .fv-epub-pct { min-width: 40px; font-size: 12px; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    @media (max-width: 640px) { #fv-epub-view { inset: 8px 8px 76px; } .fv-epub-nav { display: none; } .fv-epub-progress { width: 90px; } }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <nav class="fv-sidebar fv-epub-toc" id="fv-epub-toc" aria-label="{{ __('Contents') }}" hidden>
            <form class="fv-epub-search" id="fv-epub-search" role="search">
                <label class="fv-sr-only" for="fv-epub-q">{{ __('Search the book') }}</label>
                <input type="search" id="fv-epub-q" placeholder="{{ __('Search the book') }}" autocomplete="off">
            </form>
            <div id="fv-epub-results" class="fv-epub-results" hidden aria-live="polite"></div>
            <div id="fv-epub-chapters"></div>
        </nav>
        <div class="fv-stage" id="fv-epub-stage" aria-label="{{ __('eBook') }}">
            <div id="fv-epub-view"></div>
            <button type="button" class="fv-epub-nav fv-epub-prev" data-epub="prev" aria-label="{{ __('Previous page (←)') }}" hidden><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            <button type="button" class="fv-epub-nav fv-epub-next" data-epub="next" aria-label="{{ __('Next page (→)') }}" hidden><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>

            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Reading controls') }}" hidden>
                <button type="button" class="fv-tb-btn" data-epub="toc" aria-pressed="false" aria-controls="fv-epub-toc" aria-label="{{ __('Contents and search') }}" data-tip="{{ __('Contents and search') }}"><i class="fa-solid fa-list" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-epub="smaller" aria-label="{{ __('Smaller text (-)') }}" data-tip="{{ __('Smaller text (-)') }}"><i class="fa-solid fa-font" aria-hidden="true" style="font-size:11px"></i></button>
                <button type="button" class="fv-tb-btn" data-epub="larger" aria-label="{{ __('Larger text (+)') }}" data-tip="{{ __('Larger text (+)') }}"><i class="fa-solid fa-font" aria-hidden="true" style="font-size:16px"></i></button>
                <label class="fv-sr-only" for="fv-epub-theme">{{ __('Reading theme') }}</label>
                <select id="fv-epub-theme" class="fv-tb-select">
                    <option value="light">{{ __('Light') }}</option>
                    <option value="sepia">{{ __('Sepia') }}</option>
                    <option value="dark">{{ __('Dark') }}</option>
                </select>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <label class="fv-sr-only" for="fv-epub-progress">{{ __('Position in the book') }}</label>
                <input type="range" id="fv-epub-progress" class="fv-epub-progress" min="0" max="1000" value="0" disabled>
                <span class="fv-epub-pct" id="fv-epub-pct" aria-live="polite"></span>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/extra-viewers/epub.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-epub-stage');
    var toolbar = stage.querySelector('.fv-toolbar');
    var toc = document.getElementById('fv-epub-toc');
    var chapters = document.getElementById('fv-epub-chapters');
    var results = document.getElementById('fv-epub-results');
    var progress = document.getElementById('fv-epub-progress');
    var pct = document.getElementById('fv-epub-pct');
    var fileUrl = @json($fileUrl);
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var t = {
        loading: @json(__('Opening book…')), failed: @json(__('This book could not be displayed')),
        failedText: @json(__('The file may be damaged or not an EPUB. You can still download it.')),
        none: @json(__('No matches')), matches: @json(__('one: match|other: matches'))
    };
    var THEMES = {
        light: { bg: '#ffffff', body: { color: '#1f2328', background: '#ffffff' } },
        sepia: { bg: '#f4ecd8', body: { color: '#3b2f1e', background: '#f4ecd8' } },
        dark: { bg: '#15171c', body: { color: '#d6d9df', background: '#15171c' }, a: { color: '#93c5fd' } }
    };
    var fontSize = 100, book, rendition;

    // EPUB content is untrusted HTML. Each chapter loses scripts, frames, forms, event handlers,
    // javascript: links and every remote reference, and gets a strict CSP before it is rendered;
    // only resources inside the book (served by epub.js as blob: URLs) load. Scripts are also off
    // in the reader frame (allowScriptedContent: false).

    var REMOTE = /^\s*(https?:|ftp:|\/\/)/i;
    function sanitizeChapter(doc) {
        var root = doc.documentElement;
        if (!root) return;
        root.querySelectorAll('script, iframe, object, embed, form, base, meta[http-equiv]').forEach(function (n) { n.remove(); });
        root.querySelectorAll('*').forEach(function (n) {
            Array.prototype.slice.call(n.attributes).forEach(function (a) {
                var name = a.name.toLowerCase(), v = a.value;
                if (name.indexOf('on') === 0) n.removeAttribute(a.name);
                else if (/^(src|srcset|poster|data|background|xlink:href)$/.test(name) && REMOTE.test(v)) n.removeAttribute(a.name);
                else if (name === 'href' && n.localName === 'link' && REMOTE.test(v)) n.removeAttribute(a.name);
                else if ((name === 'href' || name === 'xlink:href') && /^\s*javascript:/i.test(v)) n.removeAttribute(a.name);
                else if (name === 'style' && /url\s*\(\s*['"]?\s*(https?:|\/\/)/i.test(v)) n.setAttribute('style', v.replace(/url\s*\([^)]*\)/gi, 'none'));
            });
        });
        var head = root.querySelector('head') || root.insertBefore(doc.createElementNS(root.namespaceURI, 'head'), root.firstChild);
        var meta = doc.createElementNS(root.namespaceURI, 'meta');
        meta.setAttribute('http-equiv', 'Content-Security-Policy');
        meta.setAttribute('content', "default-src 'none'; img-src blob: data:; style-src blob: data: 'unsafe-inline'; font-src blob: data:; media-src blob: data:");
        head.insertBefore(meta, head.firstChild);
    }

    function fail() {
        UI.state(stage, 'error', { title: t.failed, text: t.failedText, download: downloadUrl, retry: function () { location.reload(); } });
    }

    function buildToc(items, depth) {
        var ul = document.createElement('ul');
        items.forEach(function (item) {
            var li = document.createElement('li');
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = (item.label || '').trim();
            b.addEventListener('click', function () { rendition.display(item.href); if (window.innerWidth < 900) setToc(false); });
            li.appendChild(b);
            if (item.subitems && item.subitems.length) li.appendChild(buildToc(item.subitems, depth + 1));
            ul.appendChild(li);
        });
        return ul;
    }

    function setToc(open) {
        toc.hidden = !open;
        toolbar.querySelector('[data-epub="toc"]').setAttribute('aria-pressed', open ? 'true' : 'false');
    }

    function applyTheme(name) {
        var th = THEMES[name] || THEMES.light;
        stage.style.setProperty('--fv-epub-bg', th.bg);
        rendition.themes.select(name);
    }

    function search(q) {
        results.textContent = '';
        q = q.trim();
        if (!q) { results.hidden = true; return; }
        results.hidden = false;
        var found = [];
        var jobs = book.spine.spineItems.map(function (item) {
            return item.load(book.load.bind(book)).then(function () {
                var r = item.find(q);
                item.unload();
                found = found.concat(r);
            }).catch(function () {});
        });
        Promise.all(jobs).then(function () {
            var head = document.createElement('p');
            head.textContent = found.length ? found.length + ' ' + window.FileViewerUI.plural(found.length, t.matches) : t.none;
            results.appendChild(head);
            found.slice(0, 200).forEach(function (hit) {
                var b = document.createElement('button');
                b.type = 'button';
                var text = hit.excerpt || '', i = text.toLowerCase().indexOf(q.toLowerCase());
                if (i >= 0) {
                    b.appendChild(document.createTextNode(text.slice(0, i)));
                    var m = document.createElement('mark'); m.textContent = text.slice(i, i + q.length); b.appendChild(m);
                    b.appendChild(document.createTextNode(text.slice(i + q.length)));
                } else b.textContent = text;
                b.addEventListener('click', function () { rendition.display(hit.cfi); });
                results.appendChild(b);
            });
        });
    }

    UI.state(stage, 'loading', { title: t.loading });
    fetch(fileUrl)
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.arrayBuffer(); })
        .then(function (buffer) {
            book = window.FVEpub(buffer);
            // Runs on each chapter's DOM before it is serialized and rendered.
            book.spine.hooks.content.register(sanitizeChapter);
            rendition = book.renderTo('fv-epub-view', { width: '100%', height: '100%', flow: 'paginated', spread: 'auto', allowScriptedContent: false });
            Object.keys(THEMES).forEach(function (k) { rendition.themes.register(k, { body: THEMES[k].body, a: THEMES[k].a || {} }); });
            return book.ready.then(function () { return rendition.display(); });
        })
        .then(function () {
            UI.state(stage, false);
            toolbar.hidden = false;
            stage.querySelectorAll('.fv-epub-nav').forEach(function (b) { b.hidden = false; });
            var meta = book.packaging && book.packaging.metadata;
            if (meta && meta.creator) UI.meta('author', meta.creator);
            applyTheme(UI.isDark() ? 'dark' : 'light');
            document.getElementById('fv-epub-theme').value = UI.isDark() ? 'dark' : 'light';
            book.loaded.navigation.then(function (nav) { if (nav.toc && nav.toc.length) chapters.appendChild(buildToc(nav.toc, 0)); });
            if (window.innerWidth >= 1100) setToc(true);
            // Locations power the progress slider; generated in the background.
            return book.locations.generate(1600).then(function () {
                progress.disabled = false;
                var loc = rendition.currentLocation();
                if (loc && loc.start) progress.value = Math.round(book.locations.percentageFromCfi(loc.start.cfi) * 1000);
            });
        })
        .catch(fail);

    function relocated(loc) {
        if (!loc || !loc.start || !book.locations.length()) return;
        var p = book.locations.percentageFromCfi(loc.start.cfi);
        progress.value = Math.round(p * 1000);
        pct.textContent = Math.round(p * 100) + '%';
        UI.emit('page-change', { page: loc.start.location + 1, pages: book.locations.length() });
    }
    var bound = setInterval(function () {
        if (!rendition) return;
        clearInterval(bound);
        rendition.on('relocated', relocated);
        rendition.on('keyup', function (e) { if (e.key === 'ArrowLeft') rendition.prev(); if (e.key === 'ArrowRight') rendition.next(); });
    }, 50);

    var actions = {
        prev: function () { rendition && rendition.prev(); },
        next: function () { rendition && rendition.next(); },
        toc: function () { setToc(toc.hidden); },
        smaller: function () { fontSize = Math.max(60, fontSize - 10); rendition.themes.fontSize(fontSize + '%'); },
        larger: function () { fontSize = Math.min(220, fontSize + 10); rendition.themes.fontSize(fontSize + '%'); }
    };
    stage.addEventListener('click', function (e) { var b = e.target.closest('[data-epub]'); if (b && actions[b.dataset.epub]) actions[b.dataset.epub](); });
    document.getElementById('fv-epub-theme').addEventListener('change', function () { applyTheme(this.value); });
    progress.addEventListener('change', function () { rendition.display(book.locations.cfiFromPercentage(this.value / 1000)); });
    var timer;
    document.getElementById('fv-epub-q').addEventListener('input', function () { var v = this.value; clearTimeout(timer); timer = setTimeout(function () { search(v); }, 300); });
    document.getElementById('fv-epub-search').addEventListener('submit', function (e) { e.preventDefault(); });
    UI.keys({ ArrowLeft: actions.prev, ArrowRight: actions.next, '-': actions.smaller, '+': actions.larger, '=': actions.larger });
})();
</script>
@endpush
