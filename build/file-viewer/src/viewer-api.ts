/** The host-page Viewer class and its types (bundled into embed.js). */
import { MESSAGE_TYPE, VIEWER_EVENTS, type EventMessage, type ViewerEventName } from './protocol';

export interface ViewerItem {
    source: string;
    title?: string | null;
}

export interface ViewerEvent {
    type: ViewerEventName;
    detail: Record<string, unknown>;
    viewer: Viewer;
}

export type ViewerListener = (event: ViewerEvent) => void;

export interface ViewerOptions {
    /** Element or selector for an inline viewer. Leave out for a modal. */
    container?: string | Element | null;
    /** One preview URL (from previewUrl()). */
    source?: string;
    /** Several preview URLs: a gallery with previous/next. */
    items?: Array<string | ViewerItem>;
    /** First item shown in a gallery. */
    index?: number;
    /** Height of an inline viewer. Default 600px. */
    height?: string;
    /** Accessible title of the frame and modal. */
    title?: string;
    /** Labels of the modal buttons, for translation. */
    labels?: { close?: string; previous?: string; next?: string };
    /** Inline viewers open immediately unless this is false. */
    autoOpen?: boolean;
    onReady?: ViewerListener;
    onLoading?: ViewerListener;
    onLoaded?: ViewerListener;
    onError?: ViewerListener;
    onClose?: ViewerListener;
    onDestroy?: ViewerListener;
    onPageChange?: ViewerListener;
    onZoomChange?: ViewerListener;
    onFileChange?: ViewerListener;
}

export interface FileViewerApi {
    version: string;
    create(options: ViewerOptions): Viewer;
    open(source: string | Array<string | ViewerItem>, options?: ViewerOptions): Viewer;
    events: ViewerEventName[];
}


const CSS = [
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
    '@media (prefers-reduced-motion:no-preference){dialog.lfv-modal[open]{animation:lfv-in .16s ease-out}@keyframes lfv-in{from{opacity:0;transform:scale(.98)}to{opacity:1;transform:none}}}',
].join('\n');

let styleInjected = false;
export let instances: Viewer[] = [];

function injectStyle(): void {
    if (styleInjected) return;
    styleInjected = true;
    const style = document.createElement('style');
    style.setAttribute('data-file-viewer', '');
    style.textContent = CSS;
    (document.head || document.documentElement).appendChild(style);
}

function resolveElement(target: ViewerOptions['container']): Element | null {
    if (!target) return null;
    if (typeof target === 'string') return document.querySelector(target);
    return target.nodeType === 1 ? target : null;
}

function sameOrigin(url: string): boolean {
    try { return new URL(url, window.location.href).origin === window.location.origin; } catch (e) { return false; }
}

/** Only http(s) URLs are loaded into the frame. */
export function safeSource(url: string | null | undefined): string | null {
    if (!url) return null;
    try {
        const u = new URL(url, window.location.href);
        return u.protocol === 'https:' || u.protocol === 'http:' ? u.href : null;
    } catch (e) { return null; }
}

function listenerKey(name: ViewerEventName): keyof ViewerOptions {
    return ('on' + name.replace(/(^|-)(\w)/g, (_m, _d, c: string) => c.toUpperCase())) as keyof ViewerOptions;
}

export class Viewer {
    readonly options: ViewerOptions;
    items: ViewerItem[] = [];
    index = 0;
    frame: HTMLIFrameElement | null = null;
    dialog: HTMLDialogElement | null = null;
    readonly container: Element | null;
    readonly modal: boolean;
    destroyed = false;
    private listeners: Partial<Record<ViewerEventName, ViewerListener[]>> = {};
    private box: HTMLDivElement | null = null;
    private opener: Element | null = null;
    private controls: { prev: HTMLButtonElement; next: HTMLButtonElement; count: HTMLDivElement } | null = null;

    constructor(options: ViewerOptions = {}) {
        this.options = options;
        this.container = resolveElement(options.container);
        this.modal = !this.container;

        VIEWER_EVENTS.forEach((name) => {
            const fn = options[listenerKey(name)];
            if (typeof fn === 'function') this.on(name, fn as ViewerListener);
        });

        this.setItems(options.items || (options.source ? [options.source] : []), options.index || 0);
        instances.push(this);
    }

    on(name: ViewerEventName, fn: ViewerListener): this {
        (this.listeners[name] = this.listeners[name] || []).push(fn);
        return this;
    }

    off(name: ViewerEventName, fn?: ViewerListener): this {
        const list = this.listeners[name] || [];
        this.listeners[name] = fn ? list.filter((f) => f !== fn) : [];
        return this;
    }

    emit(name: ViewerEventName, detail: Record<string, unknown> = {}): void {
        const event: ViewerEvent = { type: name, detail, viewer: this };
        (this.listeners[name] || []).slice().forEach((fn) => {
            try { fn(event); } catch (e) { setTimeout(() => { throw e; }); }
        });
        const target = this.container || this.dialog;
        if (target) target.dispatchEvent(new CustomEvent('viewer:' + name, { detail, bubbles: true }));
    }

    setItems(items: Array<string | ViewerItem>, index = 0): this {
        this.items = (items || [])
            .map((item) => (typeof item === 'string' ? { source: item } : item))
            .filter((item): item is ViewerItem => !!item && !!safeSource(item.source));
        this.index = Math.max(0, Math.min(this.items.length - 1, index || 0));
        return this;
    }

    current(): ViewerItem | null {
        return this.items[this.index] || null;
    }

    private buildFrame(): HTMLIFrameElement {
        const frame = document.createElement('iframe');
        frame.className = 'lfv-frame';
        frame.setAttribute('allow', 'fullscreen');
        return frame;
    }

