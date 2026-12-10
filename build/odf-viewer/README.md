# odf-viewer build

Builds `resources/assets/odf-viewer/odf-viewer.min.js`, the browser bundle the ODT/ODS/ODP viewer
(`resources/views/odfFrame.blade.php`) loads, and the `THIRD-PARTY-LICENSES.txt` beside it.

It bundles [officeParser](https://github.com/harshankur/officeParser) (MIT) with only its ODF parser and
HTML generator. The stock officeParser browser bundle is about 6 MB because it carries pdf.js, OCR and every
other format; this one is about 600 KB.

```bash
cd build/odf-viewer
npm ci
npm run build
```

`window.OdfViewer.toHtml(arrayBuffer, 'odt' | 'ods' | 'odp')` resolves to `{ html, messages }`.

`build.mjs` stubs officeParser's other parsers and generators by file path. After upgrading `officeparser`,
rebuild and check an ODT, an ODS and an ODP in a browser: a renamed internal file shows up as a runtime
error, not a build error.
