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
    </style>
</head>
<body <?php body_class(); ?> data-dm-detail-template="<?php echo esc_attr($template_id); ?>"<?php if (!empty($GLOBALS['din_mockup_unavailable'])) : ?> data-dm-unavailable="<?php echo esc_attr($GLOBALS['din_mockup_unavailable']); ?>"<?php endif; ?>>
    <?php wp_body_open(); ?>
    <?php if (function_exists('hfe_header_enabled') && hfe_header_enabled()) hfe_render_header(); ?>
    <?php echo $content; ?>
    <?php if (function_exists('hfe_footer_enabled') && hfe_footer_enabled()) hfe_render_footer(); ?>
    <?php wp_footer(); ?>
</body>
</html>
