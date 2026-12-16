const fs = require('node:fs');
const path = require('node:path');

const exportsDir = path.join(__dirname, '..', 'elementor-exports');
const load = slug => JSON.parse(fs.readFileSync(path.join(exportsDir, slug + '.json'), 'utf8'));
const slot = (element, part) => ({
  id: element.id,
  elType: 'widget',
  widgetType: 'shortcode',
  settings: { shortcode: '[dm_collection part="' + part + '"]' },
  elements: [],
});
const style = `<style>
.dm-page .dm-dynamic-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;margin-top:12px}
.dm-page .dm-dynamic-card{border:1px solid var(--line);border-radius:20px;overflow:hidden}
.dm-dynamic-card a{display:block;text-decoration:none;color:var(--ink)}
.dm-dynamic-card img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover}
.dm-dynamic-card h3{margin:0;padding:14px 16px;font-size:20px;font-weight:750;line-height:1.2;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.dm-page .dm-dynamic-heading{font-size:clamp(24px,2.45vw,36px);line-height:1.2;font-weight:750;letter-spacing:-.035em;margin:0}
.dm-page .dm-live-description{color:inherit;margin:0}
.dm-page .dm-collection-hero{background-color:#343842}
.dm-collection-pagination{display:flex;gap:14px;align-items:center;margin-top:16px}
.dm-page .dm-filter-options legend{font-weight:800}
.dm-page .dm-filter-pop label{margin:6px 0}
.dm-page .dm-filter-pop{max-height:70vh;overflow-y:auto}
@media(max-width:760px){.dm-page .dm-dynamic-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.dm-dynamic-card h3{font-size:16px}.dm-page .dm-collection-hero{background-color:white}}
@media(max-width:354px){.dm-page .dm-dynamic-grid{grid-template-columns:1fr}}
</style>`;
const script = `<script>
document.addEventListener('click',event=>{
  const button=event.target.closest('[data-dm-live-filter]');
  if(!button)return;
  const panel=button.closest('.dm-controls').querySelector('details');
  panel.open=true;
  panel.querySelector('input[name="'+button.dataset.dmLiveFilter+'[]"]').focus();
});
</script>`;

const collection = load('studio');
collection.title = 'Collection — Shared';
const root = collection.content[0];
root.settings._title = collection.title;
root.elements[0].settings.html = root.elements[0].settings.html
  .replace("f.matches('.dm-search')", "f.matches('.dm-search:not(.dm-live-search)')") + style + script;
const [banner, search, catalog, recommended] = root.elements[2].elements;
banner.settings._title = 'Collection banner';
banner.elements[0] = slot(banner.elements[0], 'banner');
banner.elements[1].elements = banner.elements[1].elements.map((element, index) => slot(element, ['breadcrumb', 'title', 'description'][index]));
search.elements[1] = slot(search.elements[1], 'search');
const [sidebar, results] = catalog.elements;
sidebar.elements = [slot(sidebar.elements[0], 'sidebar')];
results.elements = [slot(results.elements[0], 'results')];
recommended.elements[1] = slot(recommended.elements[1], 'recommendations');

const directory = load('collections');
directory.content[0].elements[0].settings.html += style;
const cards = directory.content[0].elements[2].elements[1];
cards.elements = [slot(cards.elements[0], 'directory')];

fs.writeFileSync(path.join(exportsDir, 'collection-shared.json'), JSON.stringify(collection, null, 2) + '\n');
process.stdout.write(JSON.stringify({ collection, directory }));
