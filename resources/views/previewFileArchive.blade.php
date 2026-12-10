<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    #fv-archive-stage { background: var(--fv-surface); }
    .fv-archive-scroll { position: absolute; inset: 0; overflow: auto; }
    .fv-archive-inner { max-width: 960px; margin: 0 auto; padding: 20px 20px 48px; }
    .fv-archive-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
    .stat-pill { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 10px; background: var(--fv-surface-2); border-radius: 999px; font-size: 12px; color: var(--fv-muted); font-variant-numeric: tabular-nums; }
    .fv-archive-search { position: relative; margin-left: auto; }
    .fv-archive-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px; color: var(--fv-muted); }
    #archive-search { width: 240px; height: 34px; padding: 0 10px 0 30px; border: 1px solid var(--fv-border); border-radius: 8px; background: var(--fv-surface-2); color: var(--fv-text); font: 13px var(--fv-font); }
    #archive-search:focus { outline: 2px solid var(--fv-accent); outline-offset: 1px; }
    .fv-archive-list { border: 1px solid var(--fv-border); border-radius: 12px; padding: 6px; }
    #archive-tree ul { margin: 0; padding: 0; }
    #archive-tree li { list-style: none; }
    #archive-tree .entry { display: flex; align-items: center; gap: 10px; width: 100%; padding: 7px 10px; border: 0; border-radius: 8px; background: none; font: 13px var(--fv-font); color: var(--fv-text); text-align: left; cursor: default; }
    #archive-tree .entry:hover { background: var(--fv-surface-2); }
    #archive-tree button.entry { cursor: pointer; font-weight: 600; }
    #archive-tree button.entry:focus-visible { outline: 2px solid var(--fv-accent); outline-offset: -2px; }
    #archive-tree .entry .caret { width: 10px; font-size: 10px; color: var(--fv-muted); transition: transform .15s var(--fv-ease); }
    #archive-tree button.entry[aria-expanded="false"] .caret { transform: rotate(-90deg); }
    #archive-tree .entry .ico { width: 16px; text-align: center; flex-shrink: 0; }
    #archive-tree .entry .name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #archive-tree .entry .size { margin-left: auto; font-size: 12px; color: var(--fv-muted); white-space: nowrap; font-variant-numeric: tabular-nums; }
    #archive-tree .children { margin-left: 17px !important; padding-left: 8px !important; border-left: 1px solid var(--fv-border); }
    #archive-tree .file-spacer { width: 10px; }
    @media (max-width: 640px) { .fv-archive-search { margin-left: 0; width: 100%; } #archive-search { width: 100%; } }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-archive-stage">
            <div class="fv-archive-scroll" id="archive-content" hidden>
                <div class="fv-archive-inner">
                    <div class="fv-archive-head">
                        <span id="stat-files" class="stat-pill"><i class="fa-regular fa-file" aria-hidden="true"></i> <span></span></span>
                        <span id="stat-dirs" class="stat-pill"><i class="fa-regular fa-folder" aria-hidden="true"></i> <span></span></span>
                        <span id="stat-size" class="stat-pill"><i class="fa-solid fa-box-open" aria-hidden="true"></i> <span></span></span>
                        <label class="fv-archive-search">
                            <span class="fv-sr-only">{{ __('Filter files') }}</span>
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input id="archive-search" type="search" placeholder="{{ __('Filter files') }}" autocomplete="off">
                        </label>
                    </div>
                    <div class="fv-archive-list"><div id="archive-tree" role="tree" aria-label="{{ __('Archive contents') }}"></div></div>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/docx-preview/jszip.min.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-archive-stage');
    UI.state(stage, 'loading', { title: @json(__('Reading archive…')) });
    // Only ZIP files are routed here (by MIME type or .zip extension), so no extension check is needed.
    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        var k = 1024, sizes = ['B', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[Math.min(i, sizes.length - 1)];
    }

    function buildTree(files) {
        var root = {};
        files.forEach(function (f) {
            var parts = f.name.replace(/\/$/, '').split('/');
            var node = root;
            parts.forEach(function (part, idx) {
                if (!node[part]) {
                    node[part] = { __meta: { isDir: idx < parts.length - 1 || f.dir, size: f.size, date: f.date } };
                }
                node = node[part];
            });
        });
        return root;
    }

    var ICONS = {
        pdf: ['fa-file-pdf', '#e5484d'], doc: ['fa-file-word', '#2f6fde'], docx: ['fa-file-word', '#2f6fde'],
        xls: ['fa-file-excel', '#17945a'], xlsx: ['fa-file-excel', '#17945a'], csv: ['fa-file-csv', '#12a594'],
        ppt: ['fa-file-powerpoint', '#e2662b'], pptx: ['fa-file-powerpoint', '#e2662b'],
        jpg: ['fa-file-image', '#8b5cf6'], jpeg: ['fa-file-image', '#8b5cf6'], png: ['fa-file-image', '#8b5cf6'], gif: ['fa-file-image', '#8b5cf6'], svg: ['fa-file-image', '#8b5cf6'], webp: ['fa-file-image', '#8b5cf6'],
        mp4: ['fa-file-video', '#d6409f'], mov: ['fa-file-video', '#d6409f'], mp3: ['fa-file-audio', '#e09b0b'], wav: ['fa-file-audio', '#e09b0b'],
        zip: ['fa-file-zipper', '#b7791f'], rar: ['fa-file-zipper', '#b7791f'], gz: ['fa-file-zipper', '#b7791f'],
        js: ['fa-file-code', '#0090c8'], ts: ['fa-file-code', '#0090c8'], php: ['fa-file-code', '#0090c8'], html: ['fa-file-code', '#0090c8'], css: ['fa-file-code', '#0090c8'], json: ['fa-file-code', '#0090c8'], xml: ['fa-file-code', '#0090c8'],
        txt: ['fa-file-lines', null], md: ['fa-file-lines', null], log: ['fa-file-lines', null]
    };
    function iconFor(name) {
        var ext = name.indexOf('.') > -1 ? name.split('.').pop().toLowerCase() : '';
        return ICONS[ext] || ['fa-file', null];
    }

    function childKeys(node) {
        return Object.keys(node).filter(function (k) { return k !== '__meta'; });
    }

    // True if this entry or anything below it matches the filter.
    function matches(key, node, query) {
        if (!query || key.toLowerCase().indexOf(query) !== -1) return true;
        return childKeys(node).some(function (k) { return matches(k, node[k], query); });
    }

    function renderTree(node, query) {
        var ul = document.createElement('ul');
        ul.className = 'archive-node m-0 p-0';
        var keys = childKeys(node).sort(function (a, b) {
            var aDir = (node[a].__meta && node[a].__meta.isDir) || childKeys(node[a]).length > 0;
            var bDir = (node[b].__meta && node[b].__meta.isDir) || childKeys(node[b]).length > 0;
            if (aDir && !bDir) return -1;
            if (!aDir && bDir) return 1;
            return a.localeCompare(b);
        });

        keys.forEach(function (key) {
            var child = node[key];
            var meta  = child.__meta || {};
            var kids  = childKeys(child);
            var isDir = meta.isDir || kids.length > 0;

            if (!matches(key, child, query)) return;

            var li  = document.createElement('li');
            li.setAttribute('role', 'treeitem');
            var div = document.createElement(isDir ? 'button' : 'div');
            div.className = 'entry' + (isDir ? ' is-dir' : '');
            if (isDir) { div.type = 'button'; div.setAttribute('aria-expanded', 'true'); }

            var caret = document.createElement('i');
            caret.className = isDir ? 'fa-solid fa-chevron-down caret' : 'file-spacer';
            caret.setAttribute('aria-hidden', 'true');

            var icon = document.createElement('i');
            var ic = isDir ? ['fa-folder', '#e0a526'] : iconFor(key);
            icon.className = 'fa-solid ' + ic[0] + ' ico';
            if (isDir) icon.className = 'fa-solid fa-folder ico';
            icon.style.color = ic[1] || 'var(--fv-muted)';
            icon.setAttribute('aria-hidden', 'true');

            var name = document.createElement('span');
            name.className = 'name';
            name.textContent = key;

            div.appendChild(caret);
            div.appendChild(icon);
            div.appendChild(name);

            if (!isDir && meta.size !== undefined) {
                var size = document.createElement('span');
                size.className = 'size';
                size.textContent = formatBytes(meta.size);
                div.appendChild(size);
            }

            li.appendChild(div);

            if (kids.length) {
                // A folder whose own name matches shows all of its contents.
                var childQuery = (query && key.toLowerCase().indexOf(query) !== -1) ? '' : query;
                var nested = renderTree(child, childQuery);
                nested.className += ' children';
                nested.setAttribute('role', 'group');
                li.appendChild(nested);
                div.addEventListener('click', function () {
                    var open = div.getAttribute('aria-expanded') !== 'true';
                    div.setAttribute('aria-expanded', open ? 'true' : 'false');
                    nested.hidden = !open;
                });
            }

            ul.appendChild(li);
        });
        return ul;
    }

    // Limits (config archive.*): very large archives are not downloaded into the browser, and only
    // the first MAX_ENTRIES entries are listed. Entries are never decompressed, only listed.
    var MAX_BYTES = @json((int) config('laravel-file-viewer.archive.max_size', 200 * 1024 * 1024));
    var MAX_ENTRIES = @json((int) config('laravel-file-viewer.archive.max_entries', 5000));
    var fileSize = @json((int) ($metadata['size'] ?? 0));
    if (MAX_BYTES > 0 && fileSize > MAX_BYTES) {
        UI.state(stage, 'error', {
            icon: 'fa-file-zipper',
            title: @json(__('This archive is too large to preview')),
            text: @json(__('Download it to see its contents.')),
            download: @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null)
        });
        return;
    }

    fetch(@json($fileUrl))
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.arrayBuffer();
        })
        .then(function (buf) {
            return JSZip.loadAsync(buf);
        })
        .then(function (zip) {
            var files = [];
            var totalSize = 0;
            var dirCount  = 0;
            var fileCount = 0;

            var totalEntries = 0;
            zip.forEach(function (path, entry) {
                totalEntries++;
                // JSZip exposes sizes only through its internal _data object.
                var size = (entry._data && entry._data.uncompressedSize) || 0;
                if (!entry.dir) { fileCount++; totalSize += size; }
                if (MAX_ENTRIES > 0 && files.length >= MAX_ENTRIES) return;
                files.push({ name: path, dir: entry.dir, size: size, date: entry.date });
            });
            if (MAX_ENTRIES > 0 && totalEntries > MAX_ENTRIES) {
                UI.toast(@json(__('Showing the first :n entries')).replace(':n', MAX_ENTRIES.toLocaleString()));
            }

            var tree = buildTree(files);
            // Many ZIP files store no entries for folders, so count them from the tree.
            dirCount = (function count(node) {
                return childKeys(node).reduce(function (n, k) {
                    var c = node[k], isDir = (c.__meta && c.__meta.isDir) || childKeys(c).length > 0;
                    return n + (isDir ? 1 + count(c) : 0);
                }, 0);
            })(tree);

            UI.state(stage, false);
            document.getElementById('archive-content').hidden = false;
            UI.meta('entries', fileCount + ' ' + window.FileViewerUI.plural(fileCount, @json(__('one: file|other: files'))));

            document.querySelector('#stat-files span').textContent = fileCount.toLocaleString(document.documentElement.lang) + ' ' + window.FileViewerUI.plural(fileCount, @json(__('one: file|other: files')));
            document.querySelector('#stat-dirs span').textContent  = dirCount.toLocaleString(document.documentElement.lang) + ' ' + window.FileViewerUI.plural(dirCount, @json(__('one: folder|other: folders')));
            document.querySelector('#stat-size span').textContent  = @json(__(':size uncompressed')).replace(':size', formatBytes(totalSize));

            var treeEl = document.getElementById('archive-tree');
            treeEl.appendChild(renderTree(tree, ''));

            document.getElementById('archive-search').addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                treeEl.textContent = '';
                treeEl.appendChild(renderTree(tree, q || ''));
            });
        })
        .catch(function () {
            UI.state(stage, 'error', {
                title: @json(__('This archive could not be read')),
                text: @json(__('The file may be damaged, encrypted or not a ZIP archive. You can still download it.')),
                retry: function () { window.location.reload(); },
                download: @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null)
            });
        });
})();
</script>
@endpush
