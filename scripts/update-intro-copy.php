<?php
// Sets the intro (dm-info-hero) subheading on Help, License and Contact to the longer
// copy used in the Figma frames "Subheadline / Help|License|Contact" (nodes 177:1915, 177:1947, 144:1979).
// Run inside the wordpress container: php /tmp/update-intro-copy.php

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

$copy = [
    'help' => 'Follow these steps to find a mockup, download the right files, and start editing. Learn where to check file details and how to edit a PSD Smart Object.',
    'license' => 'Find the usage terms for an asset before using it in your project. Check whether your intended use is covered and whether you need to credit the creator.',
    'contact' => 'Ask about a mockup, report a download problem, or share feedback about the catalog. For questions about a specific mockup, include its title or a link to its detail page.',
];

foreach ($copy as $slug => $text) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if (!$page) {
        echo "SKIP {$slug}: page not found" . PHP_EOL;
        continue;
    }
    $doc = \Elementor\Plugin::$instance->documents->get($page->ID);
    $changed = 0;
    $walk = static function (array $els, bool $inHero) use (&$walk, &$changed, $text): array {
        foreach ($els as &$el) {
            $classes = (string) ($el['settings']['css_classes'] ?? '');
            $hero = $inHero || str_contains(' ' . $classes . ' ', ' dm-info-hero ');
            if ($hero && ($el['widgetType'] ?? '') === 'text-editor') {
                $new = '<p>' . $text . '</p>';
                if (($el['settings']['editor'] ?? '') !== $new) {
                    $el['settings']['editor'] = $new;
                    $changed++;
                }
            }
            if (!empty($el['elements']) && is_array($el['elements'])) {
                $el['elements'] = $walk($el['elements'], $hero);
            }
        }
        unset($el);
        return $els;
    };
    $elements = $walk($doc->get_elements_data(), false);
    if ($changed && !$doc->save(['elements' => $elements])) {
        throw new RuntimeException("Elementor could not save page {$slug}.");
    }
    echo "{$slug} (page {$page->ID}): {$changed} change(s)" . PHP_EOL;
}
