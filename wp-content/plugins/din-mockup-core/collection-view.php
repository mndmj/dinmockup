<?php

defined('ABSPATH') || exit;

$assets = wp_get_upload_dir()['baseurl'] . '/din-mockup-preview/';
wp_enqueue_style('dm-collection-filters', plugins_url('collection-filters.css', __FILE__), [], filemtime(__DIR__ . '/collection-filters.css'));
wp_add_inline_style('dm-collection-filters', sprintf(
    '.dm-controls{--dm-chevron:url("%s");--dm-close:url("%s")}',
    esc_url_raw($assets . 'imgLucideChevronDown.svg'),
    esc_url_raw($assets . 'imgLucideX.svg')
));
wp_enqueue_script('dm-collection-filters', plugins_url('collection-filters.js', __FILE__), [], filemtime(__DIR__ . '/collection-filters.js'), true);

$template_id = (int) get_option('din_mockup_collection_template');
$GLOBALS['din_mockup_rendered_collection'] = get_queried_object();
$content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($template_id, true);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-dm-collection-template="<?php echo esc_attr($template_id); ?>">
    <?php wp_body_open(); ?>
    <?php if (function_exists('hfe_header_enabled') && hfe_header_enabled()) hfe_render_header(); ?>
    <?php echo $content; ?>
    <?php if (function_exists('hfe_footer_enabled') && hfe_footer_enabled()) hfe_render_footer(); ?>
    <?php wp_footer(); ?>
</body>
</html>
