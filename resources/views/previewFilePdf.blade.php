<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    #fv-pdf-stage { background: #3b3e44; }
    #fv-pdf-stage:focus { outline: none; }
    :root[data-fv-theme="dark"] #fv-pdf-stage { background: #1b1d21; }
    @media (prefers-color-scheme: dark) { :root[data-fv-theme="system"] #fv-pdf-stage { background: #1b1d21; } }

    .fv-pdf-pages {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 16px;
        padding: 24px 16px 96px;
        min-width: max-content;
    }

    .fv-pdf-page {
        position: relative;
        flex-shrink: 0;
        background: #fff;
        box-shadow: var(--fv-page-shadow);
        border-radius: 2px;
        overflow: hidden;
    }

    .fv-pdf-page canvas { display: block; width: 100%; height: 100%; }

    /* Selectable text layer (pdf.js 3.x textLayer markup). */
    .fv-pdf-page .textLayer {
        position: absolute;
        inset: 0;
        overflow: hidden;
        line-height: 1;
        text-size-adjust: none;
        forced-color-adjust: none;
        transform-origin: 0 0;
        z-index: 2;
    }
    .fv-pdf-page .textLayer span,
    .fv-pdf-page .textLayer br {
        color: transparent;
        position: absolute;
        white-space: pre;
        cursor: text;
        transform-origin: 0 0;
    }
    .fv-pdf-page .textLayer ::selection { background: rgba(79, 70, 229, .3); }
    .fv-pdf-page .textLayer .fv-hit { background: rgba(250, 204, 21, .45); border-radius: 2px; }
    .fv-pdf-page .textLayer .fv-hit.is-active { background: rgba(249, 115, 22, .6); }

    .fv-pdf-thumb canvas { display: block; width: 100%; height: auto; }

    .fv-pdf-outline { width: 260px; gap: 0; padding: 8px 6px 88px; }
    .fv-pdf-outline ul { list-style: none; margin: 0; padding: 0; }
    .fv-pdf-outline ul ul { padding-left: 14px; }
    .fv-pdf-outline li > div { display: flex; align-items: flex-start; }
    .fv-pdf-outline .fv-ol-toggle { flex: 0 0 22px; height: 28px; border: 0; background: none; color: var(--fv-muted); cursor: pointer; border-radius: 6px; }
    .fv-pdf-outline .fv-ol-toggle i { transition: transform .15s; }
    .fv-pdf-outline li.is-collapsed > div .fv-ol-toggle i { transform: rotate(-90deg); }
    .fv-pdf-outline li.is-collapsed > ul { display: none; }
    .fv-pdf-outline .fv-ol-spacer { flex: 0 0 22px; }
    .fv-pdf-outline .fv-ol-link { flex: 1; min-width: 0; padding: 6px 8px; border: 0; background: none; color: var(--fv-text); font: 13px/1.35 var(--fv-font); text-align: start; cursor: pointer; border-radius: 6px; text-decoration: none; overflow-wrap: anywhere; }
    .fv-pdf-outline .fv-ol-link:hover, .fv-pdf-outline .fv-ol-toggle:hover { background: var(--fv-hover, rgba(127,127,127,.12)); }
    .fv-pdf-outline .fv-ol-link:focus-visible, .fv-pdf-outline .fv-ol-toggle:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: -2px; }
    .fv-pdf-outline .fv-ol-link b { font-weight: 600; }

    #fv-pdf-print { display: none; }
    @media print {
        @page { margin: 0; }
        html, body { background: #fff !important; height: auto !important; overflow: visible !important; }
        body > *:not(#fv-pdf-print):not(.fv-watermark) { display: none !important; }
        #fv-pdf-print { display: block !important; }
        #fv-pdf-print img { display: block; width: 100%; height: auto; page-break-after: always; break-after: page; }
        #fv-pdf-print img:last-child { page-break-after: auto; break-after: auto; }
    }

    .fv-pdf-search {
        position: absolute;
        top: 12px;
        right: 16px;
        z-index: 21;
        display: flex;
        align-items: center;
        gap: 4px;
        padding: 5px;
        border-radius: 12px;
        background: var(--fv-surface);
        border: 1px solid var(--fv-border);
        box-shadow: var(--fv-shadow);
    }
    .fv-pdf-search input {
        width: 220px;
        height: 32px;
        padding: 0 10px;
        border: 0;
        background: transparent;
        color: var(--fv-text);
        font: 14px var(--fv-font);
        outline: none;
    }
    .fv-pdf-search .fv-count { min-width: 56px; font-size: 12px; color: var(--fv-muted); text-align: right; font-variant-numeric: tabular-nums; }
    .fv-pdf-search .fv-btn { min-width: 32px; height: 32px; }
    @media (max-width: 640px) { .fv-pdf-search { left: 8px; right: 8px; } .fv-pdf-search input { width: 100%; flex: 1; } }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <aside class="fv-sidebar" id="fv-pdf-thumbs" aria-label="{{ __('Pages') }}" hidden></aside>
        <nav class="fv-sidebar fv-pdf-outline" id="fv-pdf-outline" aria-label="{{ __('Document outline') }}" hidden></nav>

        <div class="fv-stage" id="fv-pdf-wrap">
            <div class="fv-stage fv-stage--scroll" id="fv-pdf-stage" style="position:absolute;inset:0" tabindex="0" aria-label="{{ __('Document pages') }}">
                <div class="fv-pdf-pages" id="fv-pdf-pages"></div>
            </div>

            <form class="fv-pdf-search" id="fv-pdf-search" role="search" hidden>
                <label for="fv-pdf-q" class="fv-sr-only">{{ __('Find in document') }}</label>
                <input id="fv-pdf-q" type="search" placeholder="{{ __('Find in document') }}" autocomplete="off">
                <span class="fv-count" id="fv-pdf-count" aria-live="polite"></span>
                <button type="button" class="fv-btn" data-pdf="find-prev" aria-label="{{ __('Previous match') }}"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></button>
                <button type="submit" class="fv-btn" aria-label="{{ __('Next match') }}"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
                <button type="button" class="fv-btn" data-pdf="find-close" aria-label="{{ __('Close search') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </form>

            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Document controls') }}" hidden>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pdf="thumbs" aria-label="{{ __('Page thumbnails') }}" data-tip="{{ __('Page thumbnails') }}" aria-pressed="false" aria-controls="fv-pdf-thumbs"><i class="fa-solid fa-table-columns" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pdf="outline" aria-label="{{ __('Outline') }}" data-tip="{{ __('Outline') }}" aria-pressed="false" aria-controls="fv-pdf-outline" hidden><i class="fa-solid fa-list-ul" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn" data-pdf="find" aria-label="{{ __('Find (Ctrl+F)') }}" data-tip="{{ __('Find (Ctrl+F)') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-pdf="prev" aria-label="{{ __('Previous page') }}" data-tip="{{ __('Previous page') }}"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></button>
                <label class="fv-tb-field">
                    <span class="fv-sr-only">{{ __('Page number') }}</span>
                    <input type="text" inputmode="numeric" data-pdf="goto" value="1">
                    <span data-pdf-total>/ 1</span>
                </label>
                <button type="button" class="fv-tb-btn" data-pdf="next" aria-label="{{ __('Next page') }}" data-tip="{{ __('Next page') }}"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pdf="zoom-out" aria-label="{{ __('Zoom out (-)') }}" data-tip="{{ __('Zoom out (-)') }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                <label class="fv-sr-only" for="fv-pdf-zoom">{{ __('Zoom') }}</label>
                <select class="fv-tb-select" id="fv-pdf-zoom" data-pdf="zoom">
                    <option value="width">{{ __('Fit width') }}</option>
                    <option value="page">{{ __('Fit page') }}</option>
                    <option value="0.5">50%</option>
                    <option value="0.75">75%</option>
                    <option value="1">100%</option>
                    <option value="1.25">125%</option>
                    <option value="1.5">150%</option>
                    <option value="2">200%</option>
                    <option value="3">300%</option>
                    <option value="custom" hidden></option>
                </select>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pdf="zoom-in" aria-label="{{ __('Zoom in (+)') }}" data-tip="{{ __('Zoom in (+)') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                <span class="fv-tb-sep fv-hide-sm" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pdf="rotate" aria-label="{{ __('Rotate (R)') }}" data-tip="{{ __('Rotate (R)') }}"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i></button>
                @if ($viewer['print'] ?? config('laravel-file-viewer.toolbar.print', true))
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pdf="print" aria-label="{{ __('Print (Ctrl+P)') }}" data-tip="{{ __('Print (Ctrl+P)') }}"><i class="fa-solid fa-print" aria-hidden="true"></i></button>
                @endif
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/pdfjs/pdf.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var lib = window.pdfjsLib;
    var wrap = document.getElementById('fv-pdf-wrap');
    var stage = document.getElementById('fv-pdf-stage');
    var pagesEl = document.getElementById('fv-pdf-pages');
    var thumbs = document.getElementById('fv-pdf-thumbs');
    var outline = document.getElementById('fv-pdf-outline');
    var toolbar = wrap.querySelector('.fv-toolbar');
    var gotoInput = toolbar.querySelector('[data-pdf="goto"]');
    var totalLabel = toolbar.querySelector('[data-pdf-total]');
    var zoomSelect = document.getElementById('fv-pdf-zoom');
    var searchForm = document.getElementById('fv-pdf-search');
    var searchInput = document.getElementById('fv-pdf-q');
    var searchCount = document.getElementById('fv-pdf-count');
    var fileUrl = @json($fileUrl);
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var t = {
        loading: @json(__('Loading document…')),
        failedTitle: @json(__('This PDF could not be displayed')),
        failedText: @json(__('The file may be damaged or not a valid PDF. You can still download it.')),
        passwordTitle: @json(__('This PDF is password protected')),
        passwordLabel: @json(__('Password')),
        passwordWrong: @json(__('Incorrect password. Try again.')),
        open: @json(__('Open')),
        pageOf: @json(__('Page :n')),
        pages: @json(__('pages')),
        page: @json(__('page')),
        noMatches: @json(__('No matches')),
        toggleSection: @json(__('Show or hide section')),
        preparingPrint: @json(__('Preparing pages for printing…')),
        printFailed: @json(__('Printing failed. Download the file and print it instead.'))
    };

    lib.GlobalWorkerOptions.workerSrc = @json(asset('vendor/laravel-file-viewer/pdfjs/pdf.worker.min.js'));

    var ZOOM_STEPS = [0.25, 0.5, 0.75, 1, 1.25, 1.5, 2, 3, 4];
    var pdf = null, pages = [], baseSizes = [];
    var mode = 'width', scale = 1, rotation = 0, current = 1;
    var renderObserver = null, pageObserver = null;
    var dpr = Math.min(window.devicePixelRatio || 1, 3);

    UI.state(wrap, 'loading', { title: t.loading, progress: true });

    function computeScale() {
        var size = baseSizes[current - 1] || baseSizes[0];
        var turned = rotation % 180 !== 0;
        var w = turned ? size.h : size.w, h = turned ? size.w : size.h;
        var availW = stage.clientWidth - 48, availH = stage.clientHeight - 48 - 72;
        if (mode === 'width') return Math.max(0.1, Math.min(availW / w, 4));
        if (mode === 'page') return Math.max(0.1, Math.min(availW / w, availH / h));
        return mode;
    }

    function syncZoomUI() {
        var value = typeof mode === 'number' ? String(mode) : mode;
        var match = Array.prototype.some.call(zoomSelect.options, function (o) { return o.value === value && !o.hidden; });
        if (match) {
            zoomSelect.value = value;
        } else {
            var custom = zoomSelect.querySelector('[value="custom"]');
            custom.textContent = Math.round(scale * 100) + '%';
            custom.hidden = false;
            zoomSelect.value = 'custom';
        }
    }

    function layoutPages(keepPage) {
        scale = computeScale();
        pages.forEach(function (p, i) {
            var s = baseSizes[i];
            var turned = rotation % 180 !== 0;
            p.el.style.width = Math.floor((turned ? s.h : s.w) * scale) + 'px';
            p.el.style.height = Math.floor((turned ? s.w : s.h) * scale) + 'px';
            p.renderedAt = null;
        });
        syncZoomUI();
        if (scale !== layoutPages.lastScale) { layoutPages.lastScale = scale; UI.emit('zoom-change', { zoom: Math.round(scale * 100) / 100, mode: typeof mode === 'number' ? 'custom' : mode }); }
        if (keepPage) scrollToPage(current, true);
        refreshVisible();
    }

    function renderPage(p) {
        var key = scale + ':' + rotation + ':' + dpr;
        if (p.renderedAt === key || p.rendering) return;
        p.rendering = true;
        pdf.getPage(p.num).then(function (page) {
            var viewport = page.getViewport({ scale: scale, rotation: (page.rotate + rotation) % 360 });
            var canvas = document.createElement('canvas');
            canvas.width = Math.floor(viewport.width * dpr);
            canvas.height = Math.floor(viewport.height * dpr);
            canvas.setAttribute('aria-hidden', 'true');
            var task = page.render({
                canvasContext: canvas.getContext('2d'),
                viewport: viewport,
                transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null
            });
            return task.promise.then(function () {
                p.el.querySelectorAll('canvas, .textLayer').forEach(function (n) { n.remove(); });
                p.el.appendChild(canvas);
                return page.getTextContent();
            }).then(function (content) {
                var layer = document.createElement('div');
                layer.className = 'textLayer';
                layer.style.setProperty('--scale-factor', viewport.scale);
                p.el.appendChild(layer);
                p.textDivs = [];
                var tl = lib.renderTextLayer({ textContentSource: content, container: layer, viewport: viewport, textDivs: p.textDivs });
                return tl.promise;
            }).then(function () {
                p.renderedAt = key;
                p.rendering = false;
                highlightPage(p);
            });
        }).catch(function () { p.rendering = false; });
    }

    function releasePage(p) {
        if (!p.renderedAt) return;
        p.el.querySelectorAll('canvas, .textLayer').forEach(function (n) { n.remove(); });
        p.renderedAt = null;
        p.textDivs = null;
    }

    function refreshVisible() {
        var top = stage.scrollTop - stage.clientHeight, bottom = stage.scrollTop + stage.clientHeight * 2;
        pages.forEach(function (p) {
            var y = p.el.offsetTop, h = p.el.offsetHeight;
            if (y + h >= top && y <= bottom) renderPage(p);
            else if (y + h < top - stage.clientHeight * 3 || y > bottom + stage.clientHeight * 3) releasePage(p);
        });
    }

    function setCurrent(n) {
        if (n !== current || !setCurrent.emitted) { setCurrent.emitted = true; UI.emit('page-change', { page: n, pages: pages.length }); }
        current = n;
        gotoInput.value = n;
        toolbar.querySelector('[data-pdf="prev"]').disabled = n <= 1;
        toolbar.querySelector('[data-pdf="next"]').disabled = n >= pages.length;
        thumbs.querySelectorAll('.fv-thumb').forEach(function (b, i) { b.setAttribute('aria-current', i === n - 1 ? 'true' : 'false'); });
        var active = thumbs.children[n - 1];
        if (active && !thumbs.hidden) UI.scrollWithin(thumbs, active);
    }

    function scrollToPage(n, instant) {
        n = Math.max(1, Math.min(pages.length, n));
        stage.scrollTo({ top: pages[n - 1].el.offsetTop - 16, behavior: instant ? 'auto' : 'smooth' });
        setCurrent(n);
    }

    function onScroll() {
        var mid = stage.scrollTop + stage.clientHeight / 3, n = 1;
        for (var i = 0; i < pages.length; i++) { if (pages[i].el.offsetTop <= mid) n = i + 1; else break; }
        // The last pages may never reach the top third: at the bottom, the last page is current.
        if (stage.scrollTop + stage.clientHeight >= stage.scrollHeight - 2) n = pages.length;
        if (n !== current) setCurrent(n);
        refreshVisible();
    }

    function zoomBy(direction) {
        var next = direction > 0
            ? ZOOM_STEPS.find(function (z) { return z > scale + 0.001; }) || ZOOM_STEPS[ZOOM_STEPS.length - 1]
            : ZOOM_STEPS.slice().reverse().find(function (z) { return z < scale - 0.001; }) || ZOOM_STEPS[0];
        mode = next;
        layoutPages(true);
    }

    function buildThumbs() {
        var thumbScaleW = 150;
        pages.forEach(function (p, i) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fv-thumb fv-pdf-thumb';
            btn.setAttribute('aria-label', t.pageOf.replace(':n', i + 1));
            btn.setAttribute('aria-current', i === 0 ? 'true' : 'false');
            var frame = document.createElement('span');
            frame.className = 'fv-thumb-frame';
            frame.style.aspectRatio = baseSizes[i].w + ' / ' + baseSizes[i].h;
            var num = document.createElement('span');
            num.className = 'fv-thumb-num';
            num.textContent = i + 1;
            btn.appendChild(frame);
            btn.appendChild(num);
            btn.addEventListener('click', function () { scrollToPage(i + 1, true); });
            thumbs.appendChild(btn);
            btn._render = function () {
                if (btn._done) return;
                btn._done = true;
                pdf.getPage(i + 1).then(function (page) {
                    var vp = page.getViewport({ scale: (thumbScaleW / baseSizes[i].w) * dpr });
                    var c = document.createElement('canvas');
                    c.width = vp.width; c.height = vp.height;
                    frame.appendChild(c);
                    page.render({ canvasContext: c.getContext('2d'), viewport: vp });
                });
            };
        });
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) { e.target._render(); io.unobserve(e.target); } });
        }, { root: thumbs, rootMargin: '200px' });
        thumbs.querySelectorAll('.fv-thumb').forEach(function (b) { io.observe(b); });
    }

    function setSidebar(which) {
        thumbs.hidden = which !== 'thumbs';
        outline.hidden = which !== 'outline';
        toolbar.querySelector('[data-pdf="thumbs"]').setAttribute('aria-pressed', which === 'thumbs' ? 'true' : 'false');
        toolbar.querySelector('[data-pdf="outline"]').setAttribute('aria-pressed', which === 'outline' ? 'true' : 'false');
        if (which === 'thumbs') { var a = thumbs.children[current - 1]; if (a) UI.scrollWithin(thumbs, a); }
        if (mode === 'width' || mode === 'page') layoutPages(true);
    }
    function setThumbs(open) { setSidebar(open ? 'thumbs' : null); }

    /* ---------- Outline (bookmarks) ---------- */
    function resolveDest(dest) {
        var named = typeof dest === 'string' ? pdf.getDestination(dest) : Promise.resolve(dest);
        return named.then(function (explicit) {
            if (!Array.isArray(explicit) || !explicit.length) return null;
            var ref = explicit[0];
            var index = (ref && typeof ref === 'object') ? pdf.getPageIndex(ref) : Promise.resolve(Number(ref));
            return index.then(function (i) {
                // XYZ / FitH / FitBH carry a top coordinate in PDF space (origin bottom-left).
                var kind = explicit[1] && explicit[1].name, top = null;
                if (kind === 'XYZ') top = explicit[3];
                else if (kind === 'FitH' || kind === 'FitBH') top = explicit[2];
                return { page: i + 1, top: typeof top === 'number' ? top : null };
            });
        }).catch(function () { return null; });
    }

    function goToDest(dest) {
        resolveDest(dest).then(function (target) {
            if (!target || !pages[target.page - 1]) return;
            scrollToPage(target.page, true);
            if (target.top !== null && rotation === 0) {
                var h = baseSizes[target.page - 1].h;
                var offset = Math.max(0, (h - target.top) * scale - 8);
                stage.scrollTo({ top: pages[target.page - 1].el.offsetTop + offset, behavior: 'auto' });
            }
            if (window.innerWidth < 900) setSidebar(null);
        });
    }

    function safeUrl(url) {
        try { var u = new URL(url, window.location.href); return /^(https?|mailto):$/.test(u.protocol) ? u.href : null; } catch (e) { return null; }
    }

    function buildOutline(items, depth) {
        var ul = document.createElement('ul');
        if (depth === 0) ul.setAttribute('role', 'tree');
        else ul.setAttribute('role', 'group');
        items.forEach(function (item) {
            var li = document.createElement('li');
            li.setAttribute('role', 'treeitem');
            var row = document.createElement('div');
            var kids = item.items && item.items.length;
            if (kids) {
                var tg = document.createElement('button');
                tg.type = 'button';
                tg.className = 'fv-ol-toggle';
                tg.setAttribute('aria-label', t.toggleSection);
                tg.innerHTML = '<i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';
                var collapsed = depth > 0 || item.count < 0;
                if (collapsed) li.classList.add('is-collapsed');
                li.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                tg.addEventListener('click', function () {
                    var c = li.classList.toggle('is-collapsed');
                    li.setAttribute('aria-expanded', c ? 'false' : 'true');
                });
                row.appendChild(tg);
            } else {
                var sp = document.createElement('span');
                sp.className = 'fv-ol-spacer';
                row.appendChild(sp);
            }
            var external = !item.dest && item.url ? safeUrl(item.url) : null;
            var link = document.createElement(external ? 'a' : 'button');
            link.className = 'fv-ol-link';
            if (external) { link.href = external; link.target = '_blank'; link.rel = 'noopener noreferrer'; }
            else {
                link.type = 'button';
                link.addEventListener('click', function () { if (item.dest) goToDest(item.dest); });
            }
            var label = document.createElement(item.bold ? 'b' : 'span');
            label.textContent = (item.title || '').trim() || '—';
            if (item.italic) label.style.fontStyle = 'italic';
            link.appendChild(label);
            row.appendChild(link);
            li.appendChild(row);
            if (kids) li.appendChild(buildOutline(item.items, depth + 1));
            ul.appendChild(li);
        });
        return ul;
    }

    function loadOutline() {
        pdf.getOutline().then(function (items) {
            if (!items || !items.length) return;
            outline.appendChild(buildOutline(items, 0));
            toolbar.querySelector('[data-pdf="outline"]').hidden = false;
        }).catch(function () {});
    }

    /* ---------- Print ---------- */
    var printing = false;
    var canPrint = @json((bool) ($viewer['print'] ?? config('laravel-file-viewer.toolbar.print', true)));
    function printDocument() {
        if (printing || !pdf || !canPrint) return;
        printing = true;
        var host = document.getElementById('fv-pdf-print');
        if (host) host.remove();
        host = document.createElement('div');
        host.id = 'fv-pdf-print';
        host.setAttribute('aria-hidden', 'true');
        document.body.appendChild(host);
        UI.toast(t.preparingPrint);
        var urls = [];
        // About 150 dpi: sharp on paper without exhausting memory on long documents.
        var PRINT_SCALE = 150 / 72;
        var chain = Promise.resolve();
        pages.forEach(function (p) {
            chain = chain.then(function () { return pdf.getPage(p.num); }).then(function (page) {
                var vp = page.getViewport({ scale: PRINT_SCALE });
                var canvas = document.createElement('canvas');
                canvas.width = Math.floor(vp.width);
                canvas.height = Math.floor(vp.height);
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                return page.render({ canvasContext: ctx, viewport: vp, intent: 'print' }).promise.then(function () {
                    return new Promise(function (resolve) { canvas.toBlob(resolve); });
                }).then(function (blob) {
                    var img = document.createElement('img');
                    var url = URL.createObjectURL(blob);
                    urls.push(url);
                    img.src = url;
                    host.appendChild(img);
                    canvas.width = canvas.height = 0;
                    return img.decode ? img.decode().catch(function () {}) : null;
                });
            });
        });
        chain.then(function () {
            var cleanup = function () {
                window.removeEventListener('afterprint', cleanup);
                urls.forEach(URL.revokeObjectURL);
                host.remove();
                printing = false;
            };
            window.addEventListener('afterprint', cleanup);
            window.print();
            // Some browsers never fire afterprint; free memory after a while anyway.
            setTimeout(function () { if (printing) cleanup(); }, 60000);
        }).catch(function () {
            urls.forEach(URL.revokeObjectURL);
            host.remove();
            printing = false;
            UI.toast(t.printFailed);
        });
    }

    /* ---------- Search ---------- */
    var textCache = [], hits = [], hitIndex = -1, lastQuery = '';

    function pageText(i) {
        if (textCache[i]) return textCache[i];
        textCache[i] = pdf.getPage(i + 1).then(function (page) { return page.getTextContent(); }).then(function (c) {
            return c.items.map(function (it) { return it.str; });
        });
        return textCache[i];
    }

    function runSearch(query) {
        query = query.trim().toLowerCase();
        lastQuery = query;
        hits = []; hitIndex = -1;
        pages.forEach(highlightPage);
        if (!query) { searchCount.textContent = ''; return; }
        searchCount.textContent = '…';
        var jobs = pages.map(function (p, i) { return pageText(i); });
        Promise.all(jobs).then(function (all) {
            if (query !== lastQuery) return;
            all.forEach(function (items, pageIndex) {
                items.forEach(function (str, itemIndex) {
                    var s = str.toLowerCase(), from = 0, at;
                    while ((at = s.indexOf(query, from)) !== -1) { hits.push({ page: pageIndex, item: itemIndex }); from = at + query.length; }
                });
            });
            if (!hits.length) { searchCount.textContent = t.noMatches; return; }
            stepHit(1);
        });
    }

    function stepHit(direction) {
        if (!hits.length) return;
        hitIndex = (hitIndex + direction + hits.length) % hits.length;
        searchCount.textContent = (hitIndex + 1) + ' / ' + hits.length;
        var hit = hits[hitIndex];
        pages.forEach(highlightPage);
        var p = pages[hit.page];
        var div = p.textDivs && p.textDivs[hit.item];
        if (div) {
            stage.scrollTo({ top: p.el.offsetTop + div.offsetTop - stage.clientHeight / 3, behavior: 'smooth' });
        } else {
            scrollToPage(hit.page + 1, true);
        }
    }

    function highlightPage(p) {
        if (!p.textDivs) return;
        var pageIndex = p.num - 1;
        p.textDivs.forEach(function (div, itemIndex) {
            var isHit = lastQuery && div.textContent.toLowerCase().indexOf(lastQuery) !== -1;
            div.classList.toggle('fv-hit', !!isHit);
            var active = hits[hitIndex];
            div.classList.toggle('is-active', !!(isHit && active && active.page === pageIndex && active.item === itemIndex));
        });
    }

    function openSearch() {
        searchForm.hidden = false;
        searchInput.focus();
        searchInput.select();
    }

    function closeSearch() {
        searchForm.hidden = true;
        searchInput.value = '';
        runSearch('');
        stage.focus();
    }

    var searchTimer;
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { runSearch(searchInput.value); }, 250);
    });
    searchForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (searchInput.value.trim().toLowerCase() !== lastQuery) runSearch(searchInput.value); else stepHit(1);
    });
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); closeSearch(); }
        if (e.key === 'Enter' && e.shiftKey) { e.preventDefault(); stepHit(-1); }
    });

    /* ---------- Loading ---------- */

    function showPasswordPrompt(update, reason) {
        UI.state(wrap, false);
        var box = document.createElement('div');
        box.className = 'fv-state';
        var form = document.createElement('form');
        form.className = 'fv-card';
        form.innerHTML = '<div class="fv-state-icon" aria-hidden="true" style="margin-bottom:14px"><i class="fa-solid fa-lock"></i></div>' +
            '<p class="fv-state-title" style="margin-bottom:14px"></p>' +
            '<label class="fv-label" for="fv-pdf-pw"></label>' +
            '<input class="fv-input" id="fv-pdf-pw" type="password" autocomplete="off" required>' +
            '<p class="fv-help" hidden></p>' +
            '<button type="submit" class="fv-btn fv-btn--primary" style="width:100%;margin-top:14px"></button>';
        form.querySelector('.fv-state-title').textContent = t.passwordTitle;
        form.querySelector('.fv-label').textContent = t.passwordLabel;
        form.querySelector('button').textContent = t.open;
        if (reason === lib.PasswordResponses.INCORRECT_PASSWORD) {
            var help = form.querySelector('.fv-help');
            help.textContent = t.passwordWrong;
            help.hidden = false;
        }
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var value = form.querySelector('input').value;
            box.remove();
            UI.state(wrap, 'loading', { title: t.loading });
            update(value);
        });
        box.appendChild(form);
        wrap.appendChild(box);
        form.querySelector('input').focus();
    }

    function failed() {
        UI.state(wrap, 'error', {
            title: t.failedTitle,
            text: t.failedText,
            retry: function () { window.location.reload(); },
            download: downloadUrl
        });
    }

    var task = lib.getDocument({
        url: fileUrl,
        // Security: pdf.js < 4.2.67 can run JavaScript from crafted fonts when eval is allowed (CVE-2024-4367).
        isEvalSupported: false,
        enableXfa: false
    });
    task.onPassword = showPasswordPrompt;
    task.onProgress = function (p) { if (p.total) UI.progress(wrap, p.loaded / p.total); };

    task.promise.then(function (doc) {
        pdf = doc;
        var jobs = [];
        for (var i = 1; i <= doc.numPages; i++) jobs.push(doc.getPage(i));
        return Promise.all(jobs);
    }).then(function (all) {
        all.forEach(function (page, i) {
            var vp = page.getViewport({ scale: 1 });
            baseSizes.push({ w: vp.width, h: vp.height });
            var el = document.createElement('div');
            el.className = 'fv-pdf-page';
            el.setAttribute('role', 'img');
            el.setAttribute('aria-label', t.pageOf.replace(':n', i + 1));
            pagesEl.appendChild(el);
            pages.push({ num: i + 1, el: el, renderedAt: null, rendering: false, textDivs: null });
        });
        totalLabel.textContent = '/ ' + pages.length;
        UI.meta('pages', pages.length + ' ' + (pages.length === 1 ? t.page : t.pages));
        UI.state(wrap, false);
        toolbar.hidden = false;
        buildThumbs();
        loadOutline();
        setThumbs(window.innerWidth >= 1100 && pages.length > 1);
        layoutPages(false);
        setCurrent(1);
        stage.focus({ preventScroll: true });
    }).catch(function (err) {
        if (err && err.name === 'PasswordException') return;
        failed();
    });

    /* ---------- Controls ---------- */

    var scrollPending = false;
    stage.addEventListener('scroll', function () {
        if (scrollPending) return;
        scrollPending = true;
        requestAnimationFrame(function () { scrollPending = false; if (pages.length) onScroll(); });
    }, { passive: true });

    toolbar.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-pdf]');
        if (!btn || !pdf) return;
        switch (btn.getAttribute('data-pdf')) {
            case 'prev': scrollToPage(current - 1); break;
            case 'next': scrollToPage(current + 1); break;
            case 'zoom-in': zoomBy(1); break;
            case 'zoom-out': zoomBy(-1); break;
            case 'rotate': rotation = (rotation + 90) % 360; layoutPages(true); break;
            case 'thumbs': setSidebar(thumbs.hidden ? 'thumbs' : null); break;
            case 'outline': setSidebar(outline.hidden ? 'outline' : null); break;
            case 'print': printDocument(); break;
            case 'find': searchForm.hidden ? openSearch() : closeSearch(); break;
        }
    });
    searchForm.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-pdf]');
        if (!btn) return;
        if (btn.getAttribute('data-pdf') === 'find-prev') stepHit(-1);
        if (btn.getAttribute('data-pdf') === 'find-close') closeSearch();
    });

    zoomSelect.addEventListener('change', function () {
        var v = zoomSelect.value;
        if (v === 'custom') return;
        mode = (v === 'width' || v === 'page') ? v : parseFloat(v);
        layoutPages(true);
    });

    gotoInput.addEventListener('change', function () {
        var n = parseInt(gotoInput.value, 10);
        if (isNaN(n)) gotoInput.value = current; else scrollToPage(n, true);
    });
    gotoInput.addEventListener('focus', function () { gotoInput.select(); });

    // Ctrl/Cmd+F opens the document search instead of the browser's (which cannot see canvas text).
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f' && pdf) { e.preventDefault(); openSearch(); }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p' && pdf) { e.preventDefault(); printDocument(); }
    });

    // Ctrl/Cmd + wheel zooms the document rather than the page.
    stage.addEventListener('wheel', function (e) {
        if (!(e.ctrlKey || e.metaKey) || !pdf) return;
        e.preventDefault();
        zoomBy(e.deltaY < 0 ? 1 : -1);
    }, { passive: false });

    UI.keys({
        '+': function () { zoomBy(1); }, '=': function () { zoomBy(1); },
        '-': function () { zoomBy(-1); },
        '0': function () { mode = 'width'; layoutPages(true); },
        r: function () { rotation = (rotation + 90) % 360; layoutPages(true); },
        PageDown: function () { scrollToPage(current + 1); },
        PageUp: function () { scrollToPage(current - 1); },
        Home: function () { scrollToPage(1, true); },
        End: function () { scrollToPage(pages.length, true); },
        n: function () { scrollToPage(current + 1); },
        j: function () { scrollToPage(current + 1); },
        p: function () { scrollToPage(current - 1); },
        k: function () { scrollToPage(current - 1); }
    });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () { if (pdf && (mode === 'width' || mode === 'page')) layoutPages(true); }, 120);
    });
})();
</script>
@endpush
