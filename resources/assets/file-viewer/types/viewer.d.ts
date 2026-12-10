/*!
 * Laravel File Viewer: shared viewer shell behaviour.
 * Exposes one global, window.FileViewerUI. No dependencies.
 * Built from build/file-viewer/src/viewer.ts: edit the source, then run `npm run build` there.
 */
import { type ViewerEventName } from './protocol';
type Handler = (event: KeyboardEvent) => void;
export interface StateOptions {
    title?: string;
    text?: string;
    icon?: string;
    progress?: boolean;
    retry?: () => void;
    download?: string | null;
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
export {};
