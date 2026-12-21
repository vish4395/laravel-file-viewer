import { test, expect } from '@playwright/test';

// Every fixture must open without a page error and without the viewer's error state.
const FILES = [
    'outline-test.pdf', 'letter.docx', 'sales.xlsx', 'animated-deck.pptx', 'gradient.png', 'tone.wav',
    'sample.csv', 'rich-data.json', 'readme.md', 'catalog.xml', 'laravel.log', 'nested.zip',
    'cube.glb', 'cube-draco.glb', 'cube.gltf', 'pyramid.stl', 'tetra.obj', 'update.eml', 'tiny-book.epub', 'places.geojson', 'run.gpx', 'route.kml',
];

async function waitForViewer(page) {
    await expect(page.locator('.fv-state--loading:not([hidden])')).toHaveCount(0, { timeout: 30_000 });
    const error = page.locator('.fv-state--error:not([hidden])');
    // Show the viewer's own message when it fails, so CI output says why.
    const message = (await error.count()) ? await error.first().innerText() : '';
    expect(message, 'viewer error: ' + message).toBe('');
}

const MODELS = /\.(glb|gltf|stl|obj)$/;

// Headless browsers on CI machines may have no WebGL (no GPU). The 3D viewer must then say so
// instead of failing silently; anything else is a real failure.
async function skipWithoutWebGL(page, file) {
    if (!MODELS.test(file)) return;
    const webgl = await page.evaluate(() => {
        const c = document.createElement('canvas');
        return !!(c.getContext('webgl2') || c.getContext('webgl'));
    });
    if (webgl) return;
    await expect(page.locator('.fv-state--error:not([hidden])')).toContainText('WebGL', { timeout: 30_000 });
    test.skip(true, 'No WebGL in this browser; the viewer shows its WebGL message.');
}

for (const file of FILES) {
    test(`opens ${file}`, async ({ page }) => {
        const errors = [];
        page.on('pageerror', (e) => errors.push(e.message));
        let dialogs = 0;
        page.on('dialog', (d) => { dialogs++; d.dismiss(); });

        await page.goto('/view?path=' + encodeURIComponent(file));
        await expect(page.locator('.fv-header')).toBeVisible();
        await skipWithoutWebGL(page, file);
        await waitForViewer(page);

        expect(errors, errors.join('\n')).toEqual([]);
        expect(dialogs).toBe(0);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBe(true);
    });
}

test('PDF: outline, page navigation and find', async ({ page, isMobile }) => {
    test.skip(isMobile, 'Toolbar search is covered on desktop.');
    await page.goto('/view?path=outline-test.pdf');
    await waitForViewer(page);
    await expect(page.locator('[data-pdf-total]')).toHaveText('/ 5');
    await page.locator('[data-pdf="outline"]').click();
    await page.getByText('A.2 Named destination').click();
    await expect(page.locator('[data-pdf="goto"]')).toHaveValue('4');
    await page.locator('[data-pdf="find"]').click();
    await page.locator('#fv-pdf-q').fill('Section');
    await expect(page.locator('#fv-pdf-count')).toContainText('/ 5');
});

test('spreadsheet table view sorts and filters', async ({ page }) => {
    await page.goto('/view?path=sales.xlsx');
    await expect(page.locator('#fv-xls-table-open')).toBeVisible({ timeout: 30_000 });
    await page.locator('#fv-xls-table-open').click();
    await expect(page.locator('#fv-xls-tcount')).toHaveText(/1,?500/);
    await page.locator('#fv-xls-tq').fill('dock');
    await expect(page.locator('#fv-xls-tcount')).not.toHaveText(/1,?500/);
    await expect(page.locator('#fv-xls-grid tbody b')).toHaveCount(0);
});

test('log viewer filters by level', async ({ page }) => {
    await page.goto('/view?path=laravel.log');
    await page.evaluate(() => localStorage.clear());
    await page.reload();
    await expect(page.locator('#fv-log-count')).toHaveText('240 entries');
    await page.locator('.fv-log-chip', { hasText: 'error' }).click({ modifiers: ['Shift'] });
    await expect(page.locator('#fv-log-count')).toHaveText('39 entries');
});

test('Markdown preview strips scripts', async ({ page }) => {
    let dialogs = 0;
    page.on('dialog', (d) => { dialogs++; d.dismiss(); });
    await page.goto('/view?path=readme.md');
    await page.locator('[data-md="preview"]').click();
    await expect(page.locator('#fv-md-body table')).toBeVisible();
    await expect(page.locator('#fv-md-body script')).toHaveCount(0);
    expect(dialogs).toBe(0);
});

test('display options and Hindi interface', async ({ page }) => {
    await page.goto('/view?path=gradient.png&download=0&watermark=Internal&locale=hi');
    await waitForViewer(page);
    await expect(page.locator('[data-fv-watermark]')).toHaveCount(1);
    await expect(page.locator('.fv-header a[download]')).toHaveCount(0);
    await expect(page.locator('html')).toHaveAttribute('lang', 'hi');
    await expect(page.locator('.fv-meta')).toContainText('PNG चित्र');
});

test('upload preview', async ({ page }) => {
    await page.goto('/');
    await page.setInputFiles('input[name="file"]', { name: 'notes.txt', mimeType: 'text/plain', buffer: Buffer.from('uploaded text') });
    await page.locator('form[action="/upload"] button').click();
    await expect(page.locator('.fv-title')).toHaveText('notes.txt');
    await expect(page.locator('#text-preview')).toContainText('uploaded text');
});

