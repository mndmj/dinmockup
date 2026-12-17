<?php
/**
 * Plugin Name: Din Mockup Core
 * Description: Collection data and shared Elementor collection rendering for Din Mockup.
 * Version: 0.1.0
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/catalog.php';
require_once __DIR__ . '/admin-wizard.php';

/* PRD: plan for about 50 MB per package. This is the hard cap for a package ZIP upload. */
const DIN_MOCKUP_MAX_PACKAGE_BYTES = 50 * 1024 * 1024;

function din_mockup_max_package_bytes(): int {
    return min(DIN_MOCKUP_MAX_PACKAGE_BYTES, wp_max_upload_size());
}

add_action('wp_enqueue_scripts', static function (): void {
    wp_enqueue_style('din-mockup-buttons', plugins_url('buttons.css', __FILE__), [], filemtime(__DIR__ . '/buttons.css'));

    if (is_page('about')) {
        wp_enqueue_style('din-mockup-about', plugins_url('about.css', __FILE__), ['din-mockup-buttons'], filemtime(__DIR__ . '/about.css'));
    }

    if (is_page('help')) {
        wp_enqueue_style('din-mockup-help', plugins_url('help.css', __FILE__), ['din-mockup-buttons'], filemtime(__DIR__ . '/help.css'));
    }

    if (is_page('faq')) {
        wp_enqueue_style('din-mockup-faq', plugins_url('faq.css', __FILE__), ['din-mockup-buttons'], filemtime(__DIR__ . '/faq.css'));
    }

    if (is_page('license')) {
        wp_enqueue_style('din-mockup-license', plugins_url('license.css', __FILE__), ['din-mockup-buttons'], filemtime(__DIR__ . '/license.css'));
    }

    if (is_page('contact')) {
        wp_enqueue_style('din-mockup-contact', plugins_url('contact.css', __FILE__), ['din-mockup-buttons'], filemtime(__DIR__ . '/contact.css'));
    }

    if (!function_exists('hfe_header_enabled') || !hfe_header_enabled()) {
        return;
    }

    wp_enqueue_style('din-mockup-header-menu', plugins_url('header-menu.css', __FILE__), [], filemtime(__DIR__ . '/header-menu.css'));
    wp_enqueue_script('din-mockup-header-menu', plugins_url('header-menu.js', __FILE__), [], filemtime(__DIR__ . '/header-menu.js'), true);
});

add_action('wp_enqueue_scripts', static function (): void {
    if (!is_singular('dm_mockup')) {
        return;
    }
    wp_enqueue_script('din-mockup-gallery-viewer', plugins_url('gallery-viewer.js', __FILE__), [], filemtime(__DIR__ . '/gallery-viewer.js'), true);
});

add_filter('walker_nav_menu_start_el', static function (string $output, WP_Post $item, int $depth, stdClass $args): string {
    if (empty($item->current) || ($args->menu ?? '') !== 'din-mockup-main-navigation'
        || !($args->walker instanceof \HFE\WidgetsManager\Widgets\NavigationMenu\Menu_Walker)) {
        return $output;
    }

    $html = new WP_HTML_Tag_Processor($output);
    if ($html->next_tag('a')) {
        $html->set_attribute('aria-current', 'page');
    }
    return $html->get_updated_html();
}, 10, 4);

add_action('init', static function () {
    register_post_type('dm_mockup', [
        'label' => 'Mockups',
        'public' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-format-image',
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
        'taxonomies' => ['post_tag'],
        'rewrite' => ['slug' => 'mockup-assets', 'with_front' => false],
    ]);
    register_taxonomy('dm_collection', 'dm_mockup', [
        'labels' => ['name' => 'Collections', 'singular_name' => 'Collection'],
        'public' => true,
        'show_in_rest' => true,
        'hierarchical' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'collections', 'with_front' => false],
    ]);
    foreach (['dm_mockup_category' => 'Mockup categories', 'dm_orientation' => 'Orientations'] as $name => $label) {
        register_taxonomy($name, 'dm_mockup', [
            'label' => $label,
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'hierarchical' => true,
        ]);
    }
    add_action('admin_init', static function () {
        if (!current_user_can('manage_categories')) {
            return;
        }
        add_action('dm_collection_add_form_fields', static function () {
            wp_nonce_field('dm_collection_cover', 'dm_collection_cover_nonce');
            echo '<div class="form-field"><label for="dm-cover-url">Cover image URL</label><input id="dm-cover-url" type="url" name="dm_cover_url"></div>';
        });
        add_action('dm_collection_edit_form_fields', static function (WP_Term $term) {
            wp_nonce_field('dm_collection_cover', 'dm_collection_cover_nonce');
            printf('<tr class="form-field"><th><label for="dm-cover-url">Cover image URL</label></th><td><input id="dm-cover-url" type="url" name="dm_cover_url" value="%s"></td></tr>', esc_attr(get_term_meta($term->term_id, '_dm_cover_url', true)));
        });
        foreach (['created_dm_collection', 'edited_dm_collection'] as $hook) {
            add_action($hook, 'din_mockup_save_collection_cover');
        }
    });
});

function din_mockup_save_collection_cover(int $id): void {
    $nonce = $_POST['dm_collection_cover_nonce'] ?? '';
    $url = $_POST['dm_cover_url'] ?? null;
    if (current_user_can('manage_categories') && is_string($nonce) && is_string($url) && wp_verify_nonce(wp_unslash($nonce), 'dm_collection_cover')) {
        update_term_meta($id, '_dm_cover_url', esc_url_raw(wp_unslash($url), ['http', 'https']));
    }
}

function din_mockup_page_url(string $slug): string {
    $page = get_page_by_path($slug, OBJECT, 'page');
    return $page && $page->post_status === 'publish' ? get_permalink($page) : home_url('/');
}

function din_mockup_collection_url(WP_Term $term): string {
    $url = get_term_link($term, 'dm_collection');
    return is_wp_error($url) ? '' : $url;
}

add_action('template_redirect', static function () {
    if (!is_page()) {
        return;
    }
    $id = get_queried_object_id();
    $term = get_term((int) get_post_meta($id, '_dm_legacy_collection_term', true), 'dm_collection');
    if ($term instanceof WP_Term && ($url = din_mockup_collection_url($term))) {
        wp_safe_redirect($url, 301, 'Din Mockup');
        exit;
    }
}, 1);

add_filter('template_include', static function (string $path): string {
    if (!defined('ELEMENTOR_VERSION')) {
        return $path;
    }
    if (is_tax('dm_collection')) {
        $template_id = (int) get_option('din_mockup_collection_template');
        return $template_id && get_post_type($template_id) === 'elementor_library' ? __DIR__ . '/collection-view.php' : $path;
    }
    if (is_singular('dm_mockup')) {
        $template_id = (int) get_option('din_mockup_detail_template');
        return $template_id && get_post_type($template_id) === 'elementor_library' ? __DIR__ . '/detail-view.php' : $path;
    }
    // Withdrawn or unknown mockup URLs keep the shared Detail shell (header/
    // footer) with the prescribed status message instead of a bare 404.
    if (is_404()) {
        $uri = urldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
        if (preg_match('#^/mockup-assets/([^/]+)/?$#', $uri, $m)) {
            $template_id = (int) get_option('din_mockup_detail_template');
            if ($template_id && get_post_type($template_id) === 'elementor_library') {
                $exists = get_posts([
                    'post_type' => 'dm_mockup', 'post_status' => 'any',
                    'name' => $m[1], 'posts_per_page' => 1, 'fields' => 'ids',
                ]);
                $GLOBALS['din_mockup_unavailable'] = $exists ? 'withdrawn' : 'unknown';
                status_header(404);
                return __DIR__ . '/detail-view.php';
            }
        }
    }
    return $path;
});

function din_mockup_current_collection(): ?WP_Term {
    $term = $GLOBALS['din_mockup_rendered_collection'] ?? get_queried_object();
    if ($term instanceof WP_Term && $term->taxonomy === 'dm_collection') {
        return $term;
    }
    $template_id = (int) get_option('din_mockup_collection_template');
    if ($template_id && current_user_can('edit_post', $template_id) && get_queried_object_id() === $template_id) {
        $example = get_term_by('slug', 'studio', 'dm_collection');
        return $example instanceof WP_Term ? $example : null;
    }
    return null;
}

function din_mockup_cover(int $post_id): string {
    if (!$post_id) {
        return '';
    }
    // Selected Main Preview from the package, when it may be shown publicly
    // (published) or privately (current user may edit the mockup, e.g. preview).
    $main = (string) get_post_meta($post_id, '_dm_main_preview', true);
    if ($main !== '' && din_mockup_preview_candidate($post_id, $main)
        && din_mockup_preview_servable($post_id, $main)) {
        return din_mockup_preview_url($post_id, $main, 800);
    }
    return get_the_post_thumbnail_url($post_id, 'large') ?: (string) get_post_meta($post_id, '_dm_fixture_cover', true);
}

