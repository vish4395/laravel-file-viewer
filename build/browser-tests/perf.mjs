// Performance baseline for docs/PERFORMANCE.md. Start `composer serve`, then: node perf.mjs sample.pdf sample.xlsx ...
import { chromium } from 'playwright';
const base = 'http://127.0.0.1:8000/view?path=';
const files = process.argv.slice(2);
const browser = await chromium.launch();
const out = [];
for (const f of files) {
  const runs = [];
  for (let r = 0; r < 3; r++) {
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    const sizes = { js: 0, css: 0, total: 0 };
    page.on('response', async (res) => {
      try {
        const b = (await res.body()).length; sizes.total += b;
        const t = res.request().resourceType();
        if (t === 'script') sizes.js += b; else if (t === 'stylesheet') sizes.css += b;
      } catch {}
    });
    await page.addInitScript(() => {
      window.__fv = {};
      for (const n of ['ready', 'loaded', 'error']) document.addEventListener('viewer:' + n, () => { window.__fv[n] ??= performance.now(); });
    });
    const t0 = Date.now();
    await page.goto(base + encodeURIComponent(f), { waitUntil: 'load' });
    let done = null;
    try { await page.waitForFunction(() => window.__fv.loaded || window.__fv.error || window.__fv.ready, null, { timeout: 30000 }); } catch {}
    await page.waitForLoadState('networkidle').catch(() => {});
    const fv = await page.evaluate(() => window.__fv);
    const heap = await page.evaluate(() => performance.memory ? Math.round(performance.memory.usedJSHeapSize / 1048576) : null);
    const nodes = await page.evaluate(() => document.getElementsByTagName('*').length);
    runs.push({ ms: Math.round(fv.loaded ?? fv.ready ?? fv.error ?? (Date.now() - t0)), signal: fv.loaded ? 'loaded' : fv.ready ? 'ready' : fv.error ? 'error' : 'none', ...sizes, heap, nodes });
    await ctx.close();
  }
  runs.sort((a, b) => a.ms - b.ms);
  const m = runs[1];
  out.push({ file: f, median_ms: m.ms, signal: m.signal, js_kb: Math.round(m.js / 1024), css_kb: Math.round(m.css / 1024), total_kb: Math.round(m.total / 1024), heap_mb: m.heap, dom_nodes: m.nodes });
}
console.log(JSON.stringify(out, null, 1));
await browser.close();
