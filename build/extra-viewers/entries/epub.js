// window.FVEpub: epub.js with its JSZip 3 dependency bundled in (kept apart from the JSZip 2 used by PPTXjs).
import JSZip from 'jszip';
import ePub from 'epubjs';

window.JSZip3 = JSZip;
window.FVEpub = ePub;