function din_mockup_detail_url(int $post_id): string {
    return get_permalink($post_id);
}

function din_mockup_collections(): array {
    $terms = get_terms([
        'taxonomy' => 'dm_collection',
        'hide_empty' => false,
    ]);
    if (is_wp_error($terms)) {
        return [];
    }
    usort($terms, static function (WP_Term $a, WP_Term $b) {
        $rank = static fn(WP_Term $term): int => (int) (get_term_meta($term->term_id, '_dm_collection_order', true) ?: PHP_INT_MAX);
        return ($rank($a) <=> $rank($b)) ?: strnatcasecmp($a->name, $b->name);
    });
    return $terms;
}

function din_mockup_latest_in_collection(int $term_id): int {
    $ids = get_posts([
        'post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids',
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
        'tax_query' => [['taxonomy' => 'dm_collection', 'field' => 'term_id', 'terms' => [$term_id], 'include_children' => false]],
    ]);
    return (int) ($ids[0] ?? 0);
}

function din_mockup_collection_cover(WP_Term $term): string {
    $cover = (string) get_term_meta($term->term_id, '_dm_cover_url', true);
    return $cover ?: din_mockup_cover(din_mockup_latest_in_collection($term->term_id));
}

function din_mockup_card(string $title, string $url, string $image, string $metadata = ''): string {
    $media = $image ? '<img src="' . esc_url($image) . '" alt="" loading="lazy" decoding="async">' : '';
    $details = $metadata !== '' ? '<span class="dm-card-meta">' . esc_html($metadata) . '</span>' : '';
    return '<article class="dm-card dm-dynamic-card"><a href="' . esc_url($url) . '">' . $media
        . '<h3>' . esc_html($title) . '</h3>' . $details . '</a></article>';
}

function din_mockup_query_text(string $key): string {
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim(sanitize_text_field(wp_unslash($value))) : '';
}

function din_mockup_selected_terms(string $key, array $choices): array {
    $raw = wp_unslash($_GET[$key] ?? []);
    $values = array_filter((array) $raw, 'is_string');
    return array_values(array_unique(array_intersect(array_map('sanitize_title', $values), array_keys($choices))));
}

function din_mockup_collection_search(WP_Term $term): string {
    $hidden = '';
    foreach (['sort', 'category', 'orientation'] as $key) {
        $value = wp_unslash($_GET[$key] ?? []);
        foreach (array_filter((array) $value, 'is_string') as $item) {
            $hidden .= '<input type="hidden" name="' . esc_attr($key . (is_array($value) ? '[]' : '')) . '" value="' . esc_attr($item) . '">';
        }
    }
    $label = 'Search in ' . $term->name;
    return '<form class="dm-search dm-live-search" action="' . esc_url(din_mockup_collection_url($term)) . '#results" method="get" role="search">' . $hidden
        . '<input type="search" name="q" aria-label="' . esc_attr($label) . '" placeholder="' . esc_attr($label) . '" value="' . esc_attr(din_mockup_query_text('q')) . '">'
        . '<button type="submit">Search</button></form>';
}

function din_mockup_collection_results(?WP_Term $term = null, string $view = 'mockups'): string {
    $query = [
        'post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => -1,
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
    ];
    $groups = ['category' => ['dm_mockup_category', 'Category'], 'orientation' => ['dm_orientation', 'Orientation']];
    if ($term) {
        $query['tax_query'] = [['taxonomy' => 'dm_collection', 'field' => 'term_id', 'terms' => [$term->term_id], 'include_children' => false]];
    } else {
        $groups = ['collection' => ['dm_collection', 'Collection']] + $groups;
        if ($view === 'featured') {
            $query['meta_key'] = '_dm_featured';
            $query['meta_value'] = '1';
        }
    }
    $posts = get_posts($query);
    $tags = [];
    if (!$term && $posts) {
        $post_tags = wp_get_object_terms(wp_list_pluck($posts, 'ID'), 'post_tag', ['fields' => 'all_with_object_id']);
        foreach (is_wp_error($post_tags) ? [] : $post_tags as $tag) {
            $tags[$tag->object_id][] = $tag->name;
        }
    }
    $choices = $assignments = [];
    foreach ($groups as $key => [$taxonomy]) {
        $choices[$key] = [];
        if ($posts) {
            $terms = wp_get_object_terms(wp_list_pluck($posts, 'ID'), $taxonomy, ['fields' => 'all_with_object_id']);
            foreach (is_wp_error($terms) ? [] : $terms as $item) {
                $choices[$key][$item->slug] = $item->name;
                $assignments[$key][$item->object_id][] = $item->slug;
            }
        }
        $selected[$key] = din_mockup_selected_terms($key, $choices[$key]);
    }
    $q = din_mockup_query_text('q');
    $has_query = $q !== '';
    $sort = $has_query && din_mockup_query_text('sort') !== 'latest' ? 'relevant' : 'latest';
    $results = [];
    foreach ($posts as $post) {
        foreach ($selected as $key => $terms) {
            if ($terms && !array_intersect($terms, $assignments[$key][$post->ID] ?? [])) {
                continue 2;
            }
        }
        $in_title = $q !== '' && mb_stripos($post->post_title, $q) !== false;
        $categories = array_map(static fn($slug) => $choices['category'][$slug], $assignments['category'][$post->ID] ?? []);
        $keywords = array_merge($categories, $tags[$post->ID] ?? [], ['PSD']);
        if (!$has_query || $in_title || mb_stripos(implode(' ', $keywords), $q) !== false) {
            $results[] = [$post, $in_title];
        }
    }
    if ($sort === 'relevant') {
        usort($results, static fn($a, $b) => ($b[1] <=> $a[1]) ?: strnatcasecmp($a[0]->post_title, $b[0]->post_title) ?: ($a[0]->ID <=> $b[0]->ID));
    }
    $total = count($results);
    $pages = max(1, (int) ceil($total / 12));
    $page = min($pages, max(1, absint(din_mockup_query_text('result_page'))));
    $url = $term ? din_mockup_collection_url($term) : din_mockup_page_url($view);
    $args = ['q' => $q, 'sort' => $has_query ? $sort : ''] + $selected;
    $with_values = static fn(array $values): array => array_filter($values, static fn($value) => $value !== '' && $value !== []);
    $link = static fn(array $new = []) => esc_url(add_query_arg($with_values(array_replace($args, $new)), $url) . '#results');
    $filters = array_filter($choices, static fn($options) => count($options) > 1);
    $heading = $term
        ? ($has_query ? 'Search results in ' . $term->name : $term->name . ' collection')
        : ($has_query ? 'Results for “' . $q . '”' : ($view === 'featured' ? 'Featured mockups' : 'Latest mockups'));
    ob_start();
    ?>
    <h2 class="dm-dynamic-heading"><?php echo esc_html($heading); ?></h2>
    <?php if ($total) : ?><p class="dm-count"><?php echo esc_html($total . ($has_query ? ($total === 1 ? ' result' : ' results') : ($total === 1 ? ' mockup' : ' mockups'))); ?></p><?php endif; ?>
    <div class="dm-controls">
        <a class="dm-pill dm-open-collections" href="#collections-panel">Collections</a>
        <?php if ($filters) : ?>
            <details class="dm-filter">
                <summary>Filters</summary>
                <form class="dm-filter-pop" action="<?php echo esc_url($url); ?>#results" method="get">
                    <h3>Filters</h3><button class="dm-x" type="button" aria-label="Close filters">×</button>
                    <?php echo din_mockup_catalog_hidden(din_mockup_catalog_route_args($url) + $with_values(array_diff_key($args, $filters))); ?>
                    <?php foreach ($filters as $key => $options) : ?>
                        <fieldset class="dm-filter-options"><legend><?php echo esc_html($groups[$key][1]); ?></legend>
                        <?php foreach ($options as $slug => $label) : ?>
                            <label><?php echo esc_html($label); ?><input type="checkbox" name="<?php echo esc_attr($key); ?>[]" value="<?php echo esc_attr($slug); ?>" <?php checked(in_array($slug, $selected[$key], true)); ?>></label>
                        <?php endforeach; ?></fieldset>
                    <?php endforeach; ?>
                    <button class="dm-apply" type="submit">Apply</button>
                </form>
            </details>
            <?php foreach ($filters as $key => $options) : ?>
                <?php if (in_array($key, ['collection', 'category', 'orientation'], true)) : ?>
                    <?php $all_label = ['collection' => 'All collections', 'category' => 'All categories', 'orientation' => 'All orientations'][$key]; ?>
                    <details class="dm-filter-picker dm-picker-<?php echo esc_attr($key); ?><?php echo $key === 'category' ? ' dm-category-picker' : ''; ?>">
                        <summary><?php echo esc_html($groups[$key][1]); ?></summary>
                        <nav class="dm-filter-menu<?php echo $key === 'category' ? ' dm-category-menu' : ''; ?>" aria-label="<?php echo esc_html($groups[$key][1]); ?>">
                            <h3><?php echo esc_html($groups[$key][1]); ?></h3>
                            <button type="button" aria-label="Close <?php echo esc_attr(strtolower($groups[$key][1])); ?>"></button>
                            <a href="<?php echo $link([$key => []]); ?>"<?php if (!$selected[$key]) echo ' aria-current="true"'; ?>><?php echo esc_html($all_label); ?></a>
                            <?php foreach ($options as $slug => $label) : ?>
                                <a href="<?php echo $link([$key => [$slug]]); ?>"<?php if (in_array($slug, $selected[$key], true)) echo ' aria-current="true"'; ?>><?php echo esc_html($label); ?></a>
                            <?php endforeach; ?>
                        </nav>
                    </details>
                    <?php continue; ?>
                <?php endif; ?>
                <button class="dm-pill dm-shortcut" type="button" data-dm-live-filter="<?php echo esc_attr($key); ?>"><?php echo esc_html($groups[$key][1]); ?></button>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($q !== '') : ?>
            <a class="dm-pill dm-sort" href="<?php echo $link(['sort' => $sort === 'latest' ? 'relevant' : 'latest']); ?>"><?php echo $sort === 'latest' ? 'Sort by most relevant' : 'Sort by latest'; ?></a>
        <?php endif; ?>
    </div>
    <?php if (array_filter($selected)) : ?>
    <div class="dm-chips">
        <?php foreach ($selected as $key => $terms) : foreach ($terms as $slug) : ?>
            <span class="dm-chip"><span class="dm-chip-label"><?php echo esc_html($choices[$key][$slug]); ?></span><a class="dm-chip-remove" href="<?php echo $link([$key => array_values(array_diff($terms, [$slug]))]); ?>" aria-label="<?php echo esc_attr('Remove ' . $choices[$key][$slug] . ' filter'); ?>">×</a></span>
        <?php endforeach; endforeach; ?>
        <a class="dm-clear" href="<?php echo $link(array_fill_keys(array_keys($selected), [])); ?>">Clear all</a>
    </div>
    <?php endif; ?>
    <?php if (!$total) : ?>
        <?php $empty = $term ? 'No mockups in this collection yet.' : ($view === 'featured' ? 'No featured mockups yet.' : 'No mockups yet.'); ?>
        <p class="dm-status"><?php echo $has_query || array_filter($selected) ? 'No mockups found' : esc_html($empty); ?>
        <a href="<?php echo esc_url(din_mockup_page_url($term ? 'collections' : 'mockups')); ?>"><?php echo $term ? 'Browse all collections' : 'Browse all mockups'; ?></a></p>
    <?php else : ?>
        <div class="dm-grid dm-dynamic-grid">
        <?php foreach (array_slice($results, ($page - 1) * 12, 12) as [$post]) : ?>
            <?php echo din_mockup_asset_card($post); ?>
        <?php endforeach; ?>
        </div>
        <?php if ($pages > 1) : ?>
        <nav class="dm-collection-pagination" aria-label="Pagination">
            <?php if ($page > 1) : ?><a href="<?php echo $link(['result_page' => $page - 1]); ?>" aria-label="Previous page">‹</a><?php endif; ?>
            <span><?php echo esc_html('Page ' . $page . ' of ' . $pages); ?></span>
            <?php if ($page < $pages) : ?><a href="<?php echo $link(['result_page' => $page + 1]); ?>" aria-label="Next page">›</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}

