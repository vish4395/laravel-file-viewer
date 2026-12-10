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
$isJson = $codeExtension === 'json';
$isXml = in_array($codeExtension, ['xml', 'xsd', 'xsl', 'xslt', 'rss', 'atom', 'wsdl', 'plist', 'kml', 'gpx'], true);
$isLog = $codeExtension === 'log';
// JSON and XML share the tree view.
$hasTree = $isJson || $isXml;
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
@if ($hasTree)
    /* JSON and XML: tree / code modes */
    .fv-seg { display: inline-flex; padding: 3px; gap: 2px; border-radius: 9px; background: var(--fv-surface-2); margin-right: 6px; }
    .fv-seg button { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 10px; border: 0; border-radius: 7px; background: transparent; color: var(--fv-muted); font: 500 12.5px var(--fv-font); cursor: pointer; }
    .fv-seg button:hover { color: var(--fv-text); }
    .fv-seg button[aria-checked="true"] { background: var(--fv-surface); color: var(--fv-text); box-shadow: 0 1px 2px rgba(16, 24, 40, .12); }
    .fv-seg button:focus-visible, .fv-json-row:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    #fv-code-stage.json-tree .fv-code-scroll { display: none; }
    #fv-code-stage.json-code .fv-json-pane { display: none; }
    #fv-code-stage.json-tree #wrap-btn, #fv-code-stage.json-tree #format-btn { display: none; }
    .fv-json-pane { position: absolute; inset: 44px 0 0 0; display: flex; flex-direction: column; background: var(--fv-surface); }
    .fv-json-bar { display: flex; align-items: center; gap: 6px; padding: 8px 12px; border-bottom: 1px solid var(--fv-border); flex-wrap: wrap; }
    .fv-json-bar .fv-btn { height: 30px; font-size: 12.5px; }
    .fv-json-search { position: relative; }
    .fv-json-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px; color: var(--fv-muted); }
    .fv-json-search input { width: 240px; height: 30px; padding: 0 10px 0 30px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
    .fv-json-search input:focus { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    .fv-json-count { font-size: 12px; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-json-tree { flex: 1; overflow: auto; padding: 10px 8px 40px; font: 13px/1.7 var(--fv-mono); color: var(--fv-text); }
    .fv-json-tree ul { list-style: none; margin: 0; padding: 0 0 0 18px; border-left: 1px dashed var(--fv-border); margin-left: 7px; }
    .fv-json-tree > ul { border: 0; margin: 0; padding: 0; }
    .fv-json-more { padding: 4px 0 4px 18px; }
    .fv-json-more-btn { font: inherit; font-size: 12px; color: var(--fv-accent); background: transparent; border: 1px dashed var(--fv-border); border-radius: 6px; padding: 2px 10px; cursor: pointer; }
    .fv-json-more-btn:hover, .fv-json-more-btn:focus-visible { border-color: var(--fv-accent); }
    .fv-json-row { display: flex; align-items: baseline; gap: 6px; padding: 0 6px; border-radius: 5px; white-space: nowrap; cursor: default; }
    .fv-json-row:hover { background: var(--fv-surface-2); }
    .fv-json-row.is-toggle { cursor: pointer; }
    .fv-json-row.is-hit { background: rgba(250, 204, 21, .3); }
    .fv-json-row.is-active { background: rgba(249, 115, 22, .35); }
    .fv-json-caret { width: 12px; flex-shrink: 0; font-size: 10px; color: var(--fv-muted); transition: transform .12s var(--fv-ease); }
    .fv-json-row[aria-expanded="false"] .fv-json-caret { transform: rotate(-90deg); }
    .fv-json-key { color: #7c3aed; }
    .fv-json-sum { color: var(--fv-muted); font-size: 12px; }
    .fv-json-string { color: #0f7b0f; white-space: pre-wrap; word-break: break-word; }
    .fv-json-number { color: #1d4ed8; }
    .fv-json-boolean { color: #c2410c; }
    .fv-json-null { color: var(--fv-muted); font-style: italic; }
    :root[data-fv-theme="dark"] .fv-json-key { color: #c4b5fd; } :root[data-fv-theme="dark"] .fv-json-string { color: #86efac; } :root[data-fv-theme="dark"] .fv-json-number { color: #93c5fd; } :root[data-fv-theme="dark"] .fv-json-boolean { color: #fdba74; }
    @media (prefers-color-scheme: dark) { :root[data-fv-theme="system"] .fv-json-key { color: #c4b5fd; } :root[data-fv-theme="system"] .fv-json-string { color: #86efac; } :root[data-fv-theme="system"] .fv-json-number { color: #93c5fd; } :root[data-fv-theme="system"] .fv-json-boolean { color: #fdba74; } }
    .fv-json-error { margin: 24px; padding: 14px 16px; border-radius: 10px; background: color-mix(in srgb, var(--fv-danger) 10%, transparent); color: var(--fv-text); font: 13.5px/1.5 var(--fv-font); }
    @media (max-width: 640px) { .fv-json-search, .fv-json-search input { width: 100%; } .fv-seg span { display: none; } }
@endif
@if ($isLog)
    /* Log: entries / raw modes */
    .fv-seg { display: inline-flex; padding: 3px; gap: 2px; border-radius: 9px; background: var(--fv-surface-2); margin-right: 6px; }
    .fv-seg button { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 10px; border: 0; border-radius: 7px; background: transparent; color: var(--fv-muted); font: 500 12.5px var(--fv-font); cursor: pointer; }
    .fv-seg button:hover { color: var(--fv-text); }
    .fv-seg button[aria-checked="true"] { background: var(--fv-surface); color: var(--fv-text); box-shadow: 0 1px 2px rgba(16, 24, 40, .12); }
    .fv-seg button:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    @media (max-width: 640px) { .fv-seg span { display: none; } }
    #fv-code-stage.log-entries .fv-code-scroll { display: none; }
    #fv-code-stage.log-raw .fv-log-pane { display: none; }
    .fv-log-pane { position: absolute; inset: 44px 0 0 0; display: flex; flex-direction: column; background: var(--fv-surface); }
    .fv-log-bar { display: flex; align-items: center; gap: 6px; padding: 8px 12px; border-bottom: 1px solid var(--fv-border); flex-wrap: wrap; }
    .fv-log-chip { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 10px; border-radius: 999px; border: 1px solid var(--fv-border); background: var(--fv-surface); color: var(--fv-text); font: 600 11.5px/1 var(--fv-font); cursor: pointer; text-transform: uppercase; letter-spacing: .03em; }
    .fv-log-chip b { font-weight: 500; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-log-chip[aria-pressed="false"] { opacity: .45; }
    .fv-log-chip:focus-visible, .fv-log-head:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    .fv-log-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .fv-log-search { position: relative; margin-left: auto; }
    .fv-log-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px; color: var(--fv-muted); }
    .fv-log-search input { width: 220px; height: 30px; padding: 0 10px 0 30px; border-radius: 8px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
    .fv-log-count { font-size: 12px; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-log-list { flex: 1; overflow: auto; padding: 4px 0 40px; font: 12.5px/1.55 var(--fv-mono); }
    .fv-log-entry { border-bottom: 1px solid var(--fv-border); }
    .fv-log-head { display: flex; align-items: baseline; gap: 10px; width: 100%; padding: 6px 14px; border: 0; background: none; color: var(--fv-text); font: inherit; text-align: start; cursor: default; }
    .fv-log-entry.has-more .fv-log-head { cursor: pointer; }
    .fv-log-head:hover { background: var(--fv-surface-2); }
    .fv-log-time { flex: 0 0 auto; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-log-level { flex: 0 0 74px; font-weight: 700; font-size: 11px; text-transform: uppercase; }
    .fv-log-msg { flex: 1; min-width: 0; white-space: pre-wrap; word-break: break-word; }
    .fv-log-more { flex: 0 0 auto; color: var(--fv-muted); font-size: 11px; }
    .fv-log-body { margin: 0 14px 8px 14px; padding: 8px 12px; border-radius: 8px; background: var(--fv-surface-2); white-space: pre-wrap; word-break: break-word; color: var(--fv-muted); max-height: 420px; overflow: auto; }
    .fv-log-entry mark { background: rgba(250, 204, 21, .45); color: inherit; border-radius: 2px; }
    .lv-emergency, .lv-alert, .lv-critical, .lv-fatal { color: #dc2626; }
    .lv-error { color: #ef4444; }
    .lv-warning { color: #d97706; }
    .lv-notice { color: #0891b2; }
    .lv-info { color: #2563eb; }
    .lv-debug, .lv-trace { color: #64748b; }
    .lv-other { color: var(--fv-muted); }
    .fv-log-entry.lv-row-error, .fv-log-entry.lv-row-critical, .fv-log-entry.lv-row-emergency, .fv-log-entry.lv-row-alert, .fv-log-entry.lv-row-fatal { box-shadow: inset 3px 0 0 #ef4444; }
    .fv-log-entry.lv-row-warning { box-shadow: inset 3px 0 0 #d97706; }
    .fv-log-notice { padding: 8px 14px; font: 12.5px var(--fv-font); color: var(--fv-muted); }
    @media (max-width: 640px) { .fv-log-search, .fv-log-search input { width: 100%; margin-left: 0; } .fv-log-time { display: none; } }
@endif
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
                    @if ($hasTree)
                        <div class="fv-seg" role="radiogroup" aria-label="{{ __('View mode') }}" id="fv-json-modes" hidden>
                            <button type="button" role="radio" data-json="tree" aria-checked="false" data-tip="{{ __('Tree (T)') }}"><i class="fa-solid fa-sitemap" aria-hidden="true"></i><span>{{ __('Tree') }}</span></button>
                            <button type="button" role="radio" data-json="code" aria-checked="false" data-tip="{{ __('Source (T)') }}"><i class="fa-solid fa-code" aria-hidden="true"></i><span>{{ __('Code') }}</span></button>
                        </div>
                    @endif
                    @if ($isLog)
                        <div class="fv-seg" role="radiogroup" aria-label="{{ __('View mode') }}" id="fv-log-modes" hidden>
                            <button type="button" role="radio" data-log="entries" aria-checked="false" data-tip="{{ __('Log entries (L)') }}"><i class="fa-solid fa-list-ul" aria-hidden="true"></i><span>{{ __('Entries') }}</span></button>
                            <button type="button" role="radio" data-log="raw" aria-checked="false" data-tip="{{ __('Raw text (L)') }}"><i class="fa-solid fa-align-left" aria-hidden="true"></i><span>{{ __('Raw') }}</span></button>
                        </div>
                    @endif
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
            @if ($hasTree)
                <div class="fv-json-pane" id="fv-json-pane" hidden>
                    <div class="fv-json-bar">
                        <button type="button" class="fv-btn" data-jsonact="expand"><i class="fa-solid fa-angles-down" aria-hidden="true"></i><span>{{ __('Expand all') }}</span></button>
                        <button type="button" class="fv-btn" data-jsonact="collapse"><i class="fa-solid fa-angles-up" aria-hidden="true"></i><span>{{ __('Collapse all') }}</span></button>
                        <label class="fv-json-search">
                            <span class="fv-sr-only">{{ __('Search keys and values') }}</span>
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="fv-json-q" placeholder="{{ __('Search keys and values') }}" autocomplete="off">
                        </label>
                        <span class="fv-json-count" id="fv-json-count" aria-live="polite"></span>
                    </div>
                    <div class="fv-json-tree" id="fv-json-tree" role="tree" aria-label="{{ $isXml ? __('XML tree') : __('JSON tree') }}"></div>
                </div>
            @endif
            @if ($isLog)
                <div class="fv-log-pane" id="fv-log-pane" hidden>
                    <div class="fv-log-bar" id="fv-log-bar">
                        <div id="fv-log-levels" role="group" aria-label="{{ __('Levels') }}" style="display:contents"></div>
                        <label class="fv-log-search">
                            <span class="fv-sr-only">{{ __('Search the log') }}</span>
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="fv-log-q" placeholder="{{ __('Search the log') }}" autocomplete="off">
                        </label>
                        <button type="button" class="fv-btn" id="fv-log-order" aria-pressed="true" data-tip="{{ __('Newest first') }}" aria-label="{{ __('Newest first') }}"><i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i></button>
                        <span class="fv-log-count" id="fv-log-count" aria-live="polite"></span>
                    </div>
                    <div class="fv-log-list" id="fv-log-list" tabindex="0" aria-label="{{ __('Log entries') }}"></div>
                </div>
            @endif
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
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);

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
        info.textContent = lines.toLocaleString() + ' ' + window.FileViewerUI.plural(lines, @json(__('one: line|other: lines')));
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
            if (window.FileViewerJson) window.FileViewerJson(text);
            if (window.FileViewerLog) window.FileViewerLog(text);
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
@if ($hasTree)
<script>
(function () {
    var UI = window.FileViewerUI;
    var IS_XML = @json($isXml);
    var stage = document.getElementById('fv-code-stage');
    var pane = document.getElementById('fv-json-pane');
    var treeEl = document.getElementById('fv-json-tree');
    var modes = document.getElementById('fv-json-modes');
    var input = document.getElementById('fv-json-q');
    var countEl = document.getElementById('fv-json-count');
    var MODE_KEY = 'lfv_json_mode';
    var TREE_LIMIT = 20 * 1024 * 1024;   // bigger files: code view only
    var EXPAND_ALL_LIMIT = 5000;          // rows opened by "Expand all"
    var MATCH_LIMIT = 500;
    var t = {
        items: @json(__('one: item|other: items')), keys: @json(__('one: key|other: keys')),
        invalid: IS_XML ? @json(__('This file is not valid XML:')) : @json(__('This file is not valid JSON:')), matches: @json(__('one: match|other: matches')), none: @json(__('No matches')),
        more: @json(__('Show :n more'))
    };
    var data, mode = 'tree';

    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
    function isBranch(v) { return v !== null && typeof v === 'object'; }
    function summary(v) {
        if (Array.isArray(v)) return '[' + v.length + ' ' + window.FileViewerUI.plural(v.length, t.items) + ']';
        var n = Object.keys(v).length;
        return '{' + n + ' ' + window.FileViewerUI.plural(n, t.keys) + '}';
    }

    function makeNode(key, value, path) {
        var li = el('li');
        li.setAttribute('role', 'treeitem');
        li._path = path;
        li._value = value;
        var row = el('div', 'fv-json-row');
        row.tabIndex = -1;
        if (isBranch(value)) {
            row.classList.add('is-toggle');
            row.setAttribute('aria-expanded', 'false');
            row.appendChild(el('i', 'fa-solid fa-chevron-down fv-json-caret'));
            if (key !== null) row.appendChild(el('span', 'fv-json-key', JSON.stringify(key) + ':'));
            row.appendChild(el('span', 'fv-json-sum', summary(value)));
            row.addEventListener('click', function () { toggle(li); });
        } else {
            row.appendChild(el('span', 'fv-json-caret'));
            if (key !== null) row.appendChild(el('span', 'fv-json-key', JSON.stringify(key) + ':'));
            var type = value === null ? 'null' : typeof value;
            row.appendChild(el('span', 'fv-json-' + type, type === 'string' ? JSON.stringify(value) : String(value)));
        }
        li.appendChild(row);
        li._row = row;
        return li;
    }

    // Children are added PAGE at a time, so opening an array of 50,000 items stays light.
    var PAGE = 500;
    function total(li) { return li._keys ? li._keys.length : li._value.length; }
    function children(li) {
        if (li._list) return li._list;
        var ul = el('ul');
        ul.setAttribute('role', 'group');
        li._kids = {};
        li._keys = Array.isArray(li._value) ? null : Object.keys(li._value);
        li._shown = 0;
        li._list = ul;
        li.appendChild(ul);
        renderMore(li, 0);
        return ul;
    }
    function renderMore(li, upTo) {
        var v = li._value, end = Math.min(total(li), Math.max(li._shown + PAGE, upTo));
        if (li._more) { li._more.remove(); li._more = null; }
        var frag = document.createDocumentFragment();
        for (var i = li._shown; i < end; i++) {
            var k = li._keys ? li._keys[i] : i;
            var child = makeNode(li._keys ? k : null, v[k], li._path.concat([k]));
            if (!li._keys) child._row.insertBefore(el('span', 'fv-json-sum', k + ':'), child._row.children[1]);
            li._kids[k] = child;
            frag.appendChild(child);
        }
        li._list.appendChild(frag);
        li._shown = end;
        var left = total(li) - end;
        if (left > 0) {
            var more = el('li', 'fv-json-more');
            var btn = el('button', 'fv-json-more-btn', t.more.replace(':n', Math.min(PAGE, left)));
            btn.type = 'button';
            btn.addEventListener('click', function () { renderMore(li, 0); });
            more.appendChild(btn);
            li._list.appendChild(more);
            li._more = more;
        }
    }
    function kid(li, k) {
        if (!li._kids[k] && li._shown < total(li)) {
            var index = li._keys ? li._keys.indexOf(String(k)) : Number(k);
            if (index >= 0) renderMore(li, index + 1);
        }
        return li._kids[k];
    }

    function setOpen(li, open) {
        if (!isBranch(li._value)) return;
        if (open) children(li).hidden = false; else if (li._list) li._list.hidden = true;
        li._row.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function toggle(li) { setOpen(li, li._row.getAttribute('aria-expanded') !== 'true'); }

    function expandAll() {
        var budget = EXPAND_ALL_LIMIT;
        (function walk(li) {
            if (budget-- <= 0 || !isBranch(li._value)) return;
            setOpen(li, true);
            Array.prototype.forEach.call(li._list.children, function (c) { if (c._row) walk(c); });
        })(root);
        if (budget <= 0) UI.toast(@json(__('Expanded the first :n rows')).replace(':n', EXPAND_ALL_LIMIT));
    }
    function collapseAll() {
        treeEl.querySelectorAll('.fv-json-row[aria-expanded="true"]').forEach(function (row) {
            var li = row.parentNode;
            if (li !== root) setOpen(li, false);
        });
    }

    function reveal(path) {
        var li = root;
        for (var i = 0; i < path.length; i++) {
            setOpen(li, true);
            li = kid(li, path[i]);
            if (!li) return null;
        }
        return li;
    }

    var hits = [], hitIndex = -1;
    function search(q) {
        treeEl.querySelectorAll('.is-hit, .is-active').forEach(function (r) { r.classList.remove('is-hit', 'is-active'); });
        hits = []; hitIndex = -1;
        q = q.trim().toLowerCase();
        if (!q) { countEl.textContent = ''; return; }
        var found = [], visited = 0;
        (function walk(v, path) {
            if (found.length >= MATCH_LIMIT || visited++ > 2500000) return;
            var last = path[path.length - 1];
            var keyHit = typeof last === 'string' && last.toLowerCase().indexOf(q) !== -1;
            var valueHit = !isBranch(v) && String(v).toLowerCase().indexOf(q) !== -1;
            if (path.length && (keyHit || valueHit)) found.push(path);
            if (isBranch(v)) (Array.isArray(v) ? v.map(function (_, i) { return i; }) : Object.keys(v)).forEach(function (k) { walk(v[k], path.concat([k])); });
        })(data, []);
        found.forEach(function (path) {
            var li = reveal(path);
            if (li) { li._row.classList.add('is-hit'); hits.push(li); }
        });
        countEl.textContent = hits.length ? hits.length + (found.length >= MATCH_LIMIT ? '+' : '') + ' ' + window.FileViewerUI.plural(hits.length, t.matches) : t.none;
        step(1);
    }
    function step(d) {
        if (!hits.length) return;
        if (hits[hitIndex]) hits[hitIndex]._row.classList.remove('is-active');
        hitIndex = (hitIndex + d + hits.length) % hits.length;
        var row = hits[hitIndex]._row;
        row.classList.add('is-active');
        // Scroll only the tree (scrollIntoView would also scroll the stage and hide the toolbar).
        var top = row.getBoundingClientRect().top - treeEl.getBoundingClientRect().top + treeEl.scrollTop;
        treeEl.scrollTop = Math.max(0, top - treeEl.clientHeight / 2);
    }

    function setMode(next, persist) {
        mode = next;
        stage.classList.toggle('json-tree', mode === 'tree');
        stage.classList.toggle('json-code', mode === 'code');
        modes.querySelectorAll('[data-json]').forEach(function (b) { b.setAttribute('aria-checked', b.getAttribute('data-json') === mode ? 'true' : 'false'); });
        if (persist) { try { localStorage.setItem(MODE_KEY, mode); } catch (e) {} }
    }

    /*
     * XML as a tree: { "root": { "@attr": "v", "#text": "...", "child": {...} or [{...}, ...] } }.
     * Repeated sibling tags become arrays, so the order between different tags is not kept: Code
     * mode shows the exact source. DOMParser never runs scripts or fetches external entities.
     */
    var XML_NODE_LIMIT = 200000;
    function xmlToTree(text) {
        var doc = new DOMParser().parseFromString(text, 'application/xml');
        var err = doc.getElementsByTagName('parsererror')[0];
        // Chrome wraps the parser message in boilerplate; keep only the message itself.
        if (err) throw new Error(((err.querySelector('div') || err).textContent || '').trim().split('\n')[0].slice(0, 300));
        var count = 0;
        function convert(node) {
            if (++count > XML_NODE_LIMIT) throw new Error(@json(__('This file is too large for the tree view.')));
            var out = {}, text = '';
            Array.prototype.forEach.call(node.attributes || [], function (a) { out['@' + a.name] = a.value; });
            Array.prototype.forEach.call(node.childNodes, function (c) {
                if (c.nodeType === 1) {
                    var value = convert(c);
                    if (Object.prototype.hasOwnProperty.call(out, c.nodeName)) {
                        if (!Array.isArray(out[c.nodeName]) || !out[c.nodeName]._many) { out[c.nodeName] = [out[c.nodeName]]; out[c.nodeName]._many = true; }
                        out[c.nodeName].push(value);
                    } else out[c.nodeName] = value;
                } else if (c.nodeType === 3 || c.nodeType === 4) text += c.nodeValue;
            });
            Object.keys(out).forEach(function (k) { if (Array.isArray(out[k])) delete out[k]._many; });
            text = text.trim();
            var keys = Object.keys(out);
            if (!keys.length) return text;          // <a>text</a> → "text"
            if (text) out['#text'] = text;
            return out;
        }
        var tree = {};
        tree[doc.documentElement.nodeName] = convert(doc.documentElement);
        return tree;
    }

    var root;
    window.FileViewerJson = function (text) {
        if (text.length > TREE_LIMIT) return;
        modes.hidden = false;
        pane.hidden = false;
        try {
            data = IS_XML ? xmlToTree(text) : JSON.parse(text);
        } catch (e) {
            treeEl.appendChild(el('div', 'fv-json-error', t.invalid + ' ' + e.message));
            pane.querySelector('.fv-json-bar').hidden = true;
            setMode('code', false);
            return;
        }
        var ul = el('ul');
        root = makeNode(null, data, []);
        ul.appendChild(root);
        treeEl.appendChild(ul);
        setOpen(root, true);
        if (isBranch(data)) Array.prototype.forEach.call(root._list.children, function (li) {
            if (!li._row) return;
            if (Array.isArray(data) ? data.length <= 20 : Object.keys(data).length <= 50) setOpen(li, true);
        });
        var saved = null;
        try { saved = localStorage.getItem(MODE_KEY); } catch (e) {}
        setMode(saved === 'code' ? 'code' : 'tree', false);
    };

    modes.addEventListener('click', function (e) { var b = e.target.closest('[data-json]'); if (b) setMode(b.getAttribute('data-json'), true); });
    pane.querySelector('.fv-json-bar').addEventListener('click', function (e) {
        var b = e.target.closest('[data-jsonact]');
        if (!b) return;
        if (b.getAttribute('data-jsonact') === 'expand') expandAll(); else collapseAll();
    });
    var timer;
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { search(input.value); }, 200); });
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); step(e.shiftKey ? -1 : 1); } });
    UI.keys({ t: function () { if (!modes.hidden && data !== undefined) setMode(mode === 'tree' ? 'code' : 'tree', true); } });
})();
</script>
@endif
@if ($isLog)
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-code-stage');
    var pane = document.getElementById('fv-log-pane');
    var list = document.getElementById('fv-log-list');
    var levelsEl = document.getElementById('fv-log-levels');
    var modes = document.getElementById('fv-log-modes');
    var input = document.getElementById('fv-log-q');
    var countEl = document.getElementById('fv-log-count');
    var orderBtn = document.getElementById('fv-log-order');
    var MODE_KEY = 'lfv_log_mode';
    var PARSE_LIMIT = 8 * 1024 * 1024;   // larger logs: only the last 8 MB is parsed
    var PAGE = 500;                      // entries rendered at a time
    var t = {
        entries: @json(__('one: entry|other: entries')), none: @json(__('No matching entries')),
        tail: @json(__('Showing the end of a large log (the last :size).')), more: @json(__('Show :n more')),
        lines: @json(__('one: line|other: lines')), newest: @json(__('Newest first')), oldest: @json(__('Oldest first'))
    };
    var LEVELS = ['emergency', 'alert', 'critical', 'fatal', 'error', 'warning', 'notice', 'info', 'debug', 'trace'];
    var ALIASES = { warn: 'warning', err: 'error', crit: 'critical', emerg: 'emergency', information: 'info', dbg: 'debug', severe: 'error' };
    // [2026-12-10 10:00:00] env.LEVEL: …   |   2026-12-10T10:00:00.123Z LEVEL …   |   Dec 10 10:00:00 host …
    var START = /^(?:\[(\d{4}-\d{2}-\d{2}[ T][\d:.,]+(?:[+-]\d{2}:?\d{2}|Z)?)\]|(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:[.,]\d+)?(?:Z|[+-]\d{2}:?\d{2})?)|([A-Z][a-z]{2} +\d{1,2} \d{2}:\d{2}:\d{2}))/;
    var LEVEL_RE = /\b(?:[a-z0-9_-]+\.)?(emergency|alert|critical|crit|fatal|error|err|severe|warning|warn|notice|info|information|debug|dbg|trace)\b/i;

    var entries = [], counts = {}, active = {}, newestFirst = true, query = '', shown = PAGE, mode = 'entries';

    function levelOf(text) {
        var m = LEVEL_RE.exec(text.slice(0, 200));
        if (!m) return 'other';
        var l = m[1].toLowerCase();
        return ALIASES[l] || l;
    }

    function parse(text) {
        var lines = text.split(/\r?\n/), out = [], current = null, structured = 0;
        for (var i = 0; i < Math.min(lines.length, 50); i++) if (START.test(lines[i])) structured++;
        lines.forEach(function (line) {
            var m = START.exec(line);
            if (m || !structured || !current) {
                if (!line && !current) return;
                var rest = m ? line.slice(m[0].length).replace(/^[\s:\]-]+/, '') : line;
                current = { time: m ? (m[1] || m[2] || m[3]) : '', level: levelOf(m ? rest : line), message: rest, body: [] };
                current.message = current.message.replace(/^(?:[a-z0-9_-]+\.)?[A-Z]+:\s*/, '');
                out.push(current);
            } else {
                current.body.push(line);
            }
        });
        out.forEach(function (e) { while (e.body.length && !e.body[e.body.length - 1].trim()) e.body.pop(); e.search = (e.message + '\n' + e.body.join('\n')).toLowerCase(); });
        return out;
    }

    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }

    function highlight(node, text) {
        if (!query) { node.textContent = text; return; }
        var lower = text.toLowerCase(), i = 0, at;
        while ((at = lower.indexOf(query, i)) !== -1) {
            node.appendChild(document.createTextNode(text.slice(i, at)));
            node.appendChild(el('mark', null, text.slice(at, at + query.length)));
            i = at + query.length;
        }
        node.appendChild(document.createTextNode(text.slice(i)));
    }

    function filtered() {
        var res = entries.filter(function (e) { return active[e.level] && (!query || e.search.indexOf(query) !== -1); });
        return newestFirst ? res.reverse() : res;
    }

    function render() {
        list.textContent = '';
        if (tailNotice) list.appendChild(el('div', 'fv-log-notice', tailNotice));
        var items = filtered();
        countEl.textContent = items.length ? items.length.toLocaleString(document.documentElement.lang) + ' ' + window.FileViewerUI.plural(items.length, t.entries) : t.none;
        var frag = document.createDocumentFragment();
        items.slice(0, shown).forEach(function (e) {
            var row = el('div', 'fv-log-entry lv-row-' + e.level);
            var head = el('button', 'fv-log-head');
            head.type = 'button';
            if (e.time) head.appendChild(el('span', 'fv-log-time', e.time));
            head.appendChild(el('span', 'fv-log-level lv-' + e.level, e.level === 'other' ? '·' : e.level));
            var msg = el('span', 'fv-log-msg');
            highlight(msg, e.message);
            head.appendChild(msg);
            if (e.body.length) {
                row.classList.add('has-more');
                head.setAttribute('aria-expanded', 'false');
                head.appendChild(el('span', 'fv-log-more', '+' + e.body.length + ' ' + window.FileViewerUI.plural(e.body.length, t.lines)));
                head.addEventListener('click', function () {
                    var open = head.getAttribute('aria-expanded') !== 'true';
                    head.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (open) { var b = el('pre', 'fv-log-body'); highlight(b, e.body.join('\n')); row.appendChild(b); }
                    else if (row.lastChild.classList.contains('fv-log-body')) row.removeChild(row.lastChild);
                });
            }
            row.appendChild(head);
            frag.appendChild(row);
        });
        list.appendChild(frag);
        if (items.length > shown) {
            var more = el('button', 'fv-btn fv-btn--outline', t.more.replace(':n', Math.min(PAGE, items.length - shown).toLocaleString()));
            more.type = 'button';
            more.style.margin = '12px 14px';
            more.addEventListener('click', function () { shown += PAGE; render(); });
            list.appendChild(more);
        }
    }

    function buildChips() {
        LEVELS.concat(['other']).forEach(function (l) {
            if (!counts[l]) return;
            var chip = el('button', 'fv-log-chip');
            chip.type = 'button';
            chip.setAttribute('aria-pressed', 'true');
            var dot = el('span', 'fv-log-dot lv-' + l);
            chip.appendChild(dot);
            chip.appendChild(document.createTextNode(l === 'other' ? '—' : l));
            chip.appendChild(el('b', null, counts[l].toLocaleString(document.documentElement.lang)));
            chip.addEventListener('click', function (ev) {
                // Alt/Shift-click shows only this level.
                if (ev.altKey || ev.shiftKey) Object.keys(active).forEach(function (k) { active[k] = k === l; });
                else active[l] = !active[l];
                levelsEl.querySelectorAll('.fv-log-chip').forEach(function (c) { c.setAttribute('aria-pressed', active[c._level] ? 'true' : 'false'); });
                shown = PAGE;
                render();
            });
            chip._level = l;
            levelsEl.appendChild(chip);
        });
    }

    function setMode(next, persist) {
        mode = next;
        stage.classList.toggle('log-entries', mode === 'entries');
        stage.classList.toggle('log-raw', mode === 'raw');
        modes.querySelectorAll('[data-log]').forEach(function (b) { b.setAttribute('aria-checked', b.getAttribute('data-log') === mode ? 'true' : 'false'); });
        if (persist) { try { localStorage.setItem(MODE_KEY, mode); } catch (e) {} }
    }

    var tailNotice = '';
    window.FileViewerLog = function (text) {
        if (text.length > PARSE_LIMIT) {
            text = text.slice(text.length - PARSE_LIMIT);
            text = text.slice(text.indexOf('\n') + 1);
            tailNotice = t.tail.replace(':size', '8 MB');
        }
        entries = parse(text);
        entries.forEach(function (e) { counts[e.level] = (counts[e.level] || 0) + 1; active[e.level] = true; });
        buildChips();
        modes.hidden = false;
        pane.hidden = false;
        var saved = null;
        try { saved = localStorage.getItem(MODE_KEY); } catch (e) {}
        setMode(saved === 'raw' ? 'raw' : 'entries', false);
        render();
    };

    modes.addEventListener('click', function (e) { var b = e.target.closest('[data-log]'); if (b) setMode(b.getAttribute('data-log'), true); });
    orderBtn.addEventListener('click', function () {
        newestFirst = !newestFirst;
        orderBtn.setAttribute('aria-pressed', newestFirst ? 'true' : 'false');
        var label = newestFirst ? t.newest : t.oldest;
        orderBtn.setAttribute('aria-label', label);
        orderBtn.setAttribute('data-tip', label);
        orderBtn.querySelector('i').className = 'fa-solid ' + (newestFirst ? 'fa-arrow-down-wide-short' : 'fa-arrow-up-short-wide');
        shown = PAGE;
        render();
    });
    var timer;
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { query = input.value.trim().toLowerCase(); shown = PAGE; render(); }, 200); });
    UI.keys({ l: function () { if (!modes.hidden) setMode(mode === 'entries' ? 'raw' : 'entries', true); } });
})();
</script>
@endif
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
        if (target && body.contains(target)) UI.scrollWithin(pane, target, 'start', true);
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
