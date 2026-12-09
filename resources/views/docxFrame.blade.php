<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-fv-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Document preview') }}</title>
    @include('laravel-file-viewer::partials.frame-theme')
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.css') }}">
    <style>
        html, body { margin: 0; padding: 0; min-height: 100%; }
        body { background: #3b3e44; }
        :root[data-fv-theme="dark"] body { background: #1b1d21; }
        @media (prefers-color-scheme: dark) { :root[data-fv-theme="system"] body { background: #1b1d21; } }
        #fv-docx-state { position: fixed; inset: 0; color: rgba(231, 233, 238, .75); }
        #fv-docx-state .fv-state-title { color: #fff; }
        .docx-wrapper { background: transparent !important; display: flex; flex-direction: column; align-items: center; gap: 16px; padding: 24px 12px 40px !important; }
        .docx-wrapper > section.docx { box-shadow: var(--fv-page-shadow) !important; margin-bottom: 0 !important; }
        .fv-docx-find { position: fixed; top: 12px; right: 16px; z-index: 30; display: flex; align-items: center; gap: 4px; padding: 5px; border-radius: 12px; background: var(--fv-surface); border: 1px solid var(--fv-border); box-shadow: var(--fv-shadow); }
        .fv-docx-find input { width: 220px; height: 32px; padding: 0 10px; border: 0; background: transparent; color: var(--fv-text); font: 14px var(--fv-font); outline: none; }
        .fv-docx-find .fv-count { min-width: 56px; font-size: 12px; color: var(--fv-muted); text-align: right; font-variant-numeric: tabular-nums; }
        .fv-docx-find .fv-btn { min-width: 32px; height: 32px; }
        #fv-docx-toolbar { position: fixed; }
        mark.fv-hit { background: rgba(250, 204, 21, .5); color: inherit; border-radius: 2px; }
        mark.fv-hit.is-active { background: rgba(249, 115, 22, .65); }
    </style>
</head>
<body class="fv-body" style="background:transparent">
    <div id="fv-docx-state"></div>
    <div id="content"></div>

    <div class="fv-toolbar" id="fv-docx-toolbar" role="toolbar" aria-label="{{ __('Document controls') }}" hidden>
        <button type="button" class="fv-tb-btn" data-docx="find" aria-label="{{ __('Find (Ctrl+F)') }}" data-tip="{{ __('Find (Ctrl+F)') }}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>
        <span class="fv-tb-sep" aria-hidden="true"></span>
        <button type="button" class="fv-tb-btn" data-docx="zoom-out" aria-label="{{ __('Zoom out (-)') }}" data-tip="{{ __('Zoom out (-)') }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
        <button type="button" class="fv-tb-btn fv-tb-label" data-docx="fit" aria-label="{{ __('Fit width (0)') }}" data-tip="{{ __('Fit width (0)') }}"><span data-docx-zoom>100%</span></button>
        <button type="button" class="fv-tb-btn" data-docx="zoom-in" aria-label="{{ __('Zoom in (+)') }}" data-tip="{{ __('Zoom in (+)') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
    </div>
    <form class="fv-docx-find" id="fv-docx-find" role="search" hidden>
        <label for="fv-docx-q" class="fv-sr-only">{{ __('Find in document') }}</label>
        <input id="fv-docx-q" type="search" placeholder="{{ __('Find in document') }}" autocomplete="off">
        <span class="fv-count" id="fv-docx-count" aria-live="polite"></span>
        <button type="button" class="fv-btn" data-find="prev" aria-label="{{ __('Previous match') }}"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></button>
        <button type="submit" class="fv-btn" aria-label="{{ __('Next match') }}"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
        <button type="button" class="fv-btn" data-find="close" aria-label="{{ __('Close search') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </form>

    <script src="{{ asset('vendor/laravel-file-viewer/docx-preview/jszip.min.js') }}"></script>
    <script src="{{ asset('vendor/laravel-file-viewer/docx-preview/docx-preview.min.js') }}"></script>
    <script src="{{ asset('vendor/laravel-file-viewer/dompurify/dist/purify.min.js') }}"></script>
    <script src="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.js') }}"></script>
    <script>
    (function () {
        var UI = window.FileViewerUI;
        var url = @json($fileUrl);
        var container = document.getElementById('content');
        var stateBox = document.getElementById('fv-docx-state');
        var toolbar = document.getElementById('fv-docx-toolbar');
        var findForm = document.getElementById('fv-docx-find');
        var findInput = document.getElementById('fv-docx-q');
        var findCount = document.getElementById('fv-docx-count');
        var zoomLabel = toolbar.querySelector('[data-docx-zoom]');
        var styleContainer = document.createElement('div');
        document.head.appendChild(styleContainer);

        // ── Sanitizing ──────────────────────────────────────────────────────────────
        // This frame is served from the application's own origin, so document content must never
        // run script: alt-chunks (embedded HTML) are off, the document renders into a detached
        // element, and that element is sanitized before it is attached.
        var SAFE_LINK = /^(https?:|mailto:|#)/i;
        var SAFE_EMBED = /^(data:|blob:|#)/i;
        var purifier = DOMPurify();
        purifier.addHook('uponSanitizeAttribute', function (node, data) {
            if (data.attrName === 'style' && /url\(/i.test(data.attrValue)) {
                data.attrValue = data.attrValue.replace(/url\(\s*(['"]?)([^'")]*)\1\s*\)/gi, function (m, q, u) { return SAFE_EMBED.test(u.trim()) ? m : 'none'; });
            }
        });
        purifier.addHook('afterSanitizeAttributes', function (node) {
            if (node.tagName === 'A') {
                var href = (node.getAttribute('href') || '').trim();
                if (!SAFE_LINK.test(href)) node.removeAttribute('href');
                else if (href.charAt(0) !== '#') { node.setAttribute('target', '_blank'); node.setAttribute('rel', 'noopener noreferrer nofollow'); }
                return;
            }
            ['src', 'href', 'xlink:href', 'poster', 'srcset'].forEach(function (attr) {
                var value = node.getAttribute(attr);
                if (value !== null && !SAFE_EMBED.test(value.trim())) node.removeAttribute(attr);
            });
        });
        var PURIFY = {
            USE_PROFILE: { html: true, svg: true, svgFilters: true },
            FORBID_TAGS: ['script', 'iframe', 'frame', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'portal'],
            ADD_ATTR: ['target'],
            ALLOWED_URI_REGEXP: /^(?:(?:(?:f|ht)tps?|mailto|tel|blob|data):|[^a-z]|[a-z+.\-]+(?:[^a-z+.\-:]|$))/i,
            ALLOW_DATA_ATTR: false,
            IN_PLACE: true
        };

        UI.state(stateBox, 'loading', { title: @json(__('Rendering document…')) });

        var staging = document.createElement('div');   // detached: nothing in it loads or runs
        fetch(url)
            .then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.blob();
            })
            .then(function (blob) {
                return window.docx.renderAsync(blob, staging, styleContainer, {
                    className: 'docx',
                    inWrapper: true,
                    ignoreWidth: false,
                    ignoreHeight: false,
                    ignoreFonts: false,
                    breakPages: true,
                    renderHeaders: true,
                    renderFooters: true,
                    renderFootnotes: true,
                    renderEndnotes: true,
                    renderAltChunks: false,
                    useBase64URL: true,
                    experimental: false,
                    debug: false
                });
            })
            .then(function () {
                purifier.sanitize(staging, PURIFY);
                while (staging.firstChild) container.appendChild(staging.firstChild);
                stateBox.remove();
                toolbar.hidden = false;
                fitWidth();
            })
            .catch(function () {
                UI.state(stateBox, 'error', {
                    title: @json(__('This document could not be displayed')),
                    text: @json(__('The file may be damaged or use features the browser renderer does not support. You can still download it.')),
                    retry: function () { window.location.reload(); }
                });
            });

        // ── Zoom ────────────────────────────────────────────────────────────────────
        var ZOOMS = [0.5, 0.67, 0.75, 0.9, 1, 1.1, 1.25, 1.5, 1.75, 2, 2.5, 3];
        var zoomLevel = 1;
        function applyZoom(z) {
            zoomLevel = Math.max(0.25, Math.min(3, z));
            var wrapper = container.querySelector('.docx-wrapper');
            if (wrapper) wrapper.style.zoom = zoomLevel;
            zoomLabel.textContent = Math.round(zoomLevel * 100) + '%';
        }
        function fitWidth() {
            var page = container.querySelector('section.docx');
            if (!page) return applyZoom(1);
            var natural = page.offsetWidth / (parseFloat(getComputedStyle(container.querySelector('.docx-wrapper')).zoom) || 1);
            applyZoom(Math.min(1, (document.documentElement.clientWidth - 48) / natural)); // shrink to fit, never enlarge
        }
        function zoomBy(dir) {
            var next = dir > 0 ? ZOOMS.find(function (z) { return z > zoomLevel + 0.001; }) : ZOOMS.slice().reverse().find(function (z) { return z < zoomLevel - 0.001; });
            applyZoom(next || zoomLevel);
        }

        // ── Find ────────────────────────────────────────────────────────────────────
        var hits = [], hitIndex = -1, lastQuery = '';
        function clearHits() {
            container.querySelectorAll('mark.fv-hit').forEach(function (m) {
                var parent = m.parentNode;
                parent.replaceChild(document.createTextNode(m.textContent), m);
                parent.normalize();
            });
            hits = []; hitIndex = -1;
        }
        function find(query) {
            clearHits();
            lastQuery = query = query.trim();
            if (!query) { findCount.textContent = ''; return; }
            var needle = query.toLowerCase();
            var walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
            var nodes = [];
            while (walker.nextNode()) nodes.push(walker.currentNode);
            nodes.forEach(function (node) {
                if (hits.length >= 1000) return;
                var text = node.nodeValue, lower = text.toLowerCase(), at = lower.indexOf(needle);
                if (at === -1) return;
                var frag = document.createDocumentFragment(), from = 0;
                while (at !== -1 && hits.length < 1000) {
                    frag.appendChild(document.createTextNode(text.slice(from, at)));
                    var mark = document.createElement('mark');
                    mark.className = 'fv-hit';
                    mark.textContent = text.slice(at, at + needle.length);
                    frag.appendChild(mark);
                    hits.push(mark);
                    from = at + needle.length;
                    at = lower.indexOf(needle, from);
                }
                frag.appendChild(document.createTextNode(text.slice(from)));
                node.parentNode.replaceChild(frag, node);
            });
            findCount.textContent = hits.length ? '' : @json(__('No matches'));
            step(1);
        }
        function step(d) {
            if (!hits.length) return;
            if (hits[hitIndex]) hits[hitIndex].classList.remove('is-active');
            hitIndex = (hitIndex + d + hits.length) % hits.length;
            hits[hitIndex].classList.add('is-active');
            findCount.textContent = (hitIndex + 1) + ' / ' + hits.length;
            var r = hits[hitIndex].getBoundingClientRect();
            window.scrollBy({ top: r.top - window.innerHeight / 3 });
        }
        function openFind() { findForm.hidden = false; findInput.focus(); findInput.select(); }
        function closeFind() { findForm.hidden = true; findInput.value = ''; clearHits(); findCount.textContent = ''; }
        window.FileViewerDocx = { openFind: openFind };

        var findTimer;
        findInput.addEventListener('input', function () { clearTimeout(findTimer); findTimer = setTimeout(function () { find(findInput.value); }, 250); });
        findForm.addEventListener('submit', function (e) { e.preventDefault(); if (findInput.value.trim() !== lastQuery) find(findInput.value); else step(1); });
        findInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { e.preventDefault(); closeFind(); }
            if (e.key === 'Enter' && e.shiftKey) { e.preventDefault(); step(-1); }
        });
        findForm.addEventListener('click', function (e) {
            var b = e.target.closest('[data-find]');
            if (!b) return;
            if (b.getAttribute('data-find') === 'prev') step(-1); else closeFind();
        });
        toolbar.addEventListener('click', function (e) {
            var b = e.target.closest('[data-docx]');
            if (!b) return;
            switch (b.getAttribute('data-docx')) {
                case 'find': findForm.hidden ? openFind() : closeFind(); break;
                case 'zoom-in': zoomBy(1); break;
                case 'zoom-out': zoomBy(-1); break;
                case 'fit': fitWidth(); break;
            }
        });
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') { e.preventDefault(); openFind(); }
        });
        UI.keys({ '+': function () { zoomBy(1); }, '=': function () { zoomBy(1); }, '-': function () { zoomBy(-1); }, '0': fitWidth });
    })();
    </script>
</body>
</html>