function din_mockup_collection_sidebar(?WP_Term $current, string $view = ''): string {
    $close = '<a class="dm-sidebar-close" href="#results" aria-label="Close collections"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg></a>';
    $html = '<nav aria-label="Collections">' . $close . '<div><p>Browse</p>';
    foreach (['featured' => 'Featured', 'mockups' => 'Latest uploads'] as $slug => $label) {
        $html .= '<a href="' . esc_url(din_mockup_page_url($slug)) . '"' . ($view === $slug ? ' aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
    }
    $html .= '</div><div><p>Collections</p>';
    foreach (din_mockup_collections() as $item) {
        $html .= '<a href="' . esc_url(din_mockup_collection_url($item)) . '"' . ($item->term_id === $current?->term_id ? ' aria-current="page"' : '') . '>' . esc_html($item->name) . '</a>';
    }
    $html .= '</div><div><p>Resources</p>';
    foreach (['license' => 'License', 'help' => 'Help', 'contact' => 'Contact'] as $slug => $label) {
        $html .= '<a href="' . esc_url(din_mockup_page_url($slug)) . '">' . esc_html($label) . '</a>';
    }
    return $html . '</div></nav>';
}

add_shortcode('dm_collection', static function ($attributes): string {
    $part = shortcode_atts(['part' => 'title'], $attributes)['part'];
    $term = din_mockup_current_collection();
    if ($part === 'directory') {
        $cards = '';
        foreach (din_mockup_collections() as $item) {
            $cards .= din_mockup_card($item->name, din_mockup_collection_url($item), din_mockup_collection_cover($item));
        }
        return '<div class="dm-grid dm-dynamic-grid">' . $cards . '</div>';
    }
    if (!$term) {
        return '';
    }
    if ($part === 'title') {
        return '<h1 class="elementor-heading-title">' . esc_html($term->name . ' mockups') . '</h1>';
    }
    if ($part === 'description') {
        return $term->description ? '<p class="dm-live-description">' . esc_html($term->description) . '</p>' : '';
    }
    if ($part === 'banner') {
        $image = din_mockup_collection_cover($term);
        if ($image === '') {
            return '';
        }
        return '<style>.dm-page .dm-collection-hero{background-image:linear-gradient(90deg,#13171fcc,#13171f87),url("' . esc_url($image) . '")}'
            // Small screens: let the banner fill the whole hero and use light text, so the title stays readable.
            . '@media (max-width:767px){.dm-page .dm-collection-hero.e-con{background-size:cover;background-position:center;padding-top:120px;padding-bottom:28px}'
            . '.dm-page .dm-collection-hero,.dm-page .dm-collection-hero h1,.dm-page .dm-collection-hero .dm-crumb,.dm-page .dm-collection-hero .dm-crumb a,.dm-page .dm-collection-hero .elementor-widget-text-editor{color:#fff}}</style>';
    }
    if ($part === 'breadcrumb') {
        $directory = esc_url(din_mockup_page_url('collections'));
        return '<nav class="dm-crumb" aria-label="Breadcrumb"><span class="dm-crumb-desktop"><a href="' . esc_url(din_mockup_page_url('home')) . '">Home</a> / <a href="' . $directory . '">All Collections</a> / <span aria-current="page">' . esc_html($term->name) . '</span></span><a class="dm-crumb-mobile" href="' . $directory . '">‹ All Collections</a></nav>';
    }
    if ($part === 'results') {
        return din_mockup_collection_results($term);
    }
    if ($part === 'search') {
        return din_mockup_collection_search($term);
    }
    if ($part === 'sidebar') {
        return din_mockup_collection_sidebar($term);
    }
    if ($part === 'recommendations') {
        $cards = '';
        $posts = get_posts([
            'post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => 3,
            'tax_query' => [['taxonomy' => 'dm_collection', 'terms' => [$term->term_id], 'operator' => 'NOT IN']],
        ]);
        foreach ($posts as $post) {
            $cards .= din_mockup_asset_card($post);
        }
        return $cards ? '<div class="dm-grid dm-dynamic-grid">' . $cards . '</div>' : '';
    }
    return '';
});

function din_mockup_current_mockup(): ?WP_Post
{
    $post = $GLOBALS['din_mockup_rendered_mockup'] ?? get_queried_object();
    if ($post instanceof WP_Post && $post->post_type === 'dm_mockup') {
        return $post;
    }
    $template_id = (int) get_option('din_mockup_detail_template');
    if ($template_id && current_user_can('edit_post', $template_id) && get_queried_object_id() === $template_id) {
        $posts = get_posts(['post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC']);
        return $posts[0] ?? null;
    }
    return null;
}

function din_mockup_gallery_images(WP_Post $post): array
{
    // Package-selected previews take over once a Main Preview is chosen:
    // Main first, then the gallery picks in the manager's order. Only images
    // the endpoint may serve are listed (published, or private edit preview).
    $main = (string) get_post_meta($post->ID, '_dm_main_preview', true);
    $gallery_files = din_mockup_selected_gallery_files($post->ID);
    if ($main !== '' || $gallery_files) {
        $images = [];
        foreach (array_merge($main !== '' ? [$main] : [], $gallery_files) as $file) {
            if (din_mockup_preview_candidate($post->ID, $file) && din_mockup_preview_servable($post->ID, $file)) {
                $url = din_mockup_preview_url($post->ID, $file, 1600);
                if (!in_array($url, $images, true)) {
                    $images[] = $url;
                }
            }
        }
        if ($images) {
            return $images;
        }
    }
    $images = [];
    $cover = din_mockup_cover($post->ID);
    if ($cover !== '') {
        $images[] = $cover;
    }
    $extra = trim((string) get_post_meta($post->ID, '_dm_gallery', true));
    if ($extra !== '') {
        foreach (preg_split('/[\s,]+/', $extra) ?: [] as $url) {
            if ($url !== '' && !in_array($url, $images, true)) {
                $images[] = $url;
            }
        }
    }
    return $images;
}

function din_mockup_detail_recommendations(WP_Post $post): string
{
    $found = [];
    $seen = [$post->ID => true];
    $collect = static function (array $args) use (&$found, &$seen, $post): void {
        foreach (get_posts($args) as $item) {
            if (!isset($seen[$item->ID])) {
                $seen[$item->ID] = true;
                $found[] = $item;
            }
            if (count($found) >= 3) {
                return;
            }
        }
    };
    $base = ['post_type' => 'dm_mockup', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => [$post->ID], 'orderby' => 'date', 'order' => 'DESC'];
    $categories = wp_get_object_terms($post->ID, 'dm_mockup_category', ['fields' => 'ids']);
    if (!is_wp_error($categories) && $categories) {
        $collect(array_merge($base, ['tax_query' => [['taxonomy' => 'dm_mockup_category', 'terms' => $categories]]]));
    }
    if (count($found) < 3) {
        $collections = wp_get_object_terms($post->ID, 'dm_collection', ['fields' => 'ids']);
        if (!is_wp_error($collections) && $collections) {
            $collect(array_merge($base, ['tax_query' => [['taxonomy' => 'dm_collection', 'terms' => $collections]]]));
        }
    }
    $cards = '';
    foreach (array_slice($found, 0, 3) as $item) {
        $cards .= din_mockup_asset_card($item);
    }
    return $cards !== '' ? '<h2 class="dm-detail-more-title">More similar mockups</h2><div class="dm-grid dm-dynamic-grid dm-detail-recommendations">' . $cards . '</div>' : '';
}

add_shortcode('dm_detail', static function ($attributes): string {
    $part = shortcode_atts(['part' => 'title_specs'], $attributes)['part'];
    // Withdrawn / unknown mockup state (see template_include): only a
    // breadcrumb and the prescribed message are shown; no gallery,
    // download, description, or recommendations leak through.
    $unavailable = $GLOBALS['din_mockup_unavailable'] ?? '';
    if ($unavailable === 'withdrawn' || $unavailable === 'unknown') {
        $mockups_url = esc_url(din_mockup_page_url('mockups'));
        if ($part === 'breadcrumb') {
            return '<nav class="dm-crumb" aria-label="Breadcrumb"><span class="dm-crumb-desktop"><a href="'
                . esc_url(din_mockup_page_url('home')) . '">Home</a> / <a href="' . $mockups_url
                . '">Mockups</a></span><a class="dm-crumb-mobile" href="' . $mockups_url . '">‹ Mockups</a></nav>';
        }
        if ($part === 'title_specs') {
            $message = $unavailable === 'withdrawn'
                ? 'This mockup is no longer available.'
                : 'Mockup not found.';
            return '<h1 class="elementor-heading-title">' . esc_html($message) . '</h1>'
                . '<p><a href="' . $mockups_url . '">Browse mockups</a></p>';
        }
        return '';
    }
    $post = din_mockup_current_mockup();
    if (!$post) {
        return '';
    }
    if ($part === 'breadcrumb') {
        $collections = wp_get_object_terms($post->ID, 'dm_collection');
        $collection = (!is_wp_error($collections) && $collections) ? $collections[0] : null;
        $directory = esc_url(din_mockup_page_url('collections'));
        $html = '<nav class="dm-crumb" aria-label="Breadcrumb"><span class="dm-crumb-desktop"><a href="' . esc_url(din_mockup_page_url('home')) . '">Home</a>';
        if ($collection instanceof WP_Term) {
            $html .= ' / <a href="' . esc_url(din_mockup_collection_url($collection)) . '">' . esc_html($collection->name) . '</a>';
        }
        $html .= ' / <span aria-current="page">' . esc_html(get_the_title($post)) . '</span></span>';
        if ($collection instanceof WP_Term) {
            $html .= '<a class="dm-crumb-mobile" href="' . esc_url(din_mockup_collection_url($collection)) . '">‹ ' . esc_html($collection->name) . '</a>';
        }
        return $html . '</nav>';
    }
    if ($part === 'gallery') {
        $images = din_mockup_gallery_images($post);
        if (!$images) {
            return '<p class="dm-detail-no-preview">Preview unavailable</p>';
        }
        // Alt text per image (package selection) aligned with the servable
        // files, in the same order din_mockup_gallery_images() emits them.
        $main_file = (string) get_post_meta($post->ID, '_dm_main_preview', true);
        $alt_map = din_mockup_preview_alts($post->ID);
        $files = [];
        foreach (array_merge($main_file !== '' ? [$main_file] : [], din_mockup_selected_gallery_files($post->ID)) as $file) {
            if (din_mockup_preview_candidate($post->ID, $file) && din_mockup_preview_servable($post->ID, $file)
                && !in_array($file, $files, true)) {
                $files[] = $file;
            }
        }
        $alts = [];
        foreach ($images as $i => $image) {
            $alts[$i] = $files[$i] ?? '';
        }
        $alt_of = static function (int $i) use ($alts, $alt_map, $post): string {
            $file = $alts[$i] ?? '';
            return ($file !== '' && ($alt_map[$file] ?? '') !== '') ? $alt_map[$file]
                : ((string) get_post_meta($post->ID, '_dm_main_alt', true) ?: get_the_title($post));
        };
        $ratio = '';
        $first_candidate = $files[0] ?? '';
        $record = $first_candidate !== '' ? din_mockup_preview_candidate($post->ID, $first_candidate) : null;
        if ($record && (int) ($record['w'] ?? 0) > 0 && (int) ($record['h'] ?? 0) > 0) {
            $ratio = ' style="aspect-ratio:' . (int) $record['w'] . '/' . (int) $record['h'] . '"';
        } else {
            $uploads = wp_upload_dir();
            $local = str_replace($uploads['baseurl'], $uploads['basedir'], $images[0]);
            if (is_file($local)) {
                $size = @getimagesize($local);
                if ($size && $size[0] > 0 && $size[1] > 0) {
                    $ratio = ' style="aspect-ratio:' . (int) $size[0] . '/' . (int) $size[1] . '"';
                }
            }
        }
        $html = '<div class="dm-detail-gallery-main"' . $ratio . '><img src="' . esc_url($images[0]) . '" alt="' . esc_attr($alt_of(0)) . '"><button type="button" class="dm-view-full" aria-label="View full image" title="View full image"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/></svg></button></div>';
        if (count($images) > 1) {
            $html .= '<div class="dm-detail-thumbs-wrap"><button type="button" class="dm-thumbs-prev" aria-label="Scroll thumbnails back" hidden>‹</button><div class="dm-detail-thumbs">';
            foreach ($images as $index => $image) {
                $html .= '<button type="button" aria-pressed="' . ($index === 0 ? 'true' : 'false') . '" data-full="' . esc_url($image) . '" data-alt="' . esc_attr($alt_of($index)) . '"><img src="' . esc_url($image) . '" alt="" loading="lazy"></button>';
            }
            $html .= '</div><button type="button" class="dm-thumbs-next" aria-label="Scroll thumbnails forward" hidden>›</button></div>';
        }
        $html .= '<script>(function(){var g=document.currentScript.closest(".dm-detail-gallery");if(!g)return;var strip=g.querySelector(".dm-detail-thumbs"),prev=g.querySelector(".dm-thumbs-prev"),next=g.querySelector(".dm-thumbs-next"),main=g.querySelector(".dm-detail-gallery-main img"),failed=[];function upd(){if(!strip)return;var o=strip.scrollWidth>strip.clientWidth+4;if(prev)prev.hidden=!o;if(next)next.hidden=!o;}upd();window.addEventListener("resize",upd);if(prev)prev.addEventListener("click",function(){strip.scrollBy({left:-strip.clientWidth*.8});});if(next)next.addEventListener("click",function(){strip.scrollBy({left:strip.clientWidth*.8});});function show(b){if(main){main.src=b.getAttribute("data-full");main.alt=b.getAttribute("data-alt")||"";}if(strip){strip.querySelectorAll("button").forEach(function(x){x.setAttribute("aria-pressed","false");});b.setAttribute("aria-pressed","true");var s=strip.getBoundingClientRect(),r=b.getBoundingClientRect();if(r.left<s.left)strip.scrollLeft-=s.left-r.left;else if(r.right>s.right)strip.scrollLeft+=r.right-s.right;}}if(main)main.addEventListener("error",function(){var src=main.getAttribute("src");if(failed.indexOf(src)<0)failed.push(src);var btns=strip?Array.prototype.slice.call(strip.querySelectorAll("button")):[];var nextBtn=btns.filter(function(b){return failed.indexOf(b.getAttribute("data-full"))<0;})[0];if(nextBtn&&nextBtn.getAttribute("data-full")!==src){show(nextBtn);}else{var f=main.closest(".dm-detail-gallery-main");if(f)f.innerHTML="<p class=\\"dm-detail-no-preview\\">Preview unavailable</p>";}});if(strip)strip.querySelectorAll("button").forEach(function(b){b.addEventListener("click",function(){show(b);});});})();</script>';
        return '<div class="dm-detail-gallery">' . $html . '</div>';
    }
    if ($part === 'title_specs') {
        return '<h1 class="elementor-heading-title">' . esc_html(get_the_title($post)) . '</h1>'
            . '<p class="dm-detail-meta">' . esc_html(din_mockup_meta_line($post)) . '</p>';
    }
    if ($part === 'license_download') {
        $legacy = trim((string) get_post_meta($post->ID, '_dm_download_url', true));
        $full = trim((string) get_post_meta($post->ID, '_dm_full_version_url', true));
        $help = esc_url(din_mockup_page_url('help') . '#troubleshooting');
        $icon = static fn(string $file): string => '<span class="dm-icon" aria-hidden="true" style="--icon:url(' . esc_url(plugins_url('icons/' . $file, __FILE__)) . ')"></span>';
        $label = '<span class="dm-download-label">Download PSD</span>' . $icon('lucide-download.svg');

        // File information (Figma: "File information").
        $psd_count = (int) get_post_meta($post->ID, '_dm_psd_count', true);
        $dimensions = trim((string) get_post_meta($post->ID, '_dm_dimensions', true));
        $files = $psd_count > 0 ? ' · ' . ($psd_count === 1 ? '1 PSD file' : $psd_count . ' PSD files') : '';
        $html = '<section class="dm-detail-section dm-detail-fileinfo" aria-labelledby="dm-file-info"><h2 id="dm-file-info">File information</h2>'
            . '<p>PSD' . esc_html($files) . '</p>'
            . ($dimensions !== '' ? '<p>' . esc_html($dimensions) . '</p>' : '') . '</section>';

        // Usage license (Figma: "Usage license").
        $html .= '<section class="dm-detail-section dm-detail-license" aria-labelledby="dm-usage-license"><h2 id="dm-usage-license">Usage license</h2>'
            . '<p>Review the asset terms before using the file in a project.</p>'
            . '<a class="dm-license-link" href="' . esc_url(din_mockup_page_url('license')) . '">View license <span aria-hidden="true">→</span></a></section>';

        // Actions: primary download plus optional secondary "Full Version".
        $html .= '<div class="dm-detail-actions">';
        if (din_mockup_package_path($post->ID) !== '') {
            $html .= '<a class="dm-download" href="' . esc_url(din_mockup_package_download_url($post->ID)) . '" data-dm-download>' . $label . '</a>';
        } elseif ($legacy !== '') {
            $html .= '<a class="dm-download" href="' . esc_url($legacy) . '">' . $label . '</a>';
        } else {
            $html .= '<button type="button" class="dm-download" disabled>' . $label . '</button>';
        }
        if ($full !== '') {
            $external = parse_url($full, PHP_URL_HOST) && parse_url($full, PHP_URL_HOST) !== parse_url(home_url(), PHP_URL_HOST);
            $html .= '<a class="dm-full-version" href="' . esc_url($full) . '"' . ($external ? ' target="_blank" rel="noopener"' : '') . '>Full Version' . $icon('lucide-external-link.svg') . ($external ? '<span class="dm-sr-only"> (opens in a new tab)</span>' : '') . '</a>';
        }
        $html .= '</div>';
        $html .= '<p class="dm-download-note">For Photoshop. The browser handles the download.</p>';
        if (din_mockup_package_path($post->ID) !== '') {
            $html .= '<p class="dm-download-error" hidden>We couldn’t start the download. Please try again. <a href="' . $help . '">Get help</a></p>';
        } elseif ($legacy === '') {
            $html .= '<p class="dm-download-unavailable">This file is currently unavailable. <a href="' . $help . '">Get help</a></p>';
        }
        $html .= '<script>(function(){var a=document.querySelector("[data-dm-download]");if(!a||a.dataset.dmBound)return;a.dataset.dmBound="1";var box=a.closest(".dm-detail-download"),err=box?box.querySelector(".dm-download-error"):null,lab=a.querySelector(".dm-download-label");function restore(){a.removeAttribute("aria-disabled");a.classList.remove("is-disabled");lab.textContent="Download PSD";}a.addEventListener("click",function(e){e.preventDefault();if(a.hasAttribute("aria-disabled"))return;if(err)err.hidden=true;a.setAttribute("aria-disabled","true");a.classList.add("is-disabled");lab.textContent="Preparing download…";var url=a.getAttribute("href");fetch(url,{method:"HEAD",credentials:"same-origin"}).then(function(r){if(!r.ok)throw new Error(r.status);window.location.href=url;setTimeout(restore,1500);}).catch(function(){restore();if(err)err.hidden=false;});});window.addEventListener("pageshow",restore);})();</script>';
        return '<div class="dm-detail-download">' . $html . '</div>';
    }
    if ($part === 'description') {
        $content = trim($post->post_content);
        $html = $content !== '' ? apply_filters('the_content', $content) : wpautop(esc_html(get_the_excerpt($post)));
        return trim(wp_strip_all_tags($html)) !== '' ? '<div class="dm-detail-description">' . $html . '</div>' : '';
    }
    if ($part === 'recommendations') {
        return din_mockup_detail_recommendations($post);
    }
    return '';
});

/* -------------------------------------------------------------------------
 * Download package: private ZIP storage, validation, and delivery.
 * A published mockup's package is one ZIP with >=1 valid PSD and >=1 cover
 * image. Replacement is atomic: the new file is validated and renamed into
 * place before any meta changes; a failed check keeps the live package.
 * ---------------------------------------------------------------------- */

function din_mockup_package_dir(): string {
    $uploads = wp_upload_dir();
    $dir = $uploads['basedir'] . '/dm-packages';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
        file_put_contents($dir . '/index.html', '');
        file_put_contents($dir . '/.htaccess', "Deny from all\n");
    }
    return $dir;
}

