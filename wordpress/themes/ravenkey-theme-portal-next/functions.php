<?php
function ravenkey_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('site-icon');
    add_theme_support('custom-logo', array(
        'height'      => 120,
        'width'       => 420,
        'flex-height' => true,
        'flex-width'  => true,
    ));
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'ravenkey'),
        'access_guest' => __('Access Dropdown (Guest)', 'ravenkey'),
        'access_member' => __('Access Dropdown (Member)', 'ravenkey'),
        'access_staff' => __('Staff Dropdown', 'ravenkey'),
    ));
}
add_action('after_setup_theme', 'ravenkey_setup');
remove_action('wp_head', 'wp_generator');

add_filter('show_admin_bar', static function ($show) {
    return is_admin() ? $show : false;
});

$ravenkey_submit_workflow = get_template_directory() . '/inc/submit-record.php';
if (file_exists($ravenkey_submit_workflow)) {
    require_once $ravenkey_submit_workflow;
}
$ravenkey_account_request_workflow = get_template_directory() . '/inc/account-requests.php';
if (file_exists($ravenkey_account_request_workflow)) {
    require_once $ravenkey_account_request_workflow;
}
$ravenkey_staff_console_workflow = get_template_directory() . '/inc/staff-console.php';
if (file_exists($ravenkey_staff_console_workflow)) {
    require_once $ravenkey_staff_console_workflow;
}
$ravenkey_staff_workflow = get_template_directory() . '/inc/staff-workflows.php';
if (file_exists($ravenkey_staff_workflow)) {
    require_once $ravenkey_staff_workflow;
}
$ravenkey_admin_portal = get_template_directory() . '/inc/admin-portal.php';
if (file_exists($ravenkey_admin_portal)) {
    require_once $ravenkey_admin_portal;
}
$ravenkey_archive_overlay_pages = get_template_directory() . '/inc/archive-overlay-pages.php';
if (file_exists($ravenkey_archive_overlay_pages)) {
    require_once $ravenkey_archive_overlay_pages;
}
$ravenkey_village_workspace = get_template_directory() . '/inc/village-workspace.php';
if (file_exists($ravenkey_village_workspace)) {
    require_once $ravenkey_village_workspace;
}

function ravenkey_handle_portal_login(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (($_POST['ravenkey_portal_login_action'] ?? '') !== '1') {
        return;
    }
    if (!isset($_POST['ravenkey_portal_login_nonce']) || !wp_verify_nonce((string) $_POST['ravenkey_portal_login_nonce'], 'ravenkey_portal_login')) {
        wp_safe_redirect(add_query_arg('rk_login', 'nonce_failed', home_url('/')));
        exit;
    }

    $login_identifier = sanitize_text_field((string) ($_POST['ravenkey_login_identifier'] ?? ''));
    $password = (string) ($_POST['ravenkey_login_password'] ?? '');
    $remember = !empty($_POST['ravenkey_login_remember']);
    $redirect_to = esc_url_raw((string) ($_POST['redirect_to'] ?? home_url('/')));
    if ($redirect_to === '') {
        $redirect_to = home_url('/');
    }

    if ($login_identifier === '' || $password === '') {
        wp_safe_redirect(add_query_arg('rk_login', 'missing', $redirect_to));
        exit;
    }

    $result = wp_signon([
        'user_login' => $login_identifier,
        'user_password' => $password,
        'remember' => $remember,
    ], is_ssl());

    if (is_wp_error($result)) {
        wp_safe_redirect(add_query_arg('rk_login', 'failed', $redirect_to));
        exit;
    }

    wp_safe_redirect(remove_query_arg('rk_login', $redirect_to));
    exit;
}
add_action('init', 'ravenkey_handle_portal_login');

function ravenkey_redirect_retired_staff_tools(): void {
    $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $path = trim($path, '/');
    if ($path === 'staff-tools-harvester') {
        wp_safe_redirect(home_url('/staff-tools/'), 301);
        exit;
    }
}
add_action('template_redirect', 'ravenkey_redirect_retired_staff_tools', 1);

