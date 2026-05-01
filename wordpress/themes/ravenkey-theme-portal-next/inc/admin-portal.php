<?php
/**
 * Portal-integrated styling and navigation helpers for RavenKey admin/login.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_portal_dashboard_url(): string {
    if (is_user_logged_in()) {
        if (function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console()) {
            return home_url('/staff-admin/');
        }
        if (function_exists('ravenkey_is_village_editor_user') && ravenkey_is_village_editor_user()) {
            return function_exists('ravenkey_village_workspace_url') ? ravenkey_village_workspace_url() : home_url('/village-workspace/');
        }
        return home_url('/my-submissions/');
    }
    return home_url('/');
}

function ravenkey_admin_portal_style_handle(): string {
    return 'ravenkey-admin-portal-style';
}

function ravenkey_admin_portal_style_uri(): string {
    return get_template_directory_uri() . '/assets/admin-portal.css';
}

function ravenkey_admin_portal_style_version(): string {
    $path = get_template_directory() . '/assets/admin-portal.css';
    $version = file_exists($path) ? (string) filemtime($path) : '1.0';
    return $version . '-rk-admin-v9';
}

function ravenkey_admin_portal_enqueue_style(): void {
    $path = get_template_directory() . '/assets/admin-portal.css';
    if (!file_exists($path)) {
        return;
    }

    $deps = [];
    if (is_admin() && wp_style_is('common', 'registered')) {
        $deps[] = 'common';
    }
    if (is_admin() && wp_style_is('colors', 'registered')) {
        $deps[] = 'colors';
    }

    wp_enqueue_style(
        ravenkey_admin_portal_style_handle(),
        ravenkey_admin_portal_style_uri(),
        $deps,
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
add_action('admin_enqueue_scripts', 'ravenkey_admin_portal_enqueue_style', 99);
add_action('login_enqueue_scripts', 'ravenkey_admin_portal_enqueue_style');

function ravenkey_admin_portal_print_critical_overrides(): void {
    if (!is_admin()) {
        return;
    }
    echo '<style id="ravenkey-admin-critical-overrides">'
        . 'body.wp-admin.ravenkey-admin-portal{background:radial-gradient(circle at top right, rgba(120,198,237,.2), transparent 35%),radial-gradient(circle at top left, rgba(239,190,130,.12), transparent 35%),linear-gradient(180deg,#f6faff,#e8f1fc)!important;color:#1c2f46!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenuwrap,body.wp-admin.ravenkey-admin-portal #adminmenuback,body.wp-admin.ravenkey-admin-portal #adminmenu{background:linear-gradient(180deg, rgba(255,255,255,.9), rgba(242,248,255,.88)),#e5f0ff!important;border-right:1px solid rgba(34,85,138,.16)!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenu li.menu-top > a.menu-top{color:#2f4c6f!important;border-radius:999px!important;border:1px solid transparent!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenu li.menu-top:hover > a.menu-top,body.wp-admin.ravenkey-admin-portal #adminmenu li > a.menu-top:focus{background:rgba(120,198,237,.18)!important;border-color:rgba(42,110,169,.24)!important;color:#1f5f97!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenu li.current > a.menu-top,body.wp-admin.ravenkey-admin-portal #adminmenu li.wp-has-current-submenu > a.menu-top{background:rgba(120,198,237,.2)!important;border-color:rgba(42,110,169,.35)!important;color:#1e5b90!important;box-shadow:0 8px 16px rgba(28,76,122,.12)!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenu .wp-submenu{background:#f5faff!important;border:1px solid rgba(34,85,138,.16)!important;border-radius:12px!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenu .wp-submenu a{color:#355779!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #adminmenu .wp-submenu a:hover,body.wp-admin.ravenkey-admin-portal #adminmenu .wp-submenu a:focus,body.wp-admin.ravenkey-admin-portal #adminmenu .wp-submenu .current{background:rgba(120,198,237,.2)!important;color:#1f5f97!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #wpadminbar{background:#e6f1ff!important;border-bottom:1px solid rgba(34,85,138,.2)!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #wpadminbar .ab-item,body.wp-admin.ravenkey-admin-portal #wpadminbar .ab-icon,body.wp-admin.ravenkey-admin-portal #wpadminbar a{color:#36597d!important;}'
        . 'body.wp-admin.ravenkey-admin-portal #wpbody-content > .wrap{background:linear-gradient(180deg, rgba(255,255,255,.96), rgba(246,251,255,.92))!important;border:1px solid rgba(34,85,138,.14)!important;border-radius:16px!important;}'
        . '</style>';
}
add_action('admin_head', 'ravenkey_admin_portal_print_critical_overrides', 999);

function ravenkey_admin_portal_at_a_glance_text(string $content): string {
    if (!is_admin()) {
        return $content;
    }
    return 'Platform %1$s running %2$s theme.';
}
add_filter('update_right_now_text', 'ravenkey_admin_portal_at_a_glance_text');

function ravenkey_admin_portal_should_show_wp_events_news_widget(): bool {
    $raw = getenv('RAVENKEY_ENABLE_WP_EVENTS_NEWS_WIDGET');
    $enabled = is_string($raw) && in_array(strtolower(trim($raw)), ['1', 'true', 'yes', 'on'], true);

    /**
     * Filter whether the native WordPress dashboard Events/News widget stays enabled.
     * Keep this disabled for local/staff UX parity; enable in hosted environments as needed.
     */
    return (bool) apply_filters('ravenkey_enable_wp_events_news_widget', $enabled);
}

