import { type FileViewerApi } from './viewer-api';
export type {};
declare global {
    interface Window {
        FileViewer: FileViewerApi;
    }
}