function ravenkey_assets() {
    $style_file = get_stylesheet_directory() . '/style.css';
    $style_ver = file_exists($style_file) ? (string) filemtime($style_file) : '2.0';
    wp_enqueue_style('ravenkey-style', get_stylesheet_uri(), array(), $style_ver);

    $nav_file = get_template_directory() . '/assets/navigation.js';
    $nav_ver = file_exists($nav_file) ? (string) filemtime($nav_file) : '1.0';
    wp_enqueue_script(
        'ravenkey-navigation',
        get_template_directory_uri() . '/assets/navigation.js',
        array(),
        $nav_ver,
        true
    );
    if (is_page()) {
        $otp_file = get_template_directory() . '/assets/on-this-page.js';
        $otp_ver = file_exists($otp_file) ? (string) filemtime($otp_file) : '1.0';
        wp_enqueue_script(
            'ravenkey-on-this-page',
            get_template_directory_uri() . '/assets/on-this-page.js',
            array(),
            $otp_ver,
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'ravenkey_assets');

function ravenkey_is_advanced_admin(): bool {
    return current_user_can('manage_options');
}

function ravenkey_managed_link_catalog(): array {
    return [
        'home' => ['label' => 'Homepage', 'path' => '/'],
        'archive_gateway' => ['label' => 'Archive Gateway', 'path' => '/archive/'],
        'archive_records' => ['label' => 'Archive Records', 'path' => '/archive-items/'],
        'archive_collections' => ['label' => 'Archive Collections', 'path' => '/archive-item-sets/'],
        'villages' => ['label' => 'Village Directory', 'path' => '/villages/'],
        'submit' => ['label' => 'Submit Idea', 'path' => '/submit/'],
        'request_access' => ['label' => 'Request Access', 'path' => '/request-access/'],
        'about' => ['label' => 'About', 'path' => '/about/'],
        'contact' => ['label' => 'Contact', 'path' => '/contact/'],
    ];
}

function ravenkey_managed_links_default_map(): array {
    $map = [];
    foreach (ravenkey_managed_link_catalog() as $key => $config) {
        $map[$key] = (string) $config['path'];
    }
    return $map;
}

function ravenkey_sanitize_managed_link_path(string $path): string {
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    if (!str_starts_with($path, '/')) {
        $parsed = wp_parse_url($path);
        if (!is_array($parsed) || !isset($parsed['path'])) {
            return '';
        }
        $path = (string) $parsed['path'];
    }
    if (!str_starts_with($path, '/')) {
        $path = '/' . ltrim($path, '/');
    }
    if (!str_ends_with($path, '/')) {
        $path .= '/';
    }
    if (str_contains($path, '/wp-admin') || str_contains($path, '/wp-login.php')) {
        return '';
    }
    return $path;
}

function ravenkey_get_managed_public_links(): array {
    $defaults = ravenkey_managed_links_default_map();
    $stored = get_option('ravenkey_managed_public_links', []);
    if (!is_array($stored)) {
        return $defaults;
    }
    $final = $defaults;
    foreach ($defaults as $key => $default_path) {
        $candidate = isset($stored[$key]) ? ravenkey_sanitize_managed_link_path((string) $stored[$key]) : '';
        if ($candidate !== '') {
            $final[$key] = $candidate;
        }
    }
    return $final;
}

function ravenkey_managed_public_url(string $key): string {
    $links = ravenkey_get_managed_public_links();
    $catalog = ravenkey_managed_link_catalog();
    $path = $links[$key] ?? ($catalog[$key]['path'] ?? '/');
    return home_url((string) $path);
}

function ravenkey_template_catalog_option_key(): string {
    return 'ravenkey_template_catalog';
}

function ravenkey_template_catalog(): array {
    $stored = get_option(ravenkey_template_catalog_option_key(), []);
    if (!is_array($stored)) {
        return [];
    }

    $catalog = [];
    foreach ($stored as $templateId => $entry) {
        if (!is_array($entry)) {
            continue;
        }

        $id = (int) ($entry['id'] ?? $templateId);
        if ($id < 1) {
            continue;
        }

        $catalog[$id] = [
            'id' => $id,
            'label' => sanitize_text_field((string) ($entry['label'] ?? '')),
            'enabled' => !empty($entry['enabled']),
            'items' => !empty($entry['items']),
            'collections' => !empty($entry['collections']),
            'notes' => sanitize_textarea_field((string) ($entry['notes'] ?? '')),
        ];
    }

    return $catalog;
}

function ravenkey_template_catalog_matches_context(array $entry, string $context): bool {
    if (empty($entry['enabled'])) {
        return false;
    }

    $context = sanitize_key($context);
    if ($context === 'item') {
        return !empty($entry['items']);
    }
    if ($context === 'collection') {
        return !empty($entry['collections']);
    }
    return true;
}

function ravenkey_template_catalog_filter(array $templates, string $context = 'all'): array {
    $catalog = ravenkey_template_catalog();
    if (empty($catalog)) {
        return $templates;
    }

    $filtered = [];
    foreach ($templates as $template) {
        if (!is_array($template)) {
            continue;
        }

        $id = (int) ($template['id'] ?? 0);
        if ($id < 1 || !isset($catalog[$id])) {
            continue;
        }

        $entry = $catalog[$id];
        if (!ravenkey_template_catalog_matches_context($entry, $context)) {
            continue;
        }

        if (!empty($entry['label'])) {
            $template['label'] = $entry['label'];
        }
        $template['catalog_enabled'] = true;
        $template['catalog_items'] = !empty($entry['items']);
        $template['catalog_collections'] = !empty($entry['collections']);
        $template['catalog_notes'] = (string) ($entry['notes'] ?? '');

        $filtered[] = $template;
    }

    return $filtered;
}

function ravenkey_template_catalog_management_view(array $templates): array {
    $catalog = ravenkey_template_catalog();
    $view = [];
    foreach ($templates as $template) {
        if (!is_array($template)) {
            continue;
        }
        $id = (int) ($template['id'] ?? 0);
        if ($id < 1) {
            continue;
        }
        $entry = $catalog[$id] ?? null;
        if (is_array($entry)) {
            $template['catalog_exists'] = true;
            $template['catalog_enabled'] = !empty($entry['enabled']);
            $template['catalog_items'] = !empty($entry['items']);
            $template['catalog_collections'] = !empty($entry['collections']);
            $template['catalog_label'] = (string) ($entry['label'] ?? '');
            $template['catalog_notes'] = (string) ($entry['notes'] ?? '');
        } else {
            $template['catalog_exists'] = false;
            $template['catalog_enabled'] = false;
            $template['catalog_items'] = false;
            $template['catalog_collections'] = false;
            $template['catalog_label'] = '';
            $template['catalog_notes'] = '';
        }
        $view[] = $template;
    }
    return $view;
}

function ravenkey_privacy_cookie_name(): string {
    return 'rk_cookie_consent';
}

function ravenkey_get_cookie_consent_choice(): string {
    $name = ravenkey_privacy_cookie_name();
    $raw = isset($_COOKIE[$name]) ? wp_unslash((string) $_COOKIE[$name]) : '';
    $choice = sanitize_key($raw);
    return in_array($choice, ['essential', 'allow_analytics'], true) ? $choice : '';
}

function ravenkey_has_analytics_consent(): bool {
    return ravenkey_get_cookie_consent_choice() === 'allow_analytics';
}

function ravenkey_logo_url() {
    return get_template_directory_uri() . '/assets/ravenkey-logo-raven-perch-digital-archive-transparent-cropped.png';
}

function ravenkey_favicon_url() {
    $site_icon = get_site_icon_url(192);
    if (is_string($site_icon) && $site_icon !== '') {
        return $site_icon;
    }
    return get_template_directory_uri() . '/assets/favicon.svg';
}

function ravenkey_print_favicon_tags() {
    if (function_exists('has_site_icon') && has_site_icon()) {
        echo '<meta name="theme-color" content="#2a6ea9">' . "\n";
        return;
    }
    $favicon = esc_url(ravenkey_favicon_url());
    echo '<link rel="icon" href="' . $favicon . '" type="image/svg+xml">' . "\n";
    echo '<link rel="shortcut icon" href="' . $favicon . '" type="image/svg+xml">' . "\n";
    echo '<meta name="theme-color" content="#2a6ea9">' . "\n";
}
add_action('wp_head', 'ravenkey_print_favicon_tags', 1);

// #9 Open Graph / Social Sharing Meta Tags
function ravenkey_print_og_tags() {
    $site_name  = get_bloginfo('name');
    $site_url   = home_url('/');
    $default_img = get_template_directory_uri() . '/assets/ravenkey-og-default.png';

    if (is_singular()) {
        $post       = get_queried_object();
        $title      = esc_attr(get_the_title($post));
        $desc       = esc_attr(
            $post->post_excerpt
                ? wp_trim_words($post->post_excerpt, 30)
                : wp_trim_words(wp_strip_all_tags($post->post_content), 30)
        );
        $url        = esc_url(get_permalink($post));
        $img        = has_post_thumbnail($post) ? esc_url(get_the_post_thumbnail_url($post, 'large')) : $default_img;
    } else {
        $title = esc_attr($site_name . ' — Village history, archival access, and community memory');
        $desc  = esc_attr('RavenKey connects village storytelling with searchable archival records, beginning with Nulato and expanding community by community.');
        $url   = esc_url($site_url);
        $img   = $default_img;
    }

    $og = [
        'og:type'               => 'website',
        'og:site_name'          => esc_attr($site_name),
        'og:title'              => $title,
        'og:description'        => $desc,
        'og:url'                => $url,
        'og:image'              => $img,
        'og:image:width'        => '1200',
        'og:image:height'       => '630',
        'twitter:card'          => 'summary_large_image',
        'twitter:title'         => $title,
        'twitter:description'   => $desc,
        'twitter:image'         => $img,
    ];
    if (!is_singular('page') || get_post_field('post_name') !== 'home') {
        echo '<meta name="description" content="' . $desc . '">' . "\n";
    }
    foreach ($og as $property => $content) {
        $attr = str_starts_with($property, 'twitter:') ? 'name' : 'property';
        echo '<meta ' . $attr . '="' . esc_attr($property) . '" content="' . $content . '">' . "\n";
    }
}
add_action('wp_head', 'ravenkey_print_og_tags', 5);

// #10 Canonical URL meta tag
function ravenkey_print_canonical() {
    if (is_singular()) {
        echo '<link rel="canonical" href="' . esc_url(get_permalink()) . '">' . "\n";
    } elseif (is_front_page()) {
        echo '<link rel="canonical" href="' . esc_url(home_url('/')) . '">' . "\n";
    }
}
add_action('wp_head', 'ravenkey_print_canonical', 6);


function ravenkey_register_village_cpt() {
    $labels = array(
        'name' => 'Villages',
        'singular_name' => 'Village',
        'add_new_item' => 'Add New Village',
        'edit_item' => 'Edit Village',
        'new_item' => 'New Village',
        'view_item' => 'View Village',
        'search_items' => 'Search Villages',
        'not_found' => 'No villages found',
    );

    register_post_type('village', array(
        'labels' => $labels,
        'public' => true,
        'menu_icon' => 'dashicons-location-alt',
        'supports' => array('title', 'editor', 'excerpt', 'thumbnail'),
        'has_archive' => true,
        'rewrite' => array('slug' => 'villages'),
        'show_in_rest' => true,
    ));
}
add_action('init', 'ravenkey_register_village_cpt');

function ravenkey_register_collection_taxonomy() {
    $labels = array(
        'name' => 'Collection Types',
        'singular_name' => 'Collection Type',
    );

    register_taxonomy('collection_type', array('village', 'post'), array(
        'labels' => $labels,
        'public' => true,
        'hierarchical' => true,
        'rewrite' => array('slug' => 'collections'),
        'show_in_rest' => true,
    ));
}
add_action('init', 'ravenkey_register_collection_taxonomy');

function ravenkey_fallback_menu() {
    $about_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('about') : home_url('/about/');
    $contact_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
    $submit_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
    $request_access_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
    echo '<ul>';
    echo '<li><a href="' . esc_url($about_url) . '">About</a></li>';
    echo '<li><a href="' . esc_url($contact_url) . '">Contact</a></li>';
    echo '<li><a href="' . esc_url($submit_url) . '">Submit Idea</a></li>';
    echo '<li><a href="' . esc_url($request_access_url) . '">Request Access</a></li>';
    echo '</ul>';
}

function ravenkey_filter_primary_menu_items($items, $args) {
    if (empty($args->theme_location) || $args->theme_location !== 'primary') {
        return $items;
    }

    $hidden_paths = [
        '/villages/',
        '/archive/',
        '/about/',
        '/contact/',
        '/oral-histories/',
        '/photographs/',
        '/language/',
        '/documents/',
        '/submit/',
    ];

    return array_values(array_filter($items, function ($item) use ($hidden_paths) {
        $item_url = isset($item->url) ? (string) $item->url : '';
        if ($item_url === '') {
            return true;
        }
        $path = (string) (wp_parse_url($item_url, PHP_URL_PATH) ?? '');
        $path = trailingslashit($path);
        return !in_array($path, $hidden_paths, true);
    }));
}
add_filter('wp_nav_menu_objects', 'ravenkey_filter_primary_menu_items', 10, 2);

function ravenkey_get_menu_links_by_location(string $location): array {
    $locations = get_nav_menu_locations();
    if (empty($locations[$location])) {
        return [];
    }

    $menu_items = wp_get_nav_menu_items((int) $locations[$location], ['update_post_term_cache' => false]);
    if (!is_array($menu_items) || empty($menu_items)) {
        return [];
    }

    usort($menu_items, static function ($a, $b) {
        $a_order = isset($a->menu_order) ? (int) $a->menu_order : 0;
        $b_order = isset($b->menu_order) ? (int) $b->menu_order : 0;
        return $a_order <=> $b_order;
    });

    $links = [];
    $blocked_paths = ['/submit/'];
    foreach ($menu_items as $item) {
        if (!is_object($item) || empty($item->url) || empty($item->title)) {
            continue;
        }
        $item_url = (string) $item->url;
        $path = (string) (wp_parse_url($item_url, PHP_URL_PATH) ?? '');
        $path = trailingslashit($path);
        if (in_array($path, $blocked_paths, true)) {
            continue;
        }
        $links[] = [
            'url' => esc_url($item_url),
            'title' => sanitize_text_field((string) $item->title),
            'target' => sanitize_text_field((string) ($item->target ?? '')),
        ];
    }

    return $links;
}

function ravenkey_get_meta($post_id, $key, $default = '') {
    $value = get_post_meta($post_id, $key, true);
    return $value ? $value : $default;
}

function ravenkey_replace_known_origin($url, array $known_hosts, $target_origin) {
    $url = trim((string) $url);
    $target_origin = rtrim((string) $target_origin, '/');
    if ($url === '' || $target_origin === '') {
        return $url;
    }

    if (str_starts_with($url, '/')) {
        return $target_origin . $url;
    }

    $parts = wp_parse_url($url);
    if (!is_array($parts) || empty($parts['host'])) {
        return $url;
    }

    $host = strtolower((string) $parts['host']);
    if (!in_array($host, $known_hosts, true)) {
        return $url;
    }

    $path = $parts['path'] ?? '';
    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
    return $target_origin . $path . $query . $fragment;
}

function ravenkey_url_origin($url) {
    $parts = wp_parse_url((string) $url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }

    $origin = strtolower($parts['scheme']) . '://' . $parts['host'];
    if (!empty($parts['port'])) {
        $origin .= ':' . (int) $parts['port'];
    }
    return $origin;
}

function ravenkey_get_village_key($post_id = 0) {
    $post_id = $post_id ? (int) $post_id : get_the_ID();
    if ($post_id < 1) {
        return '';
    }

    $configured = trim((string) get_post_meta($post_id, 'ravenkey_village_key', true));
    if ($configured !== '') {
        return sanitize_title($configured);
    }

    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return '';
    }

    return sanitize_title($post->post_name);
}

function ravenkey_get_village_display_name($post_id = 0): string {
    $post_id = $post_id ? (int) $post_id : get_the_ID();
    if ($post_id < 1) {
        return '';
    }

    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return '';
    }

    $title = trim((string) $post->post_title);
    if ($title !== '') {
        return $title;
    }

    $name = trim((string) $post->post_name);
    return $name !== '' ? ucwords(str_replace(array('-', '_'), ' ', $name)) : '';
}

