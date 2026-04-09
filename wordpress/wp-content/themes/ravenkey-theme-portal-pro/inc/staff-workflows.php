<?php
/**
 * Staff portal workflow pages and handlers.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_staff_workflow_page_map(): array {
    return [
        'staff-create-item-set' => ['title' => 'Staff Create Item Set', 'template' => 'page-staff-create-item-set.php'],
        'staff-create-item' => ['title' => 'Staff Create Item', 'template' => 'page-staff-create-item.php'],
        'staff-archive-review' => ['title' => 'Staff Archive Review', 'template' => 'page-staff-archive-review.php'],
        'staff-review-submissions' => ['title' => 'Staff Review Submissions', 'template' => 'page-staff-review-submissions.php'],
        'staff-review-access-requests' => ['title' => 'Staff Review Access Requests', 'template' => 'page-staff-review-access-requests.php'],
        'staff-manage-users' => ['title' => 'Staff Manage Users', 'template' => 'page-staff-manage-users.php'],
    ];
}

function ravenkey_ensure_staff_workflow_pages(): void {
    if (!function_exists('ravenkey_ensure_submission_page')) {
        return;
    }
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    foreach (ravenkey_staff_workflow_page_map() as $slug => $config) {
        ravenkey_ensure_submission_page($slug, (string) $config['title'], (string) $config['template']);
    }
}
add_action('after_switch_theme', 'ravenkey_ensure_staff_workflow_pages');
add_action('admin_init', 'ravenkey_ensure_staff_workflow_pages');

function ravenkey_staff_workflow_status_summary(string $kind): array {
    $status = sanitize_key((string) ($_GET['staff_status'] ?? ''));
    $message = sanitize_text_field((string) ($_GET['staff_message'] ?? ''));
    if ($status === '' || $message === '') {
        return ['status' => '', 'message' => ''];
    }
    if (!in_array($status, ['success', 'error'], true)) {
        return ['status' => '', 'message' => ''];
    }
    if ($kind === 'users' && !current_user_can('edit_users')) {
        return ['status' => 'error', 'message' => 'You do not have permission to manage users.'];
    }
    if (($kind === 'submissions' || $kind === 'access') && !ravenkey_current_user_can_staff_console()) {
        return ['status' => 'error', 'message' => 'You do not have staff access.'];
    }
    return ['status' => $status, 'message' => $message];
}

function ravenkey_staff_redirect_with_message(string $basePath, string $status, string $message): void {
    wp_safe_redirect(add_query_arg([
        'staff_status' => $status,
        'staff_message' => $message,
    ], home_url($basePath)));
    exit;
}

function ravenkey_staff_handle_submission_update(): void {
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        ravenkey_staff_redirect_with_message('/staff-review-submissions/', 'error', 'Staff access required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_submission_nonce'] ?? ''), 'rk_staff_submission_update')) {
        ravenkey_staff_redirect_with_message('/staff-review-submissions/', 'error', 'Security check failed.');
    }

    $submission_id = (int) ($_POST['submission_id'] ?? 0);
    $submission_type = function_exists('ravenkey_submission_cpt') ? ravenkey_submission_cpt() : 'ravenkey_submission';
    $post = get_post($submission_id);
    if (!$post instanceof WP_Post || $post->post_type !== $submission_type) {
        ravenkey_staff_redirect_with_message('/staff-review-submissions/', 'error', 'Submission not found.');
    }

    $allowed = array_keys(function_exists('ravenkey_submission_statuses') ? ravenkey_submission_statuses() : []);
    $status = sanitize_key((string) ($_POST['submission_status'] ?? 'pending_review'));
    if (!in_array($status, $allowed, true)) {
        $status = 'pending_review';
    }
    wp_update_post([
        'ID' => $submission_id,
        'post_status' => $status,
    ]);

    ravenkey_staff_redirect_with_message('/staff-review-submissions/', 'success', 'Submission updated.');
}
add_action('admin_post_rk_staff_submission_update', 'ravenkey_staff_handle_submission_update');

function ravenkey_staff_handle_access_request_update(): void {
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        ravenkey_staff_redirect_with_message('/staff-review-access-requests/', 'error', 'Staff access required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_access_nonce'] ?? ''), 'rk_staff_access_update')) {
        ravenkey_staff_redirect_with_message('/staff-review-access-requests/', 'error', 'Security check failed.');
    }

    $request_id = (int) ($_POST['request_id'] ?? 0);
    $request_type = function_exists('ravenkey_account_request_cpt') ? ravenkey_account_request_cpt() : 'rk_account_request';
    $post = get_post($request_id);
    if (!$post instanceof WP_Post || $post->post_type !== $request_type) {
        ravenkey_staff_redirect_with_message('/staff-review-access-requests/', 'error', 'Access request not found.');
    }

    $allowed = array_keys(function_exists('ravenkey_account_request_statuses') ? ravenkey_account_request_statuses() : []);
    $status = sanitize_key((string) ($_POST['request_status'] ?? 'pending_review'));
    if (!in_array($status, $allowed, true)) {
        $status = 'pending_review';
    }
    wp_update_post([
        'ID' => $request_id,
        'post_status' => $status,
    ]);

    ravenkey_staff_redirect_with_message('/staff-review-access-requests/', 'success', 'Access request updated.');
}
add_action('admin_post_rk_staff_access_update', 'ravenkey_staff_handle_access_request_update');

function ravenkey_staff_handle_user_role_update(): void {
    if (!is_user_logged_in() || !current_user_can('edit_users')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_user_nonce'] ?? ''), 'rk_staff_user_update')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Security check failed.');
    }

    $user_id = (int) ($_POST['user_id'] ?? 0);
    $role = sanitize_key((string) ($_POST['user_role'] ?? ''));
    $allowed_roles = ['ravenkey_submitter', 'ravenkey_archivist', 'editor'];
    if (current_user_can('manage_options')) {
        $allowed_roles[] = 'administrator';
    }
    if (!in_array($role, $allowed_roles, true)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Invalid role.');
    }

    $user = get_user_by('id', $user_id);
    if (!$user instanceof WP_User) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User not found.');
    }
    $user->set_role($role);
    ravenkey_staff_redirect_with_message('/staff-manage-users/', 'success', 'User role updated.');
}
add_action('admin_post_rk_staff_user_update', 'ravenkey_staff_handle_user_role_update');
