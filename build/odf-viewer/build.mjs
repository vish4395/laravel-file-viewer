// Builds ../../resources/assets/odf-viewer/odf-viewer.min.js from officeParser,
// keeping only the ODF parser and the HTML generator (the stock browser bundle is ~6 MB
// because it carries pdf.js, OCR and every other format).
import * as esbuild from 'esbuild';
import { createRequire } from 'node:module';
import { mkdirSync, readFileSync, writeFileSync, existsSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const outDir = resolve(here, '../../resources/assets/odf-viewer');
const outFile = join(outDir, 'odf-viewer.min.js');
const officeparserDist = join(here, 'node_modules/officeparser/dist');

// Node-only or heavy dependencies never reached when parsing ODF to HTML.
const STUB_MODULES = /^(tesseract\.js|pdfjs-dist.*|puppeteer.*|pdf-lib.*|fs|path|os|crypto|url|zlib|stream|util|child_process|worker_threads|node:.*)$/;
// Parsers and generators for other formats: imported by OfficeParser/OfficeGenerator, only used for those formats.
const STUB_FILES = /officeparser[\\/]dist[\\/](generators[\\/]((Docx|Pdf|Latex|Markdown|Odt|Ods|Odp|Pptx|Xlsx|Rtf|Epub|Chunking|Csv|Text)Generator\.js|pdf[\\/])|parsers[\\/]((Word|PowerPoint|Excel|Pdf|Rtf|Csv|Markdown|Html|Epub|Latex)Parser\.js|pdf[\\/]))/;

const trim = {
    name: 'trim',
    setup(build) {
        build.onResolve({ filter: /^officeparser-dist\// }, a => ({ path: join(officeparserDist, a.path.slice('officeparser-dist/'.length)) }));
        build.onResolve({ filter: STUB_MODULES }, a => ({ path: a.path, namespace: 'stub' }));
        build.onLoad({ filter: /.*/, namespace: 'stub' }, a => ({ contents: a.path.endsWith('.mjs') ? 'export default {};' : 'module.exports = {};', loader: 'js' }));
        build.onLoad({ filter: /\.js$/ }, a => (STUB_FILES.test(a.path) ? { contents: 'module.exports = {};', loader: 'js' } : undefined));
    },
};

mkdirSync(outDir, { recursive: true });
const result = await esbuild.build({
    entryPoints: [join(here, 'entry.js')],
    bundle: true,
    minify: true,
    format: 'iife',
    globalName: 'OdfViewer',
    platform: 'browser',
    target: ['es2020'],
    outfile: outFile,
    inject: [join(here, 'buffer-shim.js')],
    plugins: [trim],
    metafile: true,
    legalComments: 'none',
    logLevel: 'warning',
    define: { 'process.env.NODE_ENV': '"production"' },
    banner: { js: '/*! odf-viewer.min.js: officeParser (MIT) ODF-to-HTML bundle for laravel-file-viewer. Licenses: THIRD-PARTY-LICENSES.txt */' },
});

// Collect the license of every npm package that ended up in the bundle.
const require = createRequire(import.meta.url);
const packages = new Map();
for (const input of Object.keys(result.metafile.inputs)) {
    const m = input.match(/node_modules\/((?:@[^/]+\/)?[^/]+)\//g);
    if (!m) continue;
    const name = m[m.length - 1].replace(/^node_modules\//, '').replace(/\/$/, '');
    if (packages.has(name)) continue;
    const dir = join(here, input.slice(0, input.lastIndexOf('node_modules/' + name) + ('node_modules/' + name).length));
    const pkg = JSON.parse(readFileSync(join(dir, 'package.json'), 'utf8'));
    const licenseFile = ['LICENSE', 'LICENSE.md', 'LICENSE.txt', 'license', 'LICENSE-MIT'].map(f => join(dir, f)).find(existsSync);
    packages.set(name, { version: pkg.version, license: pkg.license, text: licenseFile ? readFileSync(licenseFile, 'utf8').trim() : '(no license file shipped; see package.json: ' + pkg.license + ')' });
}
const notice = [...packages].sort().map(([n, p]) => `${n}@${p.version} (${p.license})\n${'-'.repeat(60)}\n${p.text}\n`).join('\n');
writeFileSync(join(outDir, 'THIRD-PARTY-LICENSES.txt'), 'Third-party software bundled in odf-viewer.min.js\n\n' + notice);

const size = readFileSync(outFile).length;
console.log(`odf-viewer.min.js: ${(size / 1024).toFixed(0)} KB, ${packages.size} packages: ${[...packages].map(([n, p]) => `${n} (${p.license})`).join(', ')}`);