function ravenkey_get_bridge_options() {
    $options = get_option('ravenkey_archive_bridge_options', array());
    $defaults = array(
        'api_base_url' => '',
        'site_slug' => 'archive',
        'village_key_property_term' => 'dcterms:identifier',
    );
    $parsed = wp_parse_args($options, $defaults);
    if (getenv('OMEKA_URL')) {
        $parsed['api_base_url'] = rtrim(getenv('OMEKA_URL'), '/');
    }
    return $parsed;
}

function ravenkey_get_archive_url() {
    return rtrim((string) home_url('/archive/'), '/');
}

function ravenkey_get_archive_base_url(): string {
    $options = ravenkey_get_bridge_options();
    $url = trim((string) ($options['api_base_url'] ?? ''));
    if ($url === '' && getenv('OMEKA_PUBLIC_URL')) {
        $url = trim((string) getenv('OMEKA_PUBLIC_URL'));
    }
    return $url !== '' ? rtrim($url, '/') : 'http://localhost:8091';
}

function ravenkey_get_archive_admin_url(): string {
    return ravenkey_get_archive_base_url() . '/admin';
}

function ravenkey_normalize_portal_url($url) {
    $target_origin = ravenkey_url_origin(home_url('/'));
    return ravenkey_replace_known_origin($url, [
        'dev.ravenkey.org',
        'staging.ravenkey.org',
        'www.ravenkey.org',
        'ravenkey.org',
    ], $target_origin);
}

