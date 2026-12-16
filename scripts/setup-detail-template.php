<?php

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

if (home_url() !== 'http://127.0.0.1:8084' || !defined('ELEMENTOR_VERSION')) {
    throw new RuntimeException('This setup is for the local Din Mockup WordPress instance.');
}
$data = json_decode(file_get_contents('/tmp/detail-template.json'), true, 512, JSON_THROW_ON_ERROR);
$user = get_user_by('login', 'dinmockup');
if (!$user) {
    throw new RuntimeException('Local user dinmockup not found.');
}
wp_set_current_user($user->ID);
$template_id = (int) get_option('din_mockup_detail_template');
if ($template_id && get_post_type($template_id) === 'elementor_library') {
    $document = \Elementor\Plugin::$instance->documents->get($template_id);
    if (!$document || !$document->save(['elements' => $data['content']])) {
        throw new RuntimeException('Elementor could not save the existing detail template.');
    }
    wp_update_post(['ID' => $template_id, 'post_title' => $data['title']]);
} else {
    $source = \Elementor\Plugin::$instance->templates_manager->get_source('local');
    $template_id = $source->save_item([
        'title' => $data['title'], 'type' => 'page', 'content' => $data['content'],
        'page_settings' => $data['page_settings'],
    ]);
    if (is_wp_error($template_id) || !$template_id) {
        throw new RuntimeException(is_wp_error($template_id) ? $template_id->get_error_message() : 'Cannot create detail template');
    }
    update_option('din_mockup_detail_template', $template_id, false);
}
$posts = get_posts(['post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC']);
$url = $posts ? get_permalink($posts[0]) : '';
echo 'Detail template ID ' . $template_id . ', example mockup URL ' . $url . PHP_EOL;