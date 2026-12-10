/*!
 * Laravel File Viewer: in-page JavaScript API for the host application.
 * Exposes one global, window.FileViewer. No dependencies, no global CSS reset.
 *
 *   const viewer = FileViewer.create({ container: '#preview', source: previewUrl });
 *   viewer.on('page-change', e => console.log(e.detail.page));
 *   FileViewer.open(previewUrl);                     // modal
 *   <a href="{{ $previewUrl }}" data-file-viewer>…</a> // modal on click, gallery with data-file-viewer="group"
 *
 * `source` must be a preview page URL from previewUrl() (signed). The viewer runs in an iframe,
 * so its styles and scripts never touch this page. Events arrive only from same-origin viewers.
 */
(function (window, document) {
    'use strict';

    if (window.FileViewer) return;

    var MESSAGE_TYPE = 'laravel-file-viewer';
    var EVENTS = ['ready', 'loading', 'loaded', 'error', 'close', 'destroy', 'page-change', 'zoom-change', 'file-change'];
    var styleInjected = false;
    var instances = [];

    var CSS = [
        '.lfv-frame{display:block;width:100%;height:100%;border:0;background:transparent}',
        '.lfv-embed{position:relative;width:100%}',
        'dialog.lfv-modal{box-sizing:border-box;width:min(1200px,calc(100vw - 32px));height:calc(100vh - 32px);height:calc(100dvh - 32px);max-width:none;max-height:none;margin:auto;padding:0;border:0;border-radius:14px;overflow:hidden;background:#111318;box-shadow:0 24px 80px rgba(0,0,0,.45)}',
        'dialog.lfv-modal::backdrop{background:rgba(10,12,16,.72)}',
        '.lfv-modal-bar{position:absolute;top:10px;right:10px;z-index:2;display:flex;gap:6px}',
        '.lfv-modal-btn{box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;margin:0;padding:0;border:0;border-radius:10px;background:rgba(17,19,24,.82);color:#fff;font:600 18px/1 system-ui,sans-serif;cursor:pointer}',
        '.lfv-modal-btn:hover{background:rgba(40,44,54,.95)}',
        '.lfv-modal-btn:focus-visible{outline:2px solid #818cf8;outline-offset:2px}',
        '.lfv-modal-btn[hidden]{display:none}',
        '.lfv-modal-nav{position:absolute;top:50%;z-index:2;transform:translateY(-50%);width:40px;height:56px}',
        '.lfv-modal-nav--prev{left:8px}.lfv-modal-nav--next{right:8px}',
        '.lfv-modal-count{position:absolute;left:50%;bottom:10px;z-index:2;transform:translateX(-50%);padding:4px 10px;border-radius:999px;background:rgba(17,19,24,.82);color:#fff;font:500 12px/1.4 system-ui,sans-serif}',
        '.lfv-modal-count[hidden]{display:none}',
        '@media (max-width:640px){dialog.lfv-modal{width:100vw;height:100vh;height:100dvh;border-radius:0}}',
        '@media (prefers-reduced-motion:no-preference){dialog.lfv-modal[open]{animation:lfv-in .16s ease-out}@keyframes lfv-in{from{opacity:0;transform:scale(.98)}to{opacity:1;transform:none}}}'
    ].join('\n');

    function injectStyle() {
        if (styleInjected) return;
        styleInjected = true;
        var style = document.createElement('style');
        style.setAttribute('data-file-viewer', '');
        style.textContent = CSS;
        (document.head || document.documentElement).appendChild(style);
    }

    function resolveElement(target) {
        if (!target) return null;
        if (typeof target === 'string') return document.querySelector(target);
        return target.nodeType === 1 ? target : null;
    }

    function sameOrigin(url) {
        try { return new URL(url, window.location.href).origin === window.location.origin; } catch (e) { return false; }
    }

    function safeSource(url) {
        try {
            var u = new URL(url, window.location.href);
            return u.protocol === 'https:' || u.protocol === 'http:' ? u.href : null;
        } catch (e) { return null; }
    }

    function Viewer(options) {
        options = options || {};
        this.options = options;
        this.items = [];
        this.index = 0;
        this.listeners = {};
        this.frame = null;
        this.dialog = null;
        this.container = resolveElement(options.container);
        this.modal = !this.container;
        this.destroyed = false;

        var self = this;
        EVENTS.forEach(function (name) {
            var key = 'on' + name.replace(/(^|-)(\w)/g, function (m, d, c) { return c.toUpperCase(); });
            if (typeof options[key] === 'function') self.on(name, options[key]);
        });

        this.setItems(options.items || (options.source ? [options.source] : []), options.index || 0);
        instances.push(this);
    }

    Viewer.prototype.on = function (name, fn) {
        (this.listeners[name] = this.listeners[name] || []).push(fn);
        return this;
    };

    Viewer.prototype.off = function (name, fn) {
        var list = this.listeners[name] || [];
        this.listeners[name] = fn ? list.filter(function (f) { return f !== fn; }) : [];
        return this;
    };

    Viewer.prototype.emit = function (name, detail) {
        var event = { type: name, detail: detail || {}, viewer: this };
        (this.listeners[name] || []).slice().forEach(function (fn) {
            try { fn(event); } catch (e) { setTimeout(function () { throw e; }); }
        });
        var target = this.container || this.dialog;
        if (target) target.dispatchEvent(new CustomEvent('viewer:' + name, { detail: event.detail, bubbles: true }));
    };

    Viewer.prototype.setItems = function (items, index) {
        this.items = (items || []).map(function (item) {
            return typeof item === 'string' ? { source: item } : item;
        }).filter(function (item) { return item && safeSource(item.source); });
        this.index = Math.max(0, Math.min(this.items.length - 1, index || 0));
        return this;
    };

    Viewer.prototype.current = function () {
        return this.items[this.index] || null;
    };

    Viewer.prototype.buildFrame = function () {
        var frame = document.createElement('iframe');
        frame.className = 'lfv-frame';
        frame.setAttribute('allow', 'fullscreen');
        return frame;
    };

    Viewer.prototype.load = function () {
        var item = this.current();
        if (!item || !this.frame) return;
        var src = safeSource(item.source);
        this.frame.title = item.title || this.options.title || 'File preview';
        if (this.frame.src !== src) this.frame.src = src;
        this.updateGalleryControls();
    };

    Viewer.prototype.open = function (source) {
        if (this.destroyed) return this;
        if (source) this.setItems([source], 0);
        if (!this.current()) return this;
        injectStyle();

        if (this.modal) {
            if (!this.dialog) this.buildDialog();
            if (!this.dialog.open) {
                this.opener = document.activeElement;
                this.dialog.showModal();
            }
        } else if (!this.frame) {
            var box = document.createElement('div');
            box.className = 'lfv-embed';
            box.style.height = this.options.height || '600px';
            this.frame = this.buildFrame();
            box.appendChild(this.frame);
            this.container.appendChild(box);
            this.box = box;
        }
        this.load();
        return this;
    };

    Viewer.prototype.buildDialog = function () {
        var self = this;
        var dialog = document.createElement('dialog');
        dialog.className = 'lfv-modal';
        dialog.setAttribute('aria-label', this.options.title || 'File preview');

        var bar = document.createElement('div');
        bar.className = 'lfv-modal-bar';
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'lfv-modal-btn';
        close.setAttribute('aria-label', (this.options.labels && this.options.labels.close) || 'Close preview');
        close.textContent = '✕';
        close.addEventListener('click', function () { self.close(); });
        bar.appendChild(close);

        var prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'lfv-modal-btn lfv-modal-nav lfv-modal-nav--prev';
        prev.setAttribute('aria-label', (this.options.labels && this.options.labels.previous) || 'Previous file');
        prev.textContent = '‹';
        prev.addEventListener('click', function () { self.previous(); });

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'lfv-modal-btn lfv-modal-nav lfv-modal-nav--next';
        next.setAttribute('aria-label', (this.options.labels && this.options.labels.next) || 'Next file');
        next.textContent = '›';
        next.addEventListener('click', function () { self.next(); });

        var count = document.createElement('div');
        count.className = 'lfv-modal-count';
        count.setAttribute('aria-live', 'polite');

        this.frame = this.buildFrame();
        dialog.appendChild(this.frame);
        dialog.appendChild(bar);
        dialog.appendChild(prev);
        dialog.appendChild(next);
        dialog.appendChild(count);
        this.controls = { prev: prev, next: next, count: count };

        // Esc (native cancel) and a click on the backdrop close the modal.
        dialog.addEventListener('cancel', function (e) { e.preventDefault(); self.close(); });
        dialog.addEventListener('click', function (e) { if (e.target === dialog) self.close(); });
        dialog.addEventListener('keydown', function (e) {
            if (self.items.length < 2 || e.target !== dialog && e.target.tagName === 'IFRAME') return;
            if (e.key === 'ArrowLeft') { e.preventDefault(); self.previous(); }
            if (e.key === 'ArrowRight') { e.preventDefault(); self.next(); }
        });

        document.body.appendChild(dialog);
        this.dialog = dialog;
    };

    Viewer.prototype.updateGalleryControls = function () {
        if (!this.controls) return;
        var many = this.items.length > 1;
        this.controls.prev.hidden = !many;
        this.controls.next.hidden = !many;
        this.controls.count.hidden = !many;
        this.controls.prev.disabled = this.index === 0;
        this.controls.next.disabled = this.index === this.items.length - 1;
        this.controls.count.textContent = (this.index + 1) + ' / ' + this.items.length;
    };

    Viewer.prototype.go = function (index) {
        if (index < 0 || index >= this.items.length || index === this.index) return this;
        this.index = index;
        this.load();
        this.emit('file-change', { index: index, total: this.items.length, source: this.current().source, title: this.current().title || null });
        return this;
    };

    Viewer.prototype.next = function () { return this.go(this.index + 1); };
    Viewer.prototype.previous = function () { return this.go(this.index - 1); };

    Viewer.prototype.close = function () {
        if (this.dialog && this.dialog.open) {
            this.dialog.close();
            // Unload the document so media stops playing and memory is released.
            if (this.frame) this.frame.src = 'about:blank';
            if (this.opener && typeof this.opener.focus === 'function') this.opener.focus();
            this.emit('close');
        } else if (!this.modal && this.box) {
            this.box.hidden = true;
            this.emit('close');
        }
        return this;
    };

    /** Sends a command to the viewer, e.g. setTheme('dark'). */
    Viewer.prototype.command = function (command, value) {
        if (this.frame && this.frame.contentWindow && sameOrigin(this.frame.src)) {
            this.frame.contentWindow.postMessage({ type: MESSAGE_TYPE, command: command, value: value }, window.location.origin);
        }
        return this;
    };

    Viewer.prototype.setTheme = function (theme) { return this.command('theme', theme); };

    Viewer.prototype.destroy = function () {
        if (this.destroyed) return;
        this.close();
        this.emit('destroy');
        if (this.dialog) this.dialog.remove();
        if (this.box) this.box.remove();
        this.frame = this.dialog = this.box = this.controls = null;
        this.listeners = {};
        this.destroyed = true;
        instances = instances.filter(function (v) { return v !== this; }, this);
    };

    // Route events posted by viewer iframes to the instance that owns the iframe.
    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) return;
        var data = event.data;
        if (!data || data.type !== MESSAGE_TYPE || !data.event || EVENTS.indexOf(data.event) === -1) return;
        for (var i = 0; i < instances.length; i++) {
            var v = instances[i];
            if (v.frame && v.frame.contentWindow === event.source) {
                v.emit(data.event, data.detail || {});
                return;
            }
        }
    });

    var shared = null;

    // <a href="previewUrl" data-file-viewer="group-name" data-file-viewer-title="Report">: opens the modal;
    // links sharing a group become a gallery with previous/next.
    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        var link = event.target.closest && event.target.closest('[data-file-viewer]');
        if (!link) return;
        var href = link.getAttribute('href') || link.getAttribute('data-file-viewer-src');
        if (!href || !safeSource(href)) return;
        event.preventDefault();

        var group = link.getAttribute('data-file-viewer');
        var links = group
            ? Array.prototype.filter.call(document.querySelectorAll('[data-file-viewer]'), function (l) { return l.getAttribute('data-file-viewer') === group; })
            : [link];
        var items = links.map(function (l) {
            return { source: l.getAttribute('href') || l.getAttribute('data-file-viewer-src'), title: l.getAttribute('data-file-viewer-title') || l.textContent.trim() || null };
        });

        if (!shared || shared.destroyed) shared = new Viewer({});
        shared.setItems(items, links.indexOf(link));
        shared.open();
    });

    window.FileViewer = {
        version: '3.0.0',
        create: function (options) {
            var viewer = new Viewer(options);
            if (!viewer.modal && options.autoOpen !== false) viewer.open();
            return viewer;
        },
        open: function (source, options) {
            options = options || {};
            var viewer = new Viewer(Object.assign({}, options, {
                container: null,
                items: Array.isArray(source) ? source : [source]
            }));
            viewer.on('close', function () { viewer.destroy(); });
            return viewer.open();
        },
        events: EVENTS.slice()
    };
})(window, document);
