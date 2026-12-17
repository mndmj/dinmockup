<?php
// Aligns FAQ copy/markup with the Figma frame "07 / FAQ" (node 177:1925):
// longer intro text, 4th question "Can I edit a mockup in my browser?",
// first item open by default, support button "Contact support".
// Run inside the wordpress container: php /tmp/update-faq-content.php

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

$page = get_page_by_path('faq', OBJECT, 'page');
if (!$page) {
    throw new RuntimeException('FAQ page not found.');
}
$doc = \Elementor\Plugin::$instance->documents->get($page->ID);
$changed = 0;
$swap = static function (string $old, string $from, string $to) use (&$changed): string {
    $new = str_replace($from, $to, $old);
    if ($new !== $old) {
        $changed++;
    }
    return $new;
};
$walk = static function (array $els) use (&$walk, $swap): array {
    foreach ($els as &$el) {
        $w = $el['widgetType'] ?? '';
        if ($w === 'text-editor') {
            $el['settings']['editor'] = $swap(
                (string) ($el['settings']['editor'] ?? ''),
                'licensing mockups.',
                'licensing mockups. Find out whether you need an account and when you can edit in your browser.'
            );
        }
        if ($w === 'html' && str_contains((string) ($el['settings']['html'] ?? ''), 'class="dm-faq"')) {
            $html = (string) $el['settings']['html'];
            $html = $swap($html, 'What comes with the download?', 'Can I edit a mockup in my browser?');
            if (!str_contains($html, '<details open>')) {
                $html = $swap($html, '<div class="dm-faq"><details>', '<div class="dm-faq"><details open>');
            }
            $el['settings']['html'] = $html;
        }
        if ($w === 'button') {
            $el['settings']['text'] = $swap((string) ($el['settings']['text'] ?? ''), 'Contact us →', 'Contact support');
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
    throw new RuntimeException('Elementor could not save the FAQ page.');
}
echo "Applied {$changed} change(s) on FAQ page {$page->ID}" . PHP_EOL;
