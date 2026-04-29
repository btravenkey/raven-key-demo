<?php
/**
 * RavenKey LLC staff console helpers.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_current_user_can_staff_console(): bool {
    if (!is_user_logged_in()) {
        return false;
    }
    if (function_exists('ravenkey_current_user_can_review_submissions') && ravenkey_current_user_can_review_submissions()) {
        return true;
    }
    return current_user_can('list_users') || current_user_can('manage_options');
}

function ravenkey_count_posts_with_status(string $post_type, string $status): int {
    $query = new WP_Query([
        'post_type' => $post_type,
        'post_status' => $status,
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => false,
        'cache_results' => false,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ]);
    return (int) ($query->found_posts ?? 0);
}

function ravenkey_get_staff_console_counts(): array {
    $submission_type = function_exists('ravenkey_submission_cpt') ? ravenkey_submission_cpt() : 'ravenkey_submission';
    $access_type = function_exists('ravenkey_account_request_cpt') ? ravenkey_account_request_cpt() : 'rk_account_request';

    return [
        'submission_pending' => ravenkey_count_posts_with_status($submission_type, 'pending_review'),
        'submission_followup' => ravenkey_count_posts_with_status($submission_type, 'needs_followup'),
        'access_pending' => ravenkey_count_posts_with_status($access_type, 'pending_review'),
        'access_followup' => ravenkey_count_posts_with_status($access_type, 'needs_followup'),
    ];
}

function ravenkey_ensure_staff_console_page(): void {
    if (!function_exists('ravenkey_ensure_submission_page')) {
        return;
    }
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    ravenkey_ensure_submission_page('staff-console', 'Staff Console', 'page-staff-console.php');
}
add_action('after_switch_theme', 'ravenkey_ensure_staff_console_page');
add_action('admin_init', 'ravenkey_ensure_staff_console_page');
