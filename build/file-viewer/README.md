# First-party viewer scripts

TypeScript sources for `resources/assets/file-viewer/viewer.js` (the shell every viewer page loads,
`window.FileViewerUI`) and `embed.js` (the host-page API, `window.FileViewer`), plus typings in
`resources/assets/file-viewer/types/`. The built files are committed, so installing the package needs
no Node.js.

```bash
cd build/file-viewer
npm ci
npm run build   # type-check, then write the built files
npm run check   # type-check, then fail if the committed files are out of date (CI)
```

Edit `src/*.ts`, never the built files. Output is an unminified IIFE targeting ES2017, so the shipped
files stay readable. `viewer.css` is plain CSS and is edited directly.
