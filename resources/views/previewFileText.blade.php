<?php
$page_title   = $fileName;
$themes = [
    'auto'                 => __('Auto (match theme)'),
    'prism'                => 'Default (Light)',
    'prism-coy'            => 'Coy',
    'prism-solarizedlight' => 'Solarized Light',
    'prism-funky'          => 'Funky',
    'prism-dark'           => 'Dark',
    'prism-okaidia'        => 'Okaidia',
    'prism-twilight'       => 'Twilight',
    'prism-tomorrow'       => 'Tomorrow Night',
    'prism-atom-dark'      => 'Atom Dark',
    'prism-dracula'        => 'Dracula',
    'prism-material-dark'  => 'Material Dark',
    'prism-nord'           => 'Nord',
    'prism-one-dark'       => 'One Dark',
    'prism-vsc-dark-plus'  => 'VS Code Dark+',
];
$defaultTheme = config('laravel-file-viewer.code_theme', 'auto');
if (! isset($themes[$defaultTheme])) {
    $defaultTheme = 'auto';
}
// Server-side guess for the first paint; the script corrects 'auto' for the system theme.
$initialCss = $defaultTheme === 'auto'
    ? (config('laravel-file-viewer.ui.theme') === 'dark' ? 'prism-tomorrow' : 'prism')
    : $defaultTheme;
