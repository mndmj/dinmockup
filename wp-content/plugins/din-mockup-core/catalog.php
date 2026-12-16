<?php

defined('ABSPATH') || exit;

function din_mockup_catalog_route_args(string $url): array {
    parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $args);
    return $args;
}

function din_mockup_catalog_hidden(array $values): string {
    $html = '';
    foreach ($values as $key => $items) {
        foreach (array_filter((array) $items, 'is_scalar') as $value) {
            $name = $key . (is_array($items) ? '[]' : '');
            $html .= '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
        }
    }
    return $html;
}

function din_mockup_catalog_search(): string {
    $url = din_mockup_page_url('search-results');
    $args = din_mockup_catalog_route_args($url);
    foreach (['collection', 'category', 'orientation'] as $key) {
        if (is_page('search-results') && isset($_GET[$key])) {
            $args[$key] = array_values(array_filter((array) wp_unslash($_GET[$key]), 'is_string'));
        }
    }
    return '<form class="dm-search dm-live-search" action="' . esc_url($url) . '#results" method="get" role="search">'
        . din_mockup_catalog_hidden($args)
        . '<input type="search" name="q" aria-label="Search mockups" placeholder="Search mockups" value="'
        . esc_attr(din_mockup_query_text('q')) . '"><button type="submit">Search</button></form>';
}

add_action('template_redirect', static function (): void {
    if (!is_page() || is_preview() || isset($_GET['elementor-preview'])) {
        return;
    }
    if (is_page(['search-filters', 'search-clear', 'search-studio', 'search-empty'])) {
        $args = ['q' => din_mockup_query_text('q')];
        foreach (['collection', 'category', 'orientation'] as $key) {
            if (isset($_GET[$key])) {
                $args[$key] = array_values(array_filter((array) wp_unslash($_GET[$key]), 'is_string'));
            }
        }
        wp_safe_redirect(add_query_arg($args, din_mockup_page_url('search-results')) . '#results', 302);
        exit;
    }
    if (is_page('search-results') && din_mockup_query_text('q') === '') {
        wp_safe_redirect(din_mockup_page_url('mockups'), 302);
        exit;
    }
    $assets = get_posts([
        'post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
        'meta_key' => '_dm_fixture_detail_page', 'meta_value' => get_queried_object_id(),
    ]);
    if ($assets) {
        wp_safe_redirect(din_mockup_detail_url($assets[0]), 301);
        exit;
    }
}, 2);

function din_mockup_home_collections(string $part): string {
    $items = '';
    foreach (din_mockup_collections() as $index => $term) {
        $url = esc_url(din_mockup_collection_url($term));
        $name = esc_html($term->name);
        if ($part === 'collection_links') {
            $items .= '<a href="' . $url . '">' . $name . '</a>';
            continue;
        }
        $class = $index === 0 ? ' dm-editorial-first' : ($index === 1 ? ' dm-editorial-second' : '');
        $image = din_mockup_collection_cover($term);
        $items .= '<article class="dm-box dm-catalog-collection' . $class . '"><h3>' . $name . '</h3>'
            . ($term->description ? '<p>' . esc_html($term->description) . '</p>' : '')
            . ($image ? '<img src="' . esc_url($image) . '" alt="" loading="lazy" decoding="async">' : '')
            . '<a class="dm-link-button" href="' . $url . '" aria-label="Browse ' . esc_attr($term->name) . ' mockups">Browse collection</a></article>';
    }
    if ($part === 'collection_links') {
        return '<div class="dm-categories"><a href="' . esc_url(din_mockup_page_url('collections')) . '">All collections</a>' . $items . '</div>';
    }
    return $items ? '<div class="dm-grid dm-editorial dm-catalog-grid">' . $items . '</div>' : '<p>No collections yet.</p>';
}

/** "PSD · 4 files · US format" — shared by asset cards and the Detail title. */
function din_mockup_meta_line(WP_Post $post): string {
    $parts = ['PSD'];
    $count = (int) get_post_meta($post->ID, '_dm_psd_count', true);
    if ($count > 0) {
        $parts[] = $count === 1 ? '1 file' : $count . ' files';
    }
    $label = trim((string) get_post_meta($post->ID, '_dm_format_label', true));
    if ($label !== '') {
        $parts[] = $label;
    }
    return implode(' · ', $parts);
}

function din_mockup_asset_card(WP_Post $post): string {
    return din_mockup_card(get_the_title($post), din_mockup_detail_url($post->ID), din_mockup_cover($post->ID), din_mockup_meta_line($post));
}

add_shortcode('dm_catalog', static function ($attributes): string {
    $args = shortcode_atts(['part' => 'results', 'view' => 'mockups'], $attributes);
    $part = $args['part'];
    if ($part === 'search') {
        return din_mockup_catalog_search();
    }
    if ($part === 'results') {
        return din_mockup_collection_results(null, in_array($args['view'], ['mockups', 'featured', 'search-results'], true) ? $args['view'] : 'mockups');
    }
    if ($part === 'sidebar') {
        return din_mockup_collection_sidebar(null, $args['view']);
    }
    if (in_array($part, ['collections', 'collection_links'], true)) {
        return din_mockup_home_collections($part);
    }
    if (!in_array($part, ['latest', 'recommendations'], true)) {
        return '';
    }
    $latest = $part === 'latest';
    $posts = get_posts([
        'post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => $latest ? 4 : 3,
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
    ]);
    $cards = '';
    foreach ($posts as $post) {
        $cards .= din_mockup_asset_card($post);
    }
    return $cards
        ? '<div class="dm-grid dm-dynamic-grid' . ($latest ? ' dm-four' : '') . '">' . $cards . '</div>'
        : '<p>No mockups available yet.</p>';
});

