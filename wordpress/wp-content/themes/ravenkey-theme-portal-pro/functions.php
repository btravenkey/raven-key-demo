<?php
function ravenkey_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array(
        'height'      => 120,
        'width'       => 420,
        'flex-height' => true,
        'flex-width'  => true,
    ));
    register_nav_menus(array(
        'primary' => __('Primary Menu', 'ravenkey'),
    ));
}
add_action('after_setup_theme', 'ravenkey_setup');
remove_action('wp_head', 'wp_generator');

function ravenkey_assets() {
    wp_enqueue_style('ravenkey-style', get_stylesheet_uri(), array(), '2.0');
    wp_enqueue_script(
        'ravenkey-navigation',
        get_template_directory_uri() . '/assets/navigation.js',
        array(),
        '1.0',
        true
    );
    if (is_page()) {
        wp_enqueue_script(
            'ravenkey-on-this-page',
            get_template_directory_uri() . '/assets/on-this-page.js',
            array(),
            '1.0',
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'ravenkey_assets');

function ravenkey_logo_url() {
    return get_template_directory_uri() . '/assets/ravenkey-logo-header.png';
}

function ravenkey_favicon_url() {
    return get_template_directory_uri() . '/assets/favicon.svg';
}

function ravenkey_print_favicon_tags() {
    $favicon = esc_url(ravenkey_favicon_url());
    echo '<link rel="icon" href="' . $favicon . '" type="image/svg+xml">' . "\n";
    echo '<link rel="shortcut icon" href="' . $favicon . '" type="image/svg+xml">' . "\n";
    echo '<meta name="theme-color" content="#000000">' . "\n";
}
add_action('wp_head', 'ravenkey_print_favicon_tags', 1);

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
    echo '<ul>';
    echo '<li><a href="' . esc_url(home_url('/about/')) . '">About</a></li>';
    echo '<li><a href="' . esc_url(home_url('/villages/')) . '">Villages</a></li>';
    echo '<li><a href="' . esc_url(home_url('/archive/')) . '">Archive</a></li>';
    echo '<li><a href="' . esc_url(home_url('/contact/')) . '">Contact</a></li>';
    echo '</ul>';
}

function ravenkey_filter_primary_menu_items($items, $args) {
    if (empty($args->theme_location) || $args->theme_location !== 'primary') {
        return $items;
    }

    $hidden_urls = [
        trailingslashit(home_url('/oral-histories/')),
        trailingslashit(home_url('/photographs/')),
        trailingslashit(home_url('/language/')),
        trailingslashit(home_url('/documents/')),
    ];

    return array_values(array_filter($items, function ($item) use ($hidden_urls) {
        $item_url = isset($item->url) ? trailingslashit($item->url) : '';
        return !in_array($item_url, $hidden_urls, true);
    }));
}
add_filter('wp_nav_menu_objects', 'ravenkey_filter_primary_menu_items', 10, 2);

function ravenkey_get_meta($post_id, $key, $default = '') {
    $value = get_post_meta($post_id, $key, true);
    return $value ? $value : $default;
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

function ravenkey_seed_notice() {
    if (current_user_can('manage_options')) {
        echo '<div class="notice"><strong>Theme note:</strong> Create pages with these slugs to unlock templates and navigation targets: <code>about</code>, <code>archive</code>, <code>oral-histories</code>, <code>photographs</code>, <code>language</code>, <code>documents</code>, and <code>contact</code>. Add villages under the custom post type <strong>Villages</strong>.</div>';
    }
}
?>
