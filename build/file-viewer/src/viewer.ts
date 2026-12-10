/*!
 * Laravel File Viewer: shared viewer shell behaviour.
 * Exposes one global, window.FileViewerUI. No dependencies.
 * Built from build/file-viewer/src/viewer.ts: edit the source, then run `npm run build` there.
 */
import { MESSAGE_TYPE, type CommandMessage, type Theme, type ViewerEventName } from './protocol';

type Handler = (event: KeyboardEvent) => void;

export interface StateOptions {
    title?: string;
    text?: string;
    icon?: string;
    progress?: boolean;
    retry?: () => void;
    download?: string | null;
}

interface WebkitDocument extends Document {
    webkitFullscreenElement?: Element | null;
    webkitExitFullscreen?: () => void;
    webkitFullscreenEnabled?: boolean;
}
interface WebkitElement extends HTMLElement {
    webkitRequestFullscreen?: () => void;
}

declare global {
    interface Window {
        FileViewerI18n?: Record<string, string>;
        FileViewerUI: FileViewerUIApi;
    }
}

export interface FileViewerUIApi {
    state(container: HTMLElement, kind: 'loading' | 'error' | 'empty' | string | false | null, options?: StateOptions): HTMLElement | null;
    progress(container: HTMLElement, ratio: number): void;
    toast(message: string): void;
    copy(text: string): void;
    keys(map: Record<string, Handler>): void;
    meta(key: string, text: string): void;
    el(tag: string, attrs?: Record<string, string>, children?: Array<Node | null | undefined>): HTMLElement;
    isDark(): boolean;
    setTheme(theme: string, persist?: boolean): void;
    toggleFullscreen(el?: HTMLElement): void;
    isFullscreen(): boolean;
    fullscreenSupported(): boolean;
    scrollWithin(container: HTMLElement | null, target: HTMLElement | null, block?: 'nearest' | 'center' | 'start', smooth?: boolean): void;
    emit(name: ViewerEventName | string, detail?: Record<string, unknown>): void;
    t(text: string): string;
    plural(count: number, forms: string): string;
}

const doc = document as WebkitDocument;
const root = document.documentElement as WebkitElement;

const THEME_KEY = 'laravel-file-viewer:theme';
const THEMES: Theme[] = ['system', 'light', 'dark'];
const THEME_ICONS: Record<Theme, string> = { system: 'fa-circle-half-stroke', light: 'fa-sun', dark: 'fa-moon' };

// Translations come from the layout (window.FileViewerI18n, built with Laravel's __()); English is the fallback.
const I18N: Record<string, string> = window.FileViewerI18n || {};
function t(text: string): string {
    return Object.prototype.hasOwnProperty.call(I18N, text) ? I18N[text] : text;
}
/**
 * Picks the word for a count with the browser's plural rules for the page language.
 * forms: "one: file|other: files"; Russian adds few/many, Arabic zero/two/few/many.
 * Falls back to "other", then to the whole string when it has no categories.
 */
function plural(count: number, forms: string): string {
    const map: Record<string, string> = {};
    forms.split('|').forEach((part) => {
        const m = /^\s*(zero|one|two|few|many|other)\s*:\s*([\s\S]*)$/.exec(part);
        if (m) map[m[1]] = m[2].trim();
    });
    let category = 'other';
    try { category = new Intl.PluralRules(root.lang || 'en').select(count); } catch (e) { /* unknown locale */ }
    return map[category] ?? map.other ?? forms;
}
const THEME_LABELS: Record<Theme, string> = { system: t('Theme: system'), light: t('Theme: light'), dark: t('Theme: dark') };

function storeTheme(value: string): void {
    try {
        window.localStorage.setItem(THEME_KEY, value);
    } catch (e) { /* storage blocked (private mode, sandboxed iframe) */ }
}

function isDark(): boolean {
    const theme = root.getAttribute('data-fv-theme');
    if (theme === 'dark') return true;
    if (theme === 'light') return false;
    return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
}

function setTheme(value: string, persist?: boolean): void {
    const theme: Theme = (THEMES as string[]).indexOf(value) === -1 ? 'system' : value as Theme;
    root.setAttribute('data-fv-theme', theme);
    if (persist) storeTheme(theme);
    document.querySelectorAll('[data-fv-action="theme"]').forEach((btn) => {
        const icon = btn.querySelector('i');
        if (icon) icon.className = 'fa-solid ' + THEME_ICONS[theme];
        btn.setAttribute('aria-label', THEME_LABELS[theme]);
        btn.setAttribute('data-tip', THEME_LABELS[theme]);
    });
    document.dispatchEvent(new CustomEvent('fv:theme', { detail: { theme, dark: isDark() } }));
}

function cycleTheme(): void {
    const current = root.getAttribute('data-fv-theme') || 'system';
    setTheme(THEMES[((THEMES as string[]).indexOf(current) + 1) % THEMES.length], true);
}