function ravenkey_normalize_archive_url($url = '') {
    $url = trim((string) $url);
    if ($url === '') {
        return rtrim((string) home_url('/archive/'), '/');
    }

    $rewritten = ravenkey_replace_known_origin($url, [
        'archive-dev.ravenkey.org',
        'archive-staging.ravenkey.org',
        'archive.ravenkey.org',
        'dev.ravenkey.org',
        'staging.ravenkey.org',
        'www.ravenkey.org',
        'ravenkey.org',
    ], ravenkey_url_origin(home_url('/')));

    $path = (string) (wp_parse_url($rewritten, PHP_URL_PATH) ?? '');
    $query = (string) (wp_parse_url($rewritten, PHP_URL_QUERY) ?? '');

    if ($path === '') {
        return rtrim((string) home_url('/archive/'), '/');
    }

    $normalized = '/' . ltrim($path, '/');

    if (preg_match('#^/s/archive/item/(\d+)/?$#', $normalized, $m) === 1) {
        return home_url('/archive-item/?id=' . (int) $m[1]);
    }
    if (preg_match('#^/s/archive/item-set/(\d+)/?$#', $normalized, $m) === 1) {
        return home_url('/archive-item-set/?id=' . (int) $m[1]);
    }
    if ($normalized === '/s/archive' || $normalized === '/s/archive/') {
        return home_url('/archive/');
    }
    if ($normalized === '/s/archive/item' || $normalized === '/s/archive/item/') {
        return home_url('/archive-items/' . ($query !== '' ? ('?' . $query) : ''));
    }
    if ($normalized === '/s/archive/item-set' || $normalized === '/s/archive/item-set/') {
        return home_url('/archive-item-sets/' . ($query !== '' ? ('?' . $query) : ''));
    }
    if (preg_match('#^/archive-item/(\d+)/?$#', $normalized, $m) === 1) {
        return home_url('/archive-item/?id=' . (int) $m[1]);
    }
    if (preg_match('#^/archive-item-set/(\d+)/?$#', $normalized, $m) === 1) {
        return home_url('/archive-item-set/?id=' . (int) $m[1]);
    }
    if (str_starts_with($normalized, '/archive')) {
        return home_url($normalized . ($query !== '' ? ('?' . $query) : ''));
    }

    return home_url('/archive/');
}

