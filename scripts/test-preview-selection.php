<?php
// Assertion checks for package preview extraction + selection.
// Run inside the wordpress container: php /tmp/test-preview-selection.php
// Covers: candidate extraction (incl. subfolders and generated variants),
// Main Preview + ordered gallery selection, alt-text requirement, selection
// remapping after a package replacement, servability rules, and the public
// gallery/cover helpers. Uses its own throwaway draft mockup, cleaned up at
// the end; also exercises the published fixture briefly, then clears it.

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
function dm_png(int $w, int $h): string {
    // Real PNG via GD so getimagesize/variants work.
    $im = imagecreatetruecolor(max(1, $w), max(1, $h));
    imagefill($im, 0, 0, imagecolorallocate($im, 200, 80, 40));
    ob_start();
    imagepng($im);
    $bytes = ob_get_clean();
    imagedestroy($im);
    return $bytes;
}
function dm_zip_entries(string $path, array $entries): void {
    @unlink($path);
    $zip = new ZipArchive();
    $zip->open($path, ZipArchive::CREATE);
    foreach ($entries as $name => $bytes) {
        $zip->addFromString($name, $bytes);
    }
    $zip->close();
}

// A throwaway draft mockup with a multi-image package.
$draft_id = wp_insert_post([
    'post_type' => 'dm_mockup', 'post_status' => 'draft',
    'post_title' => 'DM Preview Test', 'post_name' => 'dm-preview-test',
], true);
dm_assert(!is_wp_error($draft_id), 'draft test mockup created');

$entries = [
    'scene.psd' => dm_test_psd(2400, 1600),
    'flat.psd' => dm_test_psd(1600, 2400),
    'images/hero.png' => dm_png(1200, 800),
    'images/detail.png' => dm_png(900, 900),
    'top.jpg' => "\xFF\xD8\xFF\xE0" . str_repeat("\0", 32) . "\xFF\xD9",
];
dm_zip_entries('/tmp/dm-preview-package.zip', $entries);
$stored = din_mockup_store_package($draft_id, '/tmp/dm-preview-package.zip', 'preview-package.zip');
dm_assert(!is_wp_error($stored), 'multi-image package stores');

// 1. Candidates extracted: entry paths, files, dims, variants.
$candidates = din_mockup_preview_candidates($draft_id);
dm_assert(count($candidates) === 3, '3 preview candidates extracted');
dm_assert($candidates[0]['entry'] === 'images/hero.png' && $candidates[0]['w'] === 1200, 'hero candidate has entry + dims');
dm_assert(is_file(din_mockup_preview_dir($draft_id) . '/' . $candidates[0]['file']), 'candidate file extracted privately');
dm_assert(is_file(din_mockup_preview_dir($draft_id) . '/' . din_mockup_preview_variant_file($candidates[0]['file'], 800)), '800px variant generated');
dm_assert((string) get_post_meta($draft_id, '_dm_cover_candidates', true) !== '', 'candidates meta written');

// 2. Alt text required for every selected image; failure changes nothing.
$bad = din_mockup_save_preview_selection($draft_id, 0, [1], [0 => 'Hero alt']); // gallery alt missing
dm_assert(is_wp_error($bad), 'selection without gallery alt rejected');
dm_assert((string) get_post_meta($draft_id, '_dm_main_preview', true) === '', 'rejected selection leaves meta unchanged');
$bad2 = din_mockup_save_preview_selection($draft_id, 9, [], []);
dm_assert(is_wp_error($bad2), 'invalid Main Preview index rejected');

// 3. Valid selection: main=hero(0), gallery ordered [top.jpg(2), detail(1)].
$saved = din_mockup_save_preview_selection($draft_id, 0, [2, 1], [
    0 => 'Main hero shot', 1 => 'Detail view', 2 => 'Top view',
]);
dm_assert(!is_wp_error($saved), 'valid selection saves');
$gallery_files = din_mockup_selected_gallery_files($draft_id);
dm_assert($gallery_files === [$candidates[2]['file'], $candidates[1]['file']], 'gallery order preserved');
dm_assert((string) get_post_meta($draft_id, '_dm_main_alt', true) === 'Main hero shot', 'main alt meta stored');

// 4. Servability: draft is not public, unselected candidate never serves.
dm_assert(din_mockup_preview_servable($draft_id, $candidates[0]['file']) === false, 'draft preview not servable anonymously');
$fake = ['file' => 'nope.png'];
dm_assert(din_mockup_preview_candidate($draft_id, 'nope.png') === null, 'unknown file is not a candidate');

// 5. Replacement with same entries remaps the selection untouched.
dm_zip_entries('/tmp/dm-preview-package-v2.zip', $entries);
$restored = din_mockup_store_package($draft_id, '/tmp/dm-preview-package-v2.zip', 'preview-package-v2.zip');
dm_assert(!is_wp_error($restored), 'replacement package stores');
dm_assert((string) get_post_meta($draft_id, '_dm_main_preview', true) !== '', 'selection survives replacement (remapped)');
dm_assert(count(din_mockup_selected_gallery_files($draft_id)) === 2, 'gallery survives replacement');
dm_assert((string) get_post_meta($draft_id, '_dm_main_alt', true) === 'Main hero shot', 'alts survive replacement');

