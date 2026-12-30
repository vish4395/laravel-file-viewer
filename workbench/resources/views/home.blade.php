<!doctype html>
<html lang="en" data-fv-theme="system">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laravel File Viewer · Demo</title>
    <script>
        try { var t = localStorage.getItem('laravel-file-viewer:theme'); if (t) document.documentElement.setAttribute('data-fv-theme', t); } catch (e) {}
    </script>
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.css') }}">
    <style>
        .demo { min-height: 100vh; }
        .demo-wrap { max-width: 1180px; margin: 0 auto; padding: 0 24px; }

        .demo-nav { position: sticky; top: 0; z-index: 40; background: color-mix(in srgb, var(--fv-surface) 82%, transparent); -webkit-backdrop-filter: saturate(160%) blur(12px); backdrop-filter: saturate(160%) blur(12px); border-bottom: 1px solid var(--fv-border); }
        .demo-nav .demo-wrap { height: 60px; display: flex; align-items: center; gap: 12px; }
        .demo-logo { width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #6366f1, #8b5cf6 60%, #ec4899); box-shadow: 0 4px 14px rgba(99, 102, 241, .35); }
        .demo-brand { font-weight: 650; font-size: 15px; letter-spacing: -.01em; }
        .demo-pill { font: 600 11px/1 var(--fv-font); padding: 5px 8px; border-radius: 999px; color: var(--fv-accent); background: color-mix(in srgb, var(--fv-accent) 12%, transparent); }
        .demo-nav-links { margin-left: auto; display: flex; align-items: center; gap: 4px; }

        .demo-hero > * { min-width: 0; }
        .demo-brand { white-space: nowrap; }
        @media (max-width: 480px) { .demo-pill { display: none; } }
        .demo-hero { padding: 72px 0 40px; display: grid; grid-template-columns: 1.1fr .9fr; gap: 48px; align-items: center; }
        .demo-eyebrow { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 18px; font-size: 13px; font-weight: 600; color: var(--fv-muted); }
        .demo-eyebrow i { color: #22c55e; font-size: 8px; }
        .demo-hero h1 { margin: 0; font-size: clamp(36px, 5vw, 56px); line-height: 1.04; letter-spacing: -.035em; font-weight: 750; }
        .demo-hero h1 span { background: linear-gradient(120deg, #6366f1, #a855f7 55%, #ec4899); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .demo-lead { margin: 20px 0 28px; max-width: 520px; font-size: 17px; line-height: 1.6; color: var(--fv-muted); }
        .demo-points { display: flex; flex-wrap: wrap; gap: 10px 22px; margin: 0; padding: 0; list-style: none; font-size: 14px; color: var(--fv-text); }
        .demo-points li { display: inline-flex; align-items: center; gap: 8px; }
        .demo-points i { color: var(--fv-accent); }

        .demo-code { border-radius: 16px; background: #0f1117; color: #e5e7eb; border: 1px solid #23262f; box-shadow: 0 24px 60px rgba(15, 17, 23, .25); overflow: hidden; }
        .demo-code-bar { display: flex; align-items: center; gap: 7px; padding: 12px 14px; border-bottom: 1px solid #23262f; }
        .demo-code-bar span { width: 11px; height: 11px; border-radius: 50%; background: #3a3f4b; }
        .demo-code-bar em { margin-left: 8px; font: 500 12px var(--fv-font); font-style: normal; color: #8b93a3; }
        .demo-code pre { margin: 0; padding: 18px 20px 22px; font: 13.5px/1.75 var(--fv-mono); overflow-x: auto; }
        .k { color: #c792ea; } .c { color: #82aaff; } .s { color: #c3e88d; } .m { color: #89ddff; } .v { color: #f78c6c; } .cm { color: #697098; }

        .demo-section { padding: 24px 0 72px; }
        .demo-section-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 18px; flex-wrap: wrap; }
        .demo-section h2 { margin: 0; font-size: 22px; letter-spacing: -.02em; }
        .demo-section-head p { margin: 4px 0 0; color: var(--fv-muted); font-size: 14px; }

        .demo-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 22px; align-items: center; }
        .demo-chip { display: inline-flex; align-items: center; gap: 8px; height: 34px; padding: 0 13px; border-radius: 999px; border: 1px solid var(--fv-border); background: var(--fv-surface); color: var(--fv-muted); font: 500 13px var(--fv-font); cursor: pointer; transition: all .15s var(--fv-ease); }
        .demo-chip:hover { color: var(--fv-text); border-color: var(--fv-surface-3); }
        .demo-chip[aria-pressed="true"] { background: var(--fv-text); border-color: var(--fv-text); color: var(--fv-surface); }
        .demo-chip b { font-weight: 600; opacity: .6; font-variant-numeric: tabular-nums; }
        .demo-chip:focus-visible, .demo-card:focus-visible, .demo-search input:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 2px; }
        .demo-search { margin-left: auto; position: relative; }
        .demo-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--fv-muted); font-size: 13px; }
        .demo-search input { width: 220px; height: 36px; padding: 0 12px 0 34px; border-radius: 10px; border: 1px solid var(--fv-border); background: var(--fv-surface); color: var(--fv-text); font: 14px var(--fv-font); }

        .demo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
        .demo-card { position: relative; display: flex; flex-direction: column; border-radius: 14px; background: var(--fv-surface); border: 1px solid var(--fv-border); text-decoration: none; color: inherit; overflow: hidden; transition: transform .18s var(--fv-ease), box-shadow .18s var(--fv-ease), border-color .18s var(--fv-ease); }
        .demo-card:hover { transform: translateY(-2px); box-shadow: var(--fv-shadow); border-color: var(--fv-surface-3); }
        .demo-card-art { --k: #64748b; height: 118px; display: grid; place-items: center; position: relative; background: radial-gradient(120% 120% at 0% 0%, color-mix(in srgb, var(--k) 22%, transparent), transparent 60%), color-mix(in srgb, var(--k) 8%, var(--fv-surface)); border-bottom: 1px solid var(--fv-border); }
        .demo-thumb { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: top; background: var(--fv-surface); }
        .demo-card-art i { font-size: 38px; color: var(--k); filter: drop-shadow(0 6px 14px color-mix(in srgb, var(--k) 35%, transparent)); }
        .demo-ext { position: absolute; top: 10px; right: 10px; font: 700 10px/1 var(--fv-font); letter-spacing: .06em; padding: 5px 7px; border-radius: 6px; background: var(--fv-surface); color: var(--fv-muted); border: 1px solid var(--fv-border); }
        .demo-card-body { padding: 14px 14px 12px; }
        .demo-card-name { margin: 0; font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .demo-card-meta { margin: 4px 0 0; font-size: 12.5px; color: var(--fv-muted); }
        .demo-card-actions { display: flex; gap: 6px; padding: 0 10px 12px; }
        .demo-card-actions a { position: relative; z-index: 1; flex: 1; height: 32px; font-size: 12.5px; }
        .demo-card-link::before { content: ""; position: absolute; inset: 0; }

        .demo-card-art[data-kind="documents"] { --k: #e5484d; }
        .demo-card-art[data-kind="sheets"] { --k: #17945a; }
        .demo-card-art[data-kind="slides"] { --k: #e2662b; }
        .demo-card-art[data-kind="images"] { --k: #8b5cf6; }
        .demo-card-art[data-kind="media"] { --k: #d6409f; }
        .demo-card-art[data-kind="code"] { --k: #0090c8; }
        .demo-card-art[data-kind="archives"] { --k: #b7791f; }
        .demo-card-art[data-ext="docx"], .demo-card-art[data-ext="odt"], .demo-card-art[data-ext="doc"] { --k: #2f6fde; }


        .demo-features { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
        .demo-feature { display: flex; gap: 12px; padding: 14px; border-radius: 14px; background: var(--fv-surface); border: 1px solid var(--fv-border); color: inherit; text-decoration: none; transition: transform .18s var(--fv-ease), box-shadow .18s var(--fv-ease), border-color .18s var(--fv-ease); }
        .demo-feature:hover { transform: translateY(-2px); box-shadow: var(--fv-shadow); border-color: var(--fv-surface-3); }
        .demo-feature:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: 2px; }
        .demo-feature > i { flex: 0 0 36px; height: 36px; display: grid; place-items: center; border-radius: 10px; color: var(--fv-accent); background: color-mix(in srgb, var(--fv-accent) 12%, transparent); }
        .demo-feature b { display: block; font-size: 14px; margin-bottom: 2px; }
        .demo-feature span { display: block; font-size: 12.5px; color: var(--fv-muted); line-height: 1.45; }
        .demo-feature kbd { font: 600 11px var(--fv-mono); padding: 1px 5px; border-radius: 5px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); }
        .demo-forms { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 14px; margin-top: 14px; }
        .demo-form { padding: 16px; border-radius: 14px; border: 1px solid var(--fv-border); background: var(--fv-surface); }
        .demo-form h3 { margin: 0 0 4px; font-size: 14px; }
        .demo-form p { margin: 0 0 12px; font-size: 12.5px; color: var(--fv-muted); line-height: 1.5; }
        .demo-form form { display: flex; gap: 8px; flex-wrap: wrap; }
        .demo-form input[type="url"], .demo-form input[type="file"] { flex: 1; min-width: 180px; height: 36px; padding: 0 10px; border-radius: 9px; border: 1px solid var(--fv-border); background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
        .demo-form input[type="file"] { padding: 6px 10px; }
        .demo-empty { padding: 56px 24px; text-align: center; border: 1px dashed var(--fv-border); border-radius: 14px; color: var(--fv-muted); }
        .demo-footer { border-top: 1px solid var(--fv-border); padding: 24px 0 40px; font-size: 13px; color: var(--fv-muted); }
        .demo-footer .demo-wrap { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }

        @media (max-width: 900px) {
            .demo-hero { grid-template-columns: 1fr; padding-top: 48px; gap: 32px; }
            .demo-search { margin-left: 0; width: 100%; }
            .demo-search input { width: 100%; }
        }
    </style>
</head>
<body class="fv-body">
<div class="demo">
    <nav class="demo-nav" aria-label="Main">
        <div class="demo-wrap">
            <span class="demo-logo" aria-hidden="true"><i class="fa-solid fa-eye"></i></span>
            <span class="demo-brand">Laravel File Viewer</span>
            <span class="demo-pill">3.0 demo</span>
            <div class="demo-nav-links fv-tip-end">
                <a class="fv-btn fv-hide-sm" href="https://github.com/vish4395/laravel-file-viewer#readme" target="_blank" rel="noopener">Documentation</a>
                <a class="fv-btn" href="https://github.com/vish4395/laravel-file-viewer" target="_blank" rel="noopener" aria-label="GitHub repository" data-tip="GitHub"><i class="fa-brands fa-github" aria-hidden="true"></i></a>
                <button type="button" class="fv-btn" data-fv-action="theme" aria-label="Theme" data-tip="Theme"><i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i></button>
            </div>
        </div>
    </nav>

    <main>
        <header class="demo-wrap demo-hero">
            <div>
                <p class="demo-eyebrow"><i class="fa-solid fa-circle" aria-hidden="true"></i> Self-hosted file previews for Laravel</p>
                <h1>One package.<br><span>Every file.</span></h1>
                <p class="demo-lead">Preview PDFs, Office documents, slides, images, media, code and archives straight from any Laravel disk. Rendered in the browser, streamed through signed URLs, with no third-party services.</p>
                <ul class="demo-points">
                    <li><i class="fa-solid fa-lock" aria-hidden="true"></i> Private disks &amp; gates</li>
                    <li><i class="fa-solid fa-server" aria-hidden="true"></i> No external services</li>
                    <li><i class="fa-solid fa-moon" aria-hidden="true"></i> Light &amp; dark themes</li>
                    <li><i class="fa-solid fa-puzzle-piece" aria-hidden="true"></i> Custom renderers</li>
                </ul>
            </div>
            <div class="demo-code" aria-label="Usage example">
                <div class="demo-code-bar" aria-hidden="true"><span></span><span></span><span></span><em>DocumentController.php</em></div>
<pre><code><span class="k">public function</span> <span class="c">show</span>(<span class="c">Document</span> <span class="v">$document</span>)
{
    <span class="k">return</span> <span class="c">LaravelFileViewer</span><span class="m">::</span><span class="c">disk</span>(<span class="s">'s3'</span>)
        <span class="m">-></span><span class="c">file</span>(<span class="v">$document</span><span class="m">-></span>path)
        <span class="m">-></span><span class="c">name</span>(<span class="v">$document</span><span class="m">-></span>title)
        <span class="m">-></span><span class="c">metadata</span>([<span class="s">'Owner'</span> <span class="m">=></span> <span class="v">$document</span><span class="m">-></span>owner]);
}

<span class="cm">&#123;&#123;-- or embed it anywhere --&#125;&#125;</span>
<span class="m">&lt;</span><span class="k">x-laravel-file-viewer::viewer</span> <span class="c">:path</span>=<span class="s">"$document->path"</span> <span class="m">/&gt;</span></code></pre>
            </div>
        </header>

        <section class="demo-wrap demo-section" aria-labelledby="features-title" style="padding-bottom:24px">
            <div class="demo-section-head">
                <div>
                    <h2 id="features-title">Try the features</h2>
                    <p>Each card opens one scenario. Every option shown here is a one-line call on the fluent API.</p>
                </div>
            </div>
            @php
                $wm = urlencode('Confidential · :app · :date');
                $features = [
                    ['fa-stamp', 'Watermark, no download, no print', "/view?path=rich-paper.pdf&watermark={$wm}&download=0&print=0", '->watermark()->downloadable(false)->printable(false)'],
                    ['fa-moon', 'Forced dark theme', '/view?path=rich-demo.docx&theme=dark', '->theme(\'dark\')'],
                    ['fa-language', '12 interface languages', '/languages', '->locale(\'zh_CN\'): English, 中文, हिन्दी, Español, العربية, Français, বাংলা, Português, Русский, Indonesia, Deutsch, 日本語'],
                    ['fa-right-left', 'Right-to-left layout', '/view?path=outline-test.pdf&locale=ar', 'dir="rtl", numbers kept in order'],
                    ['fa-images', 'Gallery', '/gallery', '->gallery([...]); unsafe and missing entries are dropped'],
                    ['fa-window-restore', 'JS API, modal & events', '/js-api', '@fileViewerScripts, FileViewer.create() / open()'],
                    ['fa-table-columns', 'Embedded in a host app', '/embed?path=sales.xlsx', '<x-laravel-file-viewer::viewer> with a file sidebar'],
                    ['fa-list-ul', 'PDF outline & print', '/view?path=outline-test.pdf', 'Bookmarks panel; Print or <kbd>Ctrl</kbd>+<kbd>P</kbd>'],
                    ['fa-filter', 'Spreadsheet table view', '/view?path=sales.xlsx', '1,500 rows: press <kbd>T</kbd>, sort columns, filter'],
                    ['fa-terminal', 'Log viewer', '/view?path=laravel.log', 'Level chips (Shift-click), search, stack traces, <kbd>L</kbd> for raw'],
                    ['fa-code', 'XML tree', '/view?path=catalog.xml', 'Attributes, CDATA, search; broken.xml shows the parser error'],
                    ['fa-sitemap', 'JSON tree', '/view?path=rich-data.json', 'Tree / Code with <kbd>T</kbd>, search keys and values'],
                    ['fa-book-open', 'Markdown split view', '/view?path=rich-readme.md', 'Code / Split / Preview with <kbd>M</kbd>'],
                    ['fa-fingerprint', 'Identifier resolver', '/find/1', 'LaravelFileViewer::find($id) via resolveFilesUsing()'],
                    ['fa-display', 'Slideshow with animations', '/view?path=animated-deck.pptx', 'Press <kbd>P</kbd>; builds, transitions, notes (<kbd>N</kbd>)'],
                    ['fa-shield-halved', 'Attack files (inert)', '/view?path=attack-xss.pptx', 'Crafted PPTX/DOCX/XLSX: scripts never run'],
                    ['fa-cube', '3D model viewer', '/view?path=cube.gltf', 'GLB/GLTF/OBJ/STL: orbit, wireframe, lighting; external textures blocked'],
                    ['fa-envelope', 'Email viewer', '/view?path=update.eml', 'EML/MSG: sanitized HTML, tracking pixels blocked, attachments'],
                    ['fa-book', 'EPUB reader', '/view?path=tiny-book.epub', 'Contents, search, themes, font size; scripts and remote assets stripped'],
                    ['fa-map-location-dot', 'Map viewer', '/view?path=run.gpx', 'GeoJSON/GPX/KML on a plain grid: no coordinates sent to map services'],
                    ['fa-image', 'Thumbnails', '/gallery', 'thumbnailUrl(): GD for images, pdftoppm for PDFs; see the cards below'],
                    ['fa-arrows-rotate', 'Conversion fallback', '/view?path=sample.avi', 'Converter not installed → clear download page (doctor lists converters)'],
                ];
            @endphp
            <div class="demo-features">
                @foreach ($features as [$icon, $title, $href, $hint])
                    <a class="demo-feature" href="{{ $href }}">
                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                        <div><b>{{ $title }}</b><span>{!! str_replace(['<x-', '->'], ['&lt;x-', '-&gt;'], $hint) !!}</span></div>
                    </a>
                @endforeach
            </div>
            <div class="demo-forms">
                <div class="demo-form">
                    <h3><i class="fa-solid fa-globe" aria-hidden="true"></i> Remote URL</h3>
                    <p>LaravelFileViewer::remote($url): fetched by the server through the SSRF guard (enabled for this demo only). Try a localhost or 169.254.169.254 URL: it is refused.</p>
                    <form action="/remote" method="get">
                        <input type="url" name="url" required placeholder="https://…" value="https://mozilla.github.io/pdf.js/web/compressed.tracemonkey-pldi-09.pdf" aria-label="Remote file URL">
                        <button class="fv-btn fv-btn--primary" type="submit">Preview</button>
                    </form>
                </div>
                <div class="demo-form">
                    <h3><i class="fa-solid fa-upload" aria-hidden="true"></i> Upload any file</h3>
                    <p>LaravelFileViewer::fromFile($request->file('file')): copied to a temporary disk, then previewed. Clean up with php artisan file-viewer:clear-cache.</p>
                    <form action="/upload" method="post" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="file" required aria-label="File to preview">
                        <button class="fv-btn fv-btn--primary" type="submit">Preview</button>
                    </form>
                </div>
            </div>
        </section>

        <section class="demo-wrap demo-section" aria-labelledby="samples-title">
            <div class="demo-section-head">
                <div>
                    <h2 id="samples-title">Sample files</h2>
                    <p>{{ $files->count() }} files from <code>workbench/samples</code>. Open one full page, or see it embedded in a host app.</p>
                </div>
            <label class="demo-search">
                <span class="fv-sr-only">Search files</span>
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="demo-q" placeholder="Search files" autocomplete="off">
            </label>
            </div>

            @php $counts = $files->countBy('kind'); @endphp
            <div class="demo-filters" role="group" aria-label="Filter by type">
                <button type="button" class="demo-chip" data-filter="all" aria-pressed="true">All <b>{{ $files->count() }}</b></button>
                @foreach ($kinds as $key => $kind)
                    @if ($counts->get($key))
                        <button type="button" class="demo-chip" data-filter="{{ $key }}" aria-pressed="false"><i class="fa-solid {{ $kind['icon'] }}" aria-hidden="true"></i>{{ $kind['label'] }} <b>{{ $counts->get($key) }}</b></button>
                    @endif
                @endforeach
            </div>

            @if ($files->isEmpty())
                <div class="demo-empty">Drop files into <code>workbench/samples</code> and refresh.</div>
            @else
                <div class="demo-grid" id="demo-grid">
                    @foreach ($files as $file)
                        @php $q = '?path='.rawurlencode($file['path']); @endphp
                        <article class="demo-card" data-kind="{{ $file['kind'] }}" data-name="{{ strtolower($file['name']) }}">
                            <div class="demo-card-art" data-kind="{{ $file['kind'] }}" data-ext="{{ $file['ext'] }}" aria-hidden="true">
                                <i class="{{ $file['icon'] }}"></i>
                                @if (in_array($file['ext'], ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf', 'docx', 'pptx', 'xlsx', 'mp4', 'avi'], true))
                                    {{-- Signed thumbnail; on 404 (nothing can be made) the icon stays. --}}
                                    <img class="demo-thumb" src="{{ \Vish4395\LaravelFileViewer\LaravelFileViewer::thumbnailUrl('samples', $file['path'], 320) }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">
                                @endif
                                <span class="demo-ext">{{ strtoupper($file['ext']) }}</span>
                            </div>
                            <div class="demo-card-body">
                                <h3 class="demo-card-name" title="{{ $file['name'] }}"><a class="demo-card-link" href="{{ url('/view').$q }}" style="color:inherit;text-decoration:none">{{ $file['name'] }}</a></h3>
                                <p class="demo-card-meta">{{ $kinds[$file['kind']]['label'] ?? 'Other' }} · {{ $file['size'] }}</p>
                            </div>
                            <div class="demo-card-actions">
                                <a class="fv-btn fv-btn--primary" href="{{ url('/view').$q }}"><i class="fa-solid fa-eye" aria-hidden="true"></i>Open</a>
                                <a class="fv-btn fv-btn--outline" href="{{ url('/embed').$q }}"><i class="fa-solid fa-window-maximize" aria-hidden="true"></i>Embed</a>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="demo-empty" id="demo-none" hidden>No files match your filter.</div>
            @endif
        </section>
    </main>

    <footer class="demo-footer">
        <div class="demo-wrap">
            <span>Laravel File Viewer · MIT licensed</span>
            <span>Demo running on Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</span>
        </div>
    </footer>
</div>

<script src="{{ asset('vendor/laravel-file-viewer/file-viewer/viewer.js') }}"></script>
<script>
(function () {
    var chips = document.querySelectorAll('[data-filter]');
    var cards = document.querySelectorAll('.demo-card');
    var q = document.getElementById('demo-q');
    var none = document.getElementById('demo-none');
    var active = 'all';

    function apply() {
        var term = (q.value || '').trim().toLowerCase(), shown = 0;
        cards.forEach(function (card) {
            var ok = (active === 'all' || card.dataset.kind === active) && (!term || card.dataset.name.indexOf(term) !== -1);
            card.hidden = !ok;
            if (ok) shown++;
        });
        if (none) none.hidden = shown > 0;
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            active = chip.dataset.filter;
            chips.forEach(function (c) { c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
            apply();
        });
    });
    if (q) q.addEventListener('input', apply);
})();
</script>
</body>
</html>
