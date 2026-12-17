<?php
/**
 * Admin: 4-step "Add / Edit Mockup" wizard that replaces the block editor
 * and sidebar meta boxes for dm_mockup. Field names reuse the existing save
 * handlers (dm_package_*, dm_main_preview, dm_gallery_*, dm_preview_alt,
 * dm_format_label, dm_featured, tax_input) so storage rules are unchanged.
 */

defined('ABSPATH') || exit;

const DM_WIZARD_TAXES = [
    'dm_collection' => 'Collection',
    'dm_mockup_category' => 'Category',
    'dm_orientation' => 'Orientation',
];

function din_mockup_wizard_screen(): bool {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    return $screen && $screen->base === 'post' && $screen->post_type === 'dm_mockup';
}

add_filter('post_type_labels_dm_mockup', static function ($labels) {
    $labels->add_new_item = 'Add New Mockup';
    $labels->edit_item = 'Edit Mockup';
    $labels->add_new = 'Add New Mockup';
    $labels->singular_name = 'Mockup';
    $labels->item_updated = 'Mockup updated.';
    $labels->item_published = 'Mockup published.';
    return $labels;
});

add_filter('use_block_editor_for_post_type', static function (bool $use, string $type): bool {
    return $type === 'dm_mockup' ? false : $use;
}, 10, 2);

foreach (['load-post.php', 'load-post-new.php'] as $hook) {
    add_action($hook, static function (): void {
        global $typenow;
        if ($typenow !== 'dm_mockup') {
            return;
        }
        foreach (['title', 'editor', 'excerpt', 'thumbnail'] as $feature) {
            remove_post_type_support('dm_mockup', $feature);
        }
    });
}

add_action('post_edit_form_tag', static function (WP_Post $post): void {
    if ($post->post_type === 'dm_mockup') {
        echo ' enctype="multipart/form-data"';
    }
});

// Core boxes the wizard replaces (title/status/taxonomies are wizard fields).
add_action('add_meta_boxes_dm_mockup', static function (): void {
    foreach (['submitdiv', 'postexcerpt', 'postimagediv', 'slugdiv', 'tagsdiv-post_tag',
        'dm_collectiondiv', 'dm_mockup_categorydiv', 'dm_orientationdiv'] as $id) {
        foreach (['normal', 'side', 'advanced'] as $context) {
            remove_meta_box($id, 'dm_mockup', $context);
        }
    }
}, 99);

add_action('admin_enqueue_scripts', static function (): void {
    if (!din_mockup_wizard_screen()) {
        return;
    }
    wp_enqueue_style('dm-admin-wizard', plugins_url('admin-wizard.css', __FILE__), [], filemtime(__DIR__ . '/admin-wizard.css'));
    wp_enqueue_script('dm-admin-wizard', plugins_url('admin-wizard.js', __FILE__), [], filemtime(__DIR__ . '/admin-wizard.js'), true);
});

/** Keep the wizard on the step the user was on after a save round-trip. */
add_filter('redirect_post_location', static function (string $location, int $post_id): string {
    $step = isset($_POST['dm_wizard_step']) ? (int) $_POST['dm_wizard_step'] : 0;
    if ($step >= 1 && $step <= 4 && get_post_type($post_id) === 'dm_mockup') {
        $location = add_query_arg('dm_step', $step, $location);
    }
    return $location;
}, 10, 2);

/*
 * Save the preview selection before the publish gate runs, so choosing the
 * Main Preview and pressing Publish can happen in one submit.
 */
