// Builds scripts/detail-template.json (Din Mockup Detail, shared Elementor template).
// Reuses the style widget, Header, and Footer containers from elementor-exports/studio.json
// (same pattern as collection-templates.cjs) so Detail shares the site CSS/header/footer.
//
// The five movable blocks live in one column container in the agreed mobile order:
//   Title & specs -> Gallery -> License & download -> Description -> Recommendations
// On desktop the frontend CSS places Gallery left and Title/License right via grid areas
// keyed to each block's css class, so dragging blocks in the editor still works and the
// desktop layout follows the blocks wherever they are dropped.
const fs = require('node:fs');
const path = require('node:path');

const exportsDir = path.join(__dirname, '..', 'elementor-exports');
const studio = JSON.parse(fs.readFileSync(path.join(exportsDir, 'studio.json'), 'utf8'));
const studioRoot = studio.content[0];
const [styleWidget, header, mainContent] = studioRoot.elements;
const footer = studioRoot.elements[studioRoot.elements.length - 1];
if (!styleWidget || styleWidget.widgetType !== 'html' || !header || !footer) {
  throw new Error('Unexpected studio.json structure: style widget / header / footer not found.');
}
void mainContent;

const detailCss = `<style>
.dm-page .dm-dynamic-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;margin-top:12px}
.dm-page .dm-dynamic-card{border:1px solid var(--line);border-radius:20px;overflow:hidden}
.dm-dynamic-card a{display:block;text-decoration:none;color:var(--ink)}
.dm-dynamic-card img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover}
.dm-dynamic-card h3{margin:0;padding:14px 16px;font-size:20px;font-weight:750;line-height:1.2;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.dm-detail-layout{display:flex;flex-direction:column;gap:20px}
.dm-detail-layout>.e-con-inner{display:flex;flex-direction:column;gap:20px;width:100%}
.dm-detail-gallery-main{background:#eef0f3;border-radius:12px;overflow:hidden}
.dm-detail-gallery-main img{display:block;width:100%;height:100%;object-fit:contain}
.dm-detail-thumbs-wrap{display:flex;align-items:center;gap:8px;margin-top:8px}
.dm-detail-thumbs{display:flex;gap:8px;overflow-x:auto;flex-wrap:nowrap;padding-bottom:2px}
.dm-detail-thumbs button{border:2px solid transparent;background:none;padding:0;cursor:pointer;flex:0 0 auto;border-radius:8px}
.dm-detail-thumbs button[aria-pressed="true"]{border-color:#2563eb}
.dm-detail-thumbs img{width:72px;height:54px;object-fit:cover;display:block;border-radius:6px}
.dm-thumbs-prev,.dm-thumbs-next{flex:0 0 auto;width:36px;height:36px;border-radius:999px;border:1px solid var(--line);background:#fff;font-size:20px;line-height:1;cursor:pointer}
/* Detail blocks, from Figma 177:1792 (1440 canvas, 64px side margins). */
.dm-detail-meta{margin:10px 0 0;color:#1d4ed8;font-weight:700;font-size:15px;line-height:1.4}
body[data-dm-detail-template] .dm-block-title-specs h1{margin:0;font-size:42px;font-weight:700;line-height:1.15;color:#181c23}
.dm-detail-description{font-size:16px;line-height:1.5;color:#545d6c}
.dm-detail-description p{margin:0 0 12px}
.dm-detail-download{display:flex;flex-direction:column;gap:24px}
.dm-detail-section{display:flex;flex-direction:column;gap:8px}
.dm-detail-section h2{margin:0;font-size:20px;font-weight:700;line-height:1.3;color:#181c23}
.dm-detail-section p{margin:0;font-size:16px;line-height:1.5;color:#545d6c}
.dm-license-link{align-self:flex-start;font-size:14px;font-weight:700;line-height:1.4;color:#1d4ed8;text-decoration:underline}
.dm-detail-actions{display:flex;flex-wrap:wrap;align-items:center;gap:12px}
.dm-download,.dm-full-version{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:40px;padding:0 16px;border-radius:999px;border:0;box-sizing:border-box;font:inherit;font-size:14px;font-weight:700;line-height:1;text-decoration:none;white-space:nowrap;cursor:pointer}
.dm-download{background:#2563eb;color:#fff}
body[data-dm-detail-template] .dm-download,body[data-dm-detail-template] .dm-download:hover{color:#fff}
.dm-full-version{background:#eff6ff;color:#1d4ed8}
.dm-icon{display:inline-block;flex:0 0 16px;width:16px;height:16px;background:currentColor;-webkit-mask:var(--icon) center/contain no-repeat;mask:var(--icon) center/contain no-repeat}
.dm-download.is-disabled,.dm-download[disabled]{opacity:.55;cursor:not-allowed}
.dm-download-note{margin:0;font-size:13px;line-height:1.4;color:#545d6c}
.dm-download-error,.dm-download-unavailable{margin:0;color:#545d6c}
.dm-detail-more-title{margin:80px 0 24px;font-size:32px;font-weight:700;line-height:1.2;color:#181c23}
.dm-download-unavailable,.dm-download-error{color:var(--muted);margin-top:10px}
.dm-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.dm-block-description .dm-detail-description{max-width:75ch}
@media(min-width:761px){
body[data-dm-detail-template] .dm-detail-main{margin:0 auto !important;max-width:none !important;width:min(1312px,100%) !important;padding:0 !important;box-sizing:border-box}
body[data-dm-detail-template] .dm-detail-main .e-con-inner,body[data-dm-detail-template] .dm-detail-main .dm-detail-layout{max-width:none !important;width:100% !important}
body[data-dm-detail-template] .dm-detail-layout>.e-con-inner{display:grid;grid-template-columns:minmax(0,752fr) minmax(0,510fr);grid-template-rows:auto auto 1fr auto;column-gap:42px;row-gap:24px;align-items:start;width:100%}
body[data-dm-detail-template] .dm-detail-layout .dm-block-gallery{grid-column:1;grid-row:1/span 3}
body[data-dm-detail-template] .dm-detail-layout .dm-block-title-specs{grid-column:2;grid-row:1}
body[data-dm-detail-template] .dm-detail-layout .dm-block-description{grid-column:2;grid-row:2}
body[data-dm-detail-template] .dm-detail-layout .dm-block-license-download{grid-column:2;grid-row:3;align-self:start}
body[data-dm-detail-template] .dm-detail-layout .dm-block-recommendations{grid-column:1/-1;grid-row:4}
.dm-detail-recommendations .dm-dynamic-card img{aspect-ratio:auto;height:216px}
}
@media(max-width:760px){
.dm-page .dm-dynamic-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.dm-dynamic-card h3{font-size:16px}
.dm-thumbs-prev,.dm-thumbs-next{display:none}
body[data-dm-detail-template] .dm-block-title-specs h1{font-size:32px}
.dm-detail-more-title{margin-top:48px;font-size:24px}
}
@media(max-width:354px){.dm-page .dm-dynamic-grid{grid-template-columns:1fr}}
</style>`;