function ravenkey_get_archive_categories() {
    return array(
        array(
            'title' => 'Oral Histories',
            'url' => home_url('/oral-histories/'),
            'desc' => 'Elders’ voices, interviews, local memory, and storytelling.'
        ),
        array(
            'title' => 'Photographs',
            'url' => home_url('/photographs/'),
            'desc' => 'Family collections, village life, gatherings, and visual history.'
        ),
        array(
            'title' => 'Language',
            'url' => home_url('/language/'),
            'desc' => 'Words, place names, recordings, and language materials.'
        ),
        array(
            'title' => 'Documents',
            'url' => home_url('/documents/'),
            'desc' => 'Records, maps, newsletters, and local historical material.'
        ),
    );
}

function ravenkey_render_archive_grid() {
    $categories = ravenkey_get_archive_categories();
    echo '<div class="archive-grid">';
    foreach ($categories as $cat) {
        printf(
            '<article class="archive-card"><h3><a href="%s">%s</a></h3><p>%s</p></article>',
            esc_url($cat['url']),
            esc_html($cat['title']),
            esc_html($cat['desc'])
        );
    }
    echo '</div>';
}

function ravenkey_seed_notice() {
    if (current_user_can('manage_options')) {
        echo '<div class="notice"><strong>Theme note:</strong> Create pages with these slugs to unlock templates and navigation targets: <code>about</code>, <code>archive</code>, <code>oral-histories</code>, <code>photographs</code>, <code>language</code>, <code>documents</code>, and <code>contact</code>. Add villages under the custom post type <strong>Villages</strong>.</div>';
    }
}

