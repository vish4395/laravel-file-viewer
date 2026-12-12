# Dependencies

What the package depends on, why each library was chosen, and how to update it.

## PHP (Composer)

| Package | Constraint | Why |
|---|---|---|
| `illuminate/support` (and the framework) | `^11.0 \| ^12.0 \| ^13.0` | Laravel integration |
| `ext-fileinfo` | required | MIME detection |
| `ext-gd` | optional | Image thumbnails |
| `ext-curl` | optional | Remote URL source |

No other runtime PHP dependency. Development: Testbench, PHPUnit, Pint, Larastan.

## Browser libraries (vendored in `resources/assets/`)

All are served from your app: no CDN. Each keeps its upstream folder layout and licence file. Versions are those found in the vendored files' banners or build manifests; "not stated" means the file carries no version banner.

| Library | Version | Licence | Used by | Size (min JS) |
|---|---|---|---|---|
| [PDF.js](https://github.com/mozilla/pdf.js) | 3.11.174 | Apache-2.0 | PDF viewer | 316 KB + worker |
| [docx-preview](https://github.com/VolodymyrBaydalka/docxjs) + JSZip | not stated | Apache-2.0 / MIT | DOCX | 72 KB |
| [Luckysheet](https://github.com/dream-num/Luckysheet) + [LuckyExcel](https://github.com/dream-num/Luckyexcel) | not stated | MIT | XLSX | 2.9 MB + 692 KB |
| [PPTXjs](https://github.com/meshesha/PPTXjs) | 1.10.3 (patched, see `PATCHES.md`) | MIT | PPTX | |
| jQuery | 3.7.1 (`jquery.min.js`) | MIT | PPTXjs only | 85 KB |
| [mtx-decompressor](https://github.com/ChristopherVR/mtx-decompressor) | 1.9.0 | MPL-2.0 | PPTX embedded fonts | |
| [officeParser](https://github.com/harshankur/officeParser) | 8.9.0 (ODF-only build) | MIT | ODT/ODS/ODP | 616 KB |
| [Viewer.js](https://github.com/fengyuanchen/viewerjs) | 1.11.6 | MIT | Images | 40 KB |
| [Video.js](https://github.com/videojs/video.js) | 7.18.1 | Apache-2.0 | Video | 564 KB |
| [Prism](https://github.com/PrismJS/prism) | not stated | MIT | Code highlighting | 20 KB + languages |
| [js-beautify](https://github.com/beautifier/js-beautify) | not stated | MIT | Code formatter | 76 KB |
| [marked](https://github.com/markedjs/marked) | 18.4.1 | MIT | Markdown | 60 KB |
| [DOMPurify](https://github.com/cure53/DOMPurify) | 3.5.1 | Apache-2.0 / MPL-2.0 | Markdown, email, EPUB sanitizing | 32 KB |
| [three.js](https://github.com/mrdoob/three.js) | 0.181.2 | MIT | 3D | in `three.min.js` |
| [Draco decoder](https://github.com/google/draco) (from three.js, gltf variant) | three.js 0.181.2 | Apache-2.0 | 3D (`KHR_draco_mesh_compression`) | in `draco/` (wasm + JS fallback, ~750 KB, loaded only for Draco models) |
| [postal-mime](https://github.com/postalsys/postal-mime) | 4.2.1 | MIT-0 | EML | |
| [msgreader](https://github.com/HiraokaHyperTools/msgreader) | 1.29.0 | Apache-2.0 | MSG | |
| [epub.js](https://github.com/futurepress/epub.js) | 0.3.93 | BSD-2-Clause | EPUB | |
| [Leaflet](https://github.com/Leaflet/Leaflet) | 1.9.4 | BSD-2-Clause | Maps | |
| [togeojson](https://github.com/placemark/togeojson) | 7.1.2 | BSD-2-Clause | GPX/KML | |
| Font Awesome Free | 6.5.2 | OFL-1.1 / MIT / CC BY 4.0 | Icons | 104 KB CSS |
| Tailwind CSS (prebuilt subset) | | MIT | Layout utilities | 12 KB |

All licences permit commercial use. MPL-2.0 files (mtx-decompressor, DOMPurify's dual licence) are used unmodified.

## Why these libraries

| Need | Chosen | Alternatives considered | Reason |
|---|---|---|---|
| PDF | PDF.js | browser built-in viewer | Same UI everywhere, search, thumbnails, no plugin differences |
| DOCX | docx-preview | Mammoth | Keeps page layout; Mammoth produces semantic HTML only |
| XLSX | Luckysheet + LuckyExcel | SheetJS CE, ExcelJS | Renders formatting, merged cells and sheet tabs out of the box; SheetJS CE would need a custom grid. Heaviest dependency: re-evaluate before 4.0 |
| PPTX | PPTXjs (patched) | none maintained with comparable coverage | Only browser renderer with shapes, tables and charts; jQuery is confined to the PPTX page |
| ODF | officeParser | LibreOffice conversion | Pure browser; conversion stays optional |
| Images | Viewer.js | PhotoSwipe | Rotate/flip/zoom toolbar for single images |
| Video | Video.js | native `<video>` | Consistent controls; native playback underneath |
| Code | Prism | Highlight.js, Shiki | Small core, language autoloader, many themes; Shiki is much heavier |
| Markdown | marked + DOMPurify | markdown-it | Fast, small; DOMPurify does the sanitizing |
| 3D | three.js | model-viewer | Loaders for OBJ and STL as well as glTF; full control over external requests |
| Email | postal-mime, msgreader | | The maintained browser parsers for each format |
| EPUB | epub.js | | The only maintained full EPUB renderer for browsers |
| Maps | Leaflet + togeojson | OpenLayers, MapLibre | Small; works without tiles |

## Security notes

- **PDF.js 3.11.174 is affected by CVE-2024-4367.** Every `getDocument()` call passes `isEvalSupported: false`, which closes it; `AssetsTest` fails if a view omits it. Upgrading to PDF.js 4.x is planned.
- **jQuery** runs only on the PPTX page. It was upgraded from 3.3.1 to 3.7.1 (fixes CVE-2020-11022 and CVE-2020-11023); `AssetsTest` fails if `jquery.min.js` is older than 3.5.0. The file is the npm `jquery@3.7.1` `dist/jquery.min.js`, matching the official SRI hash `sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=`.
- All HTML from documents (Markdown, email, EPUB) passes through DOMPurify and is shown in sandboxed frames where applicable.
- The Draco decoder runs in a Web Worker created from the vendored files, only for Draco-compressed models. Its WebAssembly build needs `wasm-unsafe-eval` in a strict app Content-Security-Policy (see [Troubleshooting](guide/troubleshooting.md#content-security-policy-errors)); set `model.draco` to `false` to turn Draco decoding off entirely.

## Updating

- **Vendored libraries**: replace the folder with the upstream release in its original layout; never hand-edit. Re-apply `officetohtml/PPTXjs/PATCHES.md` when updating PPTXjs. `tests/Unit/AssetsTest.php` checks that every referenced asset exists.
- **Bundled builds**: `build/extra-viewers` (3D, email, EPUB, maps), `build/odf-viewer` (officeParser) and `build/file-viewer` (first-party TypeScript) pin exact versions in `package.json`; run `npm ci && npm run build` there.

## Cleanup candidates

- `officetohtml/jquery/` holds four jQuery builds (`jquery-1.12.4`, `jquery-3.3.1`, `jquery-migrate-1.4.1`, `jquery.min.js`) from the upstream PPTXjs bundle; only `jquery.min.js` (3.7.1) is loaded. The others are old upstream copies that no view loads; they are kept because asset paths are public API within 3.x; remove them in 4.0.
