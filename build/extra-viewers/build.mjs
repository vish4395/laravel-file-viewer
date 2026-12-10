// npm ci && npm run build: writes resources/assets/extra-viewers/*.min.js and copies Leaflet's dist.
import { build } from 'esbuild';
import { cpSync, mkdirSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const out = resolve(here, '../../resources/assets/extra-viewers');
mkdirSync(out, { recursive: true });

const version = (p) => JSON.parse(readFileSync(resolve(here, 'node_modules', p, 'package.json'), 'utf8')).version;
const banners = {
    three: `three.js ${version('three')} (MIT) core, OrbitControls, GLTF/OBJ/STL loaders`,
    eml: `postal-mime ${version('postal-mime')} (MIT-0)`,
    msg: `@kenjiuno/msgreader ${version('@kenjiuno/msgreader')} (Apache-2.0)`,
    epub: `epub.js ${version('epubjs')} (BSD-2-Clause), JSZip ${version('jszip')} (MIT)`,
    geo: `@tmcw/togeojson ${version('@tmcw/togeojson')} (BSD-2-Clause)`,
};

for (const [name, banner] of Object.entries(banners)) {
    await build({
        entryPoints: [resolve(here, `entries/${name}.js`)],
        bundle: true,
        minify: true,
        format: 'iife',
        target: 'es2018',
        platform: 'browser',
        legalComments: 'none',
        banner: { js: `/*! Laravel File Viewer bundle: ${banner}. Built by build/extra-viewers. */` },
        outfile: resolve(out, `${name}.min.js`),
        define: { 'process.env.NODE_ENV': '"production"', global: 'window' },
        // The MSG reader expects Node's Buffer; use the browser implementation.
        alias: { buffer: resolve(here, 'node_modules/buffer/index.js') },
        inject: name === 'msg' ? [resolve(here, 'buffer-shim.js')] : [],
    });
}

// Leaflet is copied in its published layout (leaflet.css refers to images/ by relative URL).
cpSync(resolve(here, 'node_modules/leaflet/dist'), resolve(out, 'leaflet'), {
    recursive: true,
    filter: (src) => !src.endsWith('.map') && !src.endsWith('-src.js') && !src.endsWith('-src.esm.js'),
});
cpSync(resolve(here, 'node_modules/leaflet/LICENSE'), resolve(out, 'leaflet/LICENSE'));
for (const [pkg, file] of [['three', 'LICENSE'], ['epubjs', 'license'], ['postal-mime', 'LICENSE.txt'], ['@kenjiuno/msgreader', 'LICENSE'], ['@tmcw/togeojson', 'LICENSE']]) {
    cpSync(resolve(here, 'node_modules', pkg, file), resolve(out, 'LICENSE-' + pkg.split('/').pop().replace('msgreader', 'msgreader')));
}
console.log('Built extra viewers into', out);
