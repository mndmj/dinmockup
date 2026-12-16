// Visual verification of the Elementor Detail template via Chrome DevTools Protocol.
// No dependencies: launches headless Chrome, drives it over CDP, captures screenshots
// and layout metrics at desktop / tablet / mobile widths, and (optionally, when
// DM_EDITOR_COOKIE is set to "name=value") screenshots the Elementor editor.
//
// Usage:
//   DM_CHROME="C:\Program Files\Google\Chrome\Application\chrome.exe" node scripts/visual-check.cjs [baseUrl] [outDir]
//   DM_EDITOR_COOKIE="wordpress_logged_in_x=..." node scripts/visual-check.cjs ...
const { spawn } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const base = (process.argv[2] || 'http://127.0.0.1:8084').replace(/\/$/, '');
const outDir = process.argv[3] || path.join(__dirname, '..', 'artifacts', 'visual-detail');
fs.mkdirSync(outDir, { recursive: true });
const chrome = process.env.DM_CHROME || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const port = 9333;
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'dm-chrome-'));

const proc = spawn(chrome, [
  '--headless=new', '--disable-gpu', '--no-sandbox',
  `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`,
  '--window-size=1440,1000', 'about:blank',
], { stdio: 'ignore', detached: false });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function getWsUrl() {
  for (let i = 0; i < 40; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${port}/json/list`);
      const targets = await res.json();
      const page = targets.find((t) => t.type === 'page');
      if (page) return page.webSocketDebuggerUrl;
    } catch { /* retry */ }
    await sleep(500);
  }
  throw new Error('Chrome DevTools endpoint did not come up.');
}

let seq = 0;
const pending = new Map();
let ws;
function send(method, params = {}) {
  const id = ++seq;
  return new Promise((resolve, reject) => {
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });
}

async function navigate(url, width, height, mobile) {
  await send('Emulation.setDeviceMetricsOverride', {
    width, height, deviceScaleFactor: 1, mobile: !!mobile,
  });
  await send('Page.navigate', { url });
  await sleep(3500);
}

async function shot(name) {
  const { data } = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
  const file = path.join(outDir, name);
  fs.writeFileSync(file, Buffer.from(data, 'base64'));
  console.log('screenshot', file);
}

async function metrics(label) {
  const expr = `(() => {
    const r = (sel) => { const el = document.querySelector(sel); if (!el) return null;
      const b = el.getBoundingClientRect(); return {top: Math.round(b.top + scrollY), left: Math.round(b.left), width: Math.round(b.width)}; };
    const gridEl = document.querySelector('.dm-detail-layout > .e-con-inner') || document.querySelector('.dm-detail-layout');
    const grid = getComputedStyle(gridEl);
    return {
      innerWidth, scrollWidth: document.documentElement.scrollWidth,
      horizontalOverflow: document.documentElement.scrollWidth > innerWidth + 1,
      layoutDisplay: grid.display,
      crumbDesktop: !!document.querySelector('.dm-crumb-desktop') && getComputedStyle(document.querySelector('.dm-crumb-desktop')).display !== 'none',
      crumbMobile: !!document.querySelector('.dm-crumb-mobile') && getComputedStyle(document.querySelector('.dm-crumb-mobile')).display !== 'none',
      title: r('.dm-block-title-specs'), gallery: r('.dm-block-gallery'),
      license: r('.dm-block-license-download'), description: r('.dm-block-description'),
      recommendations: r('.dm-block-recommendations'),
      download: (() => { const a = document.querySelector('[data-dm-download]');
        return a ? {text: a.textContent.trim(), href: a.getAttribute('href')} : null; })(),
      downloadDisabled: !!document.querySelector('.dm-download[disabled]'),
      unavailableShown: !!document.querySelector('.dm-download-unavailable'),
    };
  })()`;
  const { result } = await send('Runtime.evaluate', { expression: expr, returnByValue: true });
  const m = result.value;
  console.log(`\n[${label}]`, JSON.stringify(m, null, 1));
  return m;
}

(async () => {
  try {
    ws = new WebSocket(await getWsUrl());
    await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
    ws.onmessage = (ev) => {
      const msg = JSON.parse(ev.data);
      if (msg.id && pending.has(msg.id)) {
        const { resolve, reject } = pending.get(msg.id);
        pending.delete(msg.id);
        msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result);
      }
    };
    await send('Page.enable');
    await send('Runtime.enable');

    if (process.env.DM_EDITOR_COOKIE) {
      await send('Network.enable');
      for (const pair of process.env.DM_EDITOR_COOKIE.split(';')) {
        const trimmed = pair.trim();
        if (!trimmed) continue;
        const [name, ...rest] = trimmed.split('=');
        await send('Network.setCookie', {
          name, value: rest.join('='), domain: '127.0.0.1', path: '/', httpOnly: true, url: `${base}/`,
        });
      }
    }

    const detailUrl = `${base}/mockup-assets/us-standard-business-card/`;

    await navigate(detailUrl, 1440, 1100, false);
    const desktop = await metrics('desktop 1440');
    await shot('detail-desktop.png');
    const desktopOk = desktop.gallery && desktop.title &&
      desktop.gallery.left < desktop.title.left &&
      desktop.title.top < desktop.license.top &&
      desktop.license.top < desktop.description.top &&
      !desktop.horizontalOverflow;

    await navigate(detailUrl, 834, 1112, true);
    await metrics('tablet 834');
    await shot('detail-tablet.png');

    await navigate(detailUrl, 390, 844, true);
    const mobile = await metrics('mobile 390');
    await shot('detail-mobile.png');
    const mobileOk = mobile.title && mobile.gallery && mobile.license &&
      mobile.title.top < mobile.gallery.top &&
      mobile.gallery.top < mobile.license.top &&
      mobile.license.top < mobile.description.top &&
      mobile.description.top < mobile.recommendations?.top &&
      !mobile.horizontalOverflow && mobile.crumbMobile && !mobile.crumbDesktop;

    await navigate(`${base}/mockup-assets/saddle-stitched-brochure/`, 390, 844, true);
    await metrics('mobile 390 saddle-stitched');
    await shot('detail-mobile-2.png');

    // Download click flow: button should show "Preparing download…" and stay on Detail.
    await navigate(detailUrl, 1440, 1100, false);
    const clickRes = await send('Runtime.evaluate', {
      expression: `(() => { const a = document.querySelector('[data-dm-download]'); if (!a) return {found:false};
        a.click(); return {found:true, text: a.textContent.trim(), disabled: a.classList.contains('is-disabled')}; })()`,
      returnByValue: true,
    });
    console.log('\n[download click immediate]', JSON.stringify(clickRes.result.value));
    await sleep(600);
    await shot('download-preparing.png');
    await sleep(2000);
    const afterRes = await send('Runtime.evaluate', {
      expression: `({url: location.href, stillDetail: location.pathname.includes('/mockup-assets/')})`,
      returnByValue: true,
    });
    console.log('[download click after]', JSON.stringify(afterRes.result.value));

    if (process.env.DM_EDITOR_COOKIE) {
      const editor = `${base}/wp-admin/post.php?post=316&action=elementor`;
      await navigate(editor, 1440, 1100, false);
      await sleep(4000);
      const { result } = await send('Runtime.evaluate', {
        expression: `({url: location.href, hasEditor: !!document.querySelector('#elementor-editor, .elementor')})`,
        returnByValue: true,
      });
      console.log('\n[editor]', JSON.stringify(result.value));
      await shot('elementor-editor.png');
    }

    console.log('\nDESKTOP LAYOUT OK:', !!desktopOk, '| MOBILE ORDER OK:', !!mobileOk);
    await send('Browser.close').catch(() => {});
    process.exit(desktopOk && mobileOk ? 0 : 1);
  } catch (err) {
    console.error('visual-check failed:', err);
    proc.kill();
    process.exit(2);
  }
})();
