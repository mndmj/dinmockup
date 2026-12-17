// Browser check of the Add Mockup wizard in wp-admin: upload ZIP (auto-save),
// details chips, preview picking, live checklist, publish, front-end result.
// Usage: node scripts/test-admin-wizard.cjs [baseUrl] [outDir]  (needs user dm_wizard_test)
// Usage: node scripts/test-catalog-filters.cjs [baseUrl] [outDir]
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9341;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-wizard-'));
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
        const p = pending.get(msg.id); pending.delete(msg.id);
        msg.error ? p.reject(new Error(JSON.stringify(msg.error))) : p.resolve(msg.result);
      }
    };
    await send('Page.enable'); await send('Runtime.enable'); await send('DOM.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1100, deviceScaleFactor: 1, mobile: false });
    const nav = async (url) => { await send('Page.navigate', { url }); await sleep(3500); };
    const waitLoad = async () => { await sleep(4500); };

    await nav(`${base}/wp-login.php`);
    await ev(`document.getElementById('user_login').value='dm_wizard_test';document.getElementById('user_pass').value='WizTest!2026';document.getElementById('wp-submit').click()`);
    await waitLoad();

    await nav(`${base}/wp-admin/post-new.php?post_type=dm_mockup`);
    check('wizard rendered, block editor off', await ev(`!!document.querySelector('.dm-wiz') && !document.querySelector('.block-editor')`));
    check('sidebar boxes hidden', await ev(`getComputedStyle(document.getElementById('poststuff')).display==='none'`));
    check('starts on step 1', await ev(`document.querySelector('[data-pane="1"]').hidden===false && document.querySelector('[data-pane="2"]').hidden===true`));
    await shot('wizard-1-upload.png');

    // Step 1: ZIP (rights are confirmed automatically) -> auto-save lands on step 2 (Details).
    const { result } = await send('Runtime.evaluate', { expression: `document.getElementById('dm-package-file')` });
    await send('DOM.setFileInputFiles', { objectId: result.objectId, files: [path.resolve(__dirname, '..', 'artifacts', process.env.DM_ZIP || 'wizard-sample.zip')] });
    await ev(`document.getElementById('dm-package-file').dispatchEvent(new Event('change'))`);
    await sleep(7000);
    check('after upload on step 2', await ev(`location.search.includes('dm_step=2') && document.querySelector('[data-pane="2"]').hidden===false && document.querySelector('[data-pane="3"]').hidden===true`), await ev('location.search'));
    check('3 preview candidates', (await ev(`document.querySelectorAll('.dm-wiz-pic').length`)) === 3);
    const postId = await ev(`document.getElementById('post_ID').value`);
    console.log('post id', postId);

    // Step 2: details.
    await ev(`document.querySelector('[data-go="2"]').click()`);
    await ev(`document.getElementById('dm-title').value='Wizard test card mockup';document.getElementById('dm-content').value='Created via the wizard.'`);
    await ev(`[...document.querySelectorAll('.dm-wiz-chip')].filter(l=>['Studio','Business Cards'].includes(l.textContent.trim())).forEach(l=>l.querySelector('input').click())`);
    check('orientation auto-filled Square', await ev(`[...document.querySelectorAll('input[name="tax_input[dm_orientation][]"]:checked')].map(i=>i.nextElementSibling.textContent).join()==='Square'`));
    await shot('wizard-2-details.png');

    // Step 3: pick main + gallery.
    await ev(`document.querySelector('[data-go="3"]').click()`);
    await ev(`const p=document.querySelectorAll('.dm-wiz-pick');p[1].click();p[2].click();p[0].click();p[0].click()`);
    check('image clicks: cover then gallery toggle', await ev(`[...document.querySelectorAll('.dm-wiz-tag')].map(t=>t.textContent).join('|')`) === 'Not used|★ Cover|Gallery #1');
    await ev(`document.querySelectorAll('.dm-wiz-setmain')[0].click()`);
    check('Cover button moves the cover', await ev(`[...document.querySelectorAll('.dm-wiz-tag')].map(t=>t.textContent).join('|')`) === '★ Cover|Not used|Gallery #1');
    await ev(`document.querySelectorAll('.dm-wiz-setmain')[1].click()`);
    await ev(`document.querySelectorAll('.dm-wiz-alt')[1].value='Blue card on desk';document.querySelectorAll('.dm-wiz-alt')[2].value='Green card angle'`);
    await shot('wizard-3-previews.png');

    // Step 4: checklist + publish.
    await ev(`document.querySelector('[data-nav="1"]').click()`);
    check('checklist all ok', (await ev(`document.querySelectorAll('.dm-wiz-check li.is-ok').length`)) === 3);
    await shot('wizard-4-publish.png');
    await ev(`document.querySelector('button[name=publish]').click()`);
    await waitLoad();
    const php = `$_SERVER['HTTP_HOST']='127.0.0.1:8084'; require '/var/www/html/wp-load.php'; echo get_post_status(${postId}), '|', get_post_meta(${postId}, '_dm_main_alt', true), '|', get_post_meta(${postId}, '_dm_gallery_files', true);`;
    const status = require('node:child_process').execFileSync('docker', ['compose', 'exec', '-T', 'wordpress', 'php', '-r', php], { cwd: path.join(__dirname, '..') }).toString();
    console.log('db:', status);
    const noErr = await ev(`!document.querySelector('.dm-wiz .notice-error')`);
    check('published in one submit', noErr && status.startsWith('publish|Blue card on desk|') && status.includes('2-cover-c.jpg'), String(status) + ' ' + await ev(`(document.querySelector('.dm-wiz .notice-error')||{}).textContent||''`));
    check('edit screen shows Update', await ev(`!!document.querySelector('button[name=save][value=Update]')`));

    await nav(`${base}/?p=${postId}&post_type=dm_mockup`);
    check('front detail page has title + description', await ev(`document.body.innerText.includes('Wizard test card mockup') && document.body.innerText.includes('Created via the wizard.')`));
    await shot('wizard-5-front.png');
    console.log('POST_ID=' + postId);
  } catch (e) { console.error(e); failures++; }
  finally { proc.kill(); console.log(failures ? `\n${failures} FAILURE(S)` : '\nALL PASS'); process.exit(failures ? 1 : 0); }
})();