$codeExtension = $extension ?? strtolower(pathinfo((string) parse_url($fileUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
$isMarkdown = in_array($codeExtension, ['md', 'markdown'], true);
?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<link id="prism-theme-css"
      rel="stylesheet"
      href="{{ asset('vendor/laravel-file-viewer/prism/themes/' . $initialCss . '.min.css') }}"
      data-base-url="{{ asset('vendor/laravel-file-viewer/prism/themes/') }}"
      data-code-theme="{{ $defaultTheme }}">
<style>
    .fv-code-bar { display: flex; align-items: center; gap: 6px; height: 44px; padding: 0 8px 0 14px; border-bottom: 1px solid var(--fv-border); background: var(--fv-surface); flex-shrink: 0; }
    .fv-code-lang { font: 600 11px/1 var(--fv-mono); letter-spacing: .04em; padding: 5px 8px; border-radius: 6px; background: var(--fv-surface-2); color: var(--fv-muted); }
    .fv-code-info { font-size: 12px; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-code-tools { margin-left: auto; display: flex; align-items: center; gap: 2px; }
    .fv-code-tools .fv-btn { height: 32px; min-width: 32px; font-size: 12.5px; }
    .fv-code-tools .fv-btn[aria-pressed="true"] { background: var(--fv-surface-3); color: var(--fv-text); }
    .fv-select { height: 32px; padding: 0 28px 0 10px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%2394a3b8'/%3E%3C/svg%3E") no-repeat right 10px center; -webkit-appearance: none; appearance: none; color: var(--fv-text); font: 12.5px var(--fv-font); cursor: pointer; max-width: 170px; }
    .fv-code-scroll { position: absolute; inset: 44px 0 0 0; overflow: auto; display: flex; align-items: flex-start; }
    .fv-code-gutter { position: sticky; left: 0; z-index: 1; flex-shrink: 0; margin: 0; padding: 16px 12px 16px 16px; text-align: right; font: 13px/1.6 var(--fv-mono); color: var(--fv-muted); opacity: .6; user-select: none; white-space: pre; min-height: 100%; box-sizing: border-box; }
    .fv-code-scroll pre[class*="language-"] { flex: 1; margin: 0 !important; padding: 16px 20px 16px 8px !important; border-radius: 0 !important; font: 13px/1.6 var(--fv-mono) !important; min-height: 100%; box-sizing: border-box; overflow: visible !important; text-shadow: none !important; tab-size: 4; }
    .fv-code-scroll pre code { font: inherit !important; }
    .fv-code-scroll.is-wrapped pre[class*="language-"] { white-space: pre-wrap !important; word-break: break-word; }
    .fv-code-scroll.is-wrapped .fv-code-gutter { display: none; }
    /* Auto theme blends into the viewer surface in both light and dark mode. */
    .fv-code-scroll.is-auto pre[class*="language-"] { background: var(--fv-surface) !important; }
    .fv-code-scroll.is-wrapped pre[class*="language-"] { padding-left: 20px !important; }
    @media (max-width: 640px) { .fv-code-info, .fv-code-theme-label { display: none; } }
@if ($isMarkdown)
    /* Markdown: code / split / preview modes */
    .fv-seg { display: inline-flex; padding: 3px; gap: 2px; border-radius: 9px; background: var(--fv-surface-2); margin-right: 6px; }
    .fv-seg button { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 10px; border: 0; border-radius: 7px; background: transparent; color: var(--fv-muted); font: 500 12.5px var(--fv-font); cursor: pointer; position: relative; }
    .fv-seg button:hover { color: var(--fv-text); }
    .fv-seg button[aria-checked="true"] { background: var(--fv-surface); color: var(--fv-text); box-shadow: 0 1px 2px rgba(16, 24, 40, .12); }
    .fv-seg button:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    .fv-md-preview { position: absolute; inset: 44px 0 0 0; overflow: auto; overscroll-behavior: contain; background: var(--fv-surface); }
    #fv-code-stage.md-split .fv-code-scroll { right: 50%; border-right: 1px solid var(--fv-border); }
    #fv-code-stage.md-split .fv-md-preview { left: 50%; }
    #fv-code-stage.md-preview .fv-code-scroll { display: none; }
    #fv-code-stage.md-code .fv-md-preview { display: none; }
    #fv-code-stage.md-preview #wrap-btn { display: none; }
    .fv-md-notice { display: flex; align-items: center; gap: 10px; max-width: 780px; margin: 16px max(16px, calc((100% - 780px) / 2)) 0; padding: 8px 12px; border-radius: 10px; background: color-mix(in srgb, #f59e0b 12%, transparent); color: var(--fv-text); font-size: 13px; box-sizing: border-box; }
    .fv-md-notice .fv-btn { height: 28px; margin-left: auto; }
    @media (max-width: 760px) { .fv-seg [data-md="split"] { display: none; } .fv-seg span { display: none; } }

    /* Rendered Markdown typography */
    .fv-md { max-width: 860px; margin: 0 auto; padding: 28px 40px 64px; color: var(--fv-text); font: 15.5px/1.7 var(--fv-font); word-wrap: break-word; box-sizing: border-box; }
    @media (max-width: 760px) { .fv-md { padding: 20px 18px 48px; } }
    .fv-md > :first-child { margin-top: 0 !important; }
    .fv-md h1, .fv-md h2, .fv-md h3, .fv-md h4, .fv-md h5, .fv-md h6 { margin: 1.6em 0 .6em; line-height: 1.25; font-weight: 650; letter-spacing: -.01em; scroll-margin-top: 16px; }
    .fv-md h1 { font-size: 2em; padding-bottom: .3em; border-bottom: 1px solid var(--fv-border); letter-spacing: -.02em; }
    .fv-md h2 { font-size: 1.5em; padding-bottom: .3em; border-bottom: 1px solid var(--fv-border); }
    .fv-md h3 { font-size: 1.25em; } .fv-md h4 { font-size: 1.05em; } .fv-md h5, .fv-md h6 { font-size: .95em; color: var(--fv-muted); }
    .fv-md p, .fv-md ul, .fv-md ol, .fv-md blockquote, .fv-md table, .fv-md pre, .fv-md details { margin: 0 0 1em; }
    .fv-md ul, .fv-md ol { padding-left: 1.6em; }
    .fv-md ul { list-style: disc; } .fv-md ol { list-style: decimal; } .fv-md ul ul { list-style: circle; } .fv-md ul ul ul { list-style: square; }
    .fv-md li + li { margin-top: .25em; }
    .fv-md li > ul, .fv-md li > ol { margin: .25em 0 0; }
    .fv-md li:has(> input[type="checkbox"]) { list-style: none; margin-left: -1.4em; }
    .fv-md input[type="checkbox"] { margin: 0 .5em 0 0; vertical-align: -1px; accent-color: var(--fv-accent); }
    .fv-md a { color: var(--fv-accent); text-decoration: underline; text-underline-offset: 2px; text-decoration-thickness: 1px; }
    .fv-md a:hover { text-decoration-thickness: 2px; }
    .fv-md a:not([href]) { color: inherit; text-decoration: none; }
    :root[data-fv-theme="dark"] .fv-md a[href] { color: color-mix(in srgb, var(--fv-accent) 55%, #fff); }
    @media (prefers-color-scheme: dark) { :root[data-fv-theme="system"] .fv-md a[href] { color: color-mix(in srgb, var(--fv-accent) 55%, #fff); } }
    .fv-md blockquote { padding: .2em 1em; color: var(--fv-muted); border-left: 4px solid var(--fv-surface-3); }
    .fv-md blockquote > :last-child { margin-bottom: 0; }
    .fv-md hr { height: 1px; margin: 2em 0; border: 0; background: var(--fv-border); }
    .fv-md img { max-width: 100%; height: auto; border-radius: 6px; }
    .fv-md :not(pre) > code { padding: .15em .4em; border-radius: 6px; background: var(--fv-surface-2); font: .875em var(--fv-mono); }
    .fv-md pre[class*="language-"], .fv-md pre { padding: 14px 16px !important; border-radius: 10px !important; font: 13px/1.6 var(--fv-mono) !important; overflow: auto !important; text-shadow: none !important; }
    .fv-md pre:not([class*="language-"]) { background: var(--fv-surface-2); }
    .fv-md.is-auto pre[class*="language-"] { background: var(--fv-surface-2) !important; }
    .fv-md pre code { font: inherit !important; background: none; padding: 0; }
    .fv-md table { display: block; width: max-content; max-width: 100%; overflow: auto; border-collapse: collapse; font-size: 14px; }
    .fv-md th, .fv-md td { padding: 7px 13px; border: 1px solid var(--fv-border); }
    .fv-md th { background: var(--fv-surface-2); font-weight: 600; text-align: left; }
    .fv-md tr:nth-child(2n) td { background: color-mix(in srgb, var(--fv-surface-2) 50%, transparent); }
    .fv-md kbd { padding: .1em .45em; border: 1px solid var(--fv-border); border-bottom-width: 2px; border-radius: 5px; font: .85em var(--fv-mono); background: var(--fv-surface-2); }
    .fv-md .fv-md-img-blocked { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border: 1px dashed var(--fv-border); border-radius: 8px; color: var(--fv-muted); font-size: 13px; }
@endif
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-code-stage" style="background:var(--fv-surface)">
            <div class="fv-code-bar" id="fv-code-bar" hidden>
                <span class="fv-code-lang" id="lang-badge"></span>
                <span class="fv-code-info" id="fv-code-info"></span>
                <div class="fv-code-tools">
                    @if ($isMarkdown)
                        <div class="fv-seg" role="radiogroup" aria-label="{{ __('View mode') }}" id="fv-md-modes">
                            <button type="button" role="radio" data-md="code" aria-checked="false" data-tip="{{ __('Source (M)') }}"><i class="fa-solid fa-code" aria-hidden="true"></i><span>{{ __('Code') }}</span></button>
                            <button type="button" role="radio" data-md="split" aria-checked="false" data-tip="{{ __('Side by side (M)') }}"><i class="fa-solid fa-table-columns" aria-hidden="true"></i><span>{{ __('Split') }}</span></button>
                            <button type="button" role="radio" data-md="preview" aria-checked="false" data-tip="{{ __('Rendered preview (M)') }}"><i class="fa-solid fa-eye" aria-hidden="true"></i><span>{{ __('Preview') }}</span></button>
                        </div>
                    @endif
                    <button type="button" id="format-btn" class="fv-btn" hidden aria-pressed="false">
                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i><span class="fv-hide-sm">{{ __('Format') }}</span>
                    </button>
                    <button type="button" id="wrap-btn" class="fv-btn" aria-pressed="false" aria-label="{{ __('Wrap lines') }}" data-tip="{{ __('Wrap lines (W)') }}">
                        <i class="fa-solid fa-paragraph" aria-hidden="true"></i>
                    </button>
                    <button type="button" id="copy-btn" class="fv-btn" aria-label="{{ __('Copy contents') }}" data-tip="{{ __('Copy contents') }}">
                        <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    </button>
                    <span class="fv-divider" aria-hidden="true"></span>
                    <label class="fv-sr-only" for="theme-select">{{ __('Syntax theme') }}</label>
                    <select id="theme-select" class="fv-select" title="{{ __('Syntax theme') }}">
                        @foreach($themes as $value => $label)
                            <option value="{{ $value }}" {{ $value === $defaultTheme ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="fv-code-scroll" id="fv-code-scroll" hidden>
                <pre class="fv-code-gutter" id="fv-code-gutter" aria-hidden="true"></pre>
                <pre id="text-preview" class="language-plaintext" tabindex="0"><code></code></pre>
            </div>
            @if ($isMarkdown)
                <div class="fv-md-preview" id="fv-md-preview" hidden tabindex="0" aria-label="{{ __('Rendered Markdown') }}">
                    <div class="fv-md-notice" id="fv-md-notice" hidden>
                        <i class="fa-solid fa-image" aria-hidden="true"></i>
                        <span id="fv-md-notice-text"></span>
                        <button type="button" class="fv-btn fv-btn--outline" id="fv-md-show-images">{{ __('Show images') }}</button>
                    </div>
                    <article class="fv-md" id="fv-md-body"></article>
                </div>
            @endif
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/prism/prism.min.js') }}" data-manual></script>
<script src="{{ asset('vendor/laravel-file-viewer/prism/prism-autoloader.min.js') }}"
        data-autoloader-path="{{ asset('vendor/laravel-file-viewer/prism/components/') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/jsbeautify/beautify.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/jsbeautify/beautify-html.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/jsbeautify/beautify-css.min.js') }}"></script>
@if ($isMarkdown)
<script src="{{ asset('vendor/laravel-file-viewer/marked/lib/marked.umd.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/dompurify/dist/purify.min.js') }}"></script>
@endif
<script>
(function () {
    var UI          = window.FileViewerUI;
    var LS_KEY      = 'lfv_code_theme';
    var WRAP_KEY    = 'lfv_code_wrap';
    var FORMATTABLE = { json: true, js: true, html: true, htm: true, css: true, xml: true };
    var BEAUTIFY_OPTS = { indent_size: 2, wrap_line_length: 120, end_with_newline: true };
    var HIGHLIGHT_LIMIT = 1024 * 1024; // larger files are shown as plain text so the page stays responsive

    var ext       = @json($codeExtension);
    // File extension -> Prism language id. Anything else is shown as plain text.
    var LANGUAGES = {
        txt: 'plaintext', text: 'plaintext', log: 'log', md: 'markdown', markdown: 'markdown',
        htm: 'html', html: 'html', xml: 'xml', svg: 'xml', vue: 'markup', mjs: 'javascript', cjs: 'javascript',
        js: 'javascript', jsx: 'jsx', ts: 'typescript', tsx: 'tsx', json: 'json', yml: 'yaml', yaml: 'yaml',
        toml: 'toml', ini: 'ini', conf: 'ini', properties: 'properties', py: 'python', rb: 'ruby', rs: 'rust',
        kt: 'kotlin', cs: 'csharp', h: 'c', hpp: 'cpp', sh: 'bash', bash: 'bash', ps1: 'powershell',
        php: 'php', sql: 'sql', css: 'css', scss: 'scss', less: 'less', go: 'go', java: 'java',
        swift: 'swift', c: 'c', cpp: 'cpp', lua: 'lua', dart: 'dart', scala: 'scala', pl: 'perl',
        r: 'r', dockerfile: 'docker', graphql: 'graphql', diff: 'diff', patch: 'diff'
    };
    var language  = Object.prototype.hasOwnProperty.call(LANGUAGES, ext) ? LANGUAGES[ext] : 'plaintext';
    var stage     = document.getElementById('fv-code-stage');
    var scroller  = document.getElementById('fv-code-scroll');
    var pre       = document.getElementById('text-preview');
    var gutter    = document.getElementById('fv-code-gutter');
    var bar       = document.getElementById('fv-code-bar');
    var btn       = document.getElementById('format-btn');
    var wrapBtn   = document.getElementById('wrap-btn');
    var copyBtn   = document.getElementById('copy-btn');
    var badge     = document.getElementById('lang-badge');
    var info      = document.getElementById('fv-code-info');
    var select    = document.getElementById('theme-select');
    var themeLink = document.getElementById('prism-theme-css');
    var baseUrl   = themeLink.dataset.baseUrl.replace(/\/$/, '');
    var downloadUrl = @json($downloadUrl ?? $fileUrl);

    var rawText = '', shownText = '', formatted = false, choice = select.value;

    UI.state(stage, 'loading', { title: @json(__('Loading file…')) });

    // ── Theme ──────────────────────────────────────────────────────────────
    function resolve(name) { return name === 'auto' ? (UI.isDark() ? 'prism-tomorrow' : 'prism') : name; }

    // The scroll area and line-number gutter take the syntax theme's own colours.
    function syncColours() {
        var cs = getComputedStyle(pre);
        scroller.style.background = cs.backgroundColor;
        gutter.style.color = cs.color;
    }
    themeLink.addEventListener('load', syncColours);

    function applyTheme(name, persist) {
        choice = name;
        scroller.classList.toggle('is-auto', name === 'auto');
        var mdBody = document.getElementById('fv-md-body');
        if (mdBody) mdBody.classList.toggle('is-auto', name === 'auto');
        themeLink.href = baseUrl + '/' + resolve(name) + '.min.css';
        select.value = name;
        if (persist) { try { localStorage.setItem(LS_KEY, name); } catch (e) {} }
    }

    var saved = null;
    try { saved = localStorage.getItem(LS_KEY); } catch (e) {}
    if (saved && Array.prototype.some.call(select.options, function (o) { return o.value === saved; })) choice = saved;
    applyTheme(choice, false);

    select.addEventListener('change', function () { applyTheme(this.value, true); });
    document.addEventListener('fv:theme', function () { if (choice === 'auto') applyTheme('auto', false); });

    // ── Rendering ─────────────────────────────────────────────────────────
    function applyText(text) {
        shownText = text;
        var code = pre.querySelector('code');
        var lang = text.length > HIGHLIGHT_LIMIT ? 'plaintext' : language;
        pre.className = 'language-' + lang;
        code.className = 'language-' + lang;
        code.textContent = text;
        var lines = text.length ? text.split('\n').length - (text.endsWith('\n') ? 1 : 0) : 0;
        var nums = [];
        for (var i = 1; i <= Math.max(lines, 1); i++) nums.push(i);
        gutter.textContent = nums.join('\n');
        info.textContent = lines.toLocaleString() + ' ' + (lines === 1 ? @json(__('line')) : @json(__('lines')));
        if (lang !== 'plaintext') Prism.highlightElement(code);
    }

    function formatText(text) {
        try {
            if (ext === 'json') { return JSON.stringify(JSON.parse(text), null, 2); }
            if (ext === 'js')   { return js_beautify(text, BEAUTIFY_OPTS); }
            if (ext === 'html' || ext === 'htm' || ext === 'xml') { return html_beautify(text, BEAUTIFY_OPTS); }
            if (ext === 'css') { return css_beautify(text, BEAUTIFY_OPTS); }
        } catch (e) {}
        return text;
    }

    btn.addEventListener('click', function () {
        formatted = !formatted;
        applyText(formatted ? formatText(rawText) : rawText);
        btn.setAttribute('aria-pressed', formatted ? 'true' : 'false');
        btn.querySelector('span').textContent = formatted ? @json(__('Raw')) : @json(__('Format'));
    });

    function setWrap(on, persist) {
        scroller.classList.toggle('is-wrapped', on);
        wrapBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (persist) { try { localStorage.setItem(WRAP_KEY, on ? '1' : '0'); } catch (e) {} }
    }
    var savedWrap = null;
    try { savedWrap = localStorage.getItem(WRAP_KEY); } catch (e) {}
    setWrap(savedWrap === null ? (language === 'plaintext' || language === 'markdown' || language === 'log') : savedWrap === '1', false);
    wrapBtn.addEventListener('click', function () { setWrap(!scroller.classList.contains('is-wrapped'), true); });

    copyBtn.addEventListener('click', function () {
        var done = function () { UI.toast(@json(__('Copied to clipboard'))); };
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(shownText).then(done, function () { UI.toast(@json(__('Could not copy'))); });
        else UI.toast(@json(__('Copy is only available on secure (https) pages')));
    });

    UI.keys({ w: function () { wrapBtn.click(); } });

    // ── Fetch ──────────────────────────────────────────────────────────────
    fetch(@json($fileUrl))
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function (text) {
            rawText = text;
            applyText(text);
            badge.textContent = (ext || 'txt').toUpperCase();
            if (FORMATTABLE[ext] && text.length <= HIGHLIGHT_LIMIT) btn.hidden = false;
            UI.state(stage, false);
            bar.hidden = false;
            scroller.hidden = false;
            syncColours();
            if (window.FileViewerMarkdown) window.FileViewerMarkdown(text);
        })
        .catch(function () {
            UI.state(stage, 'error', {
                title: @json(__('This file could not be displayed')),
                text: @json(__('The file could not be loaded. You can still download it.')),
                retry: function () { window.location.reload(); },
                download: downloadUrl
            });
        });
})();
</script>
@if ($isMarkdown)
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-code-stage');
    var code = document.getElementById('fv-code-scroll');
    var pane = document.getElementById('fv-md-preview');
    var body = document.getElementById('fv-md-body');
    var modes = document.getElementById('fv-md-modes');
    var notice = document.getElementById('fv-md-notice');
    var noticeText = document.getElementById('fv-md-notice-text');
    var showImages = document.getElementById('fv-md-show-images');
    var MODE_KEY = 'lfv_md_mode';
    var RENDER_LIMIT = 2 * 1024 * 1024;
    var ORDER = ['code', 'split', 'preview'];
    var t = {
        blocked: @json(__(':n remote image(s) blocked to protect your privacy.')),
        image: @json(__('Image')),
        tooBig: @json(__('This file is too large to render. Showing the source.'))
    };

    // ── Sanitizing ────────────────────────────────────────────────────────
    // DOMPurify removes scripts, event handlers and javascript: URLs. These extra rules keep the
    // preview passive: no inline styles (overlays), no forms, links open outside the viewer,
    // remote images wait for the user's consent, and relative URLs (meaningless here) are dropped.
    var PURIFY = {
        USE_PROFILE: { html: true },
        FORBID_TAGS: ['style', 'form', 'button', 'textarea', 'select', 'option', 'iframe', 'object', 'embed', 'link', 'meta', 'base',
            'video', 'audio', 'source', 'track', 'picture', 'svg', 'math', 'portal', 'frame', 'frameset'],
        FORBID_ATTR: ['style', 'srcset', 'action', 'formaction', 'background', 'poster', 'xlink:href', 'ping', 'longdesc', 'cite'],
        ALLOW_DATA_ATTR: false
    };

    DOMPurify.addHook('afterSanitizeAttributes', function (node) {
        // Only links and images may carry a URL; anything else that could fetch a resource loses it.
        if (node.tagName !== 'A' && node.tagName !== 'IMG') {
            ['src', 'href', 'poster', 'data', 'srcset', 'background'].forEach(function (attr) { node.removeAttribute(attr); });
        }
        if (node.tagName === 'A') {
            var href = (node.getAttribute('href') || '').trim();
            if (/^#/.test(href)) {
                node.setAttribute('data-fv-anchor', decodeURIComponent(href.slice(1)));
            } else if (/^(https?:|mailto:)/i.test(href)) {
                node.setAttribute('target', '_blank');
                node.setAttribute('rel', 'noopener noreferrer nofollow');
            } else {
                node.removeAttribute('href');
            }
        }
        if (node.tagName === 'IMG') {
            var src = (node.getAttribute('src') || '').trim();
            if (/^https?:\/\//i.test(src)) {
                node.setAttribute('data-fv-src', src);
                node.removeAttribute('src');
            } else if (!/^data:image\/(png|jpe?g|gif|webp|avif);/i.test(src)) {
                node.removeAttribute('src');
                node.setAttribute('data-fv-missing', '1');
            }
            node.setAttribute('loading', 'lazy');
            node.setAttribute('referrerpolicy', 'no-referrer');
        }
        if (node.tagName === 'INPUT') {
            if (node.getAttribute('type') !== 'checkbox') node.remove();
            else node.setAttribute('disabled', '');
        }
    });

    function slug(text) {
        return 'md-' + text.toLowerCase().trim().replace(/[^\w\- ]+/g, '').replace(/\s+/g, '-');
    }

    function placeholder(img, blocked) {
        var chip = document.createElement('span');
        chip.className = 'fv-md-img-blocked';
        chip.setAttribute('data-fv-chip', '');
        var icon = document.createElement('i');
        icon.className = 'fa-regular fa-image';
        icon.setAttribute('aria-hidden', 'true');
        chip.appendChild(icon);
        chip.appendChild(document.createTextNode(img.getAttribute('alt') || t.image));
        if (blocked) chip.title = img.getAttribute('data-fv-src');
        img.style.display = 'none';
        img.parentNode.insertBefore(chip, img);
    }

    function render(text) {
        var html = window.marked.parse(text, { gfm: true, breaks: false, async: false });
        body.innerHTML = DOMPurify.sanitize(html, PURIFY);

        var used = {};
        body.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach(function (h) {
            var id = slug(h.textContent), n = used[id] || 0;
            used[id] = n + 1;
            h.id = n ? id + '-' + n : id;
        });

        var blocked = body.querySelectorAll('img[data-fv-src]');
        blocked.forEach(function (img) { placeholder(img, true); });
        body.querySelectorAll('img[data-fv-missing]').forEach(function (img) { placeholder(img, false); });
        if (blocked.length) {
            noticeText.textContent = t.blocked.replace(':n', blocked.length);
            notice.hidden = false;
        }

        if (window.Prism) Prism.highlightAllUnder(body);
    }

    showImages.addEventListener('click', function () {
        body.querySelectorAll('img[data-fv-src]').forEach(function (img) {
            var src = img.getAttribute('data-fv-src');
            if (!/^https?:\/\//i.test(src)) return;
            img.src = src;
            img.style.display = '';
            var chip = img.previousSibling;
            if (chip && chip.hasAttribute && chip.hasAttribute('data-fv-chip')) chip.remove();
        });
        notice.hidden = true;
    });

    body.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-fv-anchor]');
        if (!a) return;
        e.preventDefault();
        var target = document.getElementById(slug(a.getAttribute('data-fv-anchor'))) || document.getElementById(a.getAttribute('data-fv-anchor'));
        if (target && body.contains(target)) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // ── Modes ─────────────────────────────────────────────────────────────
    var mode = 'split';
    function setMode(next, persist) {
        if (window.innerWidth < 760 && next === 'split') next = 'preview';
        mode = next;
        ORDER.forEach(function (m) { stage.classList.toggle('md-' + m, m === mode); });
        modes.querySelectorAll('[data-md]').forEach(function (b) { b.setAttribute('aria-checked', b.getAttribute('data-md') === mode ? 'true' : 'false'); });
        if (persist) { try { localStorage.setItem(MODE_KEY, mode); } catch (e) {} }
    }

    modes.addEventListener('click', function (e) {
        var b = e.target.closest('[data-md]');
        if (b) setMode(b.getAttribute('data-md'), true);
    });
    modes.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        e.preventDefault();
        var visible = ORDER.filter(function (m) { return !(window.innerWidth < 760 && m === 'split'); });
        var i = visible.indexOf(mode) + (e.key === 'ArrowRight' ? 1 : -1);
        setMode(visible[(i + visible.length) % visible.length], true);
        modes.querySelector('[data-md="' + mode + '"]').focus();
    });
    UI.keys({
        m: function () {
            var visible = ORDER.filter(function (m) { return !(window.innerWidth < 760 && m === 'split'); });
            setMode(visible[(visible.indexOf(mode) + 1) % visible.length], true);
        }
    });

    // ── Scroll sync (split mode) ──────────────────────────────────────────
    var syncing = null;
    function sync(from, to) {
        from.addEventListener('scroll', function () {
            if (mode !== 'split' || syncing === to) return;
            syncing = from;
            var max = from.scrollHeight - from.clientHeight;
            to.scrollTop = max > 0 ? (from.scrollTop / max) * (to.scrollHeight - to.clientHeight) : 0;
            requestAnimationFrame(function () { syncing = null; });
        }, { passive: true });
    }
    sync(code, pane);
    sync(pane, code);

    window.FileViewerMarkdown = function (text) {
        if (text.length > RENDER_LIMIT) {
            modes.hidden = true;
            setMode('code', false);
            UI.toast(t.tooBig);
            return;
        }
        render(text);
        pane.hidden = false;
        var saved = null;
        try { saved = localStorage.getItem(MODE_KEY); } catch (e) {}
        setMode(ORDER.indexOf(saved) !== -1 ? saved : (window.innerWidth >= 1000 ? 'split' : 'preview'), false);
    };

    window.addEventListener('resize', function () { if (mode === 'split' && window.innerWidth < 760) setMode('preview', false); });
})();
</script>
@endif
@endpush
