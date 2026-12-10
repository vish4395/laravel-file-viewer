# Performance

Measured on 2026-12-11. Numbers are a baseline to compare future changes against, not guarantees.

## Environment and method

| | |
|---|---|
| Machine | Apple M2, 8 GB RAM, macOS 27.0.1 |
| PHP | 8.4.1 (NTS), `php artisan serve` via `composer serve` (single-process development server) |
| Browser | Chromium (Playwright 1.64), headless, 1440 × 900, cold cache per run |
| Method | Each file opened 3 times in a fresh browser context; the **median** is reported. Time is `performance.now()` when the viewer dispatched `viewer:loaded` (or `viewer:ready` / `viewer:error` for viewers that only send those). Bytes are response bodies (uncompressed; the dev server does not gzip). |
| Files | The workbench samples, plus generated stress files: a 100,000-row CSV (4.7 MB), a 50,000-item JSON array (4.8 MB) and a 100,000-line log (6.7 MB) |

The script is `build/browser-tests/perf.mjs`: start `composer serve`, put the files in `workbench/samples`, then run `node perf.mjs <file> …` in `build/browser-tests`.

## Browser: time to preview and page weight

| File | Size | Time to loaded | JS | CSS | Total downloaded | DOM nodes |
|---|---|---|---|---|---|---|
| PDF (`sample.pdf`) | small | 198 ms | 1,386 KB | 130 KB | 1.7 MB | 109 |
| PDF (`rich-paper.pdf`, 14 pages) | 1.0 MB | 166 ms | 1,386 KB | 130 KB | 2.7 MB | 756 |
| DOCX (`sample.docx`) | small | 47 ms ¹ | 221 KB | 249 KB | 0.8 MB | 41 |
| XLSX (`sample.xlsx`) | small | 225 ms | 4,193 KB | 368 KB | 4.8 MB | 72 |
| XLSX (`sales.xlsx`) | 44 KB | 382 ms | 4,193 KB | 368 KB | 4.9 MB | 72 |
| PPTX (`sample.pptx`) | small | 144 ms | 1,208 KB | 141 KB | 1.6 MB | 132 |
| PPTX (`premium-deck.pptx`) | 6.4 MB | 338 ms | 1,208 KB | 141 KB | 8.1 MB | 850 |
| CSV (`sample.csv`) | 0.4 KB | 49 ms | 12 KB | 130 KB | 0.3 MB | 138 |
| CSV, 100,000 rows | 4.7 MB | 76 ms | 12 KB | 130 KB | 4.9 MB | 35,068 ² |
| JSON (`sample.json`) | small | 53 ms | 174 KB | 131 KB | 0.5 MB | 321 |
| JSON, 50,000 items | 4.8 MB | 86 ms | 174 KB | 131 KB | 5.2 MB | 250,111 → **2,613** ³ |
| Log, 100,000 lines | 6.7 MB | 79 ms | 174 KB | 131 KB | 7.0 MB | 2,615 |
| Markdown | small | 59 ms | 268 KB | 131 KB | 0.6 MB | 127 |
| Image (JPG) | small | 47 ms | 49 KB | 137 KB | 0.4 MB | 83 |
| Video (MP4) | 11 KB | 85 ms ¹ | 575 KB | 178 KB | 0.9 MB | 267 |
| Audio (WAV) | small | 38 ms ¹ | 12 KB | 130 KB | 0.3 MB | 57 |
| ZIP | small | 47 ms | 107 KB | 130 KB | 0.4 MB | 83 |
| ODT | small | 33 ms ¹ | 637 KB | 249 KB | 1.0 MB | 40 |
| 3D (GLB) | small | 99 ms | 784 KB | 130 KB | 1.1 MB | 83 |
| Email (EML) | small | 57 ms | 134 KB | 130 KB | 0.7 MB | 74 |
| EPUB | small | 134 ms | 462 KB | 130 KB | 0.8 MB | 84 |
| Map (GeoJSON) | small | 54 ms | 168 KB | 144 KB | 0.5 MB | 84 |
| Download page (RAR) | small | 32 ms ¹ | 12 KB | 130 KB | 0.3 MB | 48 |

¹ The viewer reports `ready` before its content has finished drawing (DOCX and ODT render inside a frame; media players load lazily), so this time understates the visible render.
² The CSV viewer shows the first `csv_row_limit` (5,000) rows.
³ Before the fix of 2026-12-11 the tree drew all 50,000 top-level items when the file opened. It now adds children 500 at a time with a "Show 500 more" button (2,613 elements on open). Search and "Expand all" still reach every item; a search that lands near the end of a 50,000-item array takes about 1.3 s, because the rows before the match are drawn.

JS heap size could not be measured meaningfully: Chromium reports bucketed values (10 MB for most pages) without special flags.

### Observations

- **Shared shell** (`viewer.css`, Tailwind, Font Awesome, `viewer.js`) costs about 130 KB of CSS and 12 KB of JS on every page. Each viewer loads only its own libraries.
- **Heaviest pages**: XLSX (Luckysheet, about 4.2 MB of JS) and PDF (pdf.js, about 1.4 MB). Both are loaded only on their own pages.
- **Large text files** (5–7 MB) open in under 100 ms of viewer time on this machine; most of the wait is the download.
- **Opportunities**: gzip/brotli for `public/vendor` (a web server setting; cuts transfer roughly 3–4×), and a lighter spreadsheet engine before 4.0.

## PHP: memory while streaming

| Case | Result |
|---|---|
| 200 MB file on a local disk through the signed file route | Peak memory about **16 MB above baseline** (measured with `memory_get_peak_usage()` in a Testbench test) |
| Non-local disks | Streamed in chunks from the adapter's read stream (`readStream`), so memory does not grow with file size; not measured against a real S3 bucket |

The PHP side never parses documents, so preview pages cost the same whatever the file size.

## Not measured yet

- Real network conditions (throttled 4G), real S3 latency
- Mobile devices
- Many viewers on one page (the JS API supports it; not benchmarked)
- Conversion times with real LibreOffice, FFmpeg and ImageMagick
