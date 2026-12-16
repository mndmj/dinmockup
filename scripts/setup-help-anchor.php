<?php
// Ensures the Help page "Download troubleshooting" section (the container holding
// its heading widget) has a stable anchor id for Detail "Get help" links.
// In Elementor the rendered HTML id comes from the `_element_id` setting. An
// existing _element_id is kept (the seeded Help page already uses
// "troubleshooting"); otherwise "troubleshooting" is applied. Also removes a
// previously misapplied `_cssId = download-troubleshooting` from any element
// (wrong key: it does not render as an id).
// Run inside the wordpress container: php /tmp/setup-help-anchor.php

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';

if (home_url() !== 'http://127.0.0.1:8084' || !defined('ELEMENTOR_VERSION')) {
    throw new RuntimeException('This setup is for the local Din Mockup WordPress instance.');
}
$user = get_user_by('login', 'dinmockup');
if (!$user) {
    throw new RuntimeException('Local user dinmockup not found.');
}
wp_set_current_user($user->ID);

$help = get_page_by_path('help', OBJECT, 'page');
if (!$help) {
    throw new RuntimeException('Help page not found.');
}
$document = \Elementor\Plugin::$instance->documents->get($help->ID);
$elements = $document->get_elements_data();

// True when the subtree contains a heading widget titled "Download troubleshooting".
$contains_heading = static function (array $el) use (&$contains_heading): bool {
    if (($el['widgetType'] ?? '') === 'heading'
        && stripos((string) ($el['settings']['title'] ?? ''), 'Download troubleshooting') !== false) {
        return true;
    }
    foreach ($el['elements'] ?? [] as $child) {
        if ($contains_heading($child)) {
            return true;
        }
    }
    return false;
};

// Smallest container containing that heading: keep descending while a single
// child container still contains it.
$target_path = null;
$walk = static function (array $els, array $path) use (&$walk, &$target_path, $contains_heading) {
    foreach ($els as $i => $el) {
        if (($el['elType'] ?? '') === 'container' && $contains_heading($el)) {
            $candidate = [...$path, $i];
            $deeper = null;
            foreach ($el['elements'] ?? [] as $j => $child) {
                if (($child['elType'] ?? '') === 'container' && $contains_heading($child)) {
                    $deeper = [...$candidate, $j];
                    break;
                }
            }
            $target_path = $deeper ?? $candidate;
            if ($deeper) {
                $walk($el['elements'], $candidate);
            }
            return;
        }
    }
};
$walk($elements, []);
if ($target_path === null) {
    throw new RuntimeException('Download troubleshooting heading section not found on Help page.');
}

$ref = &$elements;
foreach ($target_path as $pos => $i) {
    if ($pos < count($target_path) - 1) {
        $ref = &$ref[$i]['elements'];
    } else {
        $ref = &$ref[$i];
    }
}
$target_id = $ref['id'] ?? null;
$existing = (string) ($ref['settings']['_element_id'] ?? '');
if ($existing === '') {
    $ref['settings']['_element_id'] = 'troubleshooting';
    $existing = 'troubleshooting';
}
unset($ref);

// Clean up the wrong-key entry wherever a previous run applied it.
$clean = static function (array $els) use (&$clean): array {
    foreach ($els as &$el) {
        if (($el['settings']['_cssId'] ?? '') === 'download-troubleshooting') {
            unset($el['settings']['_cssId']);
        }
        if (!empty($el['elements']) && is_array($el['elements'])) {
            $el['elements'] = $clean($el['elements']);
        }
    }
    unset($el);
    return $els;
};
$elements = $clean($elements);

if ($target_path === null || !$document->save(['elements' => $elements])) {
    throw new RuntimeException('Elementor could not save the Help page.');
}
echo 'Help page ' . $help->ID . ': element ' . $target_id . ' anchor id="' . $existing . '"' . PHP_EOL;
