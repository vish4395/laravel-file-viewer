@php
    $name = basename($path);
    $exists = $path !== '' && \Illuminate\Support\Facades\Storage::disk('samples')->exists($path);
    $size = $exists ? \Vish4395\LaravelFileViewer\LaravelFileViewer::formatBytes(\Illuminate\Support\Facades\Storage::disk('samples')->size($path), 1) : '—';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $name }} · Acme Docs</title>
    <link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/fontawesome/css/all.min.css') }}">
    <style>
        /* This page plays the host application. It deliberately does not load the viewer's CSS:
           the component renders in an iframe, so neither side can affect the other's styles. */
        * { box-sizing: border-box; }
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #f6f7fb; color: #0f172a; }
        a { color: inherit; text-decoration: none; }
        .app { display: grid; grid-template-columns: 280px 1fr; min-height: 100vh; }
        .side { background: #0f172a; color: #cbd5e1; padding: 20px 14px 24px; display: flex; flex-direction: column; gap: 2px; position: sticky; top: 0; height: 100vh; overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; scrollbar-color: #334155 transparent; }
        .brand { display: flex; align-items: center; gap: 10px; padding: 4px 10px 22px; color: #fff; font-weight: 700; font-size: 16px; }
        .brand i { width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; background: #22c55e; color: #052e16; font-size: 14px; }
        .nav-label { padding: 14px 10px 6px; font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #64748b; }
        .nav { display: flex; align-items: center; gap: 12px; padding: 9px 10px; border-radius: 8px; font-size: 14px; }
        .nav i { width: 16px; text-align: center; color: #64748b; }
        .nav:hover { background: rgba(255, 255, 255, .05); color: #fff; }
        .nav.active { background: rgba(255, 255, 255, .08); color: #fff; }
        .nav.active i { color: #22c55e; }
        .nav .file-name { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .nav .file-size { margin-left: auto; font-size: 11px; color: #64748b; white-space: nowrap; }
        .nav.active .file-size { color: #94a3b8; }
        .nav:focus-visible, .side-search input:focus-visible, .picker:focus-visible, .btn:focus-visible { outline: 2px solid #22c55e; outline-offset: 2px; }
        .side-search { position: relative; margin: 0 0 6px; }
        .side-search i { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #64748b; }
        .side-search input { width: 100%; height: 34px; padding: 0 10px 0 32px; border-radius: 8px; border: 1px solid #1e293b; background: #111c33; color: #e2e8f0; font: 13px inherit; font-family: inherit; }
        .side-empty { padding: 10px; font-size: 13px; color: #64748b; }
        .main { min-width: 0; display: flex; flex-direction: column; }
        .btn { display: inline-flex; align-items: center; gap: 8px; height: 34px; padding: 0 12px; border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; font-size: 13px; font-weight: 500; color: #0f172a; white-space: nowrap; }
        .btn:hover { background: #f8fafc; }
        .picker { display: none; height: 34px; max-width: 46vw; border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; font: 13px inherit; font-family: inherit; padding: 0 8px; }
        .top { height: 60px; display: flex; align-items: center; gap: 16px; padding: 0 28px; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .crumbs { font-size: 14px; color: #64748b; display: flex; gap: 8px; align-items: center; min-width: 0; }
        .crumbs b { color: #0f172a; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .top-actions { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .avatar { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b, #ef4444); color: #fff; display: grid; place-items: center; font-size: 13px; font-weight: 700; }
        .content { padding: 28px; display: grid; grid-template-columns: minmax(0, 1fr) 280px; gap: 24px; align-items: start; }
        h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: -.02em; }
        .sub { margin: 0 0 18px; color: #64748b; font-size: 14px; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .card iframe { display: block; }
        .panel { padding: 18px; }
        .panel h2 { margin: 0 0 14px; font-size: 14px; }
        dl { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 10px 14px; font-size: 13px; }
        dt { color: #64748b; }
        dd { margin: 0; text-align: right; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .tag { display: inline-block; padding: 3px 8px; border-radius: 999px; background: #dcfce7; color: #166534; font-size: 12px; font-weight: 600; }
        .activity { margin: 18px 0 0; padding: 16px 0 0; border-top: 1px solid #f1f5f9; list-style: none; display: grid; gap: 12px; font-size: 13px; color: #475569; }
        .activity li { display: flex; gap: 10px; }
        .activity i { color: #94a3b8; margin-top: 3px; }
        .missing { padding: 48px; text-align: center; color: #64748b; }
        @media (max-width: 1100px) { .content { grid-template-columns: 1fr; } }
        @media (max-width: 760px) { .app { grid-template-columns: 1fr; } .side { display: none; } .content { padding: 16px; } .picker { display: block; } .crumbs, .avatar { display: none; } .top { padding: 0 16px; } }
    </style>
</head>
<body>
<div class="app">
    <aside class="side" aria-label="Sample files">
        <div class="brand"><i class="fa-solid fa-leaf" aria-hidden="true"></i> Acme Docs</div>
        <a class="nav" href="{{ url('/') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All samples</a>
        <label class="side-search" style="margin-top:10px">
            <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Filter files</span>
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="side-q" placeholder="Filter files" autocomplete="off">
        </label>
        @foreach ($files->groupBy('kind') as $kind => $group)
            <div class="nav-label" data-group>{{ $kinds[$kind]['label'] ?? 'Other' }}</div>
            @foreach ($group as $file)
                <a class="nav{{ $file['path'] === $path ? ' active' : '' }}"
                   href="{{ url('/embed').'?path='.rawurlencode($file['path']) }}"
                   data-name="{{ strtolower($file['name']) }}"
                   title="{{ $file['name'] }}"
                   @if ($file['path'] === $path) aria-current="page" @endif>
                    <i class="{{ $file['icon'] }}" aria-hidden="true"></i>
                    <span class="file-name">{{ $file['name'] }}</span>
                    <span class="file-size">{{ $file['size'] }}</span>
                </a>
            @endforeach
        @endforeach
        <p class="side-empty" id="side-none" hidden>No files match.</p>
    </aside>

    <div class="main">
        <header class="top">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ url('/') }}">Documents</a> <i class="fa-solid fa-chevron-right" style="font-size:10px" aria-hidden="true"></i> <b>{{ $name ?: 'No file' }}</b></nav>
            <div class="top-actions">
                <label style="display:contents">
                    <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Choose a file</span>
                    <select class="picker" onchange="if (this.value) location.href = this.value">
                        @foreach ($files as $file)
                            <option value="{{ url('/embed').'?path='.rawurlencode($file['path']) }}" @selected($file['path'] === $path)>{{ $file['name'] }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($exists)
                    <a class="btn" href="{{ url('/view').'?path='.rawurlencode($path) }}"><i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i> Full page</a>
                @endif
                <span class="avatar" aria-hidden="true">JD</span>
            </div>
        </header>

        <div class="content">
            <section>
                <h1>{{ $name ?: 'No file selected' }}</h1>
                <p class="sub">Embedded with <code>&lt;x-laravel-file-viewer::viewer&gt;</code>. The host page keeps its own styles.</p>
                <div class="card">
                    @if ($exists)
                        <x-laravel-file-viewer::viewer :path="$path" height="680px" />
                    @else
                        <div class="missing">Pick a file on the <a href="{{ url('/') }}" style="text-decoration:underline">demo page</a>.</div>
                    @endif
                </div>
            </section>

            <aside class="card panel" aria-label="Document details">
                <h2>Details</h2>
                <dl>
                    <dt>Status</dt><dd><span class="tag">Approved</span></dd>
                    <dt>Size</dt><dd>{{ $size }}</dd>
                    <dt>Type</dt><dd>{{ strtoupper(pathinfo($path, PATHINFO_EXTENSION)) ?: '—' }}</dd>
                    <dt>Owner</dt><dd>Jordan Doe</dd>
                    <dt>Folder</dt><dd>Client files</dd>
                </dl>
                <ul class="activity">
                    <li><i class="fa-solid fa-eye" aria-hidden="true"></i><span>Previewed just now</span></li>
                    <li><i class="fa-solid fa-upload" aria-hidden="true"></i><span>Uploaded to the samples disk</span></li>
                </ul>
            </aside>
        </div>
    </div>
</div>
<script>
(function () {
    var links = document.querySelectorAll('.side a.nav[data-name]');
    var labels = document.querySelectorAll('.side [data-group]');
    var input = document.getElementById('side-q');
    var none = document.getElementById('side-none');
    var active = document.querySelector('.side a.nav.active');
    if (active) active.scrollIntoView({ block: 'center' });

    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase(), shown = 0;
        links.forEach(function (a) { var ok = !q || a.dataset.name.indexOf(q) !== -1; a.hidden = !ok; if (ok) shown++; });
        labels.forEach(function (label) {
            var el = label.nextElementSibling, any = false;
            while (el && !el.hasAttribute('data-group') && el.tagName === 'A') { if (!el.hidden) any = true; el = el.nextElementSibling; }
            label.hidden = !any;
        });
        none.hidden = shown > 0;
    });
})();
</script>
</body>
</html>