function din_mockup_package_path(int $post_id): string {
    $file = basename((string) get_post_meta($post_id, '_dm_package_file', true));
    if ($file === '') {
        return '';
    }
    $path = din_mockup_package_dir() . '/' . $file;
    return is_file($path) ? $path : '';
}

function din_mockup_package_download_url(int $post_id): string {
    return admin_url('admin-post.php?action=dm_download&post_id=' . $post_id);
}

/* -------------------------------------------------------------------------
 * Package previews: candidate images extracted from the ZIP are kept in a
 * private directory (direct web access denied) and served through the
 * dm_preview endpoint, which only exposes *selected* images of published
 * mockups (or any selected image to a user who may edit the mockup).
 * Withdrawal therefore blocks preview URLs as well as the download URL.
 * ---------------------------------------------------------------------- */

function din_mockup_preview_dir(int $post_id): string {
    return din_mockup_package_dir() . '/previews/' . $post_id;
}

function din_mockup_delete_dir(string $dir): void {
    $base = realpath(din_mockup_package_dir() . '/previews');
    $real = realpath($dir);
    if ($base === false || $real === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($real, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($real);
}

/** Candidate records: list of ['entry','file','w','h','bytes']. Legacy comma lists are tolerated. */
function din_mockup_preview_candidates(int $post_id): array {
    $raw = (string) get_post_meta($post_id, '_dm_cover_candidates', true);
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return array_values(array_filter($decoded, static fn($r) => is_array($r) && isset($r['entry'], $r['file'])));
    }
    return array_map(static fn(string $entry) => ['entry' => $entry, 'file' => '', 'w' => 0, 'h' => 0, 'bytes' => 0],
        array_filter(array_map('trim', explode(',', $raw))));
}

function din_mockup_preview_candidate(int $post_id, string $file): ?array {
    foreach (din_mockup_preview_candidates($post_id) as $candidate) {
        if (($candidate['file'] ?? '') === $file && $file !== '') {
            return $candidate;
        }
    }
    return null;
}

function din_mockup_selected_gallery_files(int $post_id): array {
    $raw = (string) get_post_meta($post_id, '_dm_gallery_files', true);
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
}

function din_mockup_preview_alts(int $post_id): array {
    $raw = (string) get_post_meta($post_id, '_dm_preview_alts', true);
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    return is_array($decoded) ? $decoded : [];
}

function din_mockup_preview_servable(int $post_id, string $file): bool {
    // Editors see every candidate so they can choose; visitors only the
    // selected previews of a published mockup.
    if (current_user_can('edit_post', $post_id)) {
        return true;
    }
    $selected = array_merge(
        [(string) get_post_meta($post_id, '_dm_main_preview', true)],
        din_mockup_selected_gallery_files($post_id)
    );
    if (!in_array($file, $selected, true)) {
        return false;
    }
    return get_post_status($post_id) === 'publish';
}

function din_mockup_preview_variant_file(string $file, int $width): string {
    if ($width <= 0) {
        return $file;
    }
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $base = $ext !== '' ? substr($file, 0, -strlen($ext) - 1) : $file;
    return $base . '-' . $width . ($ext !== '' ? '.' . $ext : '');
}

function din_mockup_preview_url(int $post_id, string $file, int $width = 0): string {
    $url = admin_url('admin-post.php?action=dm_preview&post_id=' . $post_id . '&f=' . rawurlencode($file));
    return $width > 0 ? $url . '&v=' . $width : $url;
}

function din_mockup_preview_path(int $post_id, string $file, int $width = 0): string {
    $name = basename(din_mockup_preview_variant_file($file, $width));
    $path = din_mockup_preview_dir($post_id) . '/' . $name;
    if (is_file($path)) {
        return $path;
    }
    $fallback = din_mockup_preview_dir($post_id) . '/' . basename($file);
    return is_file($fallback) ? $fallback : '';
}

/**
 * Extract validated cover entries from a ZIP into the private preview dir,
 * generating 1600px/800px variants where possible, and swap the new set in.
 * @return array|WP_Error candidate records on success
 */
function din_mockup_extract_candidates(int $post_id, string $zip_path, array $entries) {
    $zip = new ZipArchive();
    if ($zip->open($zip_path) !== true) {
        return new WP_Error('dm_preview_zip', 'The package ZIP could not be opened for preview extraction.');
    }
    $parent = din_mockup_package_dir() . '/previews';
    wp_mkdir_p($parent);
    file_put_contents($parent . '/index.html', '');
    file_put_contents($parent . '/.htaccess', "Deny from all\n");
    $tmp = $parent . '/.tmp-' . $post_id . '-' . wp_generate_password(8, false, false);
    wp_mkdir_p($tmp);
    $records = [];
    foreach (array_values($entries) as $i => $entry) {
        $stream = $zip->getStream($entry);
        if (!$stream) {
            continue;
        }
        $name = $i . '-' . sanitize_file_name(basename($entry));
        $target = $tmp . '/' . $name;
        $out = fopen($target, 'wb');
        if (!$out) {
            fclose($stream);
            continue;
        }
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);
        $size = @getimagesize($target);
        $records[] = [
            'entry' => $entry,
            'file' => $name,
            'w' => $size ? (int) $size[0] : 0,
            'h' => $size ? (int) $size[1] : 0,
            'bytes' => (int) filesize($target),
        ];
        if ($size) {
            foreach ([1600, 800] as $width) {
                if ($size[0] <= $width) {
                    continue;
                }
                $editor = wp_get_image_editor($target);
                if (is_wp_error($editor)) {
                    break;
                }
                $scale = min(1, $width / (int) $size[0]);
                $editor->resize(max(1, (int) floor($size[0] * $scale)), max(1, (int) floor($size[1] * $scale)), false);
                $editor->save($tmp . '/' . din_mockup_preview_variant_file($name, $width));
            }
        }
    }
    $zip->close();
    if (!$records) {
        din_mockup_delete_dir($tmp);
        return new WP_Error('dm_preview_none', 'No usable cover image could be extracted from the ZIP.');
    }
    $dir = din_mockup_preview_dir($post_id);
    if (is_dir($dir)) {
        din_mockup_delete_dir($dir);
    }
    if (!rename($tmp, $dir)) {
        din_mockup_delete_dir($tmp);
        return new WP_Error('dm_preview_store', 'Preview images could not be saved.');
    }
    return $records;
}

