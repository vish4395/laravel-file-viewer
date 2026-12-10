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

    /* Speaker notes panel */
    .fv-pptx-notes { position: absolute; left: 0; right: 0; bottom: 0; height: var(--fv-notes-h, 168px); display: flex; flex-direction: column; background: var(--fv-surface); border-top: 1px solid var(--fv-border); z-index: 15; }
    .fv-pptx-notes-head { display: flex; align-items: center; gap: 8px; padding: 9px 16px 6px; font: 600 11.5px/1 var(--fv-font); letter-spacing: .06em; text-transform: uppercase; color: var(--fv-muted); }
    .fv-pptx-notes-body { flex: 1; overflow: auto; padding: 0 16px 14px; font-size: 14.5px; line-height: 1.6; white-space: pre-wrap; color: var(--fv-text); }
    .fv-pptx-notes-body.is-empty { color: var(--fv-muted); font-style: italic; }
    #fv-pptx-app.has-notes .fv-deck { bottom: var(--fv-notes-h, 168px); }
    #fv-pptx-app.has-notes .fv-stage > .fv-toolbar { bottom: calc(var(--fv-notes-h, 168px) + 14px); }

    /* Grid overview of all slides */
    .fv-pptx-grid { position: absolute; inset: 0; z-index: 22; overflow: auto; overscroll-behavior: contain; padding: 24px 24px 96px; background: var(--fv-stage); }
    .fv-pptx-grid-inner { display: grid; grid-template-columns: repeat(auto-fill, 240px); justify-content: center; gap: 22px 18px; }
    .fv-pptx-grid .fv-thumb-frame { box-shadow: 0 0 0 1px var(--fv-border), var(--fv-shadow); }
    .fv-pptx-grid .fv-thumb { font-size: 12px; }

    /* Hidden slides */
    .fv-thumb.is-hidden-slide .fv-thumb-frame .slide { opacity: .4; }
    .fv-hidden-badge { position: absolute; top: 6px; right: 6px; z-index: 2; display: inline-flex; align-items: center; gap: 4px; padding: 3px 6px; border-radius: 6px; background: rgba(17, 19, 24, .82); color: #fff; font: 600 10px/1 var(--fv-font); }

    /* Slideshow: transitions and builds are driven by script there. */
    .fv-app.is-presenting .fv-deck-slide { transition: none; }
    .fv-deck-slide.is-leaving { visibility: visible; opacity: 1; }
    .fv-app.is-presenting .fv-pptx-notes, .fv-app.is-presenting .fv-pptx-grid { display: none; }
    #fv-pptx-app.is-presenting.has-notes .fv-deck { bottom: 0; }
    #fv-pptx-app.is-presenting.has-notes .fv-stage > .fv-toolbar { bottom: max(16px, env(safe-area-inset-bottom)); }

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

            <section class="fv-pptx-notes" id="fv-pptx-notes" aria-label="{{ __('Speaker notes') }}" hidden>
                <div class="fv-pptx-notes-head"><i class="fa-regular fa-note-sticky" aria-hidden="true"></i><span>{{ __('Speaker notes') }}</span><span id="fv-pptx-notes-slide"></span></div>
                <div class="fv-pptx-notes-body" id="fv-pptx-notes-body" tabindex="0"></div>
            </section>

            <div class="fv-pptx-grid" id="fv-pptx-grid" role="region" aria-label="{{ __('All slides') }}" hidden>
                <div class="fv-pptx-grid-inner" id="fv-pptx-grid-inner"></div>
            </div>

            <div class="fv-toolbar" role="toolbar" aria-label="{{ __('Presentation controls') }}" hidden>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pptx="thumbs" aria-label="{{ __('Slide thumbnails') }}" data-tip="{{ __('Slide thumbnails') }}" aria-pressed="false" aria-controls="fv-pptx-thumbs"><i class="fa-solid fa-table-columns" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pptx="grid" aria-label="{{ __('All slides (G)') }}" data-tip="{{ __('All slides (G)') }}" aria-pressed="false" aria-controls="fv-pptx-grid"><i class="fa-solid fa-grip" aria-hidden="true"></i></button>
                <button type="button" class="fv-tb-btn fv-hide-sm" data-pptx="notes" aria-label="{{ __('Speaker notes (N)') }}" data-tip="{{ __('Speaker notes (N)') }}" aria-pressed="false" aria-controls="fv-pptx-notes" hidden><i class="fa-regular fa-note-sticky" aria-hidden="true"></i></button>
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
        ADD_ATTR: ['target', 'data-fv-shape'],
        ADD_TAGS: ['image'],
        FORBID_TAGS: ['script', 'style', 'iframe', 'frame', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'portal'],
        // DOMPurify checks every non-URL attribute value against this too, so it must accept ordinary
        // values (SVG path data, numbers). It is DOMPurify's default plus blob:/data:; the hooks below
        // limit real URLs to http(s)/mailto links and data:/blob: embeds.
        ALLOWED_URI_REGEXP: /^(?:(?:(?:f|ht)tps?|mailto|tel|blob|data):|[^a-z]|[a-z+.\-]+(?:[^a-z+.\-:]|$))/i,
        ALLOW_DATA_ATTR: false
    };
    var purifier = DOMPurify();
    // Keep each shape's numeric id (PPTXjs `_id`, patch 8) so animations can find their targets.
    purifier.addHook('beforeSanitizeAttributes', function (node) {
        var shapeId = node.getAttribute && node.getAttribute('_id');
        if (shapeId && /^[0-9]{1,9}$/.test(shapeId)) node.setAttribute('data-fv-shape', shapeId);
    });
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
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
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
        return Math.max(0.05, Math.min((deck.clientWidth - padX) / size.w, (deck.clientHeight - padY) / size.h));
    }

    function layout() {
        if (!ready) return;
        var scale = fitScale() * ZOOMS[zoomIndex];
        frame.style.width = Math.round(size.w * scale) + 'px';
        frame.style.height = Math.round(size.h * scale) + 'px';
        slides.forEach(function (slide) { slide.style.transform = 'scale(' + scale + ')'; });
        zoomLabel.textContent = zoomIndex === 0 ? t.fit : Math.round(ZOOMS[zoomIndex] * 100) + '%';
    }

    function isPresenting() { return app.classList.contains('is-presenting'); }
    function reducedMotion() { return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches); }

    function go(index, focusThumb, direction) {
        if (!ready) return;
        index = Math.max(0, Math.min(slides.length - 1, index));
        var previous = current;
        wraps.forEach(function (w) {
            w.classList.remove('is-leaving');
            if (w.getAnimations) w.getAnimations().forEach(function (a) { a.cancel(); });
        });
        if (isPresenting() && direction > 0 && previous !== index) playTransition(wraps[previous], wraps[index], model[index] && model[index].transition);
        wraps[current].classList.remove('is-current');
        wraps[current].setAttribute('aria-hidden', 'true');
        thumbButtons[current].setAttribute('aria-current', 'false');
        if (index !== previous || !go.emitted) { go.emitted = true; UI.emit('page-change', { page: index + 1, pages: slides.length }); }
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
        if (!thumbs.hidden) UI.scrollWithin(thumbs, thumbButtons[current]);
        if (focusThumb) thumbButtons[current].focus();
        showNotes();
        if (isPresenting()) prepareBuild(current, direction < 0); else resetBuild();
    }

    // Next/previous for keys, clicks and swipes. In a slideshow it plays the slide's builds first
    // and skips hidden slides, like PowerPoint.
    function advance(direction) {
        if (!ready) return;
        if (isPresenting() && direction > 0 && build.slide === current && build.step < build.steps.length) {
            runStep();
            return;
        }
        var target = current + direction;
        while (isPresenting() && target >= 0 && target < slides.length && model[target] && model[target].hidden) target += direction;
        if (target < 0 || target >= slides.length) return;
        go(target, false, direction);
    }

    // ── Transitions ───────────────────────────────────────────────────────────────────────────
    function playTransition(oldWrap, newWrap, tr) {
        if (!tr || !tr.kind || reducedMotion() || !newWrap.animate) return;
        oldWrap.classList.add('is-leaving');
        var dir = tr.dir || 'l';
        var vertical = dir === 'u' || dir === 'd';
        var sign = (dir === 'l' || dir === 'u') ? 1 : -1;
        var off = function (n) { return vertical ? '0 ' + (n * 100) + '%' : (n * 100) + '% 0'; };
        var frames, oldFrames = null;
        switch (tr.kind) {
            case 'push': frames = [{ translate: off(sign) }, { translate: '0 0' }]; oldFrames = [{ translate: '0 0' }, { translate: off(-sign) }]; break;
            case 'cover': frames = [{ translate: off(sign) }, { translate: '0 0' }]; break;
            case 'wipe':
                frames = [{ clipPath: { l: 'inset(0 0 0 100%)', r: 'inset(0 100% 0 0)', u: 'inset(100% 0 0 0)', d: 'inset(0 0 100% 0)' }[dir] || 'inset(0 0 0 100%)' }, { clipPath: 'inset(0 0 0 0)' }];
                break;
            case 'split': frames = [{ clipPath: 'inset(0 50% 0 50%)' }, { clipPath: 'inset(0 0 0 0)' }]; break;
            case 'zoom': frames = [{ scale: '.6', opacity: 0 }, { scale: '1', opacity: 1 }]; break;
            default: frames = [{ opacity: 0 }, { opacity: 1 }];
        }
        var timing = { duration: tr.duration, easing: 'cubic-bezier(.2,.8,.2,1)' };
        newWrap.style.zIndex = 2;
        var anim = newWrap.animate(frames, timing);
        if (oldFrames) oldWrap.animate(oldFrames, timing);
        var done = function () { oldWrap.classList.remove('is-leaving'); newWrap.style.zIndex = ''; };
        anim.onfinish = done;
        anim.oncancel = done;
    }

    // ── Builds (entrance / exit / emphasis animations) ────────────────────────────────────────
    var build = { slide: -1, steps: [], step: 0, timers: [] };
    var advanceTimer = null;

    function shapeEls(slideIndex, spid) { return wraps[slideIndex].querySelectorAll('[data-fv-shape="' + spid + '"]'); }

    function resetBuild() {
        build.timers.forEach(clearTimeout);
        clearTimeout(advanceTimer);
        build.timers = [];
        frame.querySelectorAll('[data-fv-build]').forEach(function (el) {
            if (el.getAnimations) el.getAnimations().forEach(function (a) { a.cancel(); });
            el.style.visibility = '';
            el.removeAttribute('data-fv-build');
        });
        build.slide = -1;
        build.steps = [];
        build.step = 0;
    }

    function prepareBuild(index, completed) {
        resetBuild();
        var info = model[index];
        if (!info) return;
        build.slide = index;
        build.steps = info.builds.map(function (step) {
            return { onClick: step.onClick, effects: step.effects.filter(function (e) { return shapeEls(index, e.spid).length; }) };
        }).filter(function (step) { return step.effects.length; });
        if (completed) {
            build.step = build.steps.length;
            return;
        }
        // Shapes whose first effect is an entrance start hidden.
        var first = {};
        build.steps.forEach(function (step) { step.effects.forEach(function (e) { if (!(e.spid in first)) first[e.spid] = e.cls; }); });
        Object.keys(first).forEach(function (spid) {
            if (first[spid] !== 'entr') return;
            shapeEls(index, spid).forEach(function (el) { el.style.visibility = 'hidden'; el.setAttribute('data-fv-build', ''); });
        });
        runAutoSteps();
        if (info.transition && info.transition.advanceAfter !== null) scheduleAutoAdvance(index, info.transition.advanceAfter);
    }

    function scheduleAutoAdvance(index, ms) {
        clearTimeout(advanceTimer);
        advanceTimer = setTimeout(function () {
            if (!isPresenting() || current !== index) return;
            advance(1);
            if (current === index) scheduleAutoAdvance(index, ms);
        }, Math.max(ms, 300));
    }

    function runAutoSteps() {
        var step = build.steps[build.step];
        if (step && !step.onClick) runStep();
    }

    function runStep() {
        var step = build.steps[build.step++];
        if (!step) return;
        var end = 0;
        step.effects.forEach(function (e) {
            end = Math.max(end, e.delay + e.duration);
            build.timers.push(setTimeout(function () { playEffect(build.slide, e); }, reducedMotion() ? 0 : e.delay));
        });
        build.timers.push(setTimeout(runAutoSteps, reducedMotion() ? 0 : end));
    }

    function flyOffset(subtype, distance) {
        var x = 0, y = 0;
        if (subtype & 1) y = -distance.h;
        if (subtype & 4) y = distance.h;
        if (subtype & 8) x = -distance.w;
        if (subtype & 2) x = distance.w;
        if (!x && !y) y = distance.h;
        return x + 'px ' + y + 'px';
    }

    function entranceFrames(e) {
        var far = { w: size.w, h: size.h };
        switch (e.preset) {
            case 1: return [{ opacity: 1 }, { opacity: 1 }];
            case 2: case 3: return [{ translate: flyOffset(e.subtype || 4, far) }, { translate: '0 0' }];
            case 22:
                var wipe = { 1: 'inset(0 0 100% 0)', 2: 'inset(0 0 0 100%)', 4: 'inset(100% 0 0 0)', 8: 'inset(0 100% 0 0)' }[e.subtype] || 'inset(100% 0 0 0)';
                return [{ clipPath: wipe }, { clipPath: 'inset(0 0 0 0)' }];
            case 16: return [{ clipPath: 'inset(0 50% 0 50%)' }, { clipPath: 'inset(0 0 0 0)' }];
            case 21: case 23: case 53: case 31: return [{ scale: '.3', opacity: 0 }, { scale: '1', opacity: 1 }];
            case 42: case 37: return [{ translate: '0 40px', opacity: 0 }, { translate: '0 0', opacity: 1 }];
            case 47: return [{ translate: '0 -40px', opacity: 0 }, { translate: '0 0', opacity: 1 }];
            case 26: return [{ translate: '0 ' + (-size.h * 0.4) + 'px', opacity: 0, offset: 0 }, { translate: '0 0', opacity: 1, offset: 0.6 }, { translate: '0 -18px', offset: 0.8 }, { translate: '0 0', offset: 1 }];
            default: return [{ opacity: 0 }, { opacity: 1 }];
        }
    }

    function exitFrames(e) {
        if (e.preset === 2 || e.preset === 3) return [{ translate: '0 0' }, { translate: flyOffset(e.subtype || 4, { w: size.w, h: size.h }) }];
        if (e.preset === 21 || e.preset === 23 || e.preset === 53) return [{ scale: '1', opacity: 1 }, { scale: '.3', opacity: 0 }];
        return [{ opacity: 1 }, { opacity: 0 }];
    }

    function playEffect(slideIndex, e) {
        if (build.slide !== slideIndex) return;
        var duration = reducedMotion() ? 1 : e.duration;
        shapeEls(slideIndex, e.spid).forEach(function (el) {
            el.setAttribute('data-fv-build', '');
            if (!el.animate) { el.style.visibility = e.cls === 'exit' ? 'hidden' : 'visible'; return; }
            if (e.cls === 'entr') {
                el.style.visibility = 'visible';
                el.animate(entranceFrames(e), { duration: duration, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'backwards' });
            } else if (e.cls === 'exit') {
                var out = el.animate(exitFrames(e), { duration: duration, easing: 'ease-in', fill: 'forwards' });
                out.onfinish = function () { el.style.visibility = 'hidden'; };
            } else if (e.cls === 'emph' && !reducedMotion()) {
                el.animate([{ scale: '1' }, { scale: '1.08' }, { scale: '1' }], { duration: Math.max(duration, 400), easing: 'ease-in-out' });
            }
        });
    }

    // ── Speaker notes and grid overview ─────────────────────────────────────────────────────
    var notesPanel = document.getElementById('fv-pptx-notes');
    var notesBody = document.getElementById('fv-pptx-notes-body');
    var notesSlide = document.getElementById('fv-pptx-notes-slide');
    var notesBtn = toolbar.querySelector('[data-pptx="notes"]');
    var grid = document.getElementById('fv-pptx-grid');
    var gridInner = document.getElementById('fv-pptx-grid-inner');
    var gridBtn = toolbar.querySelector('[data-pptx="grid"]');
    var NOTES_KEY = 'lfv_pptx_notes';

    function showNotes() {
        if (notesPanel.hidden) return;
        var text = model[current] && model[current].notes;
        notesSlide.textContent = '· ' + (current + 1);
        notesBody.textContent = text || @json(__('No notes for this slide.'));
        notesBody.classList.toggle('is-empty', !text);
    }

    function setNotes(open, persist) {
        notesPanel.hidden = !open;
        app.classList.toggle('has-notes', open);
        notesBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
        if (persist) { try { localStorage.setItem(NOTES_KEY, open ? '1' : '0'); } catch (e) {} }
        showNotes();
        layout();
    }

    var gridBuilt = false;
    function setGrid(open) {
        if (open && !gridBuilt) {
            gridBuilt = true;
            var scale = 240 / size.w;
            slides.forEach(function (slide, i) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'fv-thumb' + (model[i] && model[i].hidden ? ' is-hidden-slide' : '');
                btn.setAttribute('aria-label', t.slideOf.replace(':current', i + 1).replace(':total', slides.length));
                var frameEl = document.createElement('span');
                frameEl.className = 'fv-thumb-frame';
                frameEl.appendChild(cloneForThumb(slide, scale));
                if (model[i] && model[i].hidden) frameEl.appendChild(hiddenBadge());
                var num = document.createElement('span');
                num.className = 'fv-thumb-num';
                num.textContent = i + 1;
                btn.appendChild(frameEl);
                btn.appendChild(num);
                btn.addEventListener('click', function () { go(i); setGrid(false); });
                gridInner.appendChild(btn);
            });
        }
        grid.hidden = !open;
        gridBtn.setAttribute('aria-pressed', open ? 'true' : 'false');
        if (open) {
            Array.prototype.forEach.call(gridInner.children, function (b, i) { b.setAttribute('aria-current', i === current ? 'true' : 'false'); });
            var active = gridInner.children[current];
            if (active) { UI.scrollWithin(grid, active, 'center'); active.focus({ preventScroll: true }); }
        }
    }

    function cloneForThumb(slide, scale) {
        var clone = slide.cloneNode(true);
        clone.removeAttribute('id');
        clone.querySelectorAll('[id]').forEach(function (node) { node.removeAttribute('id'); });
        clone.querySelectorAll('video, audio').forEach(function (media) { media.remove(); });
        clone.querySelectorAll('[data-fv-build]').forEach(function (el) { el.style.visibility = ''; el.removeAttribute('data-fv-build'); });
        clone.style.transform = 'scale(' + scale + ')';
        return clone;
    }

    function hiddenBadge() {
        var badge = document.createElement('span');
        badge.className = 'fv-hidden-badge';
        var icon = document.createElement('i');
        icon.className = 'fa-solid fa-eye-slash';
        icon.setAttribute('aria-hidden', 'true');
        badge.appendChild(icon);
        badge.appendChild(document.createTextNode(@json(__('Hidden'))));
        return badge;
    }

    function setThumbs(open) {
        thumbs.hidden = !open;
        toolbar.querySelector('[data-pptx="thumbs"]').setAttribute('aria-pressed', open ? 'true' : 'false');
        layout();
        if (open) UI.scrollWithin(thumbs, thumbButtons[current]);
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
        if (on) { pokeChrome(); setGrid(false); prepareBuild(current, false); } else { resetBuild(); }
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

    // ── Deck model: what PPTXjs does not give us ────────────────────────────────────────────────
    // Read from the file itself: slide order (same rule as PPTXjs patch 7), hidden slides, speaker
    // notes, transitions, entrance/exit animations and automatic advance timings.
    var model = [];
    var deckFonts = [];

    function childEls(el, name) {
        var out = [];
        if (!el) return out;
        for (var n = el.firstElementChild; n; n = n.nextElementSibling) if (!name || n.localName === name) out.push(n);
        return out;
    }
    function firstChild(el, name) { return childEls(el, name)[0] || null; }
    function descendants(el, name) { return el ? Array.prototype.slice.call(el.getElementsByTagNameNS('*', name)) : []; }
    function resolvePart(base, target) {
        if (!target) return null;
        if (target.charAt(0) === '/') return target.slice(1);
        var parts = base.split('/'); parts.pop();
        target.split('/').forEach(function (seg) {
            if (seg === '..') parts.pop(); else if (seg !== '.' && seg !== '') parts.push(seg);
        });
        return parts.join('/');
    }
    function readXml(zip, path) {
        var entry = path && zip.file(path);
        if (!entry) return null;
        var doc = new DOMParser().parseFromString(entry.asText(), 'application/xml');
        return doc.getElementsByTagName('parsererror').length ? null : doc;
    }
    function relsOf(zip, part) {
        var parts = part.split('/'), file = parts.pop();
        var doc = readXml(zip, parts.join('/') + '/_rels/' + file + '.rels');
        var map = {};
        if (doc) childEls(doc.documentElement, 'Relationship').forEach(function (r) {
            map[r.getAttribute('Id')] = { type: r.getAttribute('Type') || '', target: r.getAttribute('Target') || '', external: r.getAttribute('TargetMode') === 'External' };
        });
        return map;
    }

    function slideOrder(zip) {
        var types = readXml(zip, '[Content_Types].xml');
        var listed = [];
        if (types) childEls(types.documentElement, 'Override').forEach(function (o) {
            if (o.getAttribute('ContentType') === 'application/vnd.openxmlformats-officedocument.presentationml.slide+xml') {
                listed.push((o.getAttribute('PartName') || '').replace(/^\//, ''));
            }
        });
        var pres = readXml(zip, 'ppt/presentation.xml');
        var rels = relsOf(zip, 'ppt/presentation.xml');
        var ordered = [];
        descendants(pres && pres.documentElement, 'sldId').forEach(function (sld) {
            var rel = rels[sld.getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id') || sld.getAttribute('r:id')];
            if (!rel) return;
            var part = rel.target.charAt(0) === '/' ? rel.target.slice(1) : 'ppt/' + rel.target.replace(/^\.\//, '');
            if (listed.indexOf(part) !== -1 && ordered.indexOf(part) === -1) ordered.push(part);
        });
        return ordered.length ? ordered.concat(listed.filter(function (p) { return ordered.indexOf(p) === -1; })) : listed;
    }

    var SPEED_MS = { slow: 1000, med: 750, fast: 500 };
    var TRANSITIONS = { fade: 'fade', dissolve: 'fade', push: 'push', pull: 'cover', cover: 'cover', wipe: 'wipe', split: 'split', zoom: 'zoom', newsflash: 'zoom', reveal: 'fade', morph: 'fade' };
    function parseTransition(doc) {
        var candidates = descendants(doc.documentElement, 'transition');
        if (!candidates.length) return null;
        // Prefer the variant whose effect we know (mc:AlternateContent can hold several).
        var chosen = null;
        candidates.forEach(function (tr) {
            var effect = tr.firstElementChild;
            if (!chosen && effect && TRANSITIONS[effect.localName]) chosen = tr;
        });
        chosen = chosen || candidates[0];
        var effect = chosen.firstElementChild;
        var dur = parseInt(chosen.getAttribute('p14:dur') || chosen.getAttribute('dur'), 10);
        var advTm = parseInt(chosen.getAttribute('advTm'), 10);
        return {
            kind: effect ? (TRANSITIONS[effect.localName] || 'fade') : null,
            dir: effect ? (effect.getAttribute('dir') || 'l') : 'l',
            duration: isNaN(dur) ? (SPEED_MS[chosen.getAttribute('spd')] || 700) : Math.min(Math.max(dur, 100), 4000),
            advanceAfter: isNaN(advTm) ? null : Math.min(advTm, 3600000)
        };
    }

    function condDelay(cTn) {
        var total = 0;
        childEls(firstChild(cTn, 'stCondLst'), 'cond').forEach(function (c) {
            var d = parseInt(c.getAttribute('delay'), 10);
            if (!isNaN(d)) total += d;
        });
        return total;
    }
    function parseBuilds(doc) {
        var mainSeq = descendants(doc.documentElement, 'cTn').filter(function (c) { return c.getAttribute('nodeType') === 'mainSeq'; })[0];
        if (!mainSeq) return [];
        var steps = [];
        childEls(firstChild(mainSeq, 'childTnLst'), 'par').forEach(function (par) {
            var stepTn = firstChild(par, 'cTn');
            if (!stepTn) return;
            var conds = childEls(firstChild(stepTn, 'stCondLst'), 'cond');
            var onClick = conds.some(function (c) { return c.getAttribute('delay') === 'indefinite'; });
            var effects = [];
            descendants(stepTn, 'cTn').forEach(function (effectTn) {
                var cls = effectTn.getAttribute('presetClass');
                if (!cls) return;
                var target = descendants(effectTn, 'spTgt')[0];
                var spid = target && target.getAttribute('spid');
                if (!spid || !/^[0-9]+$/.test(spid)) return;
                var delay = 0;
                for (var n = effectTn; n && n !== stepTn; n = n.parentElement) if (n.localName === 'cTn') delay += condDelay(n);
                // An effect holds several timed behaviours (a 1 ms visibility "set", then the
                // visible animation): its length is the longest of them.
                var dur = 0;
                descendants(effectTn, 'cTn').forEach(function (inner) {
                    var d = parseInt(inner.getAttribute('dur'), 10);
                    if (!isNaN(d) && d > dur) dur = d;
                });
                if (!dur) dur = 500;
                effects.push({ cls: cls, preset: parseInt(effectTn.getAttribute('presetID'), 10) || 0, subtype: parseInt(effectTn.getAttribute('presetSubtype'), 10) || 0, spid: spid, delay: Math.min(delay, 60000), duration: Math.min(Math.max(dur, 1), 10000) });
            });
            if (effects.length) steps.push({ onClick: onClick, effects: effects });
        });
        return steps;
    }

    function parseNotes(zip, slidePart) {
        var rels = relsOf(zip, slidePart);
        var notesPart = null;
        Object.keys(rels).forEach(function (id) { if (/\/notesSlide$/.test(rels[id].type)) notesPart = resolvePart(slidePart, rels[id].target); });
        var doc = readXml(zip, notesPart);
        if (!doc) return '';
        var lines = [];
        descendants(doc.documentElement, 'sp').forEach(function (sp) {
            var ph = descendants(sp, 'ph')[0];
            if (!ph || ph.getAttribute('type') !== 'body') return;
            descendants(sp, 'p').forEach(function (p) {
                var text = '';
                for (var n = p.firstElementChild; n; n = n.nextElementSibling) {
                    if (n.localName === 'r' || n.localName === 'fld') text += descendants(n, 't').map(function (t) { return t.textContent; }).join('');
                    if (n.localName === 'br') text += '\n';
                }
                lines.push(text);
            });
        });
        return lines.join('\n').replace(/\n{3,}/g, '\n\n').trim();
    }

    function parseDeckModel(buffer) {
        var zip = new JSZip(buffer);
        var fonts = {};
        ['ppt/theme/theme1.xml'].concat(Object.keys(zip.files).filter(function (n) { return /^ppt\/(slides|slideLayouts|slideMasters)\/[^/]+\.xml$/.test(n); })).forEach(function (part) {
            var entry = zip.file(part);
            if (!entry) return;
            (entry.asText().match(/typeface="([^"]{1,60})"/g) || []).forEach(function (m) { fonts[m.slice(10, -1)] = true; });
        });
        deckFonts = Object.keys(fonts);
        return slideOrder(zip).map(function (part) {
            var doc = readXml(zip, part);
            if (!doc) return { hidden: false, notes: '', transition: null, builds: [] };
            return {
                hidden: doc.documentElement.getAttribute('show') === '0',
                notes: parseNotes(zip, part),
                transition: parseTransition(doc),
                builds: parseBuilds(doc)
            };
        });
    }

    // Opt-in (pptx.google_fonts): fonts the deck names but does not embed are requested from
    // Google Fonts. Names are validated; common system fonts and theme references are skipped.
    var GOOGLE_FONTS = @json((bool) config('laravel-file-viewer.pptx.google_fonts', false));
    var SYSTEM_FONTS = /^(calibri|calibri light|cambria|cambria math|arial|arial black|arial narrow|helvetica|helvetica neue|times|times new roman|georgia|verdana|tahoma|trebuchet ms|segoe ui|segoe ui light|segoe ui semibold|segoe script|courier|courier new|consolas|aptos|aptos display|aptos narrow|candara|corbel|constantia|franklin gothic|garamond|gill sans|impact|lucida|symbol|wingdings|webdings|century gothic|book antiqua|palatino|palatino linotype|system-ui|sans-serif|serif|monospace)$/i;
    function loadGoogleFonts() {
        var names = deckFonts.filter(function (name) {
            return /^[A-Za-z][A-Za-z0-9 ]{0,39}$/.test(name) && !SYSTEM_FONTS.test(name) && !embeddedAliases[name.toLowerCase()];
        }).slice(0, 16);
        var loads = names.map(function (name) {
            return new Promise(function (resolve) {
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(name).replace(/%20/g, '+') + '&display=swap';
                link.referrerPolicy = 'no-referrer';
                link.onload = link.onerror = function () { resolve(); };
                document.head.appendChild(link);
            });
        });
        var timeout = new Promise(function (resolve) { setTimeout(resolve, 4000); });
        return Promise.race([Promise.all(loads), timeout]).then(function () { return document.fonts && document.fonts.ready; });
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

    function buildDeck() {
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
            if (model[i] && model[i].hidden) {
                btn.classList.add('is-hidden-slide');
                btn.title = @json(__('Hidden slide: skipped in the slideshow'));
            }
            btn._fill = function () {
                thumbFrame.textContent = '';
                thumbFrame.appendChild(cloneForThumb(slide, thumbScale));
                if (model[i] && model[i].hidden) thumbFrame.appendChild(hiddenBadge());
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
        UI.meta('slides', found.length + ' ' + window.FileViewerUI.plural(found.length, @json(__('one: slide|other: slides'))));
        if (model.length !== found.length) model = []; // could not match the file's slides: no extras
        if (model.some(function (m) { return m && m.notes; })) {
            notesBtn.hidden = false;
            var savedNotes = null;
            try { savedNotes = localStorage.getItem(NOTES_KEY); } catch (e) {}
            if (savedNotes === '1') setNotes(true, false);
        }
        var hiddenCount = model.filter(function (m) { return m && m.hidden; }).length;
        if (hiddenCount) UI.meta('hidden', hiddenCount + ' ' + @json(__('hidden')));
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
            requestAnimationFrame(function () { setTimeout(buildDeck, 50); });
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
        try { model = parseDeckModel(buffer); } catch (e) { model = []; }
        if (GOOGLE_FONTS) {
            var embedded = fontsReadyPromise;
            fontsReadyPromise = Promise.all([embedded, loadGoogleFonts()]).then(function (r) { return r[0]; });
        }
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
            case 'prev': advance(-1); break;
            case 'next': advance(1); break;
            case 'notes': setNotes(notesPanel.hidden, true); break;
            case 'grid': setGrid(grid.hidden); break;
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
        if (app.classList.contains('is-presenting') && !event.target.closest('a, video, audio, button')) advance(1);
    });

    // Horizontal swipe changes slides on touch screens (only when the slide is not zoomed in).
    var touchStart = null;
    deck.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') touchStart = { x: e.clientX, y: e.clientY }; });
    deck.addEventListener('pointerup', function (e) {
        if (!touchStart || zoomIndex !== 0) { touchStart = null; return; }
        var dx = e.clientX - touchStart.x, dy = e.clientY - touchStart.y;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) advance(dx < 0 ? 1 : -1);
        touchStart = null;
    });

    app.addEventListener('mousemove', function () { if (app.classList.contains('is-presenting')) pokeChrome(); });
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);

    var next = function () { if (!grid.hidden) return; advance(1); };
    var prev = function () { if (!grid.hidden) return; advance(-1); };
    UI.keys({
        ArrowRight: next, ArrowDown: next, PageDown: next, ' ': next,
        ArrowLeft: prev, ArrowUp: prev, PageUp: prev,
        Home: function () { go(0); },
        End: function () { go(slides.length - 1); },
        '+': function () { zoom(1); }, '=': function () { zoom(1); },
        '-': function () { zoom(-1); }, '0': function () { zoomIndex = 0; layout(); },
        p: present, P: present,
        g: function () { if (!isPresenting()) setGrid(grid.hidden); },
        n: function () { if (!notesBtn.hidden && !isPresenting()) setNotes(notesPanel.hidden, true); },
        Escape: function () { if (!grid.hidden) setGrid(false); }
    });

    var resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(layout, 80);
    });
})();
</script>
@endpush
