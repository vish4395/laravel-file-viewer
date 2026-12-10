@extends('laravel-file-viewer::layouts.blank_app_no_logo', ['page_title' => $title ?? __('Gallery')])

@push('styles')
<style>
    .fv-gallery-list { width: 260px; gap: 2px; padding: 8px 8px 24px; }
    .fv-gallery-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: none; color: var(--fv-text); font: 13px/1.35 var(--fv-font); text-align: start; cursor: pointer; }
    .fv-gallery-item:hover { background: var(--fv-hover, rgba(127,127,127,.12)); }
    .fv-gallery-item:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: -2px; }
    .fv-gallery-item[aria-current="true"] { background: color-mix(in srgb, var(--fv-accent) 16%, transparent); font-weight: 600; }
    .fv-gallery-item i { flex: 0 0 18px; color: var(--fv-muted); text-align: center; }
    .fv-gallery-thumb { flex: 0 0 40px; width: 40px; height: 30px; display: grid; place-items: center; border-radius: 5px; overflow: hidden; background: var(--fv-surface-2); }
    .fv-gallery-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .fv-gallery-item span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .fv-gallery-frame { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; background: var(--fv-bg); }
    .fv-gallery-count { font-variant-numeric: tabular-nums; }
</style>
@endpush

@section('content')
<div class="fv-app">
    <header class="fv-header">
        <div class="fv-badge" data-kind="file" aria-hidden="true"><i class="fa-solid fa-images"></i></div>
        <div class="fv-heading">
            <h1 class="fv-title" id="fv-gallery-title">{{ $items[0]['name'] }}</h1>
            <p class="fv-meta"><span>{{ $title ?? __('Gallery') }}</span><span class="fv-gallery-count" id="fv-gallery-count" aria-live="polite">1 / {{ count($items) }}</span></p>
        </div>
        <nav class="fv-actions" aria-label="{{ __('Gallery navigation') }}">
            <button type="button" class="fv-btn" data-gallery="list" aria-label="{{ __('Files') }}" data-tip="{{ __('Files') }}" aria-controls="fv-gallery-list" aria-pressed="true"><i class="fa-solid fa-list" aria-hidden="true"></i></button>
            <button type="button" class="fv-btn" data-gallery="prev" aria-label="{{ __('Previous file') }}" data-tip="{{ __('Previous file') }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
            <button type="button" class="fv-btn" data-gallery="next" aria-label="{{ __('Next file') }}" data-tip="{{ __('Next file') }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
            @if (config('laravel-file-viewer.ui.theme_switcher', true))
                <button type="button" class="fv-btn" data-fv-action="theme" aria-label="{{ __('Theme') }}" data-tip="{{ __('Theme') }}"><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i></button>
            @endif
        </nav>
    </header>

    <main class="fv-main">
        <nav class="fv-sidebar fv-gallery-list" id="fv-gallery-list" aria-label="{{ __('Files') }}">
            @foreach ($items as $i => $item)
                <button type="button" class="fv-gallery-item" data-index="{{ $i }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}" title="{{ $item['name'] }}">
                    <span class="fv-gallery-thumb" aria-hidden="true">
                        @if (! empty($item['thumbnail']))
                            {{-- Lazy; replaced by the type icon when no thumbnail can be made (404). --}}
                            <img src="{{ $item['thumbnail'] }}" alt="" loading="lazy" decoding="async" width="40" height="30"
                                 onerror="this.replaceWith(Object.assign(document.createElement('i'), { className: {{ \Illuminate\Support\Js::from($item['iconClass']) }} }))">
                        @else
                            <i class="{{ $item['iconClass'] }}"></i>
                        @endif
                    </span><span>{{ $item['name'] }}</span>
                </button>
            @endforeach
        </nav>
        <div class="fv-stage">
            <iframe class="fv-gallery-frame" id="fv-gallery-frame" src="{{ $items[0]['url'] }}" title="{{ $items[0]['name'] }}" allow="fullscreen"></iframe>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var UI = window.FileViewerUI;
    var items = @json(array_map(fn ($i) => ['name' => $i['name'], 'url' => $i['url']], $items));
    var frame = document.getElementById('fv-gallery-frame');
    var list = document.getElementById('fv-gallery-list');
    var buttons = list.querySelectorAll('.fv-gallery-item');
    var title = document.getElementById('fv-gallery-title');
    var count = document.getElementById('fv-gallery-count');
    var prev = document.querySelector('[data-gallery="prev"]');
    var next = document.querySelector('[data-gallery="next"]');
    var current = 0;

    function go(index) {
        if (index < 0 || index >= items.length || index === current) return;
        buttons[current].setAttribute('aria-current', 'false');
        current = index;
        buttons[current].setAttribute('aria-current', 'true');
        frame.src = items[current].url;
        frame.title = items[current].name;
        title.textContent = items[current].name;
        count.textContent = (current + 1) + ' / ' + items.length;
        UI.scrollWithin(list, buttons[current]);
        sync();
        UI.emit('file-change', { index: current, total: items.length, name: items[current].name });
    }

    function sync() {
        prev.disabled = current === 0;
        next.disabled = current === items.length - 1;
    }

    list.addEventListener('click', function (e) {
        var b = e.target.closest('.fv-gallery-item');
        if (b) go(Number(b.getAttribute('data-index')));
    });
    prev.addEventListener('click', function () { go(current - 1); });
    next.addEventListener('click', function () { go(current + 1); });
    document.querySelector('[data-gallery="list"]').addEventListener('click', function () {
        list.hidden = !list.hidden;
        this.setAttribute('aria-pressed', list.hidden ? 'false' : 'true');
    });
    if (window.innerWidth < 900) { list.hidden = true; document.querySelector('[data-gallery="list"]').setAttribute('aria-pressed', 'false'); }

    // Arrow keys work while focus is on the gallery page; inside a file they belong to its viewer.
    // Alt+←/→ (or [ and ]) switch files from anywhere, including inside the file.
    function onKey(e) {
        var t = e.target, typing = t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
        if (typing) return;
        var inGallery = e.currentTarget === document;
        if ((e.altKey && e.key === 'ArrowLeft') || e.key === '[' || (inGallery && !e.altKey && e.key === 'ArrowLeft')) { e.preventDefault(); go(current - 1); }
        if ((e.altKey && e.key === 'ArrowRight') || e.key === ']' || (inGallery && !e.altKey && e.key === 'ArrowRight')) { e.preventDefault(); go(current + 1); }
    }
    document.addEventListener('keydown', onKey);

    // A horizontal swipe switches files on touch screens, on the gallery page and inside the file,
    // unless the touch belongs to the viewer: slides (which swipe themselves), 3D and maps (drag),
    // a zoomed-in image, anything that scrolls sideways, form fields, or a pinch-zoomed page.
    var rtl = document.documentElement.dir === 'rtl';
    function ownsGesture(target, doc) {
        if (!target || !target.closest) return false;
        if (target.closest('#fv-pptx-deck, canvas, .leaflet-container, input, textarea, select, [contenteditable]')) return true;
        var box = target.closest('.viewer-container');
        var img = box && box.querySelector('.viewer-canvas img');
        if (img) {
            var a = img.getBoundingClientRect(), b = box.getBoundingClientRect();
            if (a.width > b.width + 2 || a.height > b.height + 2) return true;
        }
        for (var n = target; n && n !== doc.documentElement; n = n.parentElement) {
            if (n.scrollWidth > n.clientWidth + 2) {
                var overflow = (doc.defaultView || window).getComputedStyle(n).overflowX;
                if (overflow === 'auto' || overflow === 'scroll') return true;
            }
        }
        return false;
    }
    function watchSwipes(doc) {
        var start = null;
        var win = doc.defaultView || window;
        doc.addEventListener('touchstart', function (e) {
            start = null;
            if (e.touches.length !== 1 || (win.visualViewport && win.visualViewport.scale > 1.05) || ownsGesture(e.target, doc)) return;
            start = { x: e.touches[0].clientX, y: e.touches[0].clientY, t: Date.now() };
        }, { passive: true });
        doc.addEventListener('touchmove', function (e) { if (e.touches.length > 1) start = null; }, { passive: true });
        doc.addEventListener('touchcancel', function () { start = null; }, { passive: true });
        doc.addEventListener('touchend', function (e) {
            if (!start) return;
            var p = e.changedTouches[0], dx = p.clientX - start.x, dy = p.clientY - start.y, quick = Date.now() - start.t < 700;
            start = null;
            if (quick && Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) go(current + (dx < 0 ? 1 : -1) * (rtl ? -1 : 1));
        }, { passive: true });
    }
    watchSwipes(document);

    frame.addEventListener('load', function () {
        try {
            frame.contentDocument.addEventListener('keydown', onKey);
            watchSwipes(frame.contentDocument);
        } catch (err) { /* cross-origin file */ }
    });
    sync();
})();
</script>
@endpush