/**
 * Candidates for the stored package, extracting them first if this package
 * predates preview extraction. Returns candidate records ([] when none).
 */
function din_mockup_ensure_candidates(int $post_id): array {
    $candidates = din_mockup_preview_candidates($post_id);
    $path = din_mockup_package_path($post_id);
    if ($path === '') {
        return [];
    }
    $needs = $candidates === [];
    if (!$needs) {
        foreach ($candidates as $candidate) {
            if (($candidate['file'] ?? '') === '' || !is_file(din_mockup_preview_dir($post_id) . '/' . basename($candidate['file']))) {
                $needs = true;
                break;
            }
        }
    }
    if (!$needs) {
        return $candidates;
    }
    $check = din_mockup_validate_package($path);
    if (!$check['ok']) {
        return $candidates;
    }
    $extracted = din_mockup_extract_candidates($post_id, $path, $check['covers']);
    if (is_wp_error($extracted)) {
        return $candidates;
    }
    update_post_meta($post_id, '_dm_cover_candidates', wp_json_encode($extracted));
    return $extracted;
}

/** Previous selection keyed by ZIP entry path, for remapping after a package swap. */
function din_mockup_capture_selection(int $post_id): array {
    $by_file = [];
    foreach (din_mockup_preview_candidates($post_id) as $candidate) {
        if (($candidate['file'] ?? '') !== '') {
            $by_file[$candidate['file']] = $candidate['entry'];
        }
    }
    $alts = din_mockup_preview_alts($post_id);
    $entry_alts = [];
    foreach ($by_file as $file => $entry) {
        if (isset($alts[$file]) && $alts[$file] !== '') {
            $entry_alts[$entry] = $alts[$file];
        }
    }
    $main_file = (string) get_post_meta($post_id, '_dm_main_preview', true);
    return [
        'main_entry' => $by_file[$main_file] ?? '',
        'gallery_entries' => array_values(array_filter(array_map(
            static fn(string $f) => $by_file[$f] ?? '', din_mockup_selected_gallery_files($post_id)))),
        'alts' => $entry_alts,
    ];
}