function ravenkey_required_public_pages(): array {
    return [
        'about' => 'About',
        'villages' => 'Villages',
        'archive' => 'Archive',
        'archive-items' => 'Archive Items',
        'archive-item-sets' => 'Archive Collections',
        'archive-item' => 'Archive Item Detail',
        'archive-item-set' => 'Archive Collection Detail',
        'submit' => 'Submit a Record',
        'request-access' => 'Request Access',
        'staff-console' => 'Staff Console',
        'staff-create-item-set' => 'Staff Create Item Set',
        'staff-create-item' => 'Staff Create Item',
        'staff-admin' => 'Staff Admin',
        'staff-settings' => 'Staff Settings',
        'staff-archive-review' => 'Staff Archive Review',
        'staff-review-submissions' => 'Staff Review Submissions',
        'staff-review-access-requests' => 'Staff Review Access Requests',
        'staff-manage-users' => 'Staff Manage Users',
        'contact' => 'Contact',
        'funding-partnerships' => 'Funding & Partnerships',
        'privacy' => 'Privacy Notice',
        'terms' => 'Terms of Use',
        'accessibility' => 'Accessibility',
        'cultural-use-policy' => 'Cultural Use Policy',
    ];
}

function ravenkey_missing_public_pages(): array {
    $missing = [];
    foreach (ravenkey_required_public_pages() as $slug => $label) {
        $page = get_page_by_path($slug);
        if (!$page || $page->post_status !== 'publish') {
            $missing[$slug] = $label;
        }
    }
    return $missing;
}