let toastEl: HTMLDivElement | null = null;
let toastTimer: number | undefined;
function toast(message: string): void {
    if (!toastEl) {
        toastEl = document.createElement('div');
        toastEl.className = 'fv-toast';
        toastEl.setAttribute('role', 'status');
        toastEl.setAttribute('aria-live', 'polite');
        document.body.appendChild(toastEl);
    }
    const node = toastEl;
    node.textContent = message;
    node.classList.add('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => { node.classList.remove('is-visible'); }, 2200);
}

function copy(text: string): void {
    const done = () => { toast(t('Link copied')); };
    const fail = () => { toast(t('Could not copy the link')); };
    const fallback = () => {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { if (document.execCommand('copy')) done(); else fail(); } catch (e) { fail(); }
        document.body.removeChild(ta);
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, fallback);
    } else {
        fallback();
    }
}

function fullscreenElement(): Element | null {
    return doc.fullscreenElement || doc.webkitFullscreenElement || null;
}

function toggleFullscreen(target?: HTMLElement): void {
    const el = (target || root) as WebkitElement;
    if (fullscreenElement()) {
        (doc.exitFullscreen || doc.webkitExitFullscreen)?.call(doc);
        return;
    }
    const request = el.requestFullscreen || el.webkitRequestFullscreen;
    if (request) {
        const result = request.call(el) as Promise<void> | void;
        if (result && result.catch) result.catch(() => { toast(t('Fullscreen is not available here')); });
    }
}

function syncFullscreenButtons(): void {
    const on = !!fullscreenElement();
    document.querySelectorAll('[data-fv-action="fullscreen"]').forEach((btn) => {
        const icon = btn.querySelector('i');
        if (icon) icon.className = 'fa-solid ' + (on ? 'fa-compress' : 'fa-expand');
        const label = on ? t('Exit fullscreen (F)') : t('Fullscreen (F)');
        btn.setAttribute('aria-label', label);
        btn.setAttribute('data-tip', label);
    });
}

// Only the fullscreen element is painted in fullscreen: move the watermark into it and back.
function followFullscreen(): void {
    const mark = document.querySelector('[data-fv-watermark]');
    if (!mark) return;
    const fs = fullscreenElement();
    const host = fs && fs.tagName !== 'IFRAME' && fs.tagName !== 'VIDEO' ? fs : document.body;
    if (mark.parentNode !== host) host.appendChild(mark);
}
document.addEventListener('fullscreenchange', followFullscreen);
document.addEventListener('webkitfullscreenchange', followFullscreen);

function fullscreenSupported(): boolean {
    return !!(root.requestFullscreen || root.webkitRequestFullscreen) &&
        (doc.fullscreenEnabled !== false && doc.webkitFullscreenEnabled !== false);
}

function isTyping(event: Event): boolean {
    const target = event.target as HTMLElement | null;
    return !!target && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));
}

/**
 * Bind keyboard shortcuts. map: { 'ArrowLeft': fn, '+': fn, ... }.
 * Ignores events while the user types and when modifier keys are held.
 */
function keys(map: Record<string, Handler>): void {
    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || isTyping(event) || event.metaKey || event.ctrlKey || event.altKey) return;
        const handler = map[event.key];
        if (handler) {
            event.preventDefault();
            handler(event);
        }
    });
}

function el(tag: string, attrs?: Record<string, string>, children?: Array<Node | null | undefined>): HTMLElement {
    const node = document.createElement(tag);
    Object.keys(attrs || {}).forEach((key) => {
        const value = (attrs as Record<string, string>)[key];
        if (key === 'text') node.textContent = value;
        else if (key === 'className') node.className = value;
        else node.setAttribute(key, value);
    });
    (children || []).forEach((child) => { if (child) node.appendChild(child); });
    return node;
}

/* ---------- Events ----------
 * emit('page-change', { page: 3, pages: 10 }) dispatches "viewer:page-change" on document and,
 * when the viewer is embedded in a same-origin page (Blade component, FileViewer modal), posts
 * it to the parent, where the FileViewer API re-dispatches it. Cross-origin parents get nothing.
 */
function emit(name: string, detail: Record<string, unknown> = {}): void {
    document.dispatchEvent(new CustomEvent('viewer:' + name, { detail }));
    if (window.parent && window.parent !== window) {
        try {
            window.parent.postMessage({ type: MESSAGE_TYPE, event: name, detail: detail }, window.location.origin);
        } catch (e) { /* detail not cloneable, or parent gone */ }
    }
}

// Commands from the embedding page (same origin only).
window.addEventListener('message', (event: MessageEvent) => {
    if (event.source !== window.parent || event.origin !== window.location.origin) return;
    const data = event.data as Partial<CommandMessage> | null;
    if (!data || data.type !== MESSAGE_TYPE || !data.command) return;
    if (data.command === 'theme') setTheme(String(data.value), false);
    document.dispatchEvent(new CustomEvent('viewer:command', { detail: { command: data.command, value: data.value } }));
});

/**
 * Show a loading, error or empty state inside a container (usually the stage).
 * state(container, 'loading', { title, text, progress })
 * state(container, 'error', { title, text, retry: fn, download: url })
 * state(container, false) hides it.
 */
