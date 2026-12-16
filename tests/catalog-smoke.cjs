const assert = require('node:assert/strict');

const base = process.env.DIN_MOCKUP_URL || 'http://127.0.0.1:8084';
const concrete = '/mockup-assets/concrete-business-card/';

async function html(path) {
  const response = await fetch(base + path);
  assert.equal(response.status, 200, path);
  return response.text();
}

function cards(page) {
  return [...page.matchAll(/<article class="dm-card dm-dynamic-card"><a href="([^"]+)"/g)]
    .map(match => new URL(match[1], base).pathname)
    .filter(path => path.startsWith('/mockup-assets/'));
}

async function main() {
  const home = await html('/');
  assert.equal(cards(home).length, 4, 'Home displays four latest WordPress mockups');
  assert.match(home, /<form[^>]*action="[^"]*\/search-results\/#results"[^>]*method="get"/);
  assert.ok(cards(await html('/mockups/')).includes(concrete), 'Mockups includes the published Concrete asset');
  const featured = cards((await html('/featured/')).split('Recommended mockups')[0]);
  assert.ok(featured.includes('/mockup-assets/us-standard-business-card/'), 'Featured includes the existing selection');
  assert.ok(!featured.includes(concrete), 'Featured excludes an unselected asset');

  const results = await html('/search-results/?q=CONCRETE');
  assert.equal(cards(results)[0], concrete);
  assert.match(results, /value="CONCRETE"/);
  assert.match(await html('/search-results/?q=not-a-mockup-999'), /No mockups found/);
  assert.match(await html('/search-results/?q=PSD&category[]=stationery'), /Clear all/);
  assert.equal(new URL((await fetch(base + '/search-results/?q=', {redirect: 'manual'})).headers.get('location')).pathname, '/mockups/');

  assert.ok(cards(await html('/collections/studio/')).includes(concrete), 'Collection cards use the same canonical detail route');
  const legacy = await fetch(base + '/?pagename=concrete-business-card', {redirect: 'manual'});
  assert.equal(legacy.status, 301);
  assert.equal(new URL(legacy.headers.get('location')).pathname, concrete);
  assert.match(await html(concrete), /data-dm-detail-template=/);
  console.log('Home, Mockups, Featured, global search, and canonical detail links verified.');
}

main().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
