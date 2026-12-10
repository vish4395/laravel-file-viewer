// Renders the brand PNGs from their sources: node docs/brand/render.mjs (needs Playwright, e.g. from build/browser-tests).
import { chromium } from 'playwright';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import fs from 'node:fs';
const dir = path.dirname(fileURLToPath(import.meta.url));
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1280, height: 640 } });
await page.goto('file://' + path.join(dir, 'og-image.html'));
await page.waitForLoadState('networkidle');
await page.screenshot({ path: path.join(dir, 'og-image.png') });
for (const [name, w, h] of [['logo-mark', 512, 512], ['logo-light', 840, 288], ['logo-dark', 840, 288]]) {
  const p = await browser.newPage({ viewport: { width: w, height: h } });
  const bg = name === 'logo-dark' ? '#0d1117' : name === 'logo-light' ? '#fff' : 'transparent';
  const svg = fs.readFileSync(path.join(dir, name + '.svg'), 'utf8').replace(/width="\d+" height="\d+"/, `width="${w}" height="${h}"`);
  await p.setContent(`<style>html,body{margin:0;background:${bg}}svg{display:block}</style>${svg}`);
  await p.screenshot({ path: path.join(dir, name + '.png'), omitBackground: name === 'logo-mark' });
}
await browser.close();