function din_mockup_catalog_slot(array $element, string $part, string $view): array {
    return [
        'id' => $element['id'], 'elType' => 'widget', 'widgetType' => 'shortcode',
        'settings' => ['shortcode' => '[dm_catalog part="' . $part . '" view="' . $view . '"]'],
        'elements' => [],
    ];
}

function din_mockup_catalog_elements(array $elements, string $view, bool $recommendations = false): array {
    foreach ($elements as &$element) {
        $settings = $element['settings'] ?? [];
        $classes = preg_split('/\s+/', trim($settings['css_classes'] ?? ''));
        $html = $settings['html'] ?? '';
        if (str_contains($html, '<form class="dm-search"')) {
            $element = din_mockup_catalog_slot($element, 'search', $view);
            continue;
        }
        if (str_contains($html, "f.matches('.dm-search')")) {
            $element['settings']['html'] = str_replace("f.matches('.dm-search')", "f.matches('.dm-search:not(.dm-live-search)')", $html);
        }
        if ($view === 'home') {
            if (str_contains($html, '<div class="dm-categories">')) {
                $element = din_mockup_catalog_slot($element, 'collection_links', $view);
                continue;
            }
            if (in_array('dm-editorial', $classes, true) || in_array('dm-four', $classes, true)) {
                $part = in_array('dm-editorial', $classes, true) ? 'collections' : 'latest';
                $element = din_mockup_catalog_slot($element, $part, $view);
                continue;
            }
        } else {
            $part = '';
            if (in_array('dm-sidebar', $classes, true)) {
                $part = 'sidebar';
            } elseif (in_array('dm-catalog-main', $classes, true)) {
                $part = 'results';
            }
            if ($part && !empty($element['elements'])) {
                $first = $element['elements'][0];
                $element['elements'] = [($first['widgetType'] ?? '') === 'shortcode' ? $first : din_mockup_catalog_slot($first, $part, $view)];
                continue;
            }
            if ($recommendations && in_array('dm-grid', $classes, true)) {
                $element = din_mockup_catalog_slot($element, 'recommendations', $view);
                continue;
            }
        }
        if (!empty($element['elements'])) {
            $element['elements'] = din_mockup_catalog_elements($element['elements'], $view, ($settings['_title'] ?? '') === 'Recommended mockups');
        }
    }
    return $elements;
}

function din_mockup_catalog_view(int $post_id): string {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'page') {
        return '';
    }
    $view = (int) get_option('page_on_front') === $post_id ? 'home' : $post->post_name;
    return in_array($view, ['home', 'mockups', 'featured', 'search-results'], true) ? $view : '';
}

add_filter('elementor/frontend/builder_content_data', static function (array $elements, int $post_id): array {
    $view = din_mockup_catalog_view($post_id);
    if (!$view || !in_array('dm-page', preg_split('/\s+/', trim($elements[0]['settings']['css_classes'] ?? '')), true)) {
        return $elements;
    }
    return din_mockup_catalog_elements($elements, $view);
}, 10, 2);

add_filter('pre_option_elementor_element_cache_ttl', static function ($value) {
    if (!did_action('elementor/loaded')) {
        return $value;
    }
    $document = \Elementor\Plugin::$instance->documents->get_current();
    // Elementor can serve pre-rendered HTML before it prints the updated widgets.
    return $document && din_mockup_catalog_view($document->get_main_id()) ? 'disable' : $value;
});

add_action('wp_enqueue_scripts', static function (): void {
    $catalog = is_front_page() || is_page(['home', 'mockups', 'featured', 'search-results']);
    if ($catalog || is_page('collections') || is_tax('dm_collection') || is_singular('dm_mockup')) {
        wp_enqueue_style('din-mockup-cards', plugins_url('cards.css', __FILE__), [], filemtime(__DIR__ . '/cards.css'));
    }
    if (!$catalog) {
        return;
    }
    wp_enqueue_style('din-mockup-catalog', plugins_url('catalog.css', __FILE__), [], filemtime(__DIR__ . '/catalog.css'));
    // Same filter panel behaviour/styling as collection pages (choice groups,
    // shortcuts, close/reset, mobile bottom sheet). Supersedes catalog.js.
    wp_enqueue_style('dm-collection-filters', plugins_url('collection-filters.css', __FILE__), [], filemtime(__DIR__ . '/collection-filters.css'));
    $preview_assets = wp_get_upload_dir()['baseurl'] . '/din-mockup-preview/';
    wp_add_inline_style('dm-collection-filters', sprintf(
        '.dm-controls{--dm-chevron:url("%s");--dm-close:url("%s")}',
        esc_url_raw($preview_assets . 'imgLucideChevronDown.svg'),
        esc_url_raw($preview_assets . 'imgLucideX.svg')
    ));
    wp_enqueue_script('dm-collection-filters', plugins_url('collection-filters.js', __FILE__), [], filemtime(__DIR__ . '/collection-filters.js'), true);
});

add_action('save_post_dm_mockup', static function (int $id): void {
    if (!current_user_can('edit_post', $id) || wp_is_post_autosave($id) || wp_is_post_revision($id)) {
        return;
    }
    $format_nonce = $_POST['dm_format_nonce'] ?? '';
    $label = $_POST['dm_format_label'] ?? null;
    if (is_string($label) && is_string($format_nonce) && wp_verify_nonce(wp_unslash($format_nonce), 'dm_format_label')) {
        update_post_meta($id, '_dm_format_label', wp_slash(sanitize_text_field(wp_unslash($label))));
    }
    $nonce = $_POST['dm_featured_nonce'] ?? '';
    if (is_string($nonce) && wp_verify_nonce(wp_unslash($nonce), 'dm_featured')) {
        update_post_meta($id, '_dm_featured', empty($_POST['dm_featured']) ? '0' : '1');
    }
});
