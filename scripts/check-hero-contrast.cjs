// Measures heading/crumb contrast on the collection hero at mobile and desktop widths,
// and saves screenshots. Usage: node scripts/check-hero-contrast.cjs [baseUrl] [outDir]
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9346;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-hero-'));
const proc = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-sandbox', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let seq = 0; const pending = new Map(); let ws;
const send = (method, params = {}) => new Promise((resolve, reject) => { const id = ++seq; pending.set(id, { resolve, reject }); ws.send(JSON.stringify({ id, method, params })); });
const ev = async (expr) => (await send('Runtime.evaluate', { expression: expr, returnByValue: true })).result.value;
(async () => {
  let ok = true;
  try {
    let url; for (let i = 0; i < 40 && !url; i++) { try { const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); const p = t.find((x) => x.type === 'page'); if (p) url = p.webSocketDebuggerUrl; } catch {} if (!url) await sleep(500); }
    ws = new WebSocket(url); await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
    ws.onmessage = (m) => { const msg = JSON.parse(m.data); if (msg.id && pending.has(msg.id)) { const p = pending.get(msg.id); pending.delete(msg.id); msg.error ? p.reject(new Error(JSON.stringify(msg.error))) : p.resolve(msg.result); } };
    await send('Page.enable'); await send('Runtime.enable');
    for (const vp of [{ n: 'mobile', w: 390, h: 844 }, { n: 'desktop', w: 1440, h: 900 }]) {
      await send('Emulation.setDeviceMetricsOverride', { width: vp.w, height: vp.h, deviceScaleFactor: 1, mobile: vp.w < 800 });
      await send('Page.navigate', { url: `${base}/collections/studio/` }); await sleep(3500);
      const info = await ev(`(() => { const h = document.querySelector('.dm-collection-hero h1'); if (!h) return null; const cs = getComputedStyle(h); const hero = h.closest('.dm-collection-hero'); return { color: cs.color, size: cs.fontSize, heroBg: getComputedStyle(hero).backgroundImage.slice(0, 120), heroBgColor: getComputedStyle(hero).backgroundColor }; })()`);
      console.log(vp.n, JSON.stringify(info));
      const { data } = await send('Page.captureScreenshot', { format: 'png' });
      fs.writeFileSync(path.join(outDir, `hero-contrast-${vp.n}.png`), Buffer.from(data, 'base64'));
    }
  } catch (e) { console.error(e); ok = false; }
  finally { proc.kill(); process.exit(ok ? 0 : 1); }
})();
