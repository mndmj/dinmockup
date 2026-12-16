<?php

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

if (home_url() !== 'http://127.0.0.1:8084' || !defined('ELEMENTOR_VERSION')) {
    throw new RuntimeException('This setup is for the local Din Mockup WordPress instance.');
}

$templates = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
wp_set_current_user(get_user_by('login', 'dinmockup')->ID);
if (!taxonomy_exists('dm_collection')) {
    throw new RuntimeException('Activate Din Mockup Core before importing the collection templates.');
}
if (!get_option('permalink_structure')) {
    $wp_rewrite->set_permalink_structure('/%postname%/');
    get_taxonomy('dm_collection')->add_rewrite_rules();
    get_post_type_object('dm_mockup')->add_rewrite_rules();
}
flush_rewrite_rules();
save_mod_rewrite_rules();

$collections = [
    'studio' => ['Studio', 'Free PSD mockups for branding, stationery, and print.', 'imgBannerHasilPencarian'],
    'packaging' => ['Packaging', 'Bottles, jars, boxes and pouches in a consistent style.', 'imgImagePlaceholder1'],
    'urban' => ['Urban', 'Put your design into real streets and public spaces.', 'imgImagePlaceholder2'],
    'simple' => ['Simple', 'Photo-based compositions with depth and texture.', 'imgImagePlaceholder3'],
    'scene-creator-kit' => ['Scene Creator Kit', 'Arrange flexible elements to build your own scene.', 'imgImagePlaceholder4'],
];
$term_ids = [];
$order = 0;
foreach ($collections as $slug => [$name, $description, $cover]) {
    $existing = get_term_by('slug', $slug, 'dm_collection');
    if (!$existing) {
        $new = wp_insert_term($name, 'dm_collection', ['slug' => $slug, 'description' => $description]);
        if (is_wp_error($new)) {
            throw new RuntimeException($new->get_error_message());
        }
        update_term_meta($new['term_id'], '_dm_cover_url', home_url('/wp-content/uploads/din-mockup-preview/' . $cover . '.png'));
        update_term_meta($new['term_id'], '_dm_collection_order', ++$order);
        $term_ids[$slug] = $new['term_id'];
    } else {
        ++$order;
        $term_ids[$slug] = $existing->term_id;
    }
    $old = get_page_by_path($slug, OBJECT, 'page');
    if ($old && '1' === get_post_meta($old->ID, '_din_mockup_static_preview', true)) {
        update_post_meta($old->ID, '_dm_legacy_collection_term', $term_ids[$slug]);
    }
}

$fixtures = [
    'us-standard-business-card' => ['studio', 'imgImagePlaceholder', 'Business Cards', 'Landscape'],
    'concrete-business-card' => ['studio', 'imgPhotoConcreteBusinessCards', 'Business Cards', 'Landscape'],
    'rounded-business-card' => ['studio', 'imgPhotoRoundedBusinessCards', 'Business Cards', 'Landscape'],
    'stacked-business-card' => ['studio', 'imgPhotoStackBusinessCards', 'Business Cards', 'Landscape'],
    'minimal-stationery' => ['studio', 'imgPhotoStationerySceneKit', 'Stationery', 'Portrait'],
    'paper-branding' => ['simple', 'imgPhotoBrandingPaper', 'Branding', 'Portrait'],
    'square-business-card' => ['studio', 'imgPhotoSquareBusinessCards', 'Business Cards', 'Square'],
    'front-and-back-card' => ['studio', 'imgImagePlaceholder', 'Business Cards', 'Landscape'],
    'cropped-womens-tee' => ['scene-creator-kit', 'imgPhotoCroppedTee', 'Apparel', 'Square'],
    'steel-bus-bench' => ['urban', 'imgPhotoSteelBusBench', 'Outdoor advertising', 'Landscape'],
    'saddle-stitched-brochure' => ['packaging', 'imgPhotoSaddleStitchedBrochure', 'Brochures', 'Landscape'],
];
$featured = ['us-standard-business-card', 'cropped-womens-tee', 'steel-bus-bench', 'saddle-stitched-brochure'];
foreach (array_reverse($fixtures, true) as $slug => [$collection, $cover, $category, $orientation]) {
    $detail = get_page_by_path($slug, OBJECT, 'page');
    if (!$detail || '1' !== get_post_meta($detail->ID, '_din_mockup_static_preview', true)) {
        throw new RuntimeException('Preview detail missing: ' . $slug);
    }
    $existing = get_page_by_path($slug, OBJECT, 'dm_mockup');
    if ($existing) {
        if (in_array($slug, $featured, true)) {
            add_post_meta($existing->ID, '_dm_featured', '1', true);
        }
        continue;
    }
    $id = wp_insert_post([
        'post_type' => 'dm_mockup', 'post_status' => 'publish', 'post_name' => $slug,
        'post_title' => $detail->post_title, 'post_author' => get_current_user_id(),
    ], true);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    update_post_meta($id, '_dm_fixture_detail_page', $detail->ID);
    update_post_meta($id, '_dm_fixture_cover', home_url('/wp-content/uploads/din-mockup-preview/' . $cover . '.png'));
    if (in_array($slug, $featured, true)) {
        add_post_meta($id, '_dm_featured', '1', true);
    }
    foreach (['dm_collection' => [$term_ids[$collection]], 'dm_mockup_category' => [$category], 'dm_orientation' => [$orientation]] as $taxonomy => $terms) {
        $result = wp_set_object_terms($id, $terms, $taxonomy);
        if (is_wp_error($result)) {
            throw new RuntimeException($result->get_error_message());
        }
    }
}

$manager = \Elementor\Plugin::$instance->documents;
$template_id = (int) get_option('din_mockup_collection_template');
if (!$template_id) {
    $source = \Elementor\Plugin::$instance->templates_manager->get_source('local');
    $source_data = $templates['collection'];
    $template_id = $source->save_item([
        'title' => $source_data['title'], 'type' => 'page', 'content' => $source_data['content'],
        'page_settings' => $source_data['page_settings'],
    ]);
    if (is_wp_error($template_id) || !$template_id) {
        throw new RuntimeException(is_wp_error($template_id) ? $template_id->get_error_message() : 'Cannot create shared template');
    }
    update_option('din_mockup_collection_template', $template_id, false);
}
$directory = get_page_by_path('collections', OBJECT, 'page');
if (!$directory || '1' !== get_post_meta($directory->ID, '_din_mockup_static_preview', true)) {
    throw new RuntimeException('Collection directory preview page is missing.');
}
if (!get_post_meta($directory->ID, '_dm_live_directory', true)) {
    if (!$manager->get($directory->ID)->save(['elements' => $templates['directory']['content']])) {
        throw new RuntimeException('Elementor could not save the directory');
    }
    update_post_meta($directory->ID, '_dm_live_directory', '1');
}
echo 'Collection template ID ', $template_id, ', directory ID ', $directory->ID, ', collections ', count($term_ids), PHP_EOL;