    private load(): void {
        const item = this.current();
        if (!item || !this.frame) return;
        const src = safeSource(item.source);
        if (!src) return;
        this.frame.title = item.title || this.options.title || 'File preview';
        if (this.frame.src !== src) this.frame.src = src;
        this.updateGalleryControls();
    }

    open(source?: string): this {
        if (this.destroyed) return this;
        if (source) this.setItems([source], 0);
        if (!this.current()) return this;
        injectStyle();

        if (this.modal) {
            if (!this.dialog) this.buildDialog();
            const dialog = this.dialog as HTMLDialogElement;
            if (!dialog.open) {
                this.opener = document.activeElement;
                dialog.showModal();
            }
        } else if (!this.frame && this.container) {
            const box = document.createElement('div');
            box.className = 'lfv-embed';
            box.style.height = this.options.height || '600px';
            this.frame = this.buildFrame();
            box.appendChild(this.frame);
            this.container.appendChild(box);
            this.box = box;
        }
        this.load();
        return this;
    }

    private button(className: string, label: string, text: string, onClick: () => void): HTMLButtonElement {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = className;
        b.setAttribute('aria-label', label);
        b.textContent = text;
        b.addEventListener('click', onClick);
        return b;
    }

    private buildDialog(): void {
        const labels = this.options.labels || {};
        const dialog = document.createElement('dialog');
        dialog.className = 'lfv-modal';
        dialog.setAttribute('aria-label', this.options.title || 'File preview');

        const bar = document.createElement('div');
        bar.className = 'lfv-modal-bar';
        bar.appendChild(this.button('lfv-modal-btn', labels.close || 'Close preview', '✕', () => { this.close(); }));

        const prev = this.button('lfv-modal-btn lfv-modal-nav lfv-modal-nav--prev', labels.previous || 'Previous file', '‹', () => { this.previous(); });
        const next = this.button('lfv-modal-btn lfv-modal-nav lfv-modal-nav--next', labels.next || 'Next file', '›', () => { this.next(); });

        const count = document.createElement('div');
        count.className = 'lfv-modal-count';
        count.setAttribute('aria-live', 'polite');

        this.frame = this.buildFrame();
        dialog.appendChild(this.frame);
        dialog.appendChild(bar);
        dialog.appendChild(prev);
        dialog.appendChild(next);
        dialog.appendChild(count);
        this.controls = { prev, next, count };

        // Esc (native cancel) and a click on the backdrop close the modal.
        dialog.addEventListener('cancel', (e) => { e.preventDefault(); this.close(); });
        dialog.addEventListener('click', (e) => { if (e.target === dialog) this.close(); });
        dialog.addEventListener('keydown', (e) => {
            const target = e.target as HTMLElement;
            if (this.items.length < 2 || (target !== dialog && target.tagName === 'IFRAME')) return;
            if (e.key === 'ArrowLeft') { e.preventDefault(); this.previous(); }
            if (e.key === 'ArrowRight') { e.preventDefault(); this.next(); }
        });

        document.body.appendChild(dialog);
        this.dialog = dialog;
    }

    private updateGalleryControls(): void {
        if (!this.controls) return;
        const many = this.items.length > 1;
        this.controls.prev.hidden = !many;
        this.controls.next.hidden = !many;
        this.controls.count.hidden = !many;
        this.controls.prev.disabled = this.index === 0;
        this.controls.next.disabled = this.index === this.items.length - 1;
        this.controls.count.textContent = (this.index + 1) + ' / ' + this.items.length;
    }

    go(index: number): this {
        if (index < 0 || index >= this.items.length || index === this.index) return this;
        this.index = index;
        this.load();
        const item = this.current() as ViewerItem;
        this.emit('file-change', { index, total: this.items.length, source: item.source, title: item.title || null });
        return this;
    }

    next(): this { return this.go(this.index + 1); }

    previous(): this { return this.go(this.index - 1); }

    close(): this {
        if (this.dialog && this.dialog.open) {
            this.dialog.close();
            // Unload the document so media stops playing and memory is released.
            if (this.frame) this.frame.src = 'about:blank';
            const opener = this.opener as HTMLElement | null;
            if (opener && typeof opener.focus === 'function') opener.focus();
            this.emit('close');
        } else if (!this.modal && this.box) {
            this.box.hidden = true;
            this.emit('close');
        }
        return this;
    }

    /** Sends a command to the viewer, e.g. setTheme('dark'). */
    command(command: string, value?: unknown): this {
        if (this.frame && this.frame.contentWindow && sameOrigin(this.frame.src)) {
            this.frame.contentWindow.postMessage({ type: MESSAGE_TYPE, command, value }, window.location.origin);
        }
        return this;
    }

    setTheme(theme: 'system' | 'light' | 'dark'): this { return this.command('theme', theme); }

    destroy(): void {
        if (this.destroyed) return;
        this.close();
        this.emit('destroy');
        if (this.dialog) this.dialog.remove();
        if (this.box) this.box.remove();
        this.frame = null;
        this.dialog = null;
        this.box = null;
        this.controls = null;
        this.listeners = {};
        this.destroyed = true;
        removeInstance(this);
    }

    /** @internal Routes a message posted by this viewer's frame. */
    receive(source: MessageEventSource | null, data: EventMessage): boolean {
        if (!this.frame || this.frame.contentWindow !== source) return false;
        this.emit(data.event, data.detail || {});
        return true;
    }
}


function removeInstance(viewer: Viewer): void {
    instances = instances.filter((v) => v !== viewer);
}
