<?php
// Installs/updates the MetForm contact form on the Contact page (local staging).
// Creates the "Contact — Din Mockup" metform-form (Email*, Mockup link, Message*,
// Send message) with admin email notification + entry storage, then replaces
// the static form HTML widget on the Contact page with the MetForm widget.
// Run inside the wordpress container: php /tmp/setup-metform-contact.php
// Requires the MetForm plugin (free) to be installed and active first.

$_SERVER['HTTP_HOST'] = '127.0.0.1:8084';
$_SERVER['SERVER_SOFTWARE'] = 'Apache';
require '/var/www/html/wp-load.php';

if (home_url() !== 'http://127.0.0.1:8084' || !defined('ELEMENTOR_VERSION') || !defined('METFORM_VERSION')) {
    throw new RuntimeException('This setup is for the local Din Mockup WordPress instance with MetForm active.');
}
$user = get_user_by('login', 'dinmockup');
if (!$user) {
    throw new RuntimeException('Local user dinmockup not found.');
}
wp_set_current_user($user->ID);

$field = static function (string $id, string $type, array $settings): array {
    return ['id' => $id, 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => []];
};
$base = static function (string $label, string $name, string $placeholder, bool $required): array {
    return [
        'show_login_email' => 'no',
        'mf_input_label_status' => 'yes',
        'mf_input_label_display_property' => 'block',
        'mf_input_label' => $label,
        'mf_input_name' => $name,
        'mf_input_placeholder' => $placeholder,
        'mf_input_help_text' => '',
        'mf_input_required' => $required ? 'yes' : '',
    ];
};

$form_elements = [[
    'id' => 'mfctr01', 'elType' => 'container', 'isInner' => false,
    'settings' => ['flex_direction' => 'column', 'boxed_width' => ['unit' => 'px', 'size' => 720, 'isLinked' => true], 'css_classes' => 'dm-metform-contact-fields'],
    'elements' => [
        $field('mf00005', 'mf-text', $base('Name', 'name', 'Your name', false)),
        $field('mf00001', 'mf-email', $base('Email', 'email', 'you@example.com', true)),
        $field('mf00006', 'mf-text', $base('Topic', 'topic', 'e.g. Download issue', false)),
        // Hidden in the UI by contact.css; filled from ?mockup= by the page script so the
        // Detail → Contact flow still reports which mockup the visitor was looking at.
        $field('mf00002', 'mf-text', $base('Mockup link', 'mockup_link', 'Link to the mockup (optional)', false)),
        $field('mf00003', 'mf-textarea', $base('Message', 'message', 'How can we help?', true)),
        $field('mf00004', 'mf-button', [
            'mf_btn_text' => 'Send message',
            'mf_btn_align' => 'left',
            'mf_btn_class' => 'dm-contact-submit',
        ]),
    ],
]];

// Create or reuse the form post.
$existing = get_posts([
    'post_type' => 'metform-form', 'post_status' => 'any',
    'title' => 'Contact — Din Mockup', 'posts_per_page' => 1,
]);
if ($existing) {
    $form_id = $existing[0]->ID;
    wp_update_post(['ID' => $form_id, 'post_status' => 'publish', 'post_title' => 'Contact — Din Mockup']);
} else {
    $form_id = wp_insert_post([
        'post_type' => 'metform-form', 'post_status' => 'publish',
        'post_title' => 'Contact — Din Mockup',
    ], true);
    if (is_wp_error($form_id)) {
        throw new RuntimeException('Cannot create MetForm form: ' . $form_id->get_error_message());
    }
}

// Save the fields as the form's Elementor document (fallback: raw meta).
$document = \Elementor\Plugin::$instance->documents->get($form_id);
$saved = $document && $document->save(['elements' => $form_elements]);
if (!$saved || !get_post_meta($form_id, '_elementor_data', true)) {
    update_post_meta($form_id, '_elementor_data', wp_slash($form_elements));
    update_post_meta($form_id, '_elementor_template_type', 'metform-form');
}
// The metform-form CPT does not get Elementor's edit-mode meta from document
// save, and get_builder_content() (MetForm's render path) needs it.
update_post_meta($form_id, '_elementor_edit_mode', 'builder');
delete_post_meta($form_id, '_elementor_element_cache');

