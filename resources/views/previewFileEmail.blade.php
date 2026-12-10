<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<style>
    #fv-mail-stage { background: var(--fv-bg); overflow: auto; }
    .fv-mail { max-width: 920px; margin: 0 auto; padding: 20px 20px 48px; }
    .fv-mail-head { padding: 18px 20px; border-radius: 14px 14px 0 0; background: var(--fv-surface); border: 1px solid var(--fv-border); border-bottom: 0; }
    .fv-mail-subject { margin: 0 0 12px; font-size: 20px; line-height: 1.3; letter-spacing: -.01em; overflow-wrap: anywhere; }
    .fv-mail-fields { display: grid; grid-template-columns: auto 1fr; gap: 4px 14px; margin: 0; font-size: 13.5px; }
    .fv-mail-fields dt { color: var(--fv-muted); }
    .fv-mail-fields dd { margin: 0; overflow-wrap: anywhere; }
    .fv-mail-notice { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 9px 20px; background: color-mix(in srgb, var(--fv-accent) 9%, var(--fv-surface)); border: 1px solid var(--fv-border); border-bottom: 0; font-size: 13px; }
    .fv-mail-body { border: 1px solid var(--fv-border); border-radius: 0 0 14px 14px; background: #fff; overflow: hidden; }
    .fv-mail-body iframe { display: block; width: 100%; min-height: 240px; border: 0; background: #fff; }
    .fv-mail-text { margin: 0; padding: 18px 20px; white-space: pre-wrap; overflow-wrap: anywhere; font: 14px/1.6 var(--fv-font); color: #111; }
    .fv-mail-atts { margin-top: 16px; }
    .fv-mail-atts h2 { margin: 0 0 8px; font-size: 14px; }
    .fv-mail-atts ul { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; }
    .fv-mail-att { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; border: 1px solid var(--fv-border); background: var(--fv-surface); font-size: 13px; }
    .fv-mail-att i { color: var(--fv-muted); }
    .fv-mail-att span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .fv-mail-att small { color: var(--fv-muted); }
    .fv-mail-att a { flex: 0 0 auto; }
</style>
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-mail-stage" aria-label="{{ __('Email') }}"></div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/dompurify/dist/purify.min.js') }}"></script>
@if (strtolower((string) $extension) === 'msg')
<script src="{{ asset('vendor/laravel-file-viewer/extra-viewers/msg.min.js') }}"></script>
@else
<script src="{{ asset('vendor/laravel-file-viewer/extra-viewers/eml.min.js') }}"></script>
@endif
<script>
(function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-mail-stage');
    var fileUrl = @json($fileUrl);
    var ext = @json(strtolower((string) $extension));
    var canDownload = @json((bool) ($viewer['download'] ?? true));
    var downloadUrl = canDownload ? @json($downloadUrl ?? $fileUrl) : null;
    var INLINE_LIMIT = 5 * 1024 * 1024; // inline cid: images embedded up to this size each
    var t = {
        loading: @json(__('Loading email…')), failed: @json(__('This email could not be displayed')),
        failedText: @json(__('The file may be damaged or not an email message. You can still download it.')),
        from: @json(__('From')), to: @json(__('To')), cc: @json(__('Cc')), date: @json(__('Date')), noSubject: @json(__('(no subject)')),
        attachments: @json(__('Attachments')), download: @json(__('Download')),
        blocked: @json(__(':n remote image(s) blocked to protect your privacy.')), show: @json(__('Show images'))
    };

    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined && text !== null) n.textContent = text; return n; }
    function bytes(n) { if (!n) return ''; var u = ['B', 'KB', 'MB', 'GB'], i = Math.min(3, Math.floor(Math.log(n) / Math.log(1024))); return (n / Math.pow(1024, i)).toFixed(i ? 1 : 0) + ' ' + u[i]; }
    function addr(a) { if (!a) return ''; return (Array.isArray(a) ? a : [a]).map(function (x) { return x.name && x.address ? x.name + ' <' + x.address + '>' : (x.address || x.name || ''); }).filter(Boolean).join(', '); }
    function toBytes(content) { return content instanceof ArrayBuffer ? new Uint8Array(content) : (content instanceof Uint8Array ? content : new TextEncoder().encode(String(content || ''))); }
    function toDataUrl(type, data) {
        var s = '', b = toBytes(data);
        for (var i = 0; i < b.length; i += 0x8000) s += String.fromCharCode.apply(null, b.subarray(i, i + 0x8000));
        return 'data:' + type + ';base64,' + btoa(s);
    }

    /* Normalized message: { subject, from, to, cc, date, html, text, attachments: [{ name, type, size, data, cid }] } */
    function fromEml(buffer) {
        return window.FVEml.parse(buffer).then(function (m) {
            return {
                subject: m.subject, from: addr(m.from), to: addr(m.to), cc: addr(m.cc), date: m.date ? new Date(m.date) : null,
                html: m.html || '', text: m.text || '',
                attachments: (m.attachments || []).map(function (a) {
                    var data = toBytes(a.content);
                    return { name: a.filename || 'attachment', type: a.mimeType || 'application/octet-stream', size: data.length, data: data, cid: a.contentId ? a.contentId.replace(/^<|>$/g, '') : null, inline: a.disposition === 'inline' };
                })
            };
        });
    }
    function fromMsg(buffer) {
        var reader = new window.FVMsg(buffer), d = reader.getFileData();
        if (d.error) throw new Error(d.error);
        var html = d.bodyHtml || (d.html ? new TextDecoder().decode(d.html) : '');
        return Promise.resolve({
            subject: d.subject, from: d.senderName && d.senderEmail ? d.senderName + ' <' + d.senderEmail + '>' : (d.senderEmail || d.senderName || ''),
            to: (d.recipients || []).filter(function (r) { return r.recipType !== 'cc'; }).map(function (r) { return r.name && r.email ? r.name + ' <' + r.email + '>' : (r.email || r.name); }).join(', '),
            cc: (d.recipients || []).filter(function (r) { return r.recipType === 'cc'; }).map(function (r) { return r.email || r.name; }).join(', '),
            date: d.messageDeliveryTime || d.clientSubmitTime ? new Date(d.messageDeliveryTime || d.clientSubmitTime) : null,
            html: html, text: d.body || '',
            attachments: (d.attachments || []).map(function (a) {
                var file = reader.getAttachment(a), data = toBytes(file.content);
                return { name: file.fileName || a.fileName || 'attachment', type: a.attachMimeTag || 'application/octet-stream', size: data.length, data: data, cid: a.pidContentId || null, inline: !!a.attachmentHidden };
            })
        });
    }

    /*
     * The HTML body is sanitized (no scripts, forms, iframes, event handlers, javascript: links) and shown
     * in a sandboxed frame without scripts. Remote images, CSS images and tracking pixels are removed until
     * the user asks for them; inline (cid:) images are embedded from the message's own attachments.
     */
    function sanitize(html, cids, allowRemote) {
        var blocked = 0;
        var remote = /^\s*(https?:)?\/\//i;
        DOMPurify.removeAllHooks();
        DOMPurify.addHook('afterSanitizeAttributes', function (node) {
            ['src', 'background', 'poster', 'srcset'].forEach(function (attr) {
                if (!node.hasAttribute(attr)) return;
                var v = node.getAttribute(attr);
                if (/^cid:/i.test(v)) {
                    var cid = v.slice(4).replace(/^<|>$/g, '');
                    cids[cid] ? node.setAttribute(attr, cids[cid]) : node.removeAttribute(attr);
                } else if (remote.test(v) && !allowRemote) {
                    node.removeAttribute(attr); blocked++;
                } else if (!/^(data:image\/|https?:)/i.test(v)) {
                    node.removeAttribute(attr);
                }
            });
            if (node.hasAttribute('style') && /url\s*\(/i.test(node.getAttribute('style')) && !allowRemote) {
                node.setAttribute('style', node.getAttribute('style').replace(/url\s*\([^)]*\)/gi, 'none')); blocked++;
            }
            if (node.tagName === 'A' && node.hasAttribute('href')) { node.setAttribute('target', '_blank'); node.setAttribute('rel', 'noopener noreferrer nofollow'); }
        });
        var clean = DOMPurify.sanitize(html, {
            WHOLE_DOCUMENT: false, FORBID_TAGS: ['form', 'input', 'button', 'textarea', 'select', 'iframe', 'frame', 'object', 'embed', 'link', 'meta', 'base', 'video', 'audio', 'source', 'svg', 'math', 'style'],
            FORBID_ATTR: ['action', 'formaction', 'ping'], ALLOW_DATA_ATTR: false
        });
        DOMPurify.removeAllHooks();
        return { html: clean, blocked: blocked };
    }

    function showBody(container, message, allowRemote) {
        container.textContent = '';
        if (!message.html) {
            container.appendChild(el('pre', 'fv-mail-text', message.text || ''));
            return 0;
        }
        var cids = {};
        message.attachments.forEach(function (a) { if (a.cid && /^image\//.test(a.type) && a.size <= INLINE_LIMIT) cids[a.cid] = toDataUrl(a.type, a.data); });
        var result = sanitize(message.html, cids, allowRemote);
        var frame = document.createElement('iframe');
        // No allow-scripts (and a CSP without script-src): nothing in the message can run. Same origin
        // only so this page can measure the content height; without scripts the frame cannot use it.
        frame.setAttribute('sandbox', 'allow-same-origin allow-popups allow-popups-to-escape-sandbox');
        frame.setAttribute('referrerpolicy', 'no-referrer');
        frame.title = message.subject || 'Email';
        frame.srcdoc = '<!doctype html><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data: ' + (allowRemote ? 'https: http:' : '') + '; style-src \'unsafe-inline\'"><base target="_blank"><style>body{margin:0;padding:18px 20px;font:14px/1.6 -apple-system,Segoe UI,Arial,sans-serif;color:#111;overflow-wrap:anywhere}img{max-width:100%;height:auto}</style>' + result.html;
        frame.addEventListener('load', function () {
            var fit = function () {
                try { frame.style.height = Math.max(240, frame.contentDocument.documentElement.scrollHeight + 4) + 'px'; } catch (e) { frame.style.height = '70vh'; }
            };
            fit();
            // Images change the height as they load.
            try { frame.contentDocument.querySelectorAll('img').forEach(function (img) { img.addEventListener('load', fit); }); } catch (e) {}
        });
        container.appendChild(frame);
        return result.blocked;
    }

    function render(message) {
        var wrap = el('article', 'fv-mail');
        var head = el('header', 'fv-mail-head');
        head.appendChild(el('h2', 'fv-mail-subject', message.subject || t.noSubject));
        var dl = el('dl', 'fv-mail-fields');
        [[t.from, message.from], [t.to, message.to], [t.cc, message.cc], [t.date, message.date && !isNaN(message.date) ? message.date.toLocaleString(document.documentElement.lang) : '']].forEach(function (f) {
            if (!f[1]) return;
            dl.appendChild(el('dt', null, f[0])); dl.appendChild(el('dd', null, f[1]));
        });
        head.appendChild(dl);
        wrap.appendChild(head);

        var notice = el('div', 'fv-mail-notice');
        notice.hidden = true;
        wrap.appendChild(notice);
        var body = el('div', 'fv-mail-body');
        wrap.appendChild(body);
        var blocked = showBody(body, message, false);
        if (blocked) {
            notice.hidden = false;
            notice.appendChild(el('i', 'fa-solid fa-image'));
            notice.appendChild(el('span', null, t.blocked.replace(':n', blocked)));
            var show = el('button', 'fv-btn fv-btn--outline', t.show);
            show.type = 'button';
            show.addEventListener('click', function () { notice.hidden = true; showBody(body, message, true); });
            notice.appendChild(show);
        }

        var listed = message.attachments.filter(function (a) { return !(a.inline && a.cid); });
        if (listed.length) {
            var atts = el('section', 'fv-mail-atts');
            atts.appendChild(el('h2', null, t.attachments + ' (' + listed.length + ')'));
            var ul = el('ul');
            listed.forEach(function (a) {
                var li = el('li', 'fv-mail-att');
                li.appendChild(el('i', 'fa-solid fa-paperclip'));
                li.appendChild(el('span', null, a.name)).title = a.name;
                li.appendChild(el('small', null, bytes(a.size)));
                if (canDownload) {
                    var link = el('a', 'fv-btn', null);
                    link.setAttribute('aria-label', t.download + ': ' + a.name);
                    link.appendChild(el('i', 'fa-solid fa-download'));
                    // Downloaded as an opaque file: never opened in this page.
                    link.href = URL.createObjectURL(new Blob([a.data], { type: 'application/octet-stream' }));
                    link.download = a.name.replace(/[\\/\x00-\x1f]/g, '_');
                    li.appendChild(link);
                }
                ul.appendChild(li);
            });
            atts.appendChild(ul);
            wrap.appendChild(atts);
        }
        stage.appendChild(wrap);
        UI.meta('attachments', listed.length + ' ' + t.attachments.toLowerCase());
    }

    UI.state(stage, 'loading', { title: t.loading });
    fetch(fileUrl)
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.arrayBuffer(); })
        .then(function (buffer) { return ext === 'msg' ? fromMsg(buffer) : fromEml(buffer); })
        .then(function (message) { UI.state(stage, false); render(message); })
        .catch(function () {
            UI.state(stage, 'error', { title: t.failed, text: t.failedText, download: downloadUrl, retry: function () { location.reload(); } });
        });
})();
</script>
@endpush
