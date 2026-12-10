// Builds the first-party viewer scripts from TypeScript into resources/assets/file-viewer.
//   npm run build   writes viewer.js, embed.js and types/*.d.ts
//   npm run check   builds to a temporary folder and fails if the committed files differ
import { build } from 'vite';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, readdirSync, rmSync, existsSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const target = resolve(here, '../../resources/assets/file-viewer');
const check = process.argv.includes('--check');
const out = check ? mkdtempSync(join(tmpdir(), 'lfv-ui-')) : target;

const entries = { viewer: 'FileViewerUIBundle', embed: 'FileViewerBundle' };

for (const [name, global] of Object.entries(entries)) {
    // Keep the source's leading /*! … */ comment (purpose, global, where to edit) at the top of the output.
    const banner = (readFileSync(resolve(here, `src/${name}.ts`), 'utf8').match(/^\/\*![\s\S]*?\*\//) || [''])[0];
    await build({
        configFile: false,
        logLevel: 'warn',
        build: {
            outDir: out,
            emptyOutDir: false,
            target: 'es2017',
            minify: false,
            sourcemap: false,
            lib: {
                entry: resolve(here, `src/${name}.ts`),
                name: global,
                formats: ['iife'],
                fileName: () => `${name}.js`,
            },
        },
    });
    const file = join(out, `${name}.js`);
    writeFileSync(file, banner + '\n' + readFileSync(file, 'utf8'));
}

// Typings for host applications: /// <reference path="vendor/laravel-file-viewer/file-viewer/types/embed.d.ts" />
execFileSync(process.execPath, [resolve(here, 'node_modules/typescript/bin/tsc'), '-p', here, '--noEmit', 'false',
    '--declaration', '--emitDeclarationOnly', '--outDir', join(out, 'types')], { stdio: 'inherit' });

if (check) {
    const files = ['viewer.js', 'embed.js', ...readdirSync(join(out, 'types')).map((f) => `types/${f}`)];
    const stale = files.filter((f) => !existsSync(join(target, f)) || readFileSync(join(out, f), 'utf8') !== readFileSync(join(target, f), 'utf8'));
    rmSync(out, { recursive: true, force: true });
    if (stale.length) {
        console.error('Out of date, run `npm run build` in build/file-viewer: ' + stale.join(', '));
        process.exit(1);
    }
    console.log('Built files are up to date.');
}
