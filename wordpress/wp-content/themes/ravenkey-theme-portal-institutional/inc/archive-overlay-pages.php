<?php
/**
 * Portal overlay archive page helpers.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_ensure_archive_overlay_page(string $slug, string $title, string $template): void {
    if (function_exists('ravenkey_ensure_submission_page')) {
        ravenkey_ensure_submission_page($slug, $title, $template);
        return;
    }

    $page = get_page_by_path($slug);
    $page_id = 0;
    if (!$page instanceof WP_Post) {
        $page_id = wp_insert_post([
            'post_title' => $title,
            'post_name' => $slug,
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_content' => '',
        ]);
    } else {
        $page_id = (int) $page->ID;
        if ($page->post_status !== 'publish') {
            wp_update_post([
                'ID' => $page_id,
                'post_status' => 'publish',
            ]);
        }
    }

    if ((int) $page_id > 0) {
        update_post_meta((int) $page_id, '_wp_page_template', $template);
    }
}

function ravenkey_ensure_archive_overlay_pages(): void {
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    ravenkey_ensure_archive_overlay_page('archive-items', 'Archive Items', 'page-archive-items.php');
    ravenkey_ensure_archive_overlay_page('archive-item-sets', 'Archive Collections', 'page-archive-item-sets.php');
    ravenkey_ensure_archive_overlay_page('archive-item', 'Archive Item Detail', 'page-archive-item.php');
    ravenkey_ensure_archive_overlay_page('archive-item-set', 'Archive Collection Detail', 'page-archive-item-set.php');
}
add_action('after_switch_theme', 'ravenkey_ensure_archive_overlay_pages');
add_action('admin_init', 'ravenkey_ensure_archive_overlay_pages');
