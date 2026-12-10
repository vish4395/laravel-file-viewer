/*!
 * Laravel File Viewer: in-page JavaScript API for the host application.
 * Exposes one global, window.FileViewer. No dependencies, no global CSS reset.
 * Built from build/file-viewer/src/embed.ts: edit the source, then run `npm run build` there.
 *
 *   const viewer = FileViewer.create({ container: '#preview', source: previewUrl });
 *   viewer.on('page-change', e => console.log(e.detail.page));
 *   FileViewer.open(previewUrl);                     // modal
 *   <a href="{{ $previewUrl }}" data-file-viewer>…</a> // modal on click, gallery with data-file-viewer="group"
 *
 * `source` must be a preview page URL from previewUrl() (signed). The viewer runs in an iframe,
 * so its styles and scripts never touch this page. Events arrive only from same-origin viewers.
 */
import { MESSAGE_TYPE, VIEWER_EVENTS, type EventMessage } from './protocol';
import { Viewer, instances, safeSource, type FileViewerApi, type ViewerItem, type ViewerOptions } from './viewer-api';

export type {};

declare global {
    interface Window {
        FileViewer: FileViewerApi;
    }
}

if (!window.FileViewer) {
    // Route events posted by viewer iframes to the instance that owns the iframe.
    window.addEventListener('message', (event: MessageEvent) => {
        if (event.origin !== window.location.origin) return;
        const data = event.data as Partial<EventMessage> | null;
        if (!data || data.type !== MESSAGE_TYPE || !data.event || VIEWER_EVENTS.indexOf(data.event) === -1) return;
        for (let i = 0; i < instances.length; i++) {
            if (instances[i].receive(event.source, data as EventMessage)) return;
        }
    });

    let shared: Viewer | null = null;

    // <a href="previewUrl" data-file-viewer="group-name" data-file-viewer-title="Report">: opens the modal;
    // links sharing a group become a gallery with previous/next.
    document.addEventListener('click', (event: MouseEvent) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = (event.target as Element | null)?.closest?.('[data-file-viewer]');
        if (!link) return;
        const href = link.getAttribute('href') || link.getAttribute('data-file-viewer-src');
        if (!href || !safeSource(href)) return;
        event.preventDefault();

        const group = link.getAttribute('data-file-viewer');
        const links = group
            ? Array.prototype.filter.call(document.querySelectorAll('[data-file-viewer]'), (l: Element) => l.getAttribute('data-file-viewer') === group) as Element[]
            : [link];
        const items: ViewerItem[] = links.map((l) => ({
            source: (l.getAttribute('href') || l.getAttribute('data-file-viewer-src')) as string,
            title: l.getAttribute('data-file-viewer-title') || (l.textContent || '').trim() || null,
        }));

        if (!shared || shared.destroyed) shared = new Viewer({});
        shared.setItems(items, links.indexOf(link));
        shared.open();
    });

    window.FileViewer = {
        version: '3.0.0',
        create(options: ViewerOptions): Viewer {
            const viewer = new Viewer(options);
            if (!viewer.modal && options.autoOpen !== false) viewer.open();
            return viewer;
        },
        open(source: string | Array<string | ViewerItem>, options: ViewerOptions = {}): Viewer {
            const viewer = new Viewer(Object.assign({}, options, {
                container: null,
                items: Array.isArray(source) ? source : [source],
            }));
            viewer.on('close', () => { viewer.destroy(); });
            return viewer.open();
        },
        events: VIEWER_EVENTS.slice(),
    };
}
