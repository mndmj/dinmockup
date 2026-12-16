// Browser check of filter pickers + panel on Featured and Latest uploads
// (/mockups/), matching collection-page behaviour: each filter button is a
// dropdown picker (summary opens menu, option link filters immediately);
// the Filters panel still supports multi-select + Apply.
// Usage: node scripts/test-catalog-filters.cjs [baseUrl] [outDir]
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9337;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-catalog-'));
const proc = spawn(chrome, [
  '--headless=new', '--disable-gpu', '--no-sandbox',
  `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--window-size=1440,1100', 'about:blank',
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
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1100, deviceScaleFactor: 1, mobile: false });

    const pickerCases = [
      { page: 'featured', group: 'orientation', label: 'Square', expect: '1 mockup' },
      { page: 'mockups', group: 'category', label: 'Business Cards', expect: '5 mockups' },
      { page: 'mockups', group: 'collection', label: 'Studio', expect: '6 mockups' },
    ];
    for (const c of pickerCases) {
      console.log(`\n== /${c.page}/ picker: ${c.group} = ${c.label}`);
      await send('Page.navigate', { url: `${base}/${c.page}/` });
      await sleep(3000);
      const pickers = await ev(`[...document.querySelectorAll('.dm-filter-picker')].map(p => p.className.match(/dm-picker-(\\w+)/)?.[1]).join(',')`);
      check('pickers present (collection,category,orientation)', pickers === 'collection,category,orientation', pickers);
      const shortcuts = await ev(`document.querySelectorAll('[data-dm-live-filter]').length`);
      check('no shortcut buttons remain', shortcuts === 0);

      await ev(`document.querySelector('.dm-picker-${c.group} summary')?.click()`);
      await sleep(500);
      const open = await ev(`document.querySelector('.dm-picker-${c.group}')?.open === true`);
      check('summary click opens dropdown', open === true);
      await shot(`catalog-${c.page}-${c.group}-picker.png`);

      await ev(`(() => { const a = [...document.querySelectorAll('.dm-picker-${c.group} nav a')].find(x => x.textContent.trim() === '${c.label}'); if (a) a.click(); return !!a; })()`);
      await sleep(3500);
      const url = await ev(`location.href`);
      const count = await ev(`document.querySelector('.dm-count')?.textContent.trim() || ''`);
      check('option click filters immediately', count === c.expect && url.includes(`${c.group}`), `count="${count}" url=${url}`);
      const current = await ev(`document.querySelector('.dm-picker-${c.group} nav a[aria-current]')?.textContent.trim() || ''`);
      check('selected option marked current', current === c.label, `current=${current}`);
    }

    console.log('\n== /featured/ panel multi-select still works');
    await send('Page.navigate', { url: `${base}/featured/` });
    await sleep(3000);
    await ev(`document.querySelector('.dm-filter > summary')?.click()`);
    await sleep(500);
    const panelOpen = await ev(`document.querySelector('.dm-filter')?.open === true`);
    const groups = await ev(`document.querySelectorAll('.dm-choice').length`);
    check('Filters summary opens panel with choice groups', panelOpen === true && groups >= 2, `groups=${groups}`);
    await ev(`document.querySelector('input[name="category[]"][value="business-cards"]')?.click()`);
    await sleep(300);
    await ev(`document.querySelector('.dm-filter-pop .dm-apply')?.click()`);
    await sleep(3500);
    const count2 = await ev(`document.querySelector('.dm-count')?.textContent.trim() || ''`);
    check('panel Apply filters', count2 === '1 mockup', `count="${count2}"`);

    console.log(failures === 0 ? '\nCATALOG FILTER TEST PASS' : `\n${failures} FAILURE(S)`);
    await send('Browser.close').catch(() => {});
    process.exit(failures === 0 ? 0 : 1);
  } catch (e) {
    console.error('catalog filter test crashed:', e);
    proc.kill();
    process.exit(2);
  }
})();