// Form settings: success message per DESIGN.md, admin notification, entries.
$admin_email = (string) get_option('admin_email');
update_post_meta($form_id, 'metform_form__form_setting', [
    'form_title' => 'Contact — Din Mockup',
    'form_type' => 'contact_form',
    'success_message' => 'Thanks for your message.',
    'store_entries' => 1,
    'enable_admin_notification' => 1,
    'admin_email_to' => $admin_email,
    'admin_email_from' => $admin_email,
    'admin_email_reply_to' => $admin_email,
    'admin_email_subject' => 'New Din Mockup contact message',
    'admin_email_body' => 'You received a new message from the Din Mockup contact form.',
]);

update_option('din_mockup_contact_form_id', $form_id, false);

// Sanity: the legacy Elementor rendering path must produce the fields.
$rendered = (string) \Elementor\Plugin::$instance->frontend->get_builder_content($form_id, true);
if (!str_contains($rendered, 'mf-email') && !str_contains($rendered, 'name="email"')) {
    throw new RuntimeException('MetForm form fields do not render from the saved document.');
}

// Replace the static form widget on the Contact page with the MetForm widget.
$page = get_page_by_path('contact', OBJECT, 'page');
if (!$page) {
    throw new RuntimeException('Contact page not found.');
}
$page_doc = \Elementor\Plugin::$instance->documents->get($page->ID);
$page_elements = $page_doc->get_elements_data();
$replaced = false;
$already = false;
$replace = static function (array $els) use (&$replace, &$replaced, &$already, $form_id): array {
    foreach ($els as &$el) {
        if (($el['widgetType'] ?? '') === 'html'
            && str_contains((string) ($el['settings']['html'] ?? ''), '<form class="dm-contact"')) {
            $el['widgetType'] = 'metform';
            $el['settings'] = ['mf_form_id' => (string) $form_id];
            $replaced = true;
        }
        if (($el['widgetType'] ?? '') === 'metform'
            && (string) ($el['settings']['mf_form_id'] ?? '') === (string) $form_id) {
            $already = true;
        }
        if (!empty($el['elements']) && is_array($el['elements'])) {
            $el['elements'] = $replace($el['elements']);
        }
    }
    unset($el);
    return $els;
};
$page_elements = $replace($page_elements);
if (!$replaced && !$already) {
    throw new RuntimeException('Static contact form widget not found on the Contact page.');
}

// Append MetForm styling overrides to the shared style widget (once).
$css_marker = 'dm-metform-contact';
$append_css = static function (array $els) use (&$append_css, $css_marker): array {
    foreach ($els as &$el) {
        if (($el['widgetType'] ?? '') === 'html'
            && strlen((string) ($el['settings']['html'] ?? '')) > 10000
            && !str_contains($el['settings']['html'], $css_marker)) {
            $el['settings']['html'] .= '<style>/* ' . $css_marker . ' */'
                . '.dm-page .mf-input-wrapper{gap:6px;margin-bottom:18px}'
                . '.dm-page .mf-input-label{font-weight:700;font-size:15px}'
                . '.dm-page .mf-input{border:1px solid var(--line);border-radius:12px;padding:12px 14px;font:inherit;width:100%}'
                . '.dm-page .mf-input:focus{border-color:var(--blue);outline:2px solid var(--tint)}'
                . '.dm-page .mf-button,.dm-page .dm-contact-submit{background:var(--blue);color:#fff;border:0;border-radius:999px;padding:12px 28px;font-weight:700;cursor:pointer}'
                . '</style>';
        }
        if (!empty($el['elements']) && is_array($el['elements'])) {
            $el['elements'] = $append_css($el['elements']);
        }
    }
    unset($el);
    return $els;
};
$page_elements = $append_css($page_elements);

if (!$page_doc->save(['elements' => $page_elements])) {
    throw new RuntimeException('Elementor could not save the Contact page.');
}
update_option('din_mockup_contact_form_id', $form_id, false);
echo 'MetForm ' . METFORM_VERSION . ' contact form ' . $form_id
    . ' installed on Contact page ' . $page->ID . PHP_EOL;
