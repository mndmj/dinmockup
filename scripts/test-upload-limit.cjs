// Browser test: an oversized ZIP in the Add Mockup wizard must show a notice and keep the
// editor on the wizard (never bounce to the Add Post screen).
//   A. Over the 50 MB package limit -> blocked in the browser with an inline error.
//   B. Over PHP post_max_size (browser check disabled) -> server sends the editor back with a notice.
//   C. Same as B, from the edit screen of an existing mockup.
// Usage: node scripts/test-upload-limit.cjs [baseUrl]   (needs user dm_wizard_test)
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9355;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-limit-'));
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-bigzip-'));
const proc = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-sandbox', `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--window-size=1440,1100', 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let seq = 0; const pending = new Map(); let ws;
const send = (method, params = {}) => new Promise((resolve, reject) => { const id = ++seq; pending.set(id, { resolve, reject }); ws.send(JSON.stringify({ id, method, params })); });
const ev = async (expr) => (await send('Runtime.evaluate', { expression: expr, returnByValue: true })).result.value;
let failures = 0;
const check = (label, cond, extra = '') => { console.log(`${cond ? 'PASS' : 'FAIL'}  ${label}${extra ? ' — ' + extra : ''}`); if (!cond) failures++; };
const bigFile = (name, mb) => { const p = path.join(tmp, name); const fd = fs.openSync(p, 'w'); fs.ftruncateSync(fd, mb * 1024 * 1024); fs.closeSync(fd); return p; };
async function pickFile(file) {
  const { result } = await send('Runtime.evaluate', { expression: `document.getElementById('dm-package-file')` });
  await send('DOM.setFileInputFiles', { objectId: result.objectId, files: [file] });
  await ev(`document.getElementById('dm-package-file').dispatchEvent(new Event('change'))`);
}

// Another suite may have removed the test user, so make sure it exists (the runner deletes it at the end).
function ensureUser() {
  const php = `$_SERVER['HTTP_HOST']='127.0.0.1:8084'; require '/var/www/html/wp-load.php'; if(!username_exists('dm_wizard_test')){ $u=wp_create_user('dm_wizard_test','WizTest!2026','limit@example.test'); (new WP_User($u))->set_role('administrator'); }`;
  require('node:child_process').execFileSync('docker', ['compose', 'exec', '-T', 'wordpress', 'php', '-r', php], { cwd: path.join(__dirname, '..') });
}

(async () => {
  try {
    ensureUser();
    let url; for (let i = 0; i < 40 && !url; i++) { try { const t = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); const p = t.find((x) => x.type === 'page'); if (p) url = p.webSocketDebuggerUrl; } catch { /* retry */ } if (!url) await sleep(500); }
    ws = new WebSocket(url); await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
    ws.onmessage = (m) => { const msg = JSON.parse(m.data); if (msg.id && pending.has(msg.id)) { const p = pending.get(msg.id); pending.delete(msg.id); msg.error ? p.reject(new Error(JSON.stringify(msg.error))) : p.resolve(msg.result); } };
    await send('Page.enable'); await send('Runtime.enable'); await send('DOM.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1100, deviceScaleFactor: 1, mobile: false });
    const nav = async (u) => { await send('Page.navigate', { url: u }); await sleep(3500); };

    await nav(`${base}/wp-login.php`);
    await ev(`document.getElementById('user_login').value='dm_wizard_test';document.getElementById('user_pass').value='WizTest!2026';document.getElementById('wp-submit').click()`);
    for (let i = 0; i < 40 && !(await ev('location.pathname')).startsWith('/wp-admin'); i++) await sleep(500); // wait for the login redirect
    await nav(`${base}/wp-admin/post-new.php?post_type=dm_mockup`);
    check('wizard loaded', await ev(`!!document.querySelector('.dm-wiz')`), await ev('location.href'));
    check('wizard exposes the package limit', (await ev(`+document.querySelector('.dm-wiz').dataset.maxBytes`)) === 50 * 1024 * 1024);
    const startUrl = await ev('location.href');

    // A. 52 MB: over the 50 MB package limit, under PHP limits -> blocked in the browser.
    await pickFile(bigFile('too-big-52.zip', 52));
    await sleep(1500);
    check('A: still on the wizard (no navigation)', (await ev('location.href')) === startUrl && await ev(`!!document.querySelector('.dm-wiz')`), await ev('location.pathname'));
    const msg = await ev(`(() => { const e = document.querySelector('.dm-wiz-filerror'); return e && !e.hidden ? e.textContent.trim() : ''; })()`);
    check('A: inline notice shown', /52\.0 MB/.test(msg) && /50 MB/.test(msg), msg);
    check('A: file input cleared', (await ev(`document.getElementById('dm-package-file').files.length`)) === 0);
    check('A: no "uploading" state', await ev(`document.querySelector('.dm-wiz-uploading').hidden`));

    // B. 76 MB: over post_max_size (72M); browser check disabled -> PHP drops the POST body.
    await ev(`document.querySelector('.dm-wiz').dataset.maxBytes = '0'`);
    await pickFile(bigFile('too-big-76.zip', 76));
    await sleep(25000);
    const loc = await ev('location.pathname + location.search');
    check('B: not bounced to Add Post / list', /post(-new)?\.php/.test(loc) && !/post_type=post|edit\.php/.test(loc), loc);
    check('B: still on the mockup wizard', await ev(`!!document.querySelector('.dm-wiz')`));
    const notice = await ev(`(() => { const e = document.querySelector('.dm-wiz-notice.notice-error'); return e ? e.textContent.trim() : ''; })()`);
    check('B: server notice shown', /larger than the maximum package size of 50 MB/.test(notice), notice);
    check('B: opens on the Upload step', await ev(`document.querySelector('[data-pane="1"]').hidden === false`));

    // C. Same server fallback from the edit screen of an existing mockup (post.php?post=ID).
    const postId = await ev(`document.getElementById('post_ID').value`);
    await nav(`${base}/wp-admin/post.php?post=${postId}&action=edit`);
    await ev(`document.querySelector('.dm-wiz').dataset.maxBytes = '0'`);
    await pickFile(bigFile('too-big-76b.zip', 76));
    await sleep(25000);
    const loc2 = await ev('location.pathname + location.search');
    check('C: edit screen keeps the same mockup', loc2.includes('post=' + postId) && loc2.includes('dm_toolarge=1'), loc2);
    check('C: server notice shown', /larger than the maximum package size of 50 MB/.test(await ev(`(() => { const e = document.querySelector('.dm-wiz-notice.notice-error'); return e ? e.textContent : ''; })()`)));
  } catch (e) { console.error(e); failures++; }
  finally {
    proc.kill();
    try { fs.rmSync(tmp, { recursive: true, force: true }); } catch { /* ignore */ }
    console.log(failures ? 'UPLOAD LIMIT TEST FAIL' : 'UPLOAD LIMIT TEST PASS');
    process.exit(failures ? 1 : 0);
  }
})();
