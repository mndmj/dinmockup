const assert = require('node:assert/strict');

const base = process.env.DIN_MOCKUP_URL || 'http://127.0.0.1:8084';

async function read(path, expected = 200) {
  const response = await fetch(base + path, { redirect: 'manual' });
  assert.equal(response.status, expected, path);
  return response;
}

async function main() {
  const collections = [
    ['studio', 'Studio', 'Concrete business card mockup'],
    ['packaging', 'Packaging', 'Saddle-stitched brochure mockup'],
    ['urban', 'Urban', 'Steel bus bench advertising mockup'],
    ['simple', 'Simple', 'Paper branding mockup'],
    ['scene-creator-kit', 'Scene Creator Kit', 'Cropped women’s t-shirt mockup'],
  ];
  const templates = new Set();
  for (const [slug, name, example] of collections) {
    const html = await (await read('/collections/' + slug + '/')).text();
    const template = html.match(/data-dm-collection-template="(\d+)"/);
    assert(template, name + ' has no shared Elementor template');
    templates.add(template[1]);
    assert(html.includes('>' + name + ' mockups</h1>'), name);
    assert(html.includes(example), name + ' is missing its own mockup');
  }
  assert.equal(templates.size, 1);
  const studio = await (await read('/collections/studio/?q=concrete')).text();
  assert(studio.includes('Concrete business card mockup'));
  assert(!studio.includes('US standard business card mockup'));
  const filtered = await (await read('/collections/studio/?category[]=stationery')).text();
  assert(filtered.includes('Minimal stationery mockup'));
  assert(!filtered.includes('Concrete business card mockup'));
  const empty = await (await read('/collections/studio/?q=nonexistent123')).text();
  assert(empty.includes('No mockups found'));
  const directory = await (await read('/collections/')).text();
  for (const [slug] of collections) assert(directory.includes('/collections/' + slug + '/'));
  await read('/?pagename=collections');
  const old = await read('/?pagename=studio', 301);
  assert.equal(old.headers.get('location'), base + '/collections/studio/');
  await read('/collections/no-such-collection/', 404);
  console.log('Five collections share one template. Search, filtering, redirects, and 404 verified.');
}

main().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