const block = (id, cls, title, part) => ({
  id, elType: 'container', isInner: true,
  settings: { flex_direction: 'column', css_classes: cls, _title: title },
  elements: [{
    id: id + 's', elType: 'widget', widgetType: 'shortcode',
    settings: { shortcode: `[dm_detail part="${part}"]` }, elements: [],
  }],
});
const wrapBlock = (inner) => inner;

const style = { ...styleWidget, settings: { ...styleWidget.settings, html: styleWidget.settings.html + detailCss } };

const breadcrumb = block('d300001', 'dm-block-breadcrumb', 'Breadcrumb', 'breadcrumb');
const titleSpecs = block('d300003', 'dm-block-title-specs', 'Title & specs', 'title_specs');
const gallery = block('d300005', 'dm-block-gallery', 'Gallery', 'gallery');
const licenseDownload = block('d300007', 'dm-block-license-download', 'License & download', 'license_download');
const description = block('d300009', 'dm-block-description', 'Description', 'description');
const recommendations = block('d300011', 'dm-block-recommendations', 'Recommendations', 'recommendations');
wrapBlock(breadcrumb);

const layout = {
  id: 'd300002', elType: 'container', isInner: true,
  settings: { flex_direction: 'column', css_classes: 'dm-detail-layout', _title: 'Detail blocks (drag to reorder)' },
  // Order matches the Figma right column (title, description, file info/license/actions) with the gallery beside it on desktop.
  elements: [titleSpecs, description, gallery, licenseDownload, recommendations],
};
const main = {
  id: 'd300000', elType: 'container', isInner: true,
  settings: { flex_direction: 'column', css_classes: 'dm-detail-main dm-wrap', _title: 'Detail main' },
  elements: [breadcrumb, layout],
};

const template = {
  title: 'Din Mockup Detail',
  type: 'page',
  page_settings: { template: 'elementor_canvas', hide_title: 'yes' },
  content: [{
    id: 'd200001', elType: 'container', isInner: false,
    settings: { content_width: 'full', css_classes: 'dm-page dm-detail-page', _title: 'Din Mockup Detail' },
    elements: [style, header, main, footer],
  }],
};

fs.writeFileSync(path.join(__dirname, 'detail-template.json'), JSON.stringify(template, null, 2) + '\n');
console.log('detail-template.json written; root children:', template.content[0].elements.map((e) => e.settings._title || e.widgetType).join(' | '));
