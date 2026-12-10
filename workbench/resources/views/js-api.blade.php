<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>JavaScript API · Laravel File Viewer</title>
    <style>
        body { margin: 0; font: 15px/1.5 system-ui, sans-serif; background: #f6f7fb; color: #1d2130; }
        main { max-width: 1100px; margin: 0 auto; padding: 32px 20px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        .muted { color: #5b6275; margin: 0 0 24px; }
        .row { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 24px; }
        a.file, button { padding: 9px 14px; border-radius: 10px; border: 1px solid #d7dbe6; background: #fff; color: inherit; text-decoration: none; font: inherit; cursor: pointer; }
        a.file:hover, button:hover { border-color: #4f46e5; }
        #inline { border: 1px solid #d7dbe6; border-radius: 12px; overflow: hidden; background: #fff; }
        #log { margin-top: 12px; height: 140px; overflow: auto; padding: 10px; border-radius: 10px; background: #111318; color: #c8d0e0; font: 12px/1.6 ui-monospace, monospace; }
    </style>
    @fileViewerScripts
</head>
<body>
<main>
    <h1>In-page JavaScript API</h1>
    <p class="muted">Links with <code>data-file-viewer="docs"</code> open a modal gallery. Below, <code>FileViewer.create()</code> embeds a viewer and logs its events.</p>

    <div class="row" id="links">
        @foreach ($files as $file)
            <a class="file" href="{{ $file['url'] }}" data-file-viewer="docs">{{ $file['name'] }}</a>
        @endforeach
    </div>

    <div class="row">
        <button type="button" id="dark">Inline: dark theme</button>
        <button type="button" id="light">Inline: light theme</button>
        <button type="button" id="destroy">Inline: destroy</button>
    </div>
    <div id="inline"></div>
    <pre id="log" aria-live="polite"></pre>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var log = document.getElementById('log');
    function write(line) { log.textContent += line + '\n'; log.scrollTop = log.scrollHeight; }
    var viewer = FileViewer.create({ container: '#inline', source: @json($files[0]['url'] ?? ''), height: '520px' });
    FileViewer.events.forEach(function (name) {
        viewer.on(name, function (e) { write('inline  ' + name + ' ' + JSON.stringify(e.detail)); });
    });
    document.addEventListener('viewer:file-change', function (e) { write('modal   file-change ' + JSON.stringify(e.detail)); });
    document.addEventListener('viewer:close', function (e) { write('event   close'); });
    document.getElementById('dark').onclick = function () { viewer.setTheme('dark'); };
    document.getElementById('light').onclick = function () { viewer.setTheme('light'); };
    document.getElementById('destroy').onclick = function () { viewer.destroy(); };
});
</script>
</body>
</html>
