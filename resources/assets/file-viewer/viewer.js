/*!
 * Laravel File Viewer: shared viewer shell behaviour.
 * Exposes one global, window.FileViewerUI. No dependencies.
 */
(function (window, document) {
    'use strict';

    var THEME_KEY = 'laravel-file-viewer:theme';
    var THEMES = ['system', 'light', 'dark'];
    var THEME_ICONS = { system: 'fa-circle-half-stroke', light: 'fa-sun', dark: 'fa-moon' };
    // Translations come from the layout (window.FileViewerI18n, built with Laravel's __()); English is the fallback.
    var I18N = window.FileViewerI18n || {};
    function t(text) { return Object.prototype.hasOwnProperty.call(I18N, text) ? I18N[text] : text; }
    var THEME_LABELS = { system: t('Theme: system'), light: t('Theme: light'), dark: t('Theme: dark') };
    var root = document.documentElement;

    function storage(action, value) {
        try {
            if (action === 'get') return window.localStorage.getItem(THEME_KEY);
            window.localStorage.setItem(THEME_KEY, value);
        } catch (e) { /* storage blocked (private mode, sandboxed iframe) */ }
        return null;
    }

    function isDark() {
        var t = root.getAttribute('data-fv-theme');
        if (t === 'dark') return true;
        if (t === 'light') return false;
        return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    }

    function setTheme(theme, persist) {
        if (THEMES.indexOf(theme) === -1) theme = 'system';
        root.setAttribute('data-fv-theme', theme);
        if (persist) storage('set', theme);
        document.querySelectorAll('[data-fv-action="theme"]').forEach(function (btn) {
            var icon = btn.querySelector('i');
            if (icon) icon.className = 'fa-solid ' + THEME_ICONS[theme];
            btn.setAttribute('aria-label', THEME_LABELS[theme]);
            btn.setAttribute('data-tip', THEME_LABELS[theme]);
        });
        document.dispatchEvent(new CustomEvent('fv:theme', { detail: { theme: theme, dark: isDark() } }));
    }

    function cycleTheme() {
        var current = root.getAttribute('data-fv-theme') || 'system';
        setTheme(THEMES[(THEMES.indexOf(current) + 1) % THEMES.length], true);
    }

    var toastEl, toastTimer;
    function toast(message) {
        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.className = 'fv-toast';
            toastEl.setAttribute('role', 'status');
            toastEl.setAttribute('aria-live', 'polite');
            document.body.appendChild(toastEl);
        }
        toastEl.textContent = message;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 2200);
    }

    function copy(text) {
        var done = function () { toast(t('Link copied')); };
        var fail = function () { toast(t('Could not copy the link')); };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, fallback);
        } else {
            fallback();
        }
        function fallback() {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy') ? done() : fail(); } catch (e) { fail(); }
            document.body.removeChild(ta);
        }
    }

    function fullscreenElement() {
        return document.fullscreenElement || document.webkitFullscreenElement || null;
    }

    function toggleFullscreen(el) {
        el = el || root;
        if (fullscreenElement()) {
            (document.exitFullscreen || document.webkitExitFullscreen).call(document);
            return;
        }
        var request = el.requestFullscreen || el.webkitRequestFullscreen;
        if (request) {
            var result = request.call(el);
            if (result && result.catch) result.catch(function () { toast(t('Fullscreen is not available here')); });
        }
    }

    function syncFullscreenButtons() {
        var on = !!fullscreenElement();
        document.querySelectorAll('[data-fv-action="fullscreen"]').forEach(function (btn) {
            var icon = btn.querySelector('i');
            if (icon) icon.className = 'fa-solid ' + (on ? 'fa-compress' : 'fa-expand');
            var label = on ? t('Exit fullscreen (F)') : t('Fullscreen (F)');
            btn.setAttribute('aria-label', label);
            btn.setAttribute('data-tip', label);
        });
    }

    // Only the fullscreen element is painted in fullscreen: move the watermark into it and back.
    function followFullscreen() {
        var mark = document.querySelector('[data-fv-watermark]');
        if (!mark) return;
        var fs = fullscreenElement();
        var host = fs && fs.tagName !== 'IFRAME' && fs.tagName !== 'VIDEO' ? fs : document.body;
        if (mark.parentNode !== host) host.appendChild(mark);
    }
    document.addEventListener('fullscreenchange', followFullscreen);
    document.addEventListener('webkitfullscreenchange', followFullscreen);

    function fullscreenSupported() {
        return !!(root.requestFullscreen || root.webkitRequestFullscreen) &&
            (document.fullscreenEnabled !== false && document.webkitFullscreenEnabled !== false);
    }

    function isTyping(event) {
        var t = event.target;
        return t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
    }

    /**
     * Bind keyboard shortcuts. map: { 'ArrowLeft': fn, '+': fn, ... }.
     * Ignores events while the user types and when modifier keys are held.
     */
    function keys(map) {
        document.addEventListener('keydown', function (event) {
            if (event.defaultPrevented || isTyping(event) || event.metaKey || event.ctrlKey || event.altKey) return;
            var handler = map[event.key];
            if (handler) {
                event.preventDefault();
                handler(event);
            }
        });
    }

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (key) {
            if (key === 'text') node.textContent = attrs[key];
            else if (key === 'className') node.className = attrs[key];
            else node.setAttribute(key, attrs[key]);
        });
        (children || []).forEach(function (child) { if (child) node.appendChild(child); });
        return node;
    }

    /**
     * Show a loading, error or empty state inside a container (usually the stage).
     * state(container, 'loading', { title, text, progress })
     * state(container, 'error', { title, text, retry: fn, download: url })
     * state(container, false) hides it.
     */
    /* ---------- Events ----------
     * emit('page-change', { page: 3, pages: 10 }) dispatches "viewer:page-change" on document and,
     * when the viewer is embedded in a same-origin page (Blade component, FileViewer modal), posts
     * it to the parent, where the FileViewer API re-dispatches it. Cross-origin parents get nothing.
     */
    var MESSAGE_TYPE = 'laravel-file-viewer';

    function emit(name, detail) {
        detail = detail || {};
        document.dispatchEvent(new CustomEvent('viewer:' + name, { detail: detail }));
        if (window.parent && window.parent !== window) {
            try {
                window.parent.postMessage({ type: MESSAGE_TYPE, event: name, detail: detail }, window.location.origin);
            } catch (e) { /* detail not cloneable, or parent gone */ }
        }
    }

    // Commands from the embedding page (same origin only).
    window.addEventListener('message', function (event) {
        if (event.source !== window.parent || event.origin !== window.location.origin) return;
        var data = event.data;
        if (!data || data.type !== MESSAGE_TYPE || !data.command) return;
        if (data.command === 'theme') setTheme(data.value, false);
        document.dispatchEvent(new CustomEvent('viewer:command', { detail: { command: data.command, value: data.value } }));
    });

    function state(container, kind, options) {
        options = options || {};
        var box = container.querySelector(':scope > .fv-state');
        if (!kind) {
            if (box && !box.hidden && box.classList.contains('fv-state--loading')) emit('loaded');
            if (box) box.hidden = true;
            return null;
        }
        if (kind === 'loading') emit('loading');
        if (kind === 'error') emit('error', { message: options.title || t('Preview failed') });
        if (!box) {
            box = el('div', { className: 'fv-state' });
            container.appendChild(box);
        }
        box.hidden = false;
        box.className = 'fv-state fv-state--' + kind;
        box.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        box.setAttribute('aria-live', 'polite');
        box.innerHTML = '';

        if (kind === 'loading') {
            box.appendChild(el('div', { className: 'fv-spinner', 'aria-hidden': 'true' }));
            box.appendChild(el('p', { className: 'fv-state-text', text: options.title || t('Loading…') }));
            if (options.progress) {
                var bar = el('div', { className: 'fv-progress', 'aria-hidden': 'true' }, [el('span')]);
                box.appendChild(bar);
            }
            return box;
        }

        var icon = el('div', { className: 'fv-state-icon', 'aria-hidden': 'true' }, [
            el('i', { className: 'fa-solid ' + (options.icon || (kind === 'error' ? 'fa-triangle-exclamation' : 'fa-circle-info')) })
        ]);
        box.appendChild(icon);
        box.appendChild(el('p', { className: 'fv-state-title', text: options.title || (kind === 'error' ? t('Preview failed') : '') }));
        if (options.text) box.appendChild(el('p', { className: 'fv-state-text', text: options.text }));

        var actions = el('div', { className: 'fv-state-actions' });
        if (options.retry) {
            var retry = el('button', { type: 'button', className: 'fv-btn fv-btn--outline' }, [
                el('i', { className: 'fa-solid fa-rotate-right', 'aria-hidden': 'true' }), el('span', { text: t('Try again') })
            ]);
            retry.addEventListener('click', options.retry);
            actions.appendChild(retry);
        }
        if (options.download) {
            actions.appendChild(el('a', { className: 'fv-btn fv-btn--primary', href: options.download, download: '' }, [
                el('i', { className: 'fa-solid fa-download', 'aria-hidden': 'true' }), el('span', { text: t('Download file') })
            ]));
        }
        if (actions.childNodes.length) box.appendChild(actions);
        return box;
    }

    function progress(container, ratio) {
        var bar = container.querySelector(':scope > .fv-state .fv-progress > span');
        if (bar) bar.style.width = Math.max(0, Math.min(1, ratio)) * 100 + '%';
    }

    /** Append text to the header meta line (e.g. image dimensions, page count). */
    function meta(key, text) {
        var line = document.querySelector('[data-fv-meta]');
        if (!line) return;
        var item = line.querySelector('[data-fv-meta-key="' + key + '"]');
        if (!item) {
            item = el('span', { 'data-fv-meta-key': key });
            line.appendChild(item);
        }
        item.textContent = text;
    }

    /**
     * Scroll `container` so `target` is visible, without scrolling any ancestor (unlike
     * scrollIntoView, which also moves overflow:hidden stages and can hide toolbars).
     * block: 'nearest' (default), 'center' or 'start'.
     */
    function scrollWithin(container, target, block, smooth) {
        if (!container || !target) return;
        var c = container.getBoundingClientRect(), r = target.getBoundingClientRect();
        var top = r.top - c.top + container.scrollTop, next = container.scrollTop;
        if (block === 'center') next = top - (container.clientHeight - r.height) / 2;
        else if (block === 'start') next = top - 12;
        else if (r.top < c.top) next = top - 8;
        else if (r.bottom > c.bottom) next = top + r.height - container.clientHeight + 8;
        container.scrollTo({ top: Math.max(0, next), behavior: smooth ? 'smooth' : 'auto' });
    }

    function init() {
        setTheme(root.getAttribute('data-fv-theme') || 'system', false);
        var title = document.querySelector('.fv-title');
        emit('ready', { name: title ? title.textContent : document.title });

        document.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-fv-action]');
            if (!btn) return;
            var action = btn.getAttribute('data-fv-action');
            if (action === 'theme') cycleTheme();
            if (action === 'fullscreen') toggleFullscreen();
            if (action === 'copy') copy(btn.getAttribute('data-fv-url'));
        });

        if (!fullscreenSupported()) {
            document.querySelectorAll('[data-fv-action="fullscreen"]').forEach(function (btn) { btn.hidden = true; });
        }
        document.addEventListener('fullscreenchange', syncFullscreenButtons);
        document.addEventListener('webkitfullscreenchange', syncFullscreenButtons);
        syncFullscreenButtons();

        if (window.matchMedia) {
            var mq = window.matchMedia('(prefers-color-scheme: dark)');
            var onChange = function () {
                if (root.getAttribute('data-fv-theme') === 'system') setTheme('system', false);
            };
            if (mq.addEventListener) mq.addEventListener('change', onChange); else if (mq.addListener) mq.addListener(onChange);
        }

        keys({
            f: function () { if (fullscreenSupported()) toggleFullscreen(); },
            F: function () { if (fullscreenSupported()) toggleFullscreen(); }
        });
    }

    window.FileViewerUI = {
        state: state,
        progress: progress,
        toast: toast,
        copy: copy,
        keys: keys,
        meta: meta,
        el: el,
        isDark: isDark,
        setTheme: setTheme,
        toggleFullscreen: toggleFullscreen,
        isFullscreen: function () { return !!fullscreenElement(); },
        fullscreenSupported: fullscreenSupported,
        scrollWithin: scrollWithin,
        emit: emit,
        t: t
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})(window, document);
