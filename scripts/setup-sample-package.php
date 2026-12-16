<?php
// Seeds a small valid sample ZIP package onto the US standard business card
// fixture mockup, exercising din_mockup_store_package() end to end.
// Run inside the wordpress container: php /tmp/setup-sample-package.php

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';

if (!function_exists('din_mockup_store_package')) {
    throw new RuntimeException('Din Mockup Core package functions are not loaded. Copy the updated plugin into the container first.');
}

function dm_test_psd(int $w, int $h): string {
    return '8BPS' . pack('n', 1) . str_repeat("\0", 6) . pack('n', 3)
        . pack('N', $h) . pack('N', $w) . pack('n', 8) . pack('n', 3)
        . str_repeat("\0", 1024);
}

function dm_test_png(): string {
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');
}

function dm_test_zip(string $path, array $entries): void {
    @unlink($path);
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE) !== true) {
        throw new RuntimeException('Cannot create test zip.');
    }
    foreach ($entries as $name => $bytes) {
        $zip->addFromString($name, $bytes);
    }
    $zip->close();
}

$post = get_posts(['post_type' => 'dm_mockup', 'post_status' => 'publish', 'name' => 'us-standard-business-card', 'posts_per_page' => 1]);
if (!$post) {
    throw new RuntimeException('Fixture mockup us-standard-business-card not found.');
}
$post = $post[0];

$zip_path = '/tmp/dm-sample-package.zip';
dm_test_zip($zip_path, [
    'mockup.psd' => dm_test_psd(3000, 2000),
    'cover.jpg' => "\xFF\xD8\xFF\xE0" . str_repeat("\0", 64) . "\xFF\xD9",
]);

$result = din_mockup_store_package($post->ID, $zip_path, 'us-standard-business-card.zip');
if (is_wp_error($result)) {
    throw new RuntimeException('Sample package rejected: ' . $result->get_error_message());
}
update_post_meta($post->ID, '_dm_rights_confirmed', '1');
echo 'Stored package for mockup ' . $post->ID . ' (' . $post->post_name . '): '
    . get_post_meta($post->ID, '_dm_package_file', true) . ', PSDs=' . $result['psd_count']
    . ', bytes=' . $result['bytes'] . ', dims=' . implode(';', $result['dimensions'])
    . PHP_EOL;
echo 'Download URL: ' . din_mockup_package_download_url($post->ID) . PHP_EOL;
