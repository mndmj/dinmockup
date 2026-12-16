// Responsive check of catalog filters at tablet/mobile widths:
// toolbar visibility, horizontal overflow, grid columns, and the Filters
// panel as a bottom sheet. Usage: node scripts/check-filter-responsive.cjs [baseUrl] [outDir]
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9338;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-filter-resp-'));
const proc = spawn(chrome, [
  '--headless=new', '--disable-gpu', '--no-sandbox',
  `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--window-size=834,1112', 'about:blank',
], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function wsUrl() {
  for (let i = 0; i < 40; i++) {
    try {
      const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
      const page = t.find((x) => x.type === 'page');
      if (page) return page.webSocketDebuggerUrl;
    } catch { /* retry */ }
    await sleep(500);
  }
  throw new Error('CDP endpoint did not come up');
}
let seq = 0;
const pending = new Map();
let ws;
const send = (method, params = {}) => new Promise((resolve, reject) => {
  const id = ++seq;
  pending.set(id, { resolve, reject });
  ws.send(JSON.stringify({ id, method, params }));
});
const ev = async (expr) => (await send('Runtime.evaluate', { expression: expr, returnByValue: true })).result.value;
async function shot(name) {
  const { data } = await send('Page.captureScreenshot', { format: 'png' });
  fs.writeFileSync(path.join(outDir, name), Buffer.from(data, 'base64'));
  console.log('screenshot', name);
}

let failures = 0;
const check = (label, cond, extra = '') => {
  console.log(`${cond ? 'PASS' : 'FAIL'}  ${label}${extra ? ' — ' + extra : ''}`);
  if (!cond) failures++;
};

(async () => {
  try {
    ws = new WebSocket(await wsUrl());
    await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
    ws.onmessage = (m) => {
      const msg = JSON.parse(m.data);
      if (msg.id && pending.has(msg.id)) {
        const p = pending.get(msg.id);
        pending.delete(msg.id);
        msg.error ? p.reject(new Error(JSON.stringify(msg.error))) : p.resolve(msg.result);
      }
    };
    await send('Page.enable');
    await send('Runtime.enable');

    const viewports = [
      { name: 'tablet', w: 834, h: 1112, mobile: true },
      { name: 'mobile', w: 390, h: 844, mobile: true },
    ];
    const pages = [
      { name: 'studio', path: '/collections/studio/' },
      { name: 'featured', path: '/featured/' },
      { name: 'mockups', path: '/mockups/' },
    ];

    for (const vp of viewports) {
      await send('Emulation.setDeviceMetricsOverride', { width: vp.w, height: vp.h, deviceScaleFactor: 1, mobile: vp.mobile });
      for (const pg of pages) {
        console.log(`\n== ${vp.name} ${vp.w}px ${pg.path}`);
        await send('Page.navigate', { url: `${base}${pg.path}` });
        await sleep(3200);
        const m = await ev(`(() => {
          const vis = (el) => !!el && getComputedStyle(el).display !== 'none' && el.getClientRects().length > 0;
          const filtersBtn = document.querySelector('.dm-filter > summary');
          const collectionsBtn = document.querySelector('.dm-open-collections');
          const pickers = [...document.querySelectorAll('.dm-filter-picker')];
          const cards = [...document.querySelectorAll('.dm-dynamic-grid .dm-dynamic-card')];
          let cols = 0;
          if (cards.length > 1) { const y0 = cards[0].getBoundingClientRect().y; cols = cards.filter(c => Math.abs(c.getBoundingClientRect().y - y0) < 4).length; }
          const toolbar = document.querySelector('.dm-controls');
          const tb = toolbar ? toolbar.getBoundingClientRect() : null;
          return {
            innerWidth, scrollWidth: document.documentElement.scrollWidth,
            overflow: document.documentElement.scrollWidth > innerWidth + 1,
            filtersVisible: vis(filtersBtn),
            collectionsVisible: vis(collectionsBtn),
            pickersVisible: pickers.filter(vis).length,
            cols,
            toolbarW: tb ? Math.round(tb.width) : 0,
          };
        })()`);
        console.log('metrics:', JSON.stringify(m));
        check('no horizontal overflow', !m.overflow, `scrollW=${m.scrollWidth} innerW=${m.innerWidth}`);
        check('Filters button visible', m.filtersVisible === true);
        // DESIGN.md tablet rule: 3 columns when 3x>=220px cards fit (834px: yes), else 2.
        const expectCols = vp.name === 'tablet' ? 3 : 2;
        check(`grid columns = ${expectCols}`, m.cols === expectCols, `cols=${m.cols}`);
        const tag = `${pg.name}-${vp.name}`;
        await shot(`filter-${tag}.png`);

        // Open Filters panel (bottom sheet on small screens).
        await ev(`document.querySelector('.dm-filter > summary')?.click()`);
        await sleep(700);
        const panel = await ev(`(() => {
          const f = document.querySelector('.dm-filter-pop');
          if (!f || !document.querySelector('.dm-filter')?.open) return null;
          const r = f.getBoundingClientRect();
          return { open: true, x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height), position: getComputedStyle(f).position };
        })()`);
        console.log('panel:', JSON.stringify(panel));
        check('panel opens', !!panel);
        if (panel) {
          check('panel within viewport width', panel.x >= -1 && panel.x + panel.w <= vp.w + 1, `x=${panel.x} w=${panel.w}`);
          check('panel anchored at bottom sheet', panel.position === 'fixed' && panel.y + panel.h >= vp.h - 2, `pos=${panel.position} bottom=${panel.y + panel.h}`);
        }
        await shot(`filter-${tag}-panel.png`);
        await ev(`document.querySelector('.dm-filter-pop .dm-x')?.click()`);
        await sleep(400);
        const closed = await ev(`document.querySelector('.dm-filter')?.open === false`);
        check('× closes panel', closed === true);
      }
    }
    console.log(failures === 0 ? '\nRESPONSIVE FILTER CHECK PASS' : `\n${failures} FAILURE(S)`);
    await send('Browser.close').catch(() => {});
    process.exit(failures === 0 ? 0 : 1);
  } catch (e) {
    console.error('responsive filter check crashed:', e);
    proc.kill();
    process.exit(2);
  }
})();