function ravenkey_admin_portal_toggle_wp_events_news_widget(): void {
    if (ravenkey_admin_portal_should_show_wp_events_news_widget()) {
        return;
    }

    // Remove "WordPress Events and News" widget from all dashboard contexts.
    remove_meta_box('dashboard_primary', 'dashboard', 'side');
    remove_meta_box('dashboard_primary', 'dashboard-network', 'side');
    remove_meta_box('dashboard_primary', 'dashboard-user', 'side');
}
add_action('wp_dashboard_setup', 'ravenkey_admin_portal_toggle_wp_events_news_widget', 1000);
add_action('wp_network_dashboard_setup', 'ravenkey_admin_portal_toggle_wp_events_news_widget', 1000);
add_action('wp_user_dashboard_setup', 'ravenkey_admin_portal_toggle_wp_events_news_widget', 1000);

function ravenkey_admin_portal_toggle_wp_events_news_ajax(): void {
    if (ravenkey_admin_portal_should_show_wp_events_news_widget()) {
        return;
    }

    // Prevent unused dashboard widget ajax requests when the widget is disabled.
    remove_action('wp_ajax_dashboard_primary', 'wp_ajax_dashboard_primary');
}
add_action('admin_init', 'ravenkey_admin_portal_toggle_wp_events_news_ajax', 1);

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

    // Replace generic Dashboard links with the portal-native admin hub.
    if ($admin_bar->get_node('dashboard') !== null) {
        $admin_bar->remove_node('dashboard');
    }
    if ($admin_bar->get_node('site-name') !== null) {
        $admin_bar->add_node([
            'id' => 'site-name',
            'href' => ravenkey_portal_dashboard_url(),
        ]);
    }

    $admin_bar->add_node([
        'id' => 'ravenkey-staff-admin-hub',
        'title' => 'Staff Admin Hub',
        'href' => ravenkey_portal_dashboard_url(),
        'meta' => ['class' => 'ravenkey-staff-admin-hub-link'],
    ]);

    $admin_bar->add_node([
        'id' => 'ravenkey-back-staff-portal',
        'title' => 'Back to Staff Portal',
        'href' => home_url('/staff-console/'),
        'meta' => ['class' => 'ravenkey-staff-admin-hub-link'],
    ]);

    if ($admin_bar->get_node('wp-logo') !== null) {
        $admin_bar->remove_node('wp-logo');
    }
}
add_action('admin_bar_menu', 'ravenkey_admin_portal_toolbar', 80);

