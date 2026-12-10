/** The host-page Viewer class and its types (bundled into embed.js). */
import { type EventMessage, type ViewerEventName } from './protocol';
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
    labels?: {
        close?: string;
        previous?: string;
        next?: string;
    };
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
export declare let instances: Viewer[];
/** Only http(s) URLs are loaded into the frame. */
export declare function safeSource(url: string | null | undefined): string | null;
export declare class Viewer {
    readonly options: ViewerOptions;
    items: ViewerItem[];
    index: number;
    frame: HTMLIFrameElement | null;
    dialog: HTMLDialogElement | null;
    readonly container: Element | null;
    readonly modal: boolean;
    destroyed: boolean;
    private listeners;
    private box;
    private opener;
    private controls;
    constructor(options?: ViewerOptions);
    on(name: ViewerEventName, fn: ViewerListener): this;
    off(name: ViewerEventName, fn?: ViewerListener): this;
    emit(name: ViewerEventName, detail?: Record<string, unknown>): void;
    setItems(items: Array<string | ViewerItem>, index?: number): this;
    current(): ViewerItem | null;
    private buildFrame;
    private load;
    open(source?: string): this;
    private button;
    private buildDialog;
    private updateGalleryControls;
    go(index: number): this;
    next(): this;
    previous(): this;
    close(): this;
    /** Sends a command to the viewer, e.g. setTheme('dark'). */
    command(command: string, value?: unknown): this;
    setTheme(theme: 'system' | 'light' | 'dark'): this;
    destroy(): void;
    /** @internal Routes a message posted by this viewer's frame. */
    receive(source: MessageEventSource | null, data: EventMessage): boolean;
}
