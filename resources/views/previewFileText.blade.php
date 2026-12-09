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
@endpush
