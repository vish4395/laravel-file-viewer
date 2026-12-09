<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/css/pptxjs.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/css/nv.d3.min.css') }}">
<style>
    /* PPTXjs renders off screen; the presenter moves finished slides into the deck. */
    #fv-pptx-src { position: absolute; left: -100000px; top: 0; visibility: hidden; pointer-events: none; }
    #fv-pptx-src .slides-loadnig-msg { display: none !important; }

    /* Neutralise PPTXjs' own slide chrome: real slides have no border, radius or grey default. */
    .fv-deck .slide, .fv-thumb .slide {
        margin: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background-color: #fff;
        transform-origin: 0 0;
        position: absolute !important;
        top: 0;
        left: 0;
    }

    /* PPTXjs gives every table cell a black border; PowerPoint's default is far lighter. Borders set in the file still win (inline styles). */
    .fv-deck .slide table td, .fv-deck .slide table th,
    .fv-thumb .slide table td, .fv-thumb .slide table th { border: 1px solid rgba(15, 23, 42, .16); }

    .fv-deck {
        position: absolute;
        inset: 0;
        display: flex;
        overflow: auto;
        overscroll-behavior: contain;
        padding: 28px 28px 92px;
        box-sizing: border-box;
    }

    .fv-deck-frame {
        position: relative;
        margin: auto;
        flex-shrink: 0;
        border-radius: 6px;
        overflow: hidden;
        box-shadow: var(--fv-page-shadow);
        background: #fff;
    }

    .fv-deck-slide {
        position: absolute;
        inset: 0;
        visibility: hidden;
        opacity: 0;
        transition: opacity .18s var(--fv-ease);
    }

    .fv-deck-slide.is-current { visibility: visible; opacity: 1; }

    .fv-thumb-frame { aspect-ratio: var(--fv-slide-ratio, 16 / 9); }
    .fv-thumb-frame .slide { pointer-events: none; }

    /* Presentation mode: black, edge to edge, chrome hidden until the pointer moves. */
    .fv-app.is-presenting .fv-header,
    .fv-app.is-presenting .fv-sidebar { display: none; }
    .fv-app.is-presenting .fv-stage { background: #000; }
    .fv-app.is-presenting .fv-deck { padding: 0; cursor: none; }
    .fv-app.is-presenting.show-chrome .fv-deck { cursor: default; }
    .fv-app.is-presenting .fv-deck-frame { border-radius: 0; box-shadow: none; }
    .fv-app.is-presenting .fv-toolbar { opacity: 0; transition: opacity .2s var(--fv-ease); }
    .fv-app.is-presenting.show-chrome .fv-toolbar { opacity: 1; }
</style>
@endpush

@section('content')
<div class="fv-app" id="fv-pptx-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <aside class="fv-sidebar" id="fv-pptx-thumbs" aria-label="{{ __('Slides') }}" hidden></aside>

        <div class="fv-stage" id="fv-pptx-stage">
            <div class="fv-deck" id="fv-pptx-deck" hidden>
                <div class="fv-deck-frame" id="fv-pptx-frame" role="region" aria-roledescription="{{ __('slide') }}" aria-live="off"></div>
            </div>

            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Presentation controls') }}" hidden>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pptx="thumbs" aria-label="{{ __('Slide thumbnails') }}" data-tip="{{ __('Slide thumbnails') }}" aria-pressed="false" aria-controls="fv-pptx-thumbs"><i class="fa-solid fa-table-columns" aria-hidden="true"></i></button>
                <span class="fv-tb-sep fv-hide-sm" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-pptx="prev" aria-label="{{ __('Previous slide (←)') }}" data-tip="{{ __('Previous slide (←)') }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                <label class="fv-tb-field">
                    <span class="fv-sr-only">{{ __('Slide number') }}</span>
                    <input type="text" inputmode="numeric" data-pptx="goto" value="1" aria-describedby="fv-pptx-total">
                    <span id="fv-pptx-total">/ 1</span>
                </label>
                <button type="button" class="fv-tb-btn" data-pptx="next" aria-label="{{ __('Next slide (→)') }}" data-tip="{{ __('Next slide (→)') }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
                <span class="fv-tb-sep" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pptx="zoom-out" aria-label="{{ __('Zoom out (-)') }}" data-tip="{{ __('Zoom out (-)') }}"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn fv-tb-label fv-hide-sm" data-pptx="fit" aria-label="{{ __('Fit to window (0)') }}" data-tip="{{ __('Fit to window (0)') }}"><span data-pptx-zoom>Fit</span></button>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pptx="zoom-in" aria-label="{{ __('Zoom in (+)') }}" data-tip="{{ __('Zoom in (+)') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                <span class="fv-tb-sep fv-hide-sm" aria-hidden="true"></span>
                <button type="button" class="fv-tb-btn" data-pptx="present" aria-label="{{ __('Present (P)') }}" data-tip="{{ __('Present (P)') }}"><i class="fa-solid fa-display" aria-hidden="true"></i><span class="fv-hide-sm" style="margin-left:8px">{{ __('Present') }}</span></button>
            </div>

            <p class="fv-sr-only" aria-live="polite" id="fv-pptx-announce"></p>
        </div>
    </main>

    <div id="fv-pptx-src"></div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/dompurify/dist/purify.min.js') }}"></script>
<script>
// Every slide PPTXjs renders passes through here (PPTXjs patch 6) before it reaches the DOM.
(function () {
    var SAFE_EMBED = /^(data:|blob:|#)/i;
    var SAFE_LINK = /^(https?:|mailto:)/i;
    var CONFIG = {
        USE_PROFILE: { html: true, svg: true, svgFilters: true },
        ADD_ATTR: ['target'],
        ADD_TAGS: ['image'],
        FORBID_TAGS: ['script', 'style', 'iframe', 'frame', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'portal'],
        ALLOWED_URI_REGEXP: /^(?:(?:https?|mailto|data|blob):|#)/i,
        ALLOW_DATA_ATTR: false
    };
    var purifier = DOMPurify();
    purifier.addHook('uponSanitizeAttribute', function (node, data) {
        // Remote images in inline styles would let the deck author track who opens it.
        if (data.attrName === 'style' && /url\(/i.test(data.attrValue)) {
            data.attrValue = data.attrValue.replace(/url\(\s*(['"]?)([^'")]*)\1\s*\)/gi, function (match, quote, url) {
                return SAFE_EMBED.test(url.trim()) ? match : 'none';
            });
        }
    });
    purifier.addHook('afterSanitizeAttributes', function (node) {
        if (node.tagName === 'A') {
            var href = (node.getAttribute('href') || '').trim();
            if (SAFE_LINK.test(href)) {
                node.setAttribute('target', '_blank');
                node.setAttribute('rel', 'noopener noreferrer nofollow');
            } else {
                node.removeAttribute('href');
            }
            return;
        }
        ['src', 'href', 'xlink:href', 'poster'].forEach(function (attr) {
            var value = node.getAttribute(attr);
            if (value !== null && !SAFE_EMBED.test(value.trim())) node.removeAttribute(attr);
        });
    });
    window.FileViewerSanitizeSlide = function (html) {
        return purifier.sanitize(html, CONFIG);
    };
})();
</script>
<script src="{{ asset('vendor/laravel-file-viewer/officetohtml/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/js/jszip.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/js/d3.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/js/nv.d3.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/js/filereader.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/officetohtml/PPTXjs/js/pptxjs.js') }}"></script>
{{-- MicroType Express decoder for fonts embedded in PPTX files (CommonJS build, loaded through a shim). --}}
<script>window.module = { exports: {} }; window.exports = window.module.exports;</script>
<script src="{{ asset('vendor/laravel-file-viewer/mtx-decompressor/dist/index.js') }}"></script>
<script>window.FileViewerMtx = window.module.exports; delete window.module; delete window.exports;</script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var app = document.getElementById('fv-pptx-app');
    var stage = document.getElementById('fv-pptx-stage');
    var deck = document.getElementById('fv-pptx-deck');
    var frame = document.getElementById('fv-pptx-frame');
    var thumbs = document.getElementById('fv-pptx-thumbs');
    var src = document.getElementById('fv-pptx-src');
    var toolbar = stage.querySelector('.fv-toolbar');
    var gotoInput = toolbar.querySelector('[data-pptx="goto"]');
    var totalLabel = document.getElementById('fv-pptx-total');
    var zoomLabel = toolbar.querySelector('[data-pptx-zoom]');
    var announce = document.getElementById('fv-pptx-announce');
    var downloadUrl = @json($downloadUrl ?? $fileUrl);
    var fileUrl = @json($fileUrl);
    var t = {
        loading: @json(__('Rendering presentation…')),
        failedTitle: @json(__('This presentation could not be displayed')),
        failedText: @json(__('The file may be damaged or use features the browser renderer does not support. You can still download it.')),
        empty: @json(__('This presentation has no slides.')),
        slideOf: @json(__('Slide :current of :total')),
        fit: @json(__('Fit'))
    };

    var ZOOMS = [1, 1.25, 1.5, 2, 3];
    var slides = [], wraps = [], thumbButtons = [];
    var size = { w: 960, h: 540 };
    var current = 0, zoomIndex = 0, ready = false;

    UI.state(stage, 'loading', { title: t.loading });

    function fitScale() {
        var presenting = app.classList.contains('is-presenting');
        var padX = presenting ? 0 : 56, padY = presenting ? 0 : 120;
        return Math.max(0.05, Math.min((stage.clientWidth - padX) / size.w, (stage.clientHeight - padY) / size.h));
    }

    function layout() {
        if (!ready) return;
        var scale = fitScale() * ZOOMS[zoomIndex];
        frame.style.width = Math.round(size.w * scale) + 'px';
        frame.style.height = Math.round(size.h * scale) + 'px';
        slides.forEach(function (slide) { slide.style.transform = 'scale(' + scale + ')'; });
        zoomLabel.textContent = zoomIndex === 0 ? t.fit : Math.round(ZOOMS[zoomIndex] * 100) + '%';
    }

    function go(index, focusThumb) {
        if (!ready) return;
        index = Math.max(0, Math.min(slides.length - 1, index));
        wraps[current].classList.remove('is-current');
        wraps[current].setAttribute('aria-hidden', 'true');
        thumbButtons[current].setAttribute('aria-current', 'false');
        current = index;
        wraps[current].classList.add('is-current');
        wraps[current].removeAttribute('aria-hidden');
        thumbButtons[current].setAttribute('aria-current', 'true');
        gotoInput.value = current + 1;
        toolbar.querySelector('[data-pptx="prev"]').disabled = current === 0;
        toolbar.querySelector('[data-pptx="next"]').disabled = current === slides.length - 1;
        var label = t.slideOf.replace(':current', current + 1).replace(':total', slides.length);
        frame.setAttribute('aria-label', label);
        announce.textContent = label;
        thumbButtons[current].scrollIntoView({ block: 'nearest' });
        if (focusThumb) thumbButtons[current].focus();
    }

    function setThumbs(open) {
        thumbs.hidden = !open;
        toolbar.querySelector('[data-pptx="thumbs"]').setAttribute('aria-pressed', open ? 'true' : 'false');
        layout();
        if (open) thumbButtons[current].scrollIntoView({ block: 'nearest' });
    }

    function zoom(step) {
        zoomIndex = Math.max(0, Math.min(ZOOMS.length - 1, zoomIndex + step));
        layout();
    }

    var chromeTimer;
    function pokeChrome() {
        app.classList.add('show-chrome');
        clearTimeout(chromeTimer);
        chromeTimer = setTimeout(function () { app.classList.remove('show-chrome'); }, 2200);
    }

    function present() {
        if (!UI.fullscreenSupported()) {
            UI.toast(@json(__('Fullscreen is not available here')));
            return;
        }
        if (UI.isFullscreen()) {
            UI.toggleFullscreen();
            return;
        }
        zoomIndex = 0;
        UI.toggleFullscreen(app);
    }

    function onFullscreenChange() {
        var on = UI.isFullscreen() && (document.fullscreenElement || document.webkitFullscreenElement) === app;
        app.classList.toggle('is-presenting', on);
        if (on) pokeChrome();
        requestAnimationFrame(layout);
    }

    // Fonts embedded in the PPTX (ppt/fonts/*.fntdata) are EOT files with MicroType Express
    // compression. Decode them to TrueType and register them, so slides use their real fonts.
    var MAX_FONT_BYTES = 8 * 1024 * 1024;
    var fontsReadyPromise = Promise.resolve(0);
    // Embedded fonts are registered under private names (fv-embed-N), never under the name in the
    // file: a deck must not be able to replace fonts the viewer's own interface uses (system-ui,
    // Arial, Font Awesome, ...). Only slide content is pointed at these aliases.
    var embeddedAliases = {};
    var aliasCount = 0;

    function loadEmbeddedFonts(buffer) {
        var mtx = window.FileViewerMtx;
        if (!mtx || typeof mtx.eotToTtf !== 'function' || !window.FontFace || !document.fonts) return Promise.resolve(0);
        var zip;
        try { zip = new JSZip(buffer); } catch (e) { return Promise.resolve(0); }
        var pres = zip.file('ppt/presentation.xml');
        var rels = zip.file('ppt/_rels/presentation.xml.rels');
        if (!pres || !rels) return Promise.resolve(0);

        var parser = new DOMParser();
        var presDoc = parser.parseFromString(pres.asText(), 'application/xml');
        var relDoc = parser.parseFromString(rels.asText(), 'application/xml');
        var targets = {};
        Array.prototype.forEach.call(relDoc.getElementsByTagName('Relationship'), function (r) {
            targets[r.getAttribute('Id')] = r.getAttribute('Target');
        });

        var R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        var VARIANTS = [['regular', '400', 'normal'], ['bold', '700', 'normal'], ['italic', '400', 'italic'], ['boldItalic', '700', 'italic']];
        var jobs = [];
        Array.prototype.forEach.call(presDoc.getElementsByTagNameNS('*', 'embeddedFont'), function (embedded) {
            var fontEl = embedded.getElementsByTagNameNS('*', 'font')[0];
            var family = fontEl && fontEl.getAttribute('typeface');
            if (!family) return;
            VARIANTS.forEach(function (variant) {
                var el = embedded.getElementsByTagNameNS('*', variant[0])[0];
                var target = el && targets[el.getAttributeNS(R_NS, 'id') || el.getAttribute('r:id')];
                if (!target) return;
                var path = target.charAt(0) === '/' ? target.slice(1) : 'ppt/' + target.replace(/^\.\//, '');
                var entry = zip.file(path);
                if (!entry) return;
                try {
                    var bytes = entry.asUint8Array();
                    if (bytes.length > MAX_FONT_BYTES) return;
                    var key = family.toLowerCase();
                    var alias = embeddedAliases[key] || (embeddedAliases[key] = 'fv-embed-' + (aliasCount++));
                    var face = new FontFace(alias, mtx.eotToTtf(bytes), { weight: variant[1], style: variant[2] });
                    document.fonts.add(face);
                    jobs.push(face.load().then(function () { return 1; }, function () { return 0; }));
                } catch (e) { /* undecodable font: the fallback below applies */ }
            });
        });
        return Promise.all(jobs).then(function (loaded) { return loaded.reduce(function (a, b) { return a + b; }, 0); });
    }

    // Fonts that are neither embedded nor installed fall back to the browser default (usually Times).
    // Give every font a fallback of the same kind instead: serif, script, monospace or sans-serif.
    var SERIF = /serif|garamond|baskerville|times|georgia|crimson|cormorant|playfair|lora|merriweather|didone|bodoni|caslon|cambria|prata|cinzel|spectral|alice|marcellus|abril|bookman|palatino|century schoolbook|domine|vollkorn|cardo|gelasio/i;
    var SCRIPT = /script|hand|satisfy|pacifico|hallelujah|dancing|vibes|lobster|caveat|kalam|indie flower|shadows|amatic|sacramento|allura|parisienne|cookie|marker|brush|signature|kaushan|yellowtail|courgette|homemade|patrick hand/i;
    var MONO = /mono|code|courier|consolas|menlo/i;
    var STACKS = {
        serif: 'Georgia, "Times New Roman", serif',
        script: '"Segoe Script", "Bradley Hand", "Snell Roundhand", cursive',
        mono: 'ui-monospace, Menlo, Consolas, monospace',
        sans: 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif'
    };
    function withFallback(value) {
        if (!value || value.indexOf(',') !== -1) return value;
        var name = value.trim().replace(/^["']|["']$/g, '');
        if (!name || /^(serif|sans-serif|monospace|cursive|inherit|initial)$/i.test(name)) return value;
        var kind = MONO.test(name) ? 'mono' : SCRIPT.test(name) ? 'script' : SERIF.test(name) ? 'serif' : 'sans';
        var safe = '"' + name.replace(/"/g, '') + '", ' + STACKS[kind];
        var alias = embeddedAliases[name.toLowerCase()];
        return alias ? '"' + alias + '", ' + safe : safe;
    }
    function addFontFallbacks(root) {
        root.querySelectorAll('[style*="font-family"]').forEach(function (el) {
            el.style.fontFamily = withFallback(el.style.fontFamily);
        });
        root.querySelectorAll('style').forEach(function (tag) {
            tag.textContent = tag.textContent.replace(/font-family\s*:\s*([^;}]+)/g, function (_, family) {
                return 'font-family:' + withFallback(family);
            });
        });
    }

    // Fallback fonts are often wider than the originals, so titles can run past their box (and the
    // slide edge). Like PowerPoint's "shrink text on overflow", scale such boxes down to fit.
    function shrinkOverflowingText(slide) {
        slide.querySelectorAll('div.block').forEach(function (box) {
            var width = box.clientWidth;
            if (!width || box.scrollWidth <= width + 1) return;
            var ratio = Math.max(0.55, width / box.scrollWidth);
            box.querySelectorAll('span, div.slide-prgrph').forEach(function (el) {
                var size = parseFloat(getComputedStyle(el).fontSize);
                if (size) el.style.fontSize = (size * ratio).toFixed(2) + 'px';
            });
        });
    }

    function build() {
        addFontFallbacks(src);
        var found = Array.prototype.slice.call(src.querySelectorAll('.slide'));
        if (!found.length) {
            UI.state(stage, 'error', { title: t.failedTitle, text: t.empty, download: downloadUrl });
            return;
        }
        size.w = parseFloat(found[0].style.width) || found[0].offsetWidth || 960;
        size.h = parseFloat(found[0].style.height) || found[0].offsetHeight || 540;
        app.style.setProperty('--fv-slide-ratio', size.w + ' / ' + size.h);

        var thumbScale = 170 / size.w;
        found.forEach(function (slide, i) {
            var wrap = document.createElement('div');
            wrap.className = 'fv-deck-slide';
            wrap.setAttribute('aria-hidden', 'true');
            wrap.appendChild(slide);
            frame.appendChild(wrap);
            slides.push(slide);
            wraps.push(wrap);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fv-thumb';
            btn.setAttribute('aria-label', t.slideOf.replace(':current', i + 1).replace(':total', found.length));
            btn.setAttribute('aria-current', 'false');
            var thumbFrame = document.createElement('span');
            thumbFrame.className = 'fv-thumb-frame';
            var num = document.createElement('span');
            num.className = 'fv-thumb-num';
            num.textContent = i + 1;
            btn.appendChild(thumbFrame);
            btn.appendChild(num);
            btn.addEventListener('click', function () { go(i); });
            thumbs.appendChild(btn);
            thumbButtons.push(btn);
            btn._fill = function () {
                thumbFrame.innerHTML = '';
                var clone = slide.cloneNode(true);
                clone.removeAttribute('id');
                clone.querySelectorAll('[id]').forEach(function (node) { node.removeAttribute('id'); });
                clone.querySelectorAll('video, audio').forEach(function (media) { media.remove(); });
                clone.style.transform = 'scale(' + thumbScale + ')';
                thumbFrame.appendChild(clone);
            };
        });

        // Measure once the fallback fonts are in place (slides are laid out even while hidden).
        fontsReadyPromise.then(function (count) {
            if (count) UI.meta('fonts', count + ' ' + @json(__('embedded fonts')));
            return document.fonts && document.fonts.ready;
        }).then(function () { slides.forEach(shrinkOverflowingText); });

        totalLabel.textContent = '/ ' + found.length;
        gotoInput.setAttribute('aria-label', @json(__('Slide number')) + ' (1–' + found.length + ')');
        ready = true;
        if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; }
        deck.hidden = false;
        toolbar.hidden = false;
        UI.state(stage, false);
        UI.meta('slides', found.length + ' ' + (found.length === 1 ? @json(__('slide')) : @json(__('slides'))));
        wraps[0].classList.add('is-current');
        go(0);
        setThumbs(window.innerWidth >= 1024 && found.length > 1);
        layout();

        // Thumbnails are static copies: fill them after charts (drawn asynchronously by nvd3) have rendered.
        setTimeout(function () { thumbButtons.forEach(function (b) { b._fill(); }); }, 700);
        // nvd3 animates chart bars in; refresh thumbnails of chart slides once that has finished.
        setTimeout(function () {
            slides.forEach(function (slide, i) { if (slide.querySelector('svg .nvd3, svg.nvd3-svg')) thumbButtons[i]._fill(); });
        }, 2500);
    }

    function failed() {
        if (ready) return;
        UI.state(stage, 'error', {
            title: t.failedTitle,
            text: t.failedText,
            retry: function () { window.location.reload(); },
            download: downloadUrl
        });
    }

    // PPTXjs has no completion callback: it wraps the slides in #all_slides_warpper when done.
    var observer = new MutationObserver(function () {
        if (src.querySelector('#all_slides_warpper')) {
            observer.disconnect();
            clearTimeout(failTimer);
            requestAnimationFrame(function () { setTimeout(build, 50); });
        }
    });
    observer.observe(src, { childList: true, subtree: true });
    var failTimer = setTimeout(function () { observer.disconnect(); failed(); }, 90000);

    // PPTXjs parses inside a FileReader callback, so its exceptions never reach our try/catch.
    // Any uncaught error before the deck is ready means rendering has stopped: say so at once.
    function onRenderCrash() {
        if (ready) return;
        observer.disconnect();
        clearTimeout(failTimer);
        failed();
    }
    window.addEventListener('error', onRenderCrash);
    window.addEventListener('unhandledrejection', onRenderCrash);

    // Download the deck once: decode its embedded fonts and hand the same bytes to PPTXjs
    // through a blob: URL (PPTXjs reports a bad download only with alert()).
    var blobUrl = null;
    fetch(fileUrl, { credentials: 'same-origin' }).then(function (response) {
        if (!response.ok) throw new Error(response.status);
        return response.arrayBuffer();
    }).then(function (buffer) {
        fontsReadyPromise = loadEmbeddedFonts(buffer).catch(function () { return 0; });
        blobUrl = URL.createObjectURL(new Blob([buffer]));
        jQuery(src).pptxToHtml({
            pptxFileUrl: blobUrl,
            slidesScale: '',
            slideMode: false,
            keyBoardShortCut: false,
            mediaProcess: true
        });
    }).catch(failed);

    toolbar.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-pptx]');
        if (!btn) return;
        switch (btn.getAttribute('data-pptx')) {
            case 'prev': go(current - 1); break;
            case 'next': go(current + 1); break;
            case 'thumbs': setThumbs(thumbs.hidden); break;
            case 'zoom-in': zoom(1); break;
            case 'zoom-out': zoom(-1); break;
            case 'fit': zoomIndex = 0; layout(); break;
            case 'present': present(); break;
        }
    });

    gotoInput.addEventListener('change', function () {
        var n = parseInt(gotoInput.value, 10);
        if (isNaN(n)) gotoInput.value = current + 1; else go(n - 1);
    });
    gotoInput.addEventListener('focus', function () { gotoInput.select(); });

    thumbs.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            go(current + (event.key === 'ArrowDown' ? 1 : -1), true);
        }
    });

    deck.addEventListener('click', function (event) {
        if (app.classList.contains('is-presenting') && !event.target.closest('a, video, audio, button')) go(current + 1);
    });

    // Horizontal swipe changes slides on touch screens (only when the slide is not zoomed in).
    var touchStart = null;
    deck.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') touchStart = { x: e.clientX, y: e.clientY }; });
    deck.addEventListener('pointerup', function (e) {
        if (!touchStart || zoomIndex !== 0) { touchStart = null; return; }
        var dx = e.clientX - touchStart.x, dy = e.clientY - touchStart.y;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) go(current + (dx < 0 ? 1 : -1));
        touchStart = null;
    });

    app.addEventListener('mousemove', function () { if (app.classList.contains('is-presenting')) pokeChrome(); });
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);

    var next = function () { go(current + 1); };
    var prev = function () { go(current - 1); };
    UI.keys({
        ArrowRight: next, ArrowDown: next, PageDown: next, ' ': next,
        ArrowLeft: prev, ArrowUp: prev, PageUp: prev,
        Home: function () { go(0); },
        End: function () { go(slides.length - 1); },
        '+': function () { zoom(1); }, '=': function () { zoom(1); },
        '-': function () { zoom(-1); }, '0': function () { zoomIndex = 0; layout(); },
        p: present, P: present
    });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(layout, 80);
    });
})();
</script>
@endpush