function state(container: HTMLElement, kind: string | false | null, options: StateOptions = {}): HTMLElement | null {
    let box = container.querySelector<HTMLElement>(':scope > .fv-state');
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
    box.textContent = '';

    if (kind === 'loading') {
        box.appendChild(el('div', { className: 'fv-spinner', 'aria-hidden': 'true' }));
        box.appendChild(el('p', { className: 'fv-state-text', text: options.title || t('Loading…') }));
        if (options.progress) {
            box.appendChild(el('div', { className: 'fv-progress', 'aria-hidden': 'true' }, [el('span')]));
        }
        return box;
    }

    box.appendChild(el('div', { className: 'fv-state-icon', 'aria-hidden': 'true' }, [
        el('i', { className: 'fa-solid ' + (options.icon || (kind === 'error' ? 'fa-triangle-exclamation' : 'fa-circle-info')) }),
    ]));
    box.appendChild(el('p', { className: 'fv-state-title', text: options.title || (kind === 'error' ? t('Preview failed') : '') }));
    if (options.text) box.appendChild(el('p', { className: 'fv-state-text', text: options.text }));

    const actions = el('div', { className: 'fv-state-actions' });
    if (options.retry) {
        const retry = el('button', { type: 'button', className: 'fv-btn fv-btn--outline' }, [
            el('i', { className: 'fa-solid fa-rotate-right', 'aria-hidden': 'true' }), el('span', { text: t('Try again') }),
        ]);
        retry.addEventListener('click', options.retry);
        actions.appendChild(retry);
    }
    if (options.download) {
        actions.appendChild(el('a', { className: 'fv-btn fv-btn--primary', href: options.download, download: '' }, [
            el('i', { className: 'fa-solid fa-download', 'aria-hidden': 'true' }), el('span', { text: t('Download file') }),
        ]));
    }
    if (actions.childNodes.length) box.appendChild(actions);
    return box;
}

function progress(container: HTMLElement, ratio: number): void {
    const bar = container.querySelector<HTMLElement>(':scope > .fv-state .fv-progress > span');
    if (bar) bar.style.width = Math.max(0, Math.min(1, ratio)) * 100 + '%';
}

/** Append text to the header meta line (e.g. image dimensions, page count). */
function meta(key: string, text: string): void {
    const line = document.querySelector('[data-fv-meta]');
    if (!line) return;
    let item = line.querySelector('[data-fv-meta-key="' + key + '"]');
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
function scrollWithin(container: HTMLElement | null, target: HTMLElement | null, block?: 'nearest' | 'center' | 'start', smooth?: boolean): void {
    if (!container || !target) return;
    const c = container.getBoundingClientRect();
    const r = target.getBoundingClientRect();
    const top = r.top - c.top + container.scrollTop;
    let next = container.scrollTop;
    if (block === 'center') next = top - (container.clientHeight - r.height) / 2;
    else if (block === 'start') next = top - 12;
    else if (r.top < c.top) next = top - 8;
    else if (r.bottom > c.bottom) next = top + r.height - container.clientHeight + 8;
    container.scrollTo({ top: Math.max(0, next), behavior: smooth ? 'smooth' : 'auto' });
}

function init(): void {
    setTheme(root.getAttribute('data-fv-theme') || 'system', false);
    const title = document.querySelector('.fv-title');
    emit('ready', { name: title ? title.textContent : document.title });

    document.addEventListener('click', (event) => {
        const btn = (event.target as Element | null)?.closest?.('[data-fv-action]');
        if (!btn) return;
        const action = btn.getAttribute('data-fv-action');
        if (action === 'theme') cycleTheme();
        if (action === 'fullscreen') toggleFullscreen();
        if (action === 'copy') copy(btn.getAttribute('data-fv-url') || '');
    });

    if (!fullscreenSupported()) {
        document.querySelectorAll<HTMLElement>('[data-fv-action="fullscreen"]').forEach((btn) => { btn.hidden = true; });
    }
    document.addEventListener('fullscreenchange', syncFullscreenButtons);
    document.addEventListener('webkitfullscreenchange', syncFullscreenButtons);
    syncFullscreenButtons();

    if (window.matchMedia) {
        const mq = window.matchMedia('(prefers-color-scheme: dark)');
        const onChange = () => {
            if (root.getAttribute('data-fv-theme') === 'system') setTheme('system', false);
        };
        if (mq.addEventListener) mq.addEventListener('change', onChange);
        else if (mq.addListener) mq.addListener(onChange);
    }

    keys({
        f: () => { if (fullscreenSupported()) toggleFullscreen(); },
        F: () => { if (fullscreenSupported()) toggleFullscreen(); },
    });
}

window.FileViewerUI = {
    plural,
    state,
    progress,
    toast,
    copy,
    keys,
    meta,
    el,
    isDark,
    setTheme,
    toggleFullscreen,
    isFullscreen: () => !!fullscreenElement(),
    fullscreenSupported,
    scrollWithin,
    emit,
    t,
};

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
