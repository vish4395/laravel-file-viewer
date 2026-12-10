/** Messages exchanged between a viewer page (in an iframe) and the host page. Same origin only. */
export const MESSAGE_TYPE = 'laravel-file-viewer';

export type ViewerEventName =
    | 'ready' | 'loading' | 'loaded' | 'error' | 'close' | 'destroy'
    | 'page-change' | 'zoom-change' | 'file-change';

export const VIEWER_EVENTS: ViewerEventName[] = ['ready', 'loading', 'loaded', 'error', 'close', 'destroy', 'page-change', 'zoom-change', 'file-change'];

export type Theme = 'system' | 'light' | 'dark';

/** Viewer page → host. */
export interface EventMessage {
    type: typeof MESSAGE_TYPE;
    event: ViewerEventName;
    detail: Record<string, unknown>;
}

/** Host → viewer page. */
export interface CommandMessage {
    type: typeof MESSAGE_TYPE;
    command: string;
    value?: unknown;
}
