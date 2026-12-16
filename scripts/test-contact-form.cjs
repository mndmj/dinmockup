// Browser test for the MetForm contact form: prefill of Mockup link from
// ?mockup=, valid UI submit, and success message. Usage:
//   node scripts/test-contact-form.cjs [baseUrl] [outDir]
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9334;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-chrome-contact-'));
const proc = spawn(chrome, [
  '--headless=new', '--disable-gpu', '--no-sandbox',
  `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--window-size=1440,1200', 'about:blank',
], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function wsUrl() {
  for (let i = 0; i < 40; i++) {
    try {
      const targets = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
      const page = targets.find((t) => t.type === 'page');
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
const evalJs = async (expr) => {
  const { result } = await send('Runtime.evaluate', { expression: expr, returnByValue: true });
  return result.value;
};
async function shot(name) {
  const { data } = await send('Page.captureScreenshot', { format: 'png' });
  fs.writeFileSync(path.join(outDir, name), Buffer.from(data, 'base64'));
  console.log('screenshot', name);
}

(async () => {
  let ok = true;
  try {
    ws = new WebSocket(await wsUrl());
    await new Promise((res, rej) => { ws.onopen = res; ws.onerror = rej; });
    ws.onmessage = (ev) => {
      const m = JSON.parse(ev.data);
      if (m.id && pending.has(m.id)) {
        const p = pending.get(m.id);
        pending.delete(m.id);
        m.error ? p.reject(new Error(JSON.stringify(m.error))) : p.resolve(m.result);
      }
    };
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 1200, deviceScaleFactor: 1, mobile: false });

    const detail = encodeURIComponent(`${base}/mockup-assets/us-standard-business-card/`);
    await send('Page.navigate', { url: `${base}/contact/?mockup=${detail}` });

    // Wait for React to mount the mockup_link input and glue JS to fill it.
    let prefill = '';
    for (let i = 0; i < 24; i++) {
      prefill = (await evalJs(`document.querySelector('input[name="mockup_link"]')?.value || ''`)) || '';
      if (prefill) break;
      await sleep(500);
    }
    console.log('prefill =', prefill);
    if (!prefill.includes('/mockup-assets/us-standard-business-card/')) ok = false;
    await shot('contact-desktop.png');

    // Fill like a real user (MetForm's React state updates on keystrokes).
    await evalJs(`document.querySelector('input[name="email"]')?.focus()`);
    await send('Input.insertText', { text: 'tester@example.com' });
    await evalJs(`document.querySelector('textarea[name="message"]')?.focus()`);
    await send('Input.insertText', { text: 'Browser test message from staging.' });
    console.log('email value =', await evalJs(`document.querySelector('input[name="email"]')?.value`));
    await sleep(400);
    await evalJs(`(() => { const b = [...document.querySelectorAll('button')].find(x => /send message/i.test(x.textContent)); if (b) b.click(); return !!b; })()`);
    let success = '';
    for (let i = 0; i < 16; i++) {
      success = (await evalJs(`document.body.innerText.includes('Thanks for your message')`)) || '';
      if (success) break;
      await sleep(500);
    }
    console.log('success shown =', !!success);
    if (!success) ok = false;
    await shot('contact-after-submit.png');

    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await send('Page.navigate', { url: `${base}/contact/` });
    await sleep(3500);
    await shot('contact-mobile.png');

    console.log(ok ? 'CONTACT BROWSER TEST PASS' : 'CONTACT BROWSER TEST FAIL');
    await send('Browser.close').catch(() => {});
    process.exit(ok ? 0 : 1);
  } catch (e) {
    console.error('contact test failed:', e);
    proc.kill();
    process.exit(2);
  }
})();