function ravenkey_missing_pages_admin_notice(): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!is_admin()) {
        return;
    }

    $missing = ravenkey_missing_public_pages();
    if (empty($missing)) {
        return;
    }

    $pairs = [];
    foreach ($missing as $slug => $label) {
        $pairs[] = sprintf('%s (<code>%s</code>)', esc_html($label), esc_html($slug));
    }

    echo '<div class="notice notice-warning"><p><strong>RavenKey page parity:</strong> Missing published pages required for full footer/navigation parity: ' . implode(', ', $pairs) . '.</p></div>';
}
add_action('admin_notices', 'ravenkey_missing_pages_admin_notice');

function ravenkey_widgets_init() {
    register_sidebar(array(
        'name'          => __('Archive Sidebar', 'ravenkey'),
        'id'            => 'archive-sidebar',
        'description'   => __('Widgets in this area will be shown on the Archive Gateway page.', 'ravenkey'),
        'before_widget' => '<div id="%1$s" class="card %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));
}
add_action('widgets_init', 'ravenkey_widgets_init');

// #10 Structured Data / JSON-LD Schema.org
function ravenkey_print_structured_data() {
    $site_name = get_bloginfo('name');
    $site_url  = home_url('/');

    if (is_singular('village')) {
        $post  = get_queried_object();
        $name  = get_the_title($post);
        $desc  = get_the_excerpt($post) ?: get_bloginfo('description');
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'CivicStructure',
            'name'        => $name,
            'description' => wp_strip_all_tags($desc),
            'url'         => get_permalink($post),
            'isPartOf'    => [
                '@type' => 'WebSite',
                'name'  => $site_name,
                'url'   => $site_url,
            ],
        ];
    } elseif (is_front_page()) {
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => ['WebSite', 'ArchiveOrganization'],
            'name'        => $site_name,
            'url'         => $site_url,
            'description' => 'A public portal for tribal village history, oral histories, photographs, language materials, and community memory.',
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => rest_url('ravenkey/v1/search') . '?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    } else {
        return;
    }

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}
add_action('wp_head', 'ravenkey_print_structured_data', 8);

// #15 Google Analytics 4 — reads GA4 Measurement ID from WP option or env var
function ravenkey_print_ga4() {
    $ga4_id = get_option('ravenkey_ga4_measurement_id', '');
    if ($ga4_id === '' && getenv('GA4_MEASUREMENT_ID')) {
        $ga4_id = getenv('GA4_MEASUREMENT_ID');
    }
    if ($ga4_id === '') {
        return; // No GA4 ID configured, skip
    }
    if (!ravenkey_has_analytics_consent()) {
        return; // Privacy-minimal mode: analytics requires explicit consent
    }
    $ga4_id = esc_attr($ga4_id);
    echo '<!-- #15 Google Analytics 4 -->' . "\n";
    echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $ga4_id . '" rel="noopener noreferrer"></script>' . "\n";
    echo '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag(\'js\',new Date());gtag(\'config\',\'' . $ga4_id . '\',{\'anonymize_ip\':true});</script>' . "\n";
}
add_action('wp_head', 'ravenkey_print_ga4', 2);

// #12 Multi-Village Onboarding: helper to get all registered villages
function ravenkey_get_all_villages(int $limit = -1): array {
    $query = new WP_Query([
        'post_type'      => 'village',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ]);
    $villages = [];
    foreach ($query->posts as $post) {
        $villages[] = [
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'slug'        => $post->post_name,
            'url'         => get_permalink($post),
            'village_key' => ravenkey_get_village_key($post->ID),
            'status'      => ravenkey_get_meta($post->ID, 'ravenkey_status', 'Draft'),
            'excerpt'     => get_the_excerpt($post),
        ];
    }
    wp_reset_postdata();
    return $villages;
}

// #12 Validate village onboarding: checks that all required meta fields are set
function ravenkey_validate_village_onboarding(int $post_id): array {
    $errors = [];
    $required_meta = [
        'ravenkey_village_key'  => 'Village Key (used for archive filtering)',
        'ravenkey_status'       => 'Status (Live / Featured / Draft)',
    ];
    foreach ($required_meta as $key => $label) {
        if (get_post_meta($post_id, $key, true) === '') {
            $errors[] = "Missing: $label ($key)";
        }
    }
    return $errors;
}

// #12 Admin notice: warn when village is missing required onboarding fields
function ravenkey_village_onboarding_admin_notice(): void {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'village' || $screen->base !== 'post') {
        return;
    }
    $post_id = absint($_GET['post'] ?? 0);
    if ($post_id < 1) {
        return;
    }
    $errors = ravenkey_validate_village_onboarding($post_id);
    if (empty($errors)) {
        return;
    }
    echo '<div class="notice notice-warning"><p><strong>Village onboarding incomplete:</strong></p><ul>';
    foreach ($errors as $err) {
        echo '<li>' . esc_html($err) . '</li>';
    }
    echo '</ul><p>Add the missing fields to enable full archive integration.</p></div>';
}
add_action('admin_notices', 'ravenkey_village_onboarding_admin_notice');