/** Restore a captured selection onto fresh candidate records (by ZIP entry path). */
function din_mockup_restore_selection(int $post_id, array $selection, array $candidates): void {
    $by_entry = [];
    foreach ($candidates as $candidate) {
        $by_entry[$candidate['entry']] = $candidate['file'];
    }
    $main_entry = $selection['main_entry'] ?? '';
    if ($main_entry === '' || !isset($by_entry[$main_entry])) {
        delete_post_meta($post_id, '_dm_main_preview');
        delete_post_meta($post_id, '_dm_gallery_files');
        delete_post_meta($post_id, '_dm_preview_alts');
        delete_post_meta($post_id, '_dm_main_alt');
        return;
    }
    $main_file = $by_entry[$main_entry];
    $gallery_files = [];
    foreach ($selection['gallery_entries'] ?? [] as $entry) {
        if (isset($by_entry[$entry]) && $by_entry[$entry] !== $main_file) {
            $gallery_files[] = $by_entry[$entry];
        }
    }
    $alts = [];
    foreach (array_merge([$main_file], $gallery_files) as $file) {
        $entry = array_search($file, $by_entry, true);
        if ($entry !== false && isset($selection['alts'][$entry])) {
            $alts[$file] = $selection['alts'][$entry];
        }
    }
    update_post_meta($post_id, '_dm_main_preview', $main_file);
    update_post_meta($post_id, '_dm_gallery_files', wp_json_encode($gallery_files));
    update_post_meta($post_id, '_dm_preview_alts', wp_json_encode($alts));
    update_post_meta($post_id, '_dm_main_alt', $alts[$main_file] ?? '');
}

