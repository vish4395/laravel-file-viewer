<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Languages · Laravel File Viewer</title>
    <style>
        body { margin: 0; font: 15px/1.5 system-ui, sans-serif; background: #f6f7fb; color: #1d2130; }
        main { max-width: 1200px; margin: 0 auto; padding: 32px 20px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        .muted { color: #5b6275; margin: 0 0 20px; }
        .row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        a.lang { padding: 8px 14px; border-radius: 10px; border: 1px solid #d7dbe6; background: #fff; color: inherit; text-decoration: none; }
        a.lang:hover, a.lang[aria-current] { border-color: #4f46e5; color: #4f46e5; }
        select { padding: 8px 10px; border-radius: 10px; border: 1px solid #d7dbe6; font: inherit; }
        iframe { width: 100%; height: 72vh; border: 1px solid #d7dbe6; border-radius: 12px; background: #fff; }
    </style>
</head>
<body>
<main>
    <h1>Interface languages</h1>
    <p class="muted">The 11 most-spoken languages ship with the package. Pick a language and a file; the preview uses <code>->locale('{{ $current }}')</code>. <a href="/">← Back</a></p>
    <div class="row">
        @foreach ($languages as $code => $label)
            <a class="lang" href="?locale={{ $code }}&path={{ urlencode($path) }}" @if ($code === $current) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </div>
    <form class="row">
        <input type="hidden" name="locale" value="{{ $current }}">
        <select name="path" onchange="this.form.submit()">
            @foreach ($files as $file)
                <option @selected($file === $path)>{{ $file }}</option>
            @endforeach
        </select>
    </form>
    <iframe src="{{ $src }}" title="Preview"></iframe>
</main>
</body>
</html>
