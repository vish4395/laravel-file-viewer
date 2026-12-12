<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    #fv-nb-stage { background: var(--fv-bg); overflow: auto; }
    .fv-nb { max-width: 960px; margin: 0 auto; padding: 20px 20px 64px; display: flex; flex-direction: column; gap: 14px; }
    .fv-nb-cell { border: 1px solid var(--fv-border); border-radius: 12px; background: var(--fv-surface); overflow: hidden; }
    .fv-nb-cell--markdown { border: 0; background: transparent; }
    .fv-nb-head { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-bottom: 1px solid var(--fv-border); background: var(--fv-surface-2); font: 12px/1.4 var(--fv-mono); color: var(--fv-muted); }
    .fv-nb-prompt { flex: 0 0 auto; font-weight: 600; color: var(--fv-accent); white-space: nowrap; }
    .fv-nb-lang { margin-left: auto; text-transform: uppercase; letter-spacing: .04em; font-size: 10.5px; }
    .fv-nb-body { padding: 12px 14px; }
    .fv-nb-code { margin: 0; padding: 12px 14px; overflow: auto; font: 13px/1.55 var(--fv-mono); color: var(--fv-text); background: var(--fv-surface); white-space: pre; }
    .fv-nb-md { font: 14px/1.65 var(--fv-font); overflow-wrap: anywhere; }
    .fv-nb-md > :first-child { margin-top: 0; }
    .fv-nb-md > :last-child { margin-bottom: 0; }
    .fv-nb-md pre { padding: 10px 12px; border-radius: 8px; background: var(--fv-surface-2); overflow: auto; font: 12.5px/1.5 var(--fv-mono); }
    .fv-nb-md code { font-family: var(--fv-mono); background: var(--fv-surface-2); padding: 1px 5px; border-radius: 4px; }
    .fv-nb-md pre code { background: none; padding: 0; }
    .fv-nb-md table { border-collapse: collapse; max-width: 100%; display: block; overflow: auto; }
    .fv-nb-md th, .fv-nb-md td { border: 1px solid var(--fv-border); padding: 5px 9px; text-align: left; }
    .fv-nb-md img { max-width: 100%; height: auto; }
    .fv-nb-outputs { border-top: 1px solid var(--fv-border); }
    .fv-nb-out-pre { margin: 0; padding: 10px 14px; overflow: auto; font: 12.5px/1.5 var(--fv-mono); color: var(--fv-text); white-space: pre-wrap; overflow-wrap: anywhere; }
    .fv-nb-out-pre--stderr, .fv-nb-out-pre--error { color: #b91c1c; background: color-mix(in srgb, #ef4444 7%, var(--fv-surface)); }
    .fv-nb-html { padding: 10px 14px; overflow: auto; font-size: 13px; }
    .fv-nb-html table { border-collapse: collapse; }
    .fv-nb-html th, .fv-nb-html td { border: 1px solid var(--fv-border); padding: 4px 8px; text-align: left; }
    .fv-nb-img { display: block; max-width: 100%; height: auto; padding: 10px 14px; }
    .fv-nb-notice { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding: 8px 12px; border: 1px solid var(--fv-border); border-radius: 10px; background: var(--fv-surface-2); font-size: 12.5px; color: var(--fv-muted); }
    .fv-nb-notice .fv-btn { height: 28px; font-size: 12px; }
    img[data-fv-src] { display: none; }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-nb-stage" aria-label="{{ $fileName }}"></div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/dompurify/dist/purify.min.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/marked/lib/marked.umd.js') }}"></script>
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-nb-stage');
    var fileUrl = @json($fileUrl);
    var downloadUrl = @json(($viewer['download'] ?? true) ? ($downloadUrl ?? $fileUrl) : null);
    var t = {
        loading: @json(__('Loading…')),
        failed: @json(__('This file could not be displayed')),
        failedText: @json(__('The file may be damaged or use features this viewer does not support. You can still download it.')),
        code: @json(__('Code')),
        blocked: @json(__(':n remote image(s) blocked to protect your privacy.')),
        show: @json(__('Show images'))
    };

    // Output HTML comes from the notebook, so it is untrusted. DOMPurify removes scripts, event
    // handlers and javascript: URLs; these rules keep the preview passive: no inline styles (which
    // could overlay the page or fetch remote resources), no forms or frames, links open outside the
    // viewer, and remote images wait for the user's consent.
    var PURIFY = {
        USE_PROFILE: { html: true },
        FORBID_TAGS: ['style', 'form', 'button', 'textarea', 'select', 'option', 'iframe', 'object', 'embed', 'link', 'meta', 'base',
            'video', 'audio', 'source', 'track', 'picture', 'svg', 'math', 'portal', 'frame', 'frameset'],
        FORBID_ATTR: ['style', 'srcset', 'action', 'formaction', 'background', 'poster', 'xlink:href', 'ping', 'longdesc', 'cite'],
        ALLOW_DATA_ATTR: false
    };

    var blocked = 0;
    var attachments = {};

    DOMPurify.addHook('afterSanitizeAttributes', function (node) {
        if (node.tagName !== 'A' && node.tagName !== 'IMG') {
            ['src', 'href', 'poster', 'data', 'srcset', 'background'].forEach(function (attr) { node.removeAttribute(attr); });
        }
        if (node.tagName === 'A') {
            var href = (node.getAttribute('href') || '').trim();
            if (/^(https?:|mailto:)/i.test(href)) {
                node.setAttribute('target', '_blank');
                node.setAttribute('rel', 'noopener noreferrer nofollow');
            } else {
                node.removeAttribute('href');
            }
        }
        if (node.tagName === 'IMG') {
            var src = (node.getAttribute('src') || '').trim();
            if (/^attachment:/i.test(src)) {
                var name = src.slice(11);
                try { name = decodeURIComponent(name); } catch (e) {}
                if (attachments[name]) node.setAttribute('src', attachments[name]);
                else node.removeAttribute('src');
            } else if (/^https?:\/\//i.test(src)) {
                node.setAttribute('data-fv-src', src);
                node.removeAttribute('src');
                blocked++;
            } else if (!/^data:image\/(png|jpe?g|gif|webp);/i.test(src)) {
                node.removeAttribute('src');
            }
            node.setAttribute('loading', 'lazy');
            node.setAttribute('referrerpolicy', 'no-referrer');
        }
        if (node.tagName === 'INPUT') {
            if (node.getAttribute('type') !== 'checkbox') node.remove();
            else node.setAttribute('disabled', '');
        }
    });

    function sanitize(html) {
        return DOMPurify.sanitize(html, PURIFY);
    }

    function text(value) {
        return Array.isArray(value) ? value.join('') : (value === undefined || value === null ? '' : String(value));
    }

    function element(tag, className, content) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (content !== undefined && content !== null) node.textContent = content;
        return node;
    }

    function imageData(data, type) {
        var raw = text(data).replace(/\s+/g, '');
        return raw && /^[a-z0-9+/=]+$/i.test(raw) ? 'data:' + type + ';base64,' + raw : null;
    }

    function attachmentsOf(cell) {
        var map = {};
        var list = cell.attachments || {};
        Object.keys(list).forEach(function (name) {
            var bundle = list[name] || {};
            ['image/png', 'image/jpeg', 'image/gif', 'image/webp'].forEach(function (mime) {
                var uri = imageData(bundle[mime], mime);
                if (uri) { map[name] = uri; }
            });
        });
        return map;
    }

    function markdown(container, source, cell) {
        attachments = attachmentsOf(cell || {});
        if (!window.marked) {
            container.textContent = source;
            return;
        }
        var rendered = window.marked.parse(source, { gfm: true, breaks: false, async: false });
        rendered = rendered.replace(/attachment:([^"'\s>)]+)/g, function (match, name) {
            var key = name;
            try { key = decodeURIComponent(name); } catch (e) {}
            return attachments[key] || match;
        });
        container.innerHTML = sanitize(rendered);
        container.classList.add('fv-nb-md');
    }

    function renderOutput(node, item) {
        var type = item.output_type;
        var data = item.data || {};
        attachments = {};

        if (type === 'stream') {
            var pre = element('pre', 'fv-nb-out-pre' + (item.name === 'stderr' ? ' fv-nb-out-pre--stderr' : ''), text(item.text));
            node.appendChild(pre);
            return;
        }

        if (type === 'error') {
            var trace = text(item.traceback).replace(/\u001b\[[0-9;]*m/g, '');
            if (!trace) trace = [item.ename, item.evalue].filter(Boolean).join(': ');
            node.appendChild(element('pre', 'fv-nb-out-pre fv-nb-out-pre--error', trace));
            return;
        }

        if (type !== 'execute_result' && type !== 'display_data') return;

        if (data['text/html'] !== undefined) {
            var html = element('div', 'fv-nb-html');
            html.innerHTML = sanitize(text(data['text/html']));
            if (html.textContent.trim() !== '' || html.querySelector('img, table, canvas')) {
                node.appendChild(html);
                return;
            }
        }

        var image = null;
        ['image/png', 'image/jpeg', 'image/gif', 'image/webp'].forEach(function (mime) {
            if (!image) image = imageData(data[mime], mime);
        });
        if (image) {
            var img = element('img', 'fv-nb-img');
            img.src = image;
            img.alt = '';
            node.appendChild(img);
            return;
        }

        if (data['text/markdown'] !== undefined) {
            var md = element('div');
            markdown(md, text(data['text/markdown']), item);
            node.appendChild(md);
            return;
        }

        if (data['text/plain'] !== undefined) {
            node.appendChild(element('pre', 'fv-nb-out-pre', text(data['text/plain'])));
            return;
        }

        if (data['application/json'] !== undefined) {
            var json = data['application/json'];
            if (typeof json !== 'string') {
                try { json = JSON.stringify(json, null, 2); } catch (e) { json = String(json); }
            }
            node.appendChild(element('pre', 'fv-nb-out-pre', json));
        }
    }

    function cell(head, code, outputs) {
        var section = element('section', 'fv-nb-cell');
        section.appendChild(head);
        section.appendChild(code);
        if (outputs.childNodes.length) section.appendChild(outputs);
        return section;
    }

    function render(notebook) {
        var cells = notebook.cells || (notebook.worksheets && notebook.worksheets[0] && notebook.worksheets[0].cells) || [];
        var meta = notebook.metadata || {};
        var language = (meta.kernelspec && meta.kernelspec.language) || (meta.language_info && meta.language_info.name) || '';
        language = /^[a-z0-9+#.-]+$/i.test(language) ? language : '';

        var notebookEl = element('div', 'fv-nb');
        var notice = element('div', 'fv-nb-notice');
        notice.hidden = true;

        cells.forEach(function (current) {
            var type = current.cell_type;
            var input = text(current.source !== undefined ? current.source : current.input);

            if (type === 'markdown' || type === 'raw') {
                var section = element('section', 'fv-nb-cell fv-nb-cell--markdown');
                var body = element('div', 'fv-nb-body');
                if (type === 'markdown') {
                    markdown(body, input, current);
                } else {
                    body.appendChild(element('pre', 'fv-nb-out-pre', input));
                }
                section.appendChild(body);
                notebookEl.appendChild(section);
                return;
            }

            if (type !== 'code') return;

            var head = element('div', 'fv-nb-head');
            var count = current.execution_count;
            head.appendChild(element('span', 'fv-nb-prompt', 'In [' + (count === undefined || count === null ? ' ' : count) + ']:'));
            if (language) head.appendChild(element('span', 'fv-nb-lang', language));
            else head.appendChild(element('span', 'fv-nb-lang', t.code));

            var code = element('pre', 'fv-nb-code');
            code.appendChild(element('code', null, input));

            var outputs = element('div', 'fv-nb-outputs');
            (current.outputs || []).forEach(function (item) { renderOutput(outputs, item); });

            notebookEl.appendChild(cell(head, code, outputs));
        });

        if (blocked) {
            notice.hidden = false;
            notice.appendChild(element('i', 'fa-solid fa-image'));
            notice.appendChild(element('span', null, t.blocked.replace(':n', blocked)));
            var show = element('button', 'fv-btn fv-btn--outline', t.show);
            show.type = 'button';
            show.addEventListener('click', function () {
                stage.querySelectorAll('img[data-fv-src]').forEach(function (img) {
                    var src = img.getAttribute('data-fv-src');
                    if (!/^https?:\/\//i.test(src)) return;
                    img.src = src;
                    img.removeAttribute('data-fv-src');
                });
                notice.hidden = true;
            });
            notice.appendChild(show);
            notebookEl.insertBefore(notice, notebookEl.firstChild);
        }

        stage.appendChild(notebookEl);
        UI.meta('cells', cells.length + ' ' + UI.plural(cells.length, 'one: cell|other: cells'));
        UI.state(stage, false);
    }

    UI.state(stage, 'loading', { title: t.loading });

    fetch(fileUrl)
        .then(function (response) { if (!response.ok) throw new Error('HTTP ' + response.status); return response.json(); })
        .then(function (notebook) {
            if (!notebook || !Array.isArray(notebook.cells || (notebook.worksheets && notebook.worksheets[0] && notebook.worksheets[0].cells))) {
                throw new Error('Not a notebook');
            }
            render(notebook);
        })
        .catch(function () {
            UI.state(stage, 'error', {
                title: t.failed,
                text: t.failedText,
                download: downloadUrl,
                retry: function () { location.reload(); }
            });
        });
})();
</script>
@endpush