/**
 * Save the manager's preview choice. Indexes refer to the candidate list order.
 * Alt text is required for the Main Preview and every gallery pick.
 * @param int[] $gallery_indexes gallery picks in display order
 * @param array<int,string> $alts alt text by candidate index
 * @return array|WP_Error saved selection summary ['main'=>file,'gallery'=>files...]
 */
function din_mockup_save_preview_selection(int $post_id, int $main_index, array $gallery_indexes, array $alts) {
    $candidates = din_mockup_ensure_candidates($post_id);
    if (!isset($candidates[$main_index])) {
        return new WP_Error('dm_preview_main', 'Choose a Main Preview image from the package.');
    }
    $gallery = [];
    foreach ($gallery_indexes as $index) {
        $index = (int) $index;
        if (!isset($candidates[$index])) {
            return new WP_Error('dm_preview_gallery', 'A gallery choice is not part of this package.');
        }
        if ($index !== $main_index && !in_array($index, $gallery, true)) {
            $gallery[] = $index;
        }
    }
    $alt_map = [];
    foreach (array_merge([$main_index], $gallery) as $index) {
        $alt = trim((string) ($alts[$index] ?? ''));
        if ($alt === '') {
            return new WP_Error('dm_preview_alt', 'Alt text is required for every selected preview image (' . $candidates[$index]['entry'] . ').');
        }
        $alt_map[$candidates[$index]['file']] = $alt;
    }
    $gallery_files = array_map(static fn(int $i) => $candidates[$i]['file'], $gallery);
    update_post_meta($post_id, '_dm_main_preview', $candidates[$main_index]['file']);
    update_post_meta($post_id, '_dm_gallery_files', wp_json_encode($gallery_files));
    update_post_meta($post_id, '_dm_preview_alts', wp_json_encode($alt_map));
    update_post_meta($post_id, '_dm_main_alt', $alt_map[$candidates[$main_index]['file']]);
    return ['main' => $candidates[$main_index]['file'], 'gallery' => $gallery_files];
}

/* Contact form (MetForm): server-side required/format validation.
 * MetForm's own server validation only checks length/expression/range;
 * required-empty and email format are client-side only. FR-08 requires
 * server validation, so enforce it for our contact form via the
 * mf_after_validation_check filter MetForm provides. */
add_filter('mf_after_validation_check', static function (array $check): array {
    $form_data = $check['form_data'] ?? [];
    $form_id = (int) get_option('din_mockup_contact_form_id', 0);
    if (!$form_id || (int) ($form_data['id'] ?? 0) !== $form_id) {
        return $check;
    }
    $email = trim((string) ($form_data['email'] ?? ''));
    $message = trim((string) ($form_data['message'] ?? ''));
    if ($email === '') {
        $check = ['is_valid' => false, 'form_data' => $form_data, 'message' => 'Please enter your email address.'];
    } elseif (!is_email($email)) {
        $check = ['is_valid' => false, 'form_data' => $form_data, 'message' => 'Please enter a valid email address.'];
    } elseif ($message === '') {
        $check = ['is_valid' => false, 'form_data' => $form_data, 'message' => 'Please enter your message.'];
    }
    return $check;
});

/* Contact page: prefill the MetForm "Mockup link" field from ?mockup=…
 * (MetForm's native get-from-URL option is Pro-only, so glue it here.) */
add_action('wp_footer', static function () {
    if (!is_page() || get_post_field('post_name', get_queried_object_id()) !== 'contact') {
        return;
    }
    echo '<script>(function(){var p=new URLSearchParams(location.search).get("mockup");if(!p)return;var tries=0;var iv=setInterval(function(){var i=document.querySelector("input[name=mockup_link]");if(i){var set=Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype,"value").set;set.call(i,p);i.dispatchEvent(new Event("input",{bubbles:true}));i.dispatchEvent(new Event("change",{bubbles:true}));clearInterval(iv);}else if(++tries>60){clearInterval(iv);}},200);})();</script>';
});

add_action('admin_post_dm_preview', static function () {
    din_mockup_serve_preview();
});
add_action('admin_post_nopriv_dm_preview', static function () {
    din_mockup_serve_preview();
});

function din_mockup_serve_preview(): void {
    $id = absint($_GET['post_id'] ?? 0);
    $file = basename(rawurldecode((string) ($_GET['f'] ?? '')));
    $width = absint($_GET['v'] ?? 0);
    $path = $id && $file !== '' ? din_mockup_preview_path($id, $file, $width) : '';
    if ($path === '' || !din_mockup_preview_candidate($id, $file) || !din_mockup_preview_servable($id, $file)) {
        status_header(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Preview unavailable.';
        exit;
    }
    $info = @getimagesize($path);
    $mime = $info['mime'] ?? (match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
        'png' => 'image/png',
        'webp' => 'image/webp',
        default => 'image/jpeg',
    });
    header('Content-Type: ' . ($mime ?: 'image/jpeg'));
    header('Content-Length: ' . filesize($path));
    header('X-Robots-Tag: noindex');
    header(get_post_status($id) === 'publish' ? 'Cache-Control: public, max-age=3600' : 'Cache-Control: private, no-store');
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        exit;
    }
    readfile($path);
    exit;
}

/** Parse and validate the 26-byte PSD header. Returns [width,height] or null. */
function din_mockup_psd_info(string $head): ?array {
    if (strlen($head) < 26 || substr($head, 0, 4) !== '8BPS') {
        return null;
    }
    $version = unpack('n', substr($head, 4, 2))[1];
    $channels = unpack('n', substr($head, 12, 2))[1];
    $height = unpack('N', substr($head, 14, 4))[1];
    $width = unpack('N', substr($head, 18, 4))[1];
    $depth = unpack('n', substr($head, 22, 2))[1];
    $mode = unpack('n', substr($head, 24, 2))[1];
    if ($version !== 1 || $channels < 1 || $channels > 56 || $width < 1 || $height < 1
        || !in_array($depth, [1, 8, 16], true) || $mode > 12) {
        return null;
    }
    return [$width, $height];
}

function din_mockup_cover_signature_ok(string $ext, string $head, int $size): bool {
    if ($size < 8) {
        return false;
    }
    return match ($ext) {
        'jpg', 'jpeg' => substr($head, 0, 3) === "\xFF\xD8\xFF",
        'png' => substr($head, 0, 8) === "\x89PNG\r\n\x1a\n",
        'webp' => substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP',
        default => false,
    };
}

/**
 * Validate a candidate package ZIP without touching stored state.
 * @return array{ok:bool,errors:string[],psd_count:int,bytes:int,dimensions:string[],orientations:string[],covers:string[]}
 */
function din_mockup_validate_package(string $path): array {
    $result = ['ok' => false, 'errors' => [], 'psd_count' => 0, 'bytes' => 0, 'dimensions' => [], 'orientations' => [], 'covers' => []];
    if (!is_file($path) || !class_exists('ZipArchive')) {
        $result['errors'][] = 'The ZIP file could not be read.';
        return $result;
    }
    $result['bytes'] = (int) filesize($path);
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        $result['errors'][] = 'The ZIP file could not be opened.';
        return $result;
    }
    $seen_dims = $seen_orient = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if ($name === false || str_ends_with($name, '/') || str_contains($name, '..')) {
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $stat = $zip->statIndex($i);
        // Read only the header bytes via streaming; getFromIndex() offset/length
        // operates on the compressed stream in some PHP builds.
        $head = '';
        $stream = $zip->getStream($name);
        if ($stream) {
            $head = (string) fread($stream, 26);
            fclose($stream);
        }
        if ($ext === 'psd') {
            $info = is_string($head) ? din_mockup_psd_info($head) : null;
            if (!$info) {
                $result['errors'][] = 'PSD check failed: ' . basename($name);
                continue;
            }
            $result['psd_count']++;
            $dim = $info[0] . ' × ' . $info[1] . ' px';
            if (!isset($seen_dims[$dim])) {
                $seen_dims[$dim] = true;
                $result['dimensions'][] = $dim;
            }
            $orient = $info[0] > $info[1] ? 'landscape' : ($info[0] < $info[1] ? 'portrait' : 'square');
            if (!isset($seen_orient[$orient])) {
                $seen_orient[$orient] = true;
                $result['orientations'][] = $orient;
            }
        } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            if (din_mockup_cover_signature_ok($ext, substr($head, 0, 12), (int) ($stat['size'] ?? 0))) {
                $result['covers'][] = $name;
            }
        }
    }
    $zip->close();
    if ($result['psd_count'] < 1) {
        $result['errors'][] = 'The ZIP must contain at least one PSD file.';
    }
    if (!$result['covers']) {
        $result['errors'][] = 'The ZIP must contain at least one cover image (JPG, PNG, or WebP).';
    }
    $result['ok'] = $result['errors'] === [];
    return $result;
}

