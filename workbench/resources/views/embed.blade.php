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
        .app { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
        .side { background: #0f172a; color: #cbd5e1; padding: 20px 14px; display: flex; flex-direction: column; gap: 4px; }
        .brand { display: flex; align-items: center; gap: 10px; padding: 4px 10px 22px; color: #fff; font-weight: 700; font-size: 16px; }
        .brand i { width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; background: #22c55e; color: #052e16; font-size: 14px; }
        .nav-label { padding: 14px 10px 6px; font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #64748b; }
        .nav { display: flex; align-items: center; gap: 12px; padding: 9px 10px; border-radius: 8px; font-size: 14px; }
        .nav i { width: 16px; text-align: center; color: #64748b; }
        .nav:hover { background: rgba(255, 255, 255, .05); color: #fff; }
        .nav.active { background: rgba(255, 255, 255, .08); color: #fff; }
        .nav.active i { color: #22c55e; }
        .main { min-width: 0; display: flex; flex-direction: column; }
        .top { height: 60px; display: flex; align-items: center; gap: 16px; padding: 0 28px; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .crumbs { font-size: 14px; color: #64748b; display: flex; gap: 8px; align-items: center; min-width: 0; }
        .crumbs b { color: #0f172a; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .avatar { margin-left: auto; width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #f59e0b, #ef4444); color: #fff; display: grid; place-items: center; font-size: 13px; font-weight: 700; }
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
        @media (max-width: 760px) { .app { grid-template-columns: 1fr; } .side { display: none; } .content { padding: 16px; } }
    </style>
</head>
<body>
<div class="app">
    <aside class="side" aria-label="Application">
        <div class="brand"><i class="fa-solid fa-leaf" aria-hidden="true"></i> Acme Docs</div>
        <a class="nav" href="{{ url('/') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Dashboard</a>
        <a class="nav active" href="{{ url('/') }}" aria-current="page"><i class="fa-solid fa-folder-open" aria-hidden="true"></i> Documents</a>
        <a class="nav" href="{{ url('/') }}"><i class="fa-solid fa-users" aria-hidden="true"></i> Clients</a>
        <a class="nav" href="{{ url('/') }}"><i class="fa-solid fa-file-signature" aria-hidden="true"></i> Contracts</a>
        <div class="nav-label">Workspace</div>
        <a class="nav" href="{{ url('/') }}"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Reports</a>
        <a class="nav" href="{{ url('/') }}"><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings</a>
    </aside>

    <div class="main">
        <header class="top">
            <nav class="crumbs" aria-label="Breadcrumb"><a href="{{ url('/') }}">Documents</a> <i class="fa-solid fa-chevron-right" style="font-size:10px" aria-hidden="true"></i> <b>{{ $name ?: 'No file' }}</b></nav>
            <span class="avatar" aria-hidden="true">JD</span>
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
</body>
</html>
