import { test, expect } from '@playwright/test';

// Every fixture must open without a page error and without the viewer's error state.
const FILES = [
    'outline-test.pdf', 'letter.docx', 'sales.xlsx', 'animated-deck.pptx', 'gradient.png', 'tone.wav',
    'sample.csv', 'rich-data.json', 'readme.md', 'catalog.xml', 'laravel.log', 'nested.zip',
];

async function waitForViewer(page) {
    await expect(page.locator('.fv-state--loading:not([hidden])')).toHaveCount(0, { timeout: 30_000 });
    await expect(page.locator('.fv-state--error:not([hidden])')).toHaveCount(0);
}

for (const file of FILES) {
    test(`opens ${file}`, async ({ page }) => {
        const errors = [];
        page.on('pageerror', (e) => errors.push(e.message));
        let dialogs = 0;
        page.on('dialog', (d) => { dialogs++; d.dismiss(); });

        await page.goto('/view?path=' + encodeURIComponent(file));
        await expect(page.locator('.fv-header')).toBeVisible();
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