add_filter('wp_insert_post_data', static function (array $data, array $postarr, array $unsanitized) {
    $id = (int) ($postarr['ID'] ?? 0);
    if (!$id || get_post_type($id) !== 'dm_mockup' || !isset($unsanitized['dm_main_preview'])
        || empty($unsanitized['dm_wizard_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($unsanitized['dm_wizard_nonce'])), 'dm_wizard')
        || !current_user_can('edit_post', $id) || din_mockup_package_path($id) === '') {
        return $data;
    }
    $picks = array_values(array_filter((array) wp_unslash($unsanitized['dm_gallery_pick'] ?? []), 'is_numeric'));
    $orders = (array) wp_unslash($unsanitized['dm_gallery_order'] ?? []);
    usort($picks, static fn($a, $b): int => ((int) ($orders[(string) $a] ?? PHP_INT_MAX)) <=> ((int) ($orders[(string) $b] ?? PHP_INT_MAX)) ?: (int) $a <=> (int) $b);
    $alts = [];
    foreach ((array) wp_unslash($unsanitized['dm_preview_alt'] ?? []) as $key => $value) {
        if (is_numeric($key) && is_string($value)) {
            $alts[(int) $key] = $value;
        }
    }
    din_mockup_save_preview_selection($id, (int) $unsanitized['dm_main_preview'], array_map('intval', $picks), $alts);
    return $data;
}, 5, 3);

/* Wizard-only extras: new terms typed in "+ New", manual orientation flag. */
add_action('save_post_dm_mockup', static function (int $post_id): void {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)
        || empty($_POST['dm_wizard_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['dm_wizard_nonce'])), 'dm_wizard')) {
        return;
    }
    foreach (array_keys(DM_WIZARD_TAXES) as $tax) {
        $name = trim(sanitize_text_field(wp_unslash((string) ($_POST['dm_new_term'][$tax] ?? ''))));
        if ($name === '' || !current_user_can(get_taxonomy($tax)->cap->manage_terms)) {
            continue;
        }
        $term = term_exists($name, $tax) ?: wp_insert_term($name, $tax);
        if (!is_wp_error($term)) {
            wp_set_object_terms($post_id, [(int) $term['term_id']], $tax, true);
        }
    }
    $orig = sanitize_text_field(wp_unslash((string) ($_POST['dm_orientation_orig'] ?? '')));
    $now = array_map('intval', (array) ($_POST['tax_input']['dm_orientation'] ?? []));
    $now = array_values(array_filter($now));
    sort($now);
    if (implode(',', $now) !== $orig) {
        update_post_meta($post_id, '_dm_orientation_manual', $now ? '1' : '0');
    }
}, 5);

/* PHP drops $_POST and $_FILES when a request exceeds post_max_size, and WordPress then bounces to
   the Add New screen. Send the editor back to the wizard with a notice instead. */
add_action('admin_init', static function (): void {
    global $pagenow;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !empty($_POST) || !empty($_FILES)
        || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) <= 0 || !in_array($pagenow, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $referer = wp_validate_redirect((string) wp_get_raw_referer(), '');
    $query = [];
    parse_str((string) wp_parse_url($referer, PHP_URL_QUERY), $query);
    $post_id = (int) ($query['post'] ?? 0);
    if ($post_id > 0 && get_post_type($post_id) === 'dm_mockup' && current_user_can('edit_post', $post_id)) {
        $target = add_query_arg(['post' => $post_id, 'action' => 'edit', 'dm_step' => 1, 'dm_toolarge' => 1], admin_url('post.php'));
    } elseif (($query['post_type'] ?? '') === 'dm_mockup' && current_user_can('edit_posts')) {
        $target = add_query_arg(['post_type' => 'dm_mockup', 'dm_toolarge' => 1], admin_url('post-new.php'));
    } else {
        return;
    }
    wp_safe_redirect($target);
    exit;
}, 1);

add_action('edit_form_top', static function (WP_Post $post): void {
    if ($post->post_type !== 'dm_mockup') {
        return;
    }
    $id = $post->ID;
    $user = get_current_user_id();
    $status = $post->post_status;
    $published = $status === 'publish';
    $path = din_mockup_package_path($id);
    $candidates = $path !== '' ? din_mockup_ensure_candidates($id) : [];
    $main_file = (string) get_post_meta($id, '_dm_main_preview', true);
    $gallery = din_mockup_selected_gallery_files($id);
    $alts = din_mockup_preview_alts($id);
    $errors = get_transient('dm_pkg_err_' . $id . '_' . $user);
    $ok = get_transient('dm_pkg_ok_' . $id . '_' . $user);
    delete_transient('dm_pkg_err_' . $id . '_' . $user);
    delete_transient('dm_pkg_ok_' . $id . '_' . $user);
    if (!empty($_GET['dm_toolarge'])) {
        $errors = ['The ZIP is larger than the maximum package size of ' . size_format(din_mockup_max_package_bytes(), 0) . ', so it was not uploaded. Choose a smaller ZIP.'];
    }
    $step = isset($_GET['dm_step']) ? max(1, min(4, (int) $_GET['dm_step'])) : ($path === '' ? 1 : 2);
    if (is_array($errors) && $errors) {
        $text = implode(' ', $errors);
        $step = stripos($text, 'preview') !== false || stripos($text, 'alt') !== false ? 3 : ($path === '' || stripos($text, 'zip') !== false || stripos($text, 'upload') !== false || stripos($text, 'rights') !== false ? 1 : $step);
    }
    $orientation = wp_get_object_terms($id, 'dm_orientation', ['fields' => 'ids']);
    $orientation = is_wp_error($orientation) ? [] : array_map('intval', $orientation);
    sort($orientation);
    $title = $post->post_title === __('Auto Draft') ? '' : $post->post_title;

    wp_nonce_field('dm_wizard', 'dm_wizard_nonce');
    wp_nonce_field('dm_package_save', 'dm_package_nonce');
    wp_nonce_field('dm_format_label', 'dm_format_nonce');
    wp_nonce_field('dm_featured', 'dm_featured_nonce');
    ?>
    <input type="hidden" name="dm_wizard_step" id="dm-wizard-step" value="<?php echo (int) $step; ?>">
    <input type="hidden" name="post_status" value="<?php echo esc_attr(in_array($status, ['auto-draft', 'draft', 'pending'], true) ? 'draft' : $status); ?>">
    <input type="hidden" name="dm_orientation_orig" value="<?php echo esc_attr(implode(',', $orientation)); ?>">
    <div class="dm-wiz" data-step="<?php echo (int) $step; ?>" data-max-bytes="<?php echo (int) din_mockup_max_package_bytes(); ?>" data-max-label="<?php echo esc_attr(size_format(din_mockup_max_package_bytes(), 0)); ?>">
        <?php if (is_array($errors) && $errors) : ?>
            <div class="notice notice-error dm-wiz-notice"><p><?php echo esc_html(implode(' ', $errors)); ?></p></div>
        <?php elseif (is_string($ok) && $ok !== '') : ?>
            <div class="notice notice-success dm-wiz-notice"><p><?php echo esc_html(str_replace(' below, then save again.', ' in step 3.', $ok)); ?></p></div>
        <?php endif; ?>
        <ol class="dm-wiz-steps" role="tablist">
            <?php foreach ([1 => ['Upload', 'ZIP package'], 2 => ['Details', 'Name & groups'], 3 => ['Previews', 'Cover & gallery'], 4 => [$published ? 'Update' : 'Publish', 'Check & go live']] as $n => [$label, $sub]) : ?>
                <li><button type="button" role="tab" data-go="<?php echo $n; ?>" aria-controls="dm-wiz-pane-<?php echo $n; ?>"><b><?php echo $n . '. ' . esc_html($label); ?></b><span><?php echo esc_html($sub); ?></span></button></li>
            <?php endforeach; ?>
        </ol>

        <div class="dm-wiz-card">
        <section class="dm-wiz-pane" id="dm-wiz-pane-1" data-pane="1">
            <h2>Upload the mockup package</h2>
            <label class="dm-wiz-drop" for="dm-package-file">
                <strong><?php echo $path !== '' ? 'Replace the ZIP package' : 'Drop your mockup ZIP here'; ?></strong>
                <span>or <span class="button">Choose file</span></span>
                <small>Must contain at least 1 PSD + 1 JPG/PNG/WebP image · max <?php echo esc_html(size_format(din_mockup_max_package_bytes(), 0)); ?></small>
                <input type="file" id="dm-package-file" name="dm_package_file" accept=".zip">
            </label>
            <div class="notice inline dm-wiz-filerror" role="alert" hidden><p></p></div>
            <p class="dm-wiz-uploading" hidden>Uploading and checking the ZIP… this can take a moment for large packages.</p>
            <?php if ($path !== '') : ?>
                <p><strong><?php echo esc_html((string) get_post_meta($id, '_dm_package_file', true)); ?></strong> — checked ✓</p>
                <div class="dm-wiz-facts">
                    <div><b><?php echo esc_html((string) get_post_meta($id, '_dm_psd_count', true)); ?> PSD</b><small>files found</small></div>
                    <div><b><?php echo esc_html(size_format((int) filesize($path), 1)); ?></b><small>ZIP size</small></div>
                    <div><b><?php echo esc_html((string) get_post_meta($id, '_dm_dimensions', true)); ?></b><small>canvas</small></div>
                    <div><b><?php echo count($candidates); ?></b><small>preview images</small></div>
                </div>
                <?php if ($published) : ?><p class="description">A replacement ZIP goes live only after it passes the checks.</p><?php endif; ?>
            <?php endif; ?>
            <input type="hidden" name="dm_rights_confirm" value="1">
            <p class="description">Packages are distributed under the Din Mockup Free License.</p>
        </section>

        <section class="dm-wiz-pane" id="dm-wiz-pane-2" data-pane="2">
            <h2>Details</h2>
            <label class="dm-wiz-label" for="dm-title">Mockup name</label>
            <input type="text" id="dm-title" name="post_title" class="widefat" value="<?php echo esc_attr($title); ?>" placeholder="e.g. Square business card mockup">
            <label class="dm-wiz-label" for="dm-content">Description</label>
            <textarea id="dm-content" name="content" class="widefat" rows="4"><?php echo esc_textarea($post->post_content); ?></textarea>
            <?php foreach (DM_WIZARD_TAXES as $tax => $label) :
                $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false]);
                $current = wp_get_object_terms($id, $tax, ['fields' => 'ids']);
                $current = is_wp_error($current) ? [] : array_map('intval', $current); ?>
                <fieldset class="dm-wiz-group">
                    <legend class="dm-wiz-label"><?php echo esc_html($label); ?></legend>
                    <input type="hidden" name="tax_input[<?php echo esc_attr($tax); ?>][]" value="0">
                    <div class="dm-wiz-chips">
                        <?php foreach (is_wp_error($terms) ? [] : $terms as $term) : ?>
                            <label class="dm-wiz-chip"><input type="checkbox" name="tax_input[<?php echo esc_attr($tax); ?>][]" value="<?php echo (int) $term->term_id; ?>" <?php checked(in_array((int) $term->term_id, $current, true)); ?>><span><?php echo esc_html($term->name); ?></span></label>
                        <?php endforeach; ?>
                        <?php if (current_user_can(get_taxonomy($tax)->cap->manage_terms)) : ?>
                            <input type="text" class="dm-wiz-newterm" name="dm_new_term[<?php echo esc_attr($tax); ?>]" placeholder="+ New <?php echo esc_attr(strtolower($label)); ?>" aria-label="Add a new <?php echo esc_attr(strtolower($label)); ?>">
                        <?php endif; ?>
                    </div>
                    <?php if ($tax === 'dm_orientation') : ?><p class="description">Filled in from the ZIP — change only if it is wrong.</p><?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
            <div class="dm-wiz-row">
                <div><label class="dm-wiz-label" for="dm-format-label">Format label <span class="description">(optional)</span></label>
                    <input class="widefat" id="dm-format-label" name="dm_format_label" type="text" placeholder="e.g. US format" value="<?php echo esc_attr((string) get_post_meta($id, '_dm_format_label', true)); ?>"></div>
                <div><span class="dm-wiz-label">Featured</span>
                    <label><input type="checkbox" name="dm_featured" value="1" <?php checked(get_post_meta($id, '_dm_featured', true), '1'); ?>> Show on the Featured page</label></div>
            </div>
        </section>

        <section class="dm-wiz-pane" id="dm-wiz-pane-3" data-pane="3">
            <h2>Preview images</h2>
            <?php if (!$candidates) : ?>
                <p>Upload a ZIP in step 1 first — its images will appear here.</p>
            <?php else : ?>
                <p>Choose one <b>★ Cover</b> (shown on cards and the detail page) and any extra <b>Gallery</b> images. Clicking an image picks the cover first, then toggles Gallery. Gallery order follows the order you pick.</p>
                <div class="dm-wiz-grid">
                    <?php foreach ($candidates as $index => $candidate) :
                        $file = (string) $candidate['file'];
                        $g = array_search($file, $gallery, true);
                        $state = $file === $main_file ? 'main' : ($g !== false ? 'gallery' : ''); ?>
                        <div class="dm-wiz-pic" data-state="<?php echo esc_attr($state); ?>">
                            <button type="button" class="dm-wiz-pick" aria-label="Use <?php echo esc_attr($candidate['entry']); ?>">
                                <img src="<?php echo esc_url(din_mockup_preview_url($id, $file, 800)); ?>" alt="">
                                <span class="dm-wiz-tag"></span>
                            </button>
                            <span class="dm-wiz-roles">
                                <button type="button" class="button button-small dm-wiz-setmain" aria-pressed="false">★ Cover</button>
                                <button type="button" class="button button-small dm-wiz-setgal" aria-pressed="false">Gallery</button>
                            </span>
                            <small title="<?php echo esc_attr($candidate['entry']); ?>"><?php echo esc_html(wp_basename((string) $candidate['entry'])); ?><?php echo (int) ($candidate['w'] ?? 0) > 0 ? ' · ' . (int) $candidate['w'] . '×' . (int) $candidate['h'] : ''; ?></small>
                            <input type="radio" class="dm-wiz-main" name="dm_main_preview" value="<?php echo (int) $index; ?>" <?php checked($state === 'main'); ?> hidden>
                            <input type="checkbox" class="dm-wiz-gal" name="dm_gallery_pick[]" value="<?php echo (int) $index; ?>" <?php checked($state === 'gallery'); ?> hidden>
                            <input type="hidden" class="dm-wiz-order" name="dm_gallery_order[<?php echo (int) $index; ?>]" value="<?php echo $g !== false ? (int) $g + 1 : ''; ?>">
                            <input type="text" class="dm-wiz-alt" name="dm_preview_alt[<?php echo (int) $index; ?>]" value="<?php echo esc_attr((string) ($alts[$file] ?? '')); ?>" placeholder="Alt text (required if used)" aria-label="Alt text for <?php echo esc_attr($candidate['entry']); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="dm-wiz-pane" id="dm-wiz-pane-4" data-pane="4">
            <div class="dm-wiz-row">
                <div>
                    <h2><?php echo $published ? 'Ready to update?' : 'Ready to publish?'; ?></h2>
                    <ul class="dm-wiz-check">
                        <li data-check="zip" data-ok="<?php echo $path !== '' ? '1' : '0'; ?>"><a href="#" data-go="1">Valid ZIP package uploaded</a></li>
                        <li data-check="details"><a href="#" data-go="2">Name, collection &amp; category set</a></li>
                        <li data-check="main"><a href="#" data-go="3">Main cover chosen with alt text</a></li>
                    </ul>
                    <p class="dm-wiz-actions">
                        <?php if ($published) : ?>
                            <button type="submit" name="save" value="Update" class="button button-primary button-large">Update mockup</button>
                            <a class="button button-large" href="<?php echo esc_url(get_permalink($id)); ?>" target="_blank" rel="noopener">View mockup</a>
                        <?php else : ?>
                            <?php if (current_user_can('publish_posts')) : ?>
                                <button type="submit" name="publish" value="Publish" class="button button-primary button-large">Publish mockup</button>
                            <?php endif; ?>
                            <button type="submit" name="save" value="Save Draft" class="button button-large">Save draft</button>
                        <?php endif; ?>
                    </p>
                    <?php if (current_user_can('delete_post', $id) && $status !== 'auto-draft') : ?>
                        <p><a class="submitdelete" href="<?php echo esc_url(get_delete_post_link($id)); ?>">Move to Trash</a></p>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="description">Card preview</p>
                    <div class="dm-wiz-cardprev">
                        <div class="dm-wiz-cardimg"><?php if ($main_file !== '') : ?><img src="<?php echo esc_url(din_mockup_preview_url($id, $main_file, 800)); ?>" alt=""><?php endif; ?></div>
                        <div><b class="dm-wiz-cardtitle"><?php echo esc_html($title ?: 'Untitled mockup'); ?></b><br><span class="description"><?php echo esc_html(trim((string) get_post_meta($id, '_dm_psd_count', true) . ' PSD file(s)')); ?></span></div>
                    </div>
                </div>
            </div>
        </section>

        <div class="dm-wiz-nav">
            <button type="button" class="button button-large" data-nav="-1">← Back</button>
            <button type="submit" name="save" value="Save Draft" class="button button-large dm-wiz-quicksave"><?php echo $published ? 'Update' : 'Save draft'; ?></button>
            <button type="button" class="button button-primary button-large" data-nav="1">Next →</button>
        </div>
        </div>
    </div>
    <?php
});