// 6. Replacement without the main entry clears the selection.
$entries3 = $entries;
unset($entries3['images/hero.png']);
dm_zip_entries('/tmp/dm-preview-package-v3.zip', $entries3);
din_mockup_store_package($draft_id, '/tmp/dm-preview-package-v3.zip', 'preview-package-v3.zip');
dm_assert((string) get_post_meta($draft_id, '_dm_main_preview', true) === '', 'selection cleared when main entry disappears');

// Cleanup draft + its private files.
$package = din_mockup_package_path($draft_id);
if ($package) {
    unlink($package);
}
din_mockup_delete_dir(din_mockup_preview_dir($draft_id));
wp_delete_post($draft_id, true);

// 7. Published fixture: selection drives cover + gallery, then clear it so the
// fixture keeps its original photo cover.
$saved = din_mockup_save_preview_selection($post->ID, 0, [], [0 => 'Business cards on stone']);
dm_assert(!is_wp_error($saved), 'fixture selection saves');
dm_assert(str_contains(din_mockup_cover($post->ID), 'action=dm_preview'), 'published cover uses preview endpoint');
$images = din_mockup_gallery_images(get_post($post->ID));
dm_assert(count($images) === 1 && str_contains($images[0], 'action=dm_preview'), 'published gallery uses selected preview');
delete_post_meta($post->ID, '_dm_main_preview');
delete_post_meta($post->ID, '_dm_gallery_files');
delete_post_meta($post->ID, '_dm_preview_alts');
delete_post_meta($post->ID, '_dm_main_alt');

// 8. Form-submit handler: simulated WP Admin POST (nonce, order fields, alts).
wp_set_current_user(get_user_by('login', 'dinmockup')->ID);
$_FILES['dm_package_file'] = ['name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE, 'tmp_name' => ''];
$_POST = [
    'dm_package_nonce' => wp_create_nonce('dm_package_save'),
    'dm_main_preview' => '0',
    'dm_gallery_pick' => [],
    'dm_gallery_order' => [0 => '1'],
    'dm_preview_alt' => [0 => 'Form submitted alt'],
];
do_action('save_post_dm_mockup', $post->ID, get_post($post->ID), false);
dm_assert((string) get_post_meta($post->ID, '_dm_main_alt', true) === 'Form submitted alt', 'save_post handler stores selection from form fields');

// Missing alt through the form: rejected, previous selection kept.
$_POST['dm_preview_alt'] = [0 => ''];
do_action('save_post_dm_mockup', $post->ID, get_post($post->ID), false);
dm_assert((string) get_post_meta($post->ID, '_dm_main_alt', true) === 'Form submitted alt', 'save_post handler rejects missing alt, keeps old selection');
$_POST = [];
$_FILES = [];
delete_post_meta($post->ID, '_dm_main_preview');
delete_post_meta($post->ID, '_dm_gallery_files');
delete_post_meta($post->ID, '_dm_preview_alts');
delete_post_meta($post->ID, '_dm_main_alt');

// 9. Publish gate: draft with package but no Main Preview/rights stays draft;
// after selection + rights it publishes.
$gate_id = wp_insert_post([
    'post_type' => 'dm_mockup', 'post_status' => 'draft',
    'post_title' => 'DM Gate Test', 'post_name' => 'dm-gate-test',
], true);
dm_zip_entries('/tmp/dm-gate-package.zip', [
    'gate.psd' => dm_test_psd(1200, 800),
    'gate-cover.png' => dm_png(600, 400),
]);
din_mockup_store_package($gate_id, '/tmp/dm-gate-package.zip', 'gate.zip');
wp_set_current_user(get_user_by('login', 'dinmockup')->ID);
// The gate reads the nonce from the submitted form array (as post.php sends
// $_POST into wp_insert_post), so pass it in the data array like the real form.
$gate_form = ['ID' => $gate_id, 'post_type' => 'dm_mockup', 'post_title' => 'DM Gate Test', 'post_content' => 'Gate test content.',
    'post_status' => 'publish', 'dm_package_nonce' => wp_create_nonce('dm_package_save')];
wp_insert_post($gate_form);
dm_assert(get_post_status($gate_id) === 'draft', 'publish blocked without rights + Main Preview');
din_mockup_save_preview_selection($gate_id, 0, [], [0 => 'Gate cover']);
wp_insert_post(array_merge($gate_form, [
    'dm_package_nonce' => wp_create_nonce('dm_package_save'), 'dm_rights_confirm' => '1']));
dm_assert(get_post_status($gate_id) === 'publish', 'publish allowed after selection + rights');
$_POST = [];
$gate_package = din_mockup_package_path($gate_id);
if ($gate_package) {
    unlink($gate_package);
}
din_mockup_delete_dir(din_mockup_preview_dir($gate_id));
wp_delete_post($gate_id, true);

echo $failures === 0 ? 'ALL PASS' . PHP_EOL : $failures . ' FAILURE(S)' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
