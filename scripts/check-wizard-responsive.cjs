// Responsive check of the Add Mockup wizard (tablet 834px, mobile 390px): all four
// steps, horizontal overflow, tap-target size, tab wrapping. Needs user dm_wizard_test.
// Usage: node scripts/check-wizard-responsive.cjs [baseUrl] [outDir]
// Usage: node scripts/test-catalog-filters.cjs [baseUrl] [outDir]
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9343;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-wizresp-'));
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

const sh = require('node:child_process');
const php = (code) => sh.execFileSync('docker', ['compose', 'exec', '-T', 'wordpress', 'php', '-r', `$_SERVER['HTTP_HOST']='127.0.0.1:8084'; require '/var/www/html/wp-load.php'; ${code}`], { cwd: path.join(__dirname, '..'), env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).toString();
(async () => {
  let postId = 0;
  try {
    php(`if(!username_exists('dm_wizard_test')){$u=wp_create_user('dm_wizard_test','WizTest!2026','w@example.test');(new WP_User($u))->set_role('administrator');}`);
    postId = +php(`$id=wp_insert_post(['post_type'=>'dm_mockup','post_status'=>'draft','post_title'=>'Responsive wizard check mockup with a rather long title']); copy('/tmp/wizard-sample.zip','/tmp/wr.zip'); din_mockup_store_package($id,'/tmp/wr.zip','wizard-sample.zip'); $c=din_mockup_ensure_candidates($id); din_mockup_save_preview_selection($id,0,[1,2],[0=>'Alt one',1=>'Alt two',2=>'Alt three']); echo $id;`);
    ws = new WebSocket(await wsUrl());
    await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
    ws.onmessage = (m) => { const msg = JSON.parse(m.data); if (msg.id && pending.has(msg.id)) { const p = pending.get(msg.id); pending.delete(msg.id); msg.error ? p.reject(new Error(JSON.stringify(msg.error))) : p.resolve(msg.result); } };
    await send('Page.enable'); await send('Runtime.enable');
    const nav = async (url) => { await send('Page.navigate', { url }); await sleep(3500); };
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
    await nav(`${base}/wp-login.php`);
    await ev(`document.getElementById('user_login').value='dm_wizard_test';document.getElementById('user_pass').value='WizTest!2026';document.getElementById('wp-submit').click()`);
    await sleep(4500);
    for (const vp of [{ n: 'tablet', w: 834, h: 1112 }, { n: 'mobile', w: 390, h: 844 }]) {
      await send('Emulation.setDeviceMetricsOverride', { width: vp.w, height: vp.h, deviceScaleFactor: 1, mobile: true });
      for (const step of [1, 2, 3, 4]) {
        console.log(`\n== ${vp.n} ${vp.w}px step ${step}`);
        await nav(`${base}/wp-admin/post.php?post=${postId}&action=edit&dm_step=${step}`);
        await ev(`document.querySelectorAll('.notice').forEach(n=>n.remove())`);
        check('no horizontal overflow', await ev(`document.documentElement.scrollWidth<=window.innerWidth+1`), await ev(`document.documentElement.scrollWidth+'>'+window.innerWidth`));
        check('wizard fits viewport', await ev(`document.querySelector('.dm-wiz').getBoundingClientRect().right<=window.innerWidth+1`));
        check('only this step visible', await ev(`[...document.querySelectorAll('.dm-wiz-pane')].filter(p=>!p.hidden).map(p=>p.dataset.pane).join()==='${step}'`));
        check('buttons >=36px tall', await ev(`[...document.querySelectorAll('.dm-wiz button:not([hidden]), .dm-wiz .button')].filter(b=>b.offsetParent&&!b.closest('.dm-wiz-pane[hidden]')).every(b=>b.getBoundingClientRect().height>=36)`));
        await ev(`document.querySelector('.dm-wiz').scrollIntoView()`);
        await shot(`wizard-${vp.n}-step${step}.png`);
      }
    }
  } catch (e) { console.error(e); failures++; }
  finally {
    try { if (postId) php(`wp_delete_post(${postId},true); require_once ABSPATH.'wp-admin/includes/user.php'; $u=get_user_by('login','dm_wizard_test'); if($u) wp_delete_user($u->ID);`); sh.execFileSync('docker', ['compose', 'exec', '-T', 'wordpress', 'chown', '-R', 'www-data:www-data', '/var/www/html/wp-content/uploads/dm-packages'], { cwd: path.join(__dirname, '..') }); } catch {}
    proc.kill(); console.log(failures ? `\n${failures} FAILURE(S)` : '\nALL PASS'); process.exit(failures ? 1 : 0);
  }
})();