/**
 * Validate then atomically store a package for a mockup.
 * On success all package meta is updated together and the old file removed.
 * On failure stored state is untouched.
 * @return array|WP_Error validation result on success
 */
function din_mockup_store_package(int $post_id, string $source, string $original_name) {
    $check = din_mockup_validate_package($source);
    if (!$check['ok']) {
        return new WP_Error('dm_package_invalid', implode(' ', $check['errors']));
    }
    // Capture the current preview selection (by ZIP entry) so a replacement
    // package with the same cover entries keeps Main Preview/gallery/alts.
    $previous_selection = din_mockup_capture_selection($post_id);
    $candidates = din_mockup_extract_candidates($post_id, $source, $check['covers']);
    if (is_wp_error($candidates)) {
        return $candidates;
    }
    $dir = din_mockup_package_dir();
    $name = wp_unique_filename($dir, $post_id . '-' . wp_generate_password(8, false, false) . '.zip');
    $tmp = $dir . '/.' . $name . '.tmp';
    if (!copy($source, $tmp) || !rename($tmp, $dir . '/' . $name)) {
        @unlink($tmp);
        return new WP_Error('dm_package_store', 'The package could not be saved. Please try again.');
    }
    $old = din_mockup_package_path($post_id);
    update_post_meta($post_id, '_dm_package_file', $name);
    update_post_meta($post_id, '_dm_package_name', sanitize_file_name($original_name));
    update_post_meta($post_id, '_dm_psd_count', $check['psd_count']);
    update_post_meta($post_id, '_dm_package_bytes', $check['bytes']);
    update_post_meta($post_id, '_dm_dimensions', implode(', ', $check['dimensions']));
    update_post_meta($post_id, '_dm_cover_candidates', wp_json_encode($candidates));
    din_mockup_restore_selection($post_id, $previous_selection, $candidates);
    if (get_post_meta($post_id, '_dm_orientation_manual', true) !== '1') {
        $term_ids = [];
        foreach ($check['orientations'] as $slug) {
            $term = get_term_by('slug', $slug, 'dm_orientation');
            if ($term) {
                $term_ids[] = (int) $term->term_id;
            } else {
                $created = wp_insert_term(ucfirst($slug), 'dm_orientation', ['slug' => $slug]);
                if (!is_wp_error($created)) {
                    $term_ids[] = (int) $created['term_id'];
                }
            }
        }
        if ($term_ids) {
            wp_set_object_terms($post_id, $term_ids, 'dm_orientation');
        }
    }
    if ($old !== '' && $old !== $dir . '/' . $name) {
        unlink($old);
    }
    $check['candidates'] = $candidates;
    return $check;
}

add_action('admin_post_dm_download', static function () {
    din_mockup_serve_download();
});
add_action('admin_post_nopriv_dm_download', static function () {
    din_mockup_serve_download();
});

function din_mockup_serve_download(): void {
    $id = absint($_GET['post_id'] ?? 0);
    $post = $id ? get_post($id) : null;
    $path = $post && $post->post_type === 'dm_mockup' && $post->post_status === 'publish'
        ? din_mockup_package_path($id) : '';
    if ($path === '') {
        status_header(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'This mockup is no longer available.';
        exit;
    }
    $count = (int) get_post_meta($id, '_dm_download_starts', true);
    update_post_meta($id, '_dm_download_starts', $count + 1);
    $filename = sanitize_file_name($post->post_name . '.zip');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Robots-Tag: noindex');
    header('Cache-Control: private, no-store');
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        exit;
    }
    readfile($path);
    exit;
}

/* Admin: package save handling (the form itself is the wizard in admin-wizard.php). */

add_filter('wp_insert_post_data', static function (array $data, array $postarr, array $unsanitized) {
    if (($data['post_status'] ?? '') !== 'publish') {
        return $data;
    }
    // Note: $data has no ID on updates; the post ID lives in $postarr.
    $id = (int) ($postarr['ID'] ?? $unsanitized['ID'] ?? $data['ID'] ?? 0);
    // The admin form sends post_type, but direct calls may default it to
    // 'post'; resolve from the existing post when updating.
    $type = ($data['post_type'] ?? '') !== '' && $data['post_type'] !== 'post'
        ? $data['post_type'] : ($id ? get_post_type($id) : ($data['post_type'] ?? ''));
    if ($type !== 'dm_mockup') {
        return $data;
    }
    if (empty($unsanitized['dm_package_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($unsanitized['dm_package_nonce'])), 'dm_package_save')) {
        return $data;
    }
    $problems = [];
    if (!empty($unsanitized['dm_rights_confirm'])) {
        update_post_meta($id, '_dm_rights_confirmed', '1');
    }
    if (!get_post_meta($id, '_dm_rights_confirmed', true)) {
        $problems[] = 'Confirm the distribution rights for this package before publishing.';
    }
    if (din_mockup_package_path($id) === '') {
        $problems[] = 'Upload a valid Download Package before publishing.';
    }
    // Main Preview is required to publish a new mockup. Already-published
    // mockups keep their status on routine edits (a replaced package keeps
    // its remapped selection, or falls back to the previous cover fields).
    if (get_post_status($id) !== 'publish'
        && (string) get_post_meta($id, '_dm_main_preview', true) === '') {
        $problems[] = 'Choose a Main Preview image (with alt text) from the package before publishing.';
    }
    if ($problems) {
        $data['post_status'] = 'draft';
        set_transient('dm_pkg_err_' . $id . '_' . get_current_user_id(), $problems, 300);
    }
    return $data;
}, 10, 3);

add_action('save_post_dm_mockup', static function (int $post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['dm_package_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['dm_package_nonce'])), 'dm_package_save')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $user_id = get_current_user_id();
    if (!empty($_POST['dm_rights_confirm'])) {
        update_post_meta($post_id, '_dm_rights_confirmed', '1');
    }
    $fail = static function (string $msg) use ($post_id, $user_id) {
        set_transient('dm_pkg_err_' . $post_id . '_' . $user_id, [$msg], 300);
    };
    $file = $_FILES['dm_package_file'] ?? null;
    if (!is_array($file) || !isset($file['size']) || (int) $file['size'] === 0) {
        // No new ZIP this submit: save the preview selection, if one was sent.
        if (isset($_POST['dm_main_preview'])) {
            $picks = array_values(array_filter((array) (wp_unslash($_POST['dm_gallery_pick'] ?? [])), 'is_numeric'));
            $orders = (array) wp_unslash($_POST['dm_gallery_order'] ?? []);
            usort($picks, static function ($a, $b) use ($orders): int {
                $oa = isset($orders[(string) $a]) && is_numeric($orders[(string) $a]) ? (int) $orders[(string) $a] : PHP_INT_MAX;
                $ob = isset($orders[(string) $b]) && is_numeric($orders[(string) $b]) ? (int) $orders[(string) $b] : PHP_INT_MAX;
                return $oa <=> $ob ?: (int) $a <=> (int) $b;
            });
            $alts = [];
            foreach ((array) wp_unslash($_POST['dm_preview_alt'] ?? []) as $key => $value) {
                if (is_numeric($key) && is_string($value)) {
                    $alts[(int) $key] = $value;
                }
            }
            $saved = din_mockup_save_preview_selection(
                $post_id, (int) $_POST['dm_main_preview'], array_map('intval', $picks), $alts);
            if (is_wp_error($saved)) {
                $fail($saved->get_error_message());
            } else {
                set_transient('dm_pkg_ok_' . $post_id . '_' . $user_id,
                    'Preview selection saved (Main Preview + ' . count($saved['gallery']) . ' gallery image(s)).', 300);
            }
        }
        return;
    }
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $fail('The upload did not complete. Please try again.');
        return;
    }
    if ((int) $file['size'] > din_mockup_max_package_bytes()) {
        $fail('The ZIP is larger than the maximum package size of ' . size_format(din_mockup_max_package_bytes(), 0) . '.');
        return;
    }
    if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'zip'
        || !is_uploaded_file($file['tmp_name'])) {
        $fail('Please choose a .zip file.');
        return;
    }
    $result = din_mockup_store_package($post_id, $file['tmp_name'], (string) $file['name']);
    if (is_wp_error($result)) {
        $fail($result->get_error_message());
        return;
    }
    set_transient('dm_pkg_ok_' . $post_id . '_' . $user_id,
        $result['psd_count'] . ' PSD file(s) · ' . size_format($result['bytes'], 1) . ' · ' . implode(', ', $result['dimensions'])
        . '. Choose the Main Preview and gallery images below, then save again.', 300);
}, 10, 1);