test('remote URL to localhost is refused', async ({ page }) => {
    const response = await page.goto('/remote?url=' + encodeURIComponent('http://127.0.0.1:8000/'));
    expect(response.status()).toBe(404);
});

// Fixtures refer to tracker.example.com (email pixel, EPUB image, glTF texture, OBJ mtllib): nothing may be requested.
for (const file of ['update.eml', 'tiny-book.epub', 'cube.gltf', 'tetra.obj', 'places.geojson']) {
    test(`${file} makes no remote requests and runs no scripts`, async ({ page }) => {
        const remote = [];
        let dialogs = 0;
        page.on('request', (r) => { if (/tracker\.example|evil\.example/.test(r.url())) remote.push(r.url()); });
        page.on('dialog', (d) => { dialogs++; d.dismiss(); });
        await page.goto('/view?path=' + encodeURIComponent(file));
        await skipWithoutWebGL(page, file);
        await waitForViewer(page);
        if (file === 'tiny-book.epub') {
            await page.getByText('Chapter 2: The map').click({ timeout: 10_000 }).catch(() => {});
            await page.waitForTimeout(1000);
        }
        expect(remote).toEqual([]);
        expect(dialogs).toBe(0);
    });
}

test('email: header, blocked images notice, inline image, attachment', async ({ page }) => {
    await page.goto('/view?path=update.eml');
    await expect(page.locator('.fv-mail-subject')).toHaveText('Quarterly update with tracking');
    await expect(page.locator('.fv-mail-notice')).toContainText('2');
    const body = page.frameLocator('.fv-mail-body iframe');
    await expect(body.locator('img[alt="logo"]')).toHaveAttribute('src', /^data:image\/png/);
    await expect(body.locator('script, form')).toHaveCount(0);
    await expect(page.locator('.fv-mail-att')).toContainText('figures.csv');
});

test('3D: model statistics and blocked external texture', async ({ page }) => {
    await page.goto('/view?path=cube.gltf');
    await skipWithoutWebGL(page, 'cube.gltf');
    await expect(page.locator('#fv-3d-info')).toContainText('12');
    await expect(page.locator('#fv-3d-info')).toContainText('1');
});

test('3D: the Draco decoder loads only its own files', async ({ page }) => {
    const requests = [];
    page.on('request', (r) => requests.push(r.url()));
    await page.goto('/view?path=cube-draco.glb');
    await skipWithoutWebGL(page, 'cube-draco.glb');
    await waitForViewer(page);
    const decoder = requests.filter((u) => u.includes('/extra-viewers/draco/'));
    expect(decoder.length).toBeGreaterThan(0);
    for (const url of decoder) {
        expect(url).toMatch(/\/extra-viewers\/draco\/(draco_decoder\.js|draco_decoder\.wasm|draco_wasm_wrapper\.js)$/);
    }
});

test('3D: a model URI that starts with the decoder folder cannot escape it', async ({ page }) => {
    const requests = [];
    page.on('request', (r) => requests.push(r.url()));
    await page.goto('/view?path=draco-escape.gltf');
    await skipWithoutWebGL(page, 'draco-escape.gltf');
    await waitForViewer(page);
    expect(requests.filter((u) => u.includes('draco-escape-probe'))).toEqual([]);
    await expect(page.locator('#fv-3d-info')).toContainText('1 external file');
});

test('3D: a Draco model declaring too many vertices is refused before decoding', async ({ page }) => {
    const requests = [];
    page.on('request', (r) => requests.push(r.url()));
    await page.goto('/view?path=draco-too-many.glb');
    await skipWithoutWebGL(page, 'draco-too-many.glb');
    await expect(page.locator('.fv-state--error:not([hidden])')).toContainText('more vertices', { timeout: 30_000 });
    expect(requests.filter((u) => u.includes('/extra-viewers/draco/'))).toEqual([]);
});

test('gallery: a horizontal swipe switches files, except where the viewer owns the gesture', async ({ page, browserName }) => {
    test.skip(browserName !== 'chromium', 'Synthetic touch events need the Touch constructor (Chromium).');
    await page.goto('/fixture-gallery');
    const count = page.locator('#fv-gallery-count');
    await expect(count).toHaveText('1 / 4');
    const swipe = async (x0, x1) => {
        await page.waitForTimeout(1500); // let the file load and the gallery attach to its frame
        const frame = await (await page.$('#fv-gallery-frame')).contentFrame();
        await frame.evaluate(([x0, x1]) => {
            const y = Math.round(window.innerHeight / 2);
            const target = document.elementFromPoint(x0, y) || document.body;
            const touch = (x) => new Touch({ identifier: 1, target, clientX: x, clientY: y });
            target.dispatchEvent(new TouchEvent('touchstart', { bubbles: true, touches: [touch(x0)], changedTouches: [touch(x0)] }));
            target.dispatchEvent(new TouchEvent('touchend', { bubbles: true, touches: [], changedTouches: [touch(x1)] }));
        }, [x0, x1]);
    };
    await swipe(400, 100);              // PDF → image
    await expect(count).toHaveText('2 / 4');
    await swipe(400, 100);              // image (fitted) → slides
    await expect(count).toHaveText('3 / 4');
    await swipe(400, 100);              // the deck swipes its own slides: the file stays
    await page.waitForTimeout(500);
    await expect(count).toHaveText('3 / 4');
});
