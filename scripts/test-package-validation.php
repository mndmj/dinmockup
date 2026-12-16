<?php
// Assertion checks for din_mockup_validate_package() / din_mockup_store_package().
// Run inside the wordpress container: php /tmp/test-package-validation.php
// Covers: valid ZIP, corrupt PSD, missing PSD, missing cover, mixed orientations,
// and atomic replacement (a failed store must keep the live package + meta).

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';
require '/tmp/setup-sample-package.php';

$failures = 0;
function dm_assert(bool $cond, string $label): void {
    global $failures;
    echo ($cond ? 'PASS' : 'FAIL') . '  ' . $label . PHP_EOL;
    if (!$cond) {
        $failures++;
    }
}

// 1. Valid package (seeded above): ok, counts and metadata.
$v = din_mockup_validate_package('/tmp/dm-sample-package.zip');
dm_assert($v['ok'] === true, 'valid ZIP passes');
dm_assert($v['psd_count'] === 1, 'valid ZIP reports 1 PSD');
dm_assert($v['dimensions'] === ['3000 × 2000 px'], 'canvas dimension extracted');
dm_assert($v['orientations'] === ['landscape'], 'landscape orientation detected');
dm_assert($v['covers'] === ['cover.jpg'], 'cover candidate listed');

// 2. Corrupt PSD is rejected and named.
dm_test_zip('/tmp/dm-bad-psd.zip', [
    'broken.psd' => 'NOTAPS' . str_repeat("\0", 64),
    'cover.jpg' => "\xFF\xD8\xFF\xE0" . str_repeat("\0", 16) . "\xFF\xD9",
]);
$v = din_mockup_validate_package('/tmp/dm-bad-psd.zip');
dm_assert($v['ok'] === false, 'corrupt PSD rejected');
dm_assert(str_contains(implode(' ', $v['errors']), 'broken.psd'), 'error names the failed PSD');

// 3. No PSD.
dm_test_zip('/tmp/dm-no-psd.zip', ['cover.jpg' => "\xFF\xD8\xFF\xE0" . str_repeat("\0", 16) . "\xFF\xD9"]);
$v = din_mockup_validate_package('/tmp/dm-no-psd.zip');
dm_assert($v['ok'] === false && $v['psd_count'] === 0, 'ZIP without PSD rejected');

// 4. No cover image.
dm_test_zip('/tmp/dm-no-cover.zip', ['mockup.psd' => dm_test_psd(1000, 1000)]);
$v = din_mockup_validate_package('/tmp/dm-no-cover.zip');
dm_assert($v['ok'] === false && $v['orientations'] === ['square'], 'ZIP without cover rejected; square detected');

// 5. Mixed orientations dedupe dimensions.
dm_test_zip('/tmp/dm-mixed.zip', [
    'a.psd' => dm_test_psd(3000, 2000),
    'b.psd' => dm_test_psd(2000, 3000),
    'c.psd' => dm_test_psd(3000, 2000),
    'images/preview.png' => dm_test_png(),
]);
$v = din_mockup_validate_package('/tmp/dm-mixed.zip');
dm_assert($v['ok'] === true && $v['psd_count'] === 3, 'mixed ZIP passes with 3 PSDs');
dm_assert($v['dimensions'] === ['3000 × 2000 px', '2000 × 3000 px'], 'duplicate dimension listed once');
dm_assert($v['covers'] === ['images/preview.png'], 'cover in subfolder accepted');

// 6. Atomicity: failed store keeps live file and meta untouched.
$before_file = get_post_meta($post->ID, '_dm_package_file', true);
$before_path = din_mockup_package_path($post->ID);
$before_bytes = (int) get_post_meta($post->ID, '_dm_package_bytes', true);
$bad = din_mockup_store_package($post->ID, '/tmp/dm-bad-psd.zip', 'bad.zip');
dm_assert(is_wp_error($bad), 'store of invalid ZIP returns WP_Error');
dm_assert(get_post_meta($post->ID, '_dm_package_file', true) === $before_file, 'failed store keeps package meta');
dm_assert(din_mockup_package_path($post->ID) === $before_path, 'failed store keeps live file');
dm_assert((int) get_post_meta($post->ID, '_dm_package_bytes', true) === $before_bytes, 'failed store keeps byte count');

// 7. Successful replacement swaps file and cleans up the old one.
dm_test_zip('/tmp/dm-replacement.zip', [
    'new.psd' => dm_test_psd(2000, 2000),
    'preview.webp' => 'RIFF' . pack('V', 20) . 'WEBP' . str_repeat("\0", 12),
]);
$ok = din_mockup_store_package($post->ID, '/tmp/dm-replacement.zip', 'replacement.zip');
dm_assert(!is_wp_error($ok), 'replacement ZIP stores');
dm_assert(get_post_meta($post->ID, '_dm_package_file', true) !== $before_file, 'replacement updates package file');
dm_assert(!file_exists($before_path), 'old package file removed after replacement');
dm_assert(din_mockup_package_path($post->ID) !== '', 'replacement file is servable');

// Restore the sample package as the fixture state.
din_mockup_store_package($post->ID, '/tmp/dm-sample-package.zip', 'us-standard-business-card.zip');

echo $failures === 0 ? 'ALL PASS' . PHP_EOL : $failures . ' FAILURE(S)' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