function ravenkey_admin_portal_screen_classes(string $classes): string {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen instanceof WP_Screen) {
        return $classes;
    }
    $extras = [
        'rk-admin-screen-base-' . sanitize_html_class((string) $screen->base),
        'rk-admin-screen-id-' . sanitize_html_class((string) $screen->id),
    ];
    if ($screen->is_block_editor()) {
        $extras[] = 'rk-admin-screen-block-editor';
    }
    return trim($classes . ' ' . implode(' ', $extras));
}
add_filter('admin_body_class', 'ravenkey_admin_portal_screen_classes', 20);

function ravenkey_admin_portal_redirect_dashboard_to_hub(): void {
    if (!is_user_logged_in() || !is_admin()) {
        return;
    }
    if (wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    $self = isset($_SERVER['PHP_SELF']) ? wp_basename((string) $_SERVER['PHP_SELF']) : '';
    if (!in_array($self, ['', 'index.php'], true)) {
        return;
    }

    // Keep editors/admins in native admin dashboard; route lower roles to portal hub.
    if (current_user_can('edit_posts') || current_user_can('manage_options')) {
        return;
    }

    wp_safe_redirect(ravenkey_portal_dashboard_url());
    exit;
}
add_action('admin_init', 'ravenkey_admin_portal_redirect_dashboard_to_hub');

function ravenkey_admin_portal_dashboard_widget(): void {
    if (!current_user_can('read')) {
        return;
    }
    wp_add_dashboard_widget(
        'ravenkey_portal_ops_widget',
        'RavenKey Staff Operations',
        'ravenkey_admin_portal_dashboard_widget_render'
    );
}
add_action('wp_dashboard_setup', 'ravenkey_admin_portal_dashboard_widget');

function ravenkey_admin_portal_dashboard_widget_render(): void {
    $links = [
        ['label' => 'Staff Admin Hub', 'url' => ravenkey_portal_dashboard_url()],
        ['label' => 'Staff Settings', 'url' => home_url('/staff-settings/')],
        ['label' => 'Staff Console', 'url' => home_url('/staff-console/')],
        ['label' => 'Create Item', 'url' => home_url('/staff-create-item/')],
        ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/')],
        ['label' => 'Review Submissions', 'url' => home_url('/staff-review-submissions/')],
        ['label' => 'Review Access Requests', 'url' => home_url('/staff-review-access-requests/')],
    ];

    echo '<p>Use the portal-native staff workflows for archive operations and account governance.</p>';
    echo '<ul class="rk-admin-dashboard-links">';
    foreach ($links as $link) {
        echo '<li><a href="' . esc_url((string) $link['url']) . '">' . esc_html((string) $link['label']) . '</a></li>';
    }
    echo '</ul>';
}

function ravenkey_admin_portal_footer_text(string $text): string {
    if (!is_admin()) {
        return $text;
    }
    return 'RavenKey Institutional Portal Admin';
}
add_filter('admin_footer_text', 'ravenkey_admin_portal_footer_text');

function ravenkey_admin_portal_login_redirect(string $redirect_to, string $requested_redirect_to, $user): string {
    if (is_wp_error($user) || !$user instanceof WP_User) {
        return $redirect_to;
    }

    if (user_can($user, 'edit_posts') || user_can($user, 'manage_options')) {
        return $redirect_to;
    }

    $requested = trim($requested_redirect_to);
    if ($requested !== '' && !str_starts_with($requested, admin_url())) {
        return $redirect_to;
    }

    if (function_exists('ravenkey_is_village_editor_user') && ravenkey_is_village_editor_user($user)) {
        return function_exists('ravenkey_village_workspace_url') ? ravenkey_village_workspace_url() : home_url('/village-workspace/');
    }

    return home_url('/my-submissions/');
}
add_filter('login_redirect', 'ravenkey_admin_portal_login_redirect', 20, 3);
