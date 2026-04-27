<?php
/**
 * Portal-integrated styling and navigation helpers for WordPress admin/login.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_admin_portal_style_handle(): string {
    return 'ravenkey-admin-portal-style';
}

function ravenkey_admin_portal_style_uri(): string {
    return get_template_directory_uri() . '/assets/admin-portal.css';
}

function ravenkey_admin_portal_style_version(): string {
    $path = get_template_directory() . '/assets/admin-portal.css';
    return file_exists($path) ? (string) filemtime($path) : '1.0';
}

function ravenkey_admin_portal_enqueue_style(): void {
    $path = get_template_directory() . '/assets/admin-portal.css';
    if (!file_exists($path)) {
        return;
    }

    wp_enqueue_style(
        ravenkey_admin_portal_style_handle(),
        ravenkey_admin_portal_style_uri(),
        [],
        ravenkey_admin_portal_style_version()
    );

    $logo_url = function_exists('ravenkey_logo_url') ? (string) ravenkey_logo_url() : '';
    if ($logo_url === '') {
        return;
    }

    $inline = sprintf(
        ':root{--rk-login-logo-url:url("%s");}',
        esc_url_raw($logo_url)
    );
    wp_add_inline_style(ravenkey_admin_portal_style_handle(), $inline);
}
add_action('admin_enqueue_scripts', 'ravenkey_admin_portal_enqueue_style');
add_action('login_enqueue_scripts', 'ravenkey_admin_portal_enqueue_style');

function ravenkey_admin_portal_login_header_url(): string {
    return home_url('/');
}
add_filter('login_headerurl', 'ravenkey_admin_portal_login_header_url');

function ravenkey_admin_portal_login_header_text(): string {
    return get_bloginfo('name') . ' portal';
}
add_filter('login_headertext', 'ravenkey_admin_portal_login_header_text');

function ravenkey_admin_portal_admin_body_class(string $classes): string {
    return trim($classes . ' ravenkey-admin-portal');
}
add_filter('admin_body_class', 'ravenkey_admin_portal_admin_body_class');

function ravenkey_admin_portal_login_body_class($classes): array {
    if (!is_array($classes)) {
        $classes = preg_split('/\s+/', (string) $classes, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($classes)) {
            $classes = [];
        }
    }
    $classes[] = 'ravenkey-admin-portal-login';
    return array_values(array_unique($classes));
}
add_filter('login_body_class', 'ravenkey_admin_portal_login_body_class');

function ravenkey_admin_portal_toolbar(WP_Admin_Bar $admin_bar): void {
    if (!current_user_can('read')) {
        return;
    }
    $admin_bar->add_node([
        'id' => 'ravenkey-staff-admin-hub',
        'title' => 'Staff Admin Hub',
        'href' => home_url('/staff-admin/'),
        'meta' => ['class' => 'ravenkey-staff-admin-hub-link'],
    ]);
}
add_action('admin_bar_menu', 'ravenkey_admin_portal_toolbar', 80);