// Quick Win: item count helper for village pages (used in templates)
function ravenkey_get_archive_item_count_label(string $village_key): string {
    // Returns a formatted count string from the REST API for display on village pages
    $options   = ravenkey_get_bridge_options();
    $api_base  = rtrim($options['api_base_url'], '/');
    $village_key = sanitize_title($village_key);
    if ($api_base === '') {
        return '';
    }
    if ($village_key === '') {
        return '';
    }
    $cache_key  = 'rk_item_count_' . sanitize_key($village_key);
    $cached     = get_transient($cache_key);
    if ($cached !== false) {
        return (string) $cached;
    }
    $property_term = trim((string) ($options['village_key_property_term'] ?? 'dcterms:identifier'));
    $url = add_query_arg([
        'per_page' => 1,
        'page' => 1,
        'property[0][joiner]' => 'and',
        'property[0][property]' => $property_term,
        'property[0][type]' => 'eq',
        'property[0][text]' => $village_key,
    ], $api_base . '/api/items');
    $response = wp_remote_get($url, ['timeout' => 5]);
    if (is_wp_error($response)) {
        return '';
    }
    $total = wp_remote_retrieve_header($response, 'omeka-s-total-results');
    $label = $total ? number_format((int) $total) . ' records' : '';
    set_transient($cache_key, $label, 300);
    return $label;
}
?>
