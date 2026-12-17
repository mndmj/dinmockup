<?php

defined('ABSPATH') || exit;

$template_id = (int) get_option('din_mockup_detail_template');
$GLOBALS['din_mockup_rendered_mockup'] = get_queried_object();
$content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($template_id, true);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
    <style>
/* Fallback only: the shared site CSS and detail layout CSS ship inside the
   Elementor detail template (style widget). Keep these rules in sync. */
.dm-detail-gallery-main{background:#eef0f3;border-radius:12px;overflow:hidden}
.dm-detail-gallery-main img{width:100%;height:100%;object-fit:contain;display:block}
.dm-detail-thumbs{display:flex;gap:8px;flex-wrap:nowrap;overflow-x:auto;margin-top:8px}
.dm-detail-thumbs button{border:2px solid transparent;background:none;padding:0;cursor:pointer;flex:0 0 auto}
.dm-detail-thumbs button[aria-pressed="true"]{border-color:#2563EB}
.dm-detail-thumbs img{width:72px;height:54px;object-fit:cover;display:block}
.dm-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.dm-download.is-disabled{opacity:.55;cursor:not-allowed}
/* Gallery image fills its frame (cover). Click it, or "View full", to open the viewer (gallery-viewer.js). */
html body .dm-detail-gallery .dm-detail-gallery-main img{object-fit:cover}
html body .dm-detail-gallery .dm-detail-gallery-main{position:relative}
html body .dm-detail-gallery .dm-view-full{position:absolute;right:12px;bottom:12px;z-index:1;display:flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border:0;border-radius:50%;background:rgba(255,255,255,.94);color:#181c23;cursor:zoom-in;box-shadow:0 2px 8px rgba(0,0,0,.18);transition:background-color 160ms ease}
html body .dm-detail-gallery .dm-view-full svg{width:20px;height:20px;display:block}
html body .dm-detail-gallery .dm-view-full:hover{background:#fff}
html body .dm-detail-gallery .dm-view-full:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
body.dm-viewer-open{overflow:hidden}
.dm-viewer{position:fixed;inset:0;z-index:10000;display:flex;align-items:center;justify-content:center;padding:72px 24px 24px;background:rgba(15,18,24,.92);overflow:hidden}
.dm-viewer[hidden]{display:none}
.dm-viewer img{max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain;border-radius:8px;cursor:zoom-in;background:#fff}
.dm-viewer.is-zoomed{overflow:auto;align-items:flex-start;justify-content:flex-start}
.dm-viewer.is-zoomed img{max-width:none;max-height:none;cursor:zoom-out}
.dm-viewer-close{position:absolute;top:16px;right:16px;z-index:1;display:flex;align-items:center;justify-content:center;width:44px;height:44px;padding:0;border:0;border-radius:50%;background:#fff;color:#181c23;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.2);transition:background-color 160ms ease}
.dm-viewer-close svg{width:22px;height:22px;display:block}
html body .dm-viewer .dm-viewer-close,html body .dm-viewer .dm-viewer-close:focus,html body .dm-viewer .dm-viewer-close:active{background:#fff;color:#181c23;outline:0}
html body .dm-viewer .dm-viewer-close:hover{background:#eef0f3}
html body .dm-viewer .dm-viewer-close:focus-visible{box-shadow:0 0 0 3px #fff,0 0 0 6px #2563eb}
/* Desktop: the gallery stretches to the height of the right column (title, description, license),
   with min-height as the floor. */
@media (min-width:761px){
html body[data-dm-detail-template] .dm-detail-layout>.e-con-inner{align-items:stretch}
html body[data-dm-detail-template] .dm-block-gallery{min-height:420px}
html body[data-dm-detail-template] .dm-block-gallery>.e-con-inner,html body[data-dm-detail-template] .dm-block-gallery .elementor-widget-shortcode,html body[data-dm-detail-template] .dm-block-gallery .elementor-shortcode{display:flex;flex-direction:column;flex:1 1 auto;height:100%;min-height:0}
html body .dm-detail-gallery{flex:1 1 auto;display:flex;flex-direction:column;min-height:420px}
html body .dm-detail-gallery-main{position:relative;flex:1 1 0;min-height:320px;aspect-ratio:auto !important}
html body .dm-detail-gallery .dm-detail-gallery-main img{position:absolute;top:0;left:0;width:100%;height:100%;max-height:none;aspect-ratio:auto}
}
    </style>
</head>
<body <?php body_class(); ?> data-dm-detail-template="<?php echo esc_attr($template_id); ?>"<?php if (!empty($GLOBALS['din_mockup_unavailable'])) : ?> data-dm-unavailable="<?php echo esc_attr($GLOBALS['din_mockup_unavailable']); ?>"<?php endif; ?>>
    <?php wp_body_open(); ?>
    <?php /* Header and footer come from the Detail template itself (dm-header / dm-footer). Rendering HFE's theme header/footer here duplicated them. */ ?>
    <?php echo $content; ?>
    <?php wp_footer(); ?>
</body>
</html>
