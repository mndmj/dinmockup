<?php
// Aligns the Contact aside copy with the Figma frame "Informasi untuk bantuan" (node 144:1999).
// Run inside the wordpress container: php /tmp/update-contact-aside.php

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';

if (home_url() !== 'http://127.0.0.1:8084' || !defined('ELEMENTOR_VERSION')) {
    throw new RuntimeException('This script is for the local Din Mockup WordPress instance with Elementor active.');
}
$user = get_user_by('login', 'dinmockup');
if (!$user) {
    throw new RuntimeException('Local user dinmockup not found.');
}
wp_set_current_user($user->ID);

$page = get_page_by_path('contact', OBJECT, 'page');
if (!$page) {
    throw new RuntimeException('Contact page not found.');
}
$doc = \Elementor\Plugin::$instance->documents->get($page->ID);
$changed = 0;
$walk = static function (array $els) use (&$walk, &$changed): array {
    foreach ($els as &$el) {
        if (($el['widgetType'] ?? '') === 'text-editor') {
            $old = (string) ($el['settings']['editor'] ?? '');
            $new = str_replace('editing and downloading mockups', 'editing PSDs and downloading files', $old);
            if ($new !== $old) {
                $el['settings']['editor'] = $new;
                $changed++;
            }
        }
        if (!empty($el['elements']) && is_array($el['elements'])) {
            $el['elements'] = $walk($el['elements']);
        }
    }
    unset($el);
    return $els;
};
$elements = $walk($doc->get_elements_data());
if ($changed && !$doc->save(['elements' => $elements])) {
    throw new RuntimeException('Elementor could not save the Contact page.');
}
echo "Updated {$changed} text widget(s) on Contact page {$page->ID}" . PHP_EOL;
