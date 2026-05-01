<?php
/**
 * Village-scoped external workspace.
 *
 * Gives an assigned village representative a portal-native management surface
 * without exposing WordPress admin or any other village/site controls.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_village_editor_role(): string {
    return 'ravenkey_village_editor';
}

function ravenkey_village_assignment_meta_key(): string {
    return 'ravenkey_village_editor_post_id';
}

function ravenkey_village_requested_name_meta_key(): string {
    return '_rk_account_request_village_name';
}

function ravenkey_sync_village_editor_role(): void {
    $role_name = ravenkey_village_editor_role();
    if (!get_role($role_name)) {
        add_role($role_name, 'Village Workspace Manager', [
            'read' => true,
            'upload_files' => true,
        ]);
    }
    $role = get_role($role_name);
    if ($role instanceof WP_Role) {
        $role->add_cap('read');
        $role->add_cap('upload_files');
    }
}
add_action('init', 'ravenkey_sync_village_editor_role', 12);
add_action('after_switch_theme', 'ravenkey_sync_village_editor_role');

function ravenkey_get_village_editor_assigned_post_id(int $user_id = 0): int {
    $user_id = $user_id > 0 ? $user_id : (int) get_current_user_id();
    if ($user_id < 1) {
        return 0;
    }
    $post_id = (int) get_user_meta($user_id, ravenkey_village_assignment_meta_key(), true);
    return $post_id > 0 ? $post_id : 0;
}

function ravenkey_set_village_editor_assigned_post_id(int $user_id, int $village_id): void {
    if ($user_id < 1) {
        return;
    }
    if ($village_id > 0) {
        update_user_meta($user_id, ravenkey_village_assignment_meta_key(), $village_id);
        return;
    }
    delete_user_meta($user_id, ravenkey_village_assignment_meta_key());
}

function ravenkey_is_village_editor_user($user = null): bool {
    if ($user instanceof WP_User) {
        return in_array(ravenkey_village_editor_role(), (array) $user->roles, true);
    }
    $user_obj = null;
    if (is_numeric($user) && (int) $user > 0) {
        $user_obj = get_user_by('id', (int) $user);
    } elseif ($user === null) {
        $user_obj = wp_get_current_user();
    }
    return $user_obj instanceof WP_User && in_array(ravenkey_village_editor_role(), (array) $user_obj->roles, true);
}

function ravenkey_current_user_can_village_workspace(): bool {
    if (!is_user_logged_in()) {
        return false;
    }
    if (current_user_can('manage_options') || current_user_can('edit_users')) {
        return true;
    }
    return ravenkey_is_village_editor_user();
}

function ravenkey_village_workspace_url(): string {
    return home_url('/village-workspace/');
}

function ravenkey_find_village_by_name(string $name): int {
    $name = trim($name);
    if ($name === '') {
        return 0;
    }
    $slug = sanitize_title($name);
    if ($slug !== '') {
        $page = get_page_by_path($slug, OBJECT, 'village');
        if ($page instanceof WP_Post) {
            return (int) $page->ID;
        }
    }
    $match = get_posts([
        'post_type' => 'village',
        'post_status' => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => 1,
        'title' => $name,
        'orderby' => 'title',
        'order' => 'ASC',
        'suppress_filters' => false,
    ]);
    if (!empty($match[0]) && $match[0] instanceof WP_Post) {
        return (int) $match[0]->ID;
    }
    return 0;
}

function ravenkey_village_workspace_page_map(): array {
    return [
        'village-workspace' => ['title' => 'Village Workspace', 'template' => 'page-village-workspace.php'],
        'village-create-item' => ['title' => 'Village Create Item', 'template' => 'page-village-create-item.php'],
        'village-create-item-set' => ['title' => 'Village Create Collection', 'template' => 'page-village-create-item-set.php'],
    ];
}

function ravenkey_ensure_village_workspace_page(): void {
    if (!function_exists('ravenkey_ensure_submission_page')) {
        return;
    }
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    foreach (ravenkey_village_workspace_page_map() as $slug => $config) {
        ravenkey_ensure_submission_page($slug, (string) $config['title'], (string) $config['template']);
    }
}
add_action('after_switch_theme', 'ravenkey_ensure_village_workspace_page');
add_action('init', 'ravenkey_ensure_village_workspace_page', 15);
add_action('admin_init', 'ravenkey_ensure_village_workspace_page');

function ravenkey_village_workspace_notice(): array {
    $status = sanitize_key((string) ($_GET['rk_village_workspace'] ?? ''));
    if ($status === 'saved') {
        return ['status' => 'success', 'message' => 'Village workspace changes saved.'];
    }
    if ($status === 'forbidden') {
        return ['status' => 'error', 'message' => 'You do not have permission to update this village workspace.'];
    }
    if ($status === 'missing') {
        return ['status' => 'error', 'message' => 'No village is assigned to this account yet.'];
    }
    if ($status === 'invalid') {
        return ['status' => 'error', 'message' => 'Please review the workspace fields and try again.'];
    }
    return ['status' => '', 'message' => ''];
}

function ravenkey_render_village_workspace_gate(string $title = 'Village workspace access required', string $message = 'This workspace is only available to approved village representatives.'): void {
    $request_access_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
    ?>
    <main class="site-shell page-shell rkx-v3-shell rkx-staff-shell-v3">
      <article class="rkx-prose">
        <p class="rkx-kicker">Village Access</p>
        <h1 class="rkx-page-title"><?php echo esc_html($title); ?></h1>
        <p class="rkx-page-copy"><?php echo esc_html($message); ?></p>
        <div class="cta-row">
          <?php if (!is_user_logged_in()): ?>
          <button class="btn btn-primary" type="button" data-login-modal-open>Portal Login</button>
          <?php endif; ?>
          <a class="btn btn-ghost" href="<?php echo esc_url($request_access_url); ?>">Request Access</a>
        </div>
      </article>
    </main>
    <?php
}

function ravenkey_redirect_village_editor_admin_access(): void {
    if (!is_admin() || !is_user_logged_in()) {
        return;
    }
    if (current_user_can('manage_options') || current_user_can('edit_users')) {
        return;
    }
    if (!ravenkey_is_village_editor_user()) {
        return;
    }
    if (wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    $self = isset($_SERVER['PHP_SELF']) ? wp_basename((string) $_SERVER['PHP_SELF']) : '';
    if (in_array($self, ['admin-post.php', 'async-upload.php'], true)) {
        return;
    }
    wp_safe_redirect(ravenkey_village_workspace_url());
    exit;
}
add_action('admin_init', 'ravenkey_redirect_village_editor_admin_access', 5);

function ravenkey_village_workspace_save_redirect(string $status): void {
    wp_safe_redirect(add_query_arg('rk_village_workspace', $status, ravenkey_village_workspace_url()));
    exit;
}

function ravenkey_handle_village_workspace_save(): void {
    if (!is_user_logged_in()) {
        ravenkey_village_workspace_save_redirect('forbidden');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_village_workspace_nonce'] ?? ''), 'rk_village_workspace_save')) {
        ravenkey_village_workspace_save_redirect('forbidden');
    }

    $user_id = (int) get_current_user_id();
    $village_id = ravenkey_get_village_editor_assigned_post_id($user_id);
    if ($village_id < 1) {
        ravenkey_village_workspace_save_redirect('missing');
    }
    if (!(current_user_can('manage_options') || current_user_can('edit_users') || ravenkey_is_village_editor_user($user_id))) {
        ravenkey_village_workspace_save_redirect('forbidden');
    }

    $post = get_post($village_id);
    if (!$post instanceof WP_Post || $post->post_type !== 'village') {
        ravenkey_village_workspace_save_redirect('missing');
    }

    $title = sanitize_text_field((string) ($_POST['village_title'] ?? ''));
    $current_key = function_exists('ravenkey_get_village_key') ? ravenkey_get_village_key($village_id) : sanitize_title((string) $post->post_name);
    $village_key = sanitize_title((string) ($_POST['village_key'] ?? ''));
    $excerpt = sanitize_textarea_field((string) ($_POST['village_excerpt'] ?? ''));
    $content = wp_kses_post((string) ($_POST['village_overview'] ?? ''));
    $region = sanitize_text_field((string) ($_POST['village_region'] ?? ''));
    $status = sanitize_text_field((string) ($_POST['village_status'] ?? ''));

    if ($title === '' || $excerpt === '' || trim(wp_strip_all_tags($content)) === '') {
        ravenkey_village_workspace_save_redirect('invalid');
    }
    if ($village_key === '') {
        $village_key = $current_key !== '' ? $current_key : sanitize_title((string) $post->post_name);
    }

    wp_update_post([
        'ID' => $village_id,
        'post_title' => $title,
        'post_excerpt' => $excerpt,
        'post_content' => $content,
    ]);

    update_post_meta($village_id, 'ravenkey_village_key', $village_key);
    update_post_meta($village_id, 'ravenkey_region', $region !== '' ? $region : 'Alaska');
    update_post_meta($village_id, 'ravenkey_status', $status !== '' ? $status : 'Village');

    ravenkey_village_workspace_save_redirect('saved');
}
add_action('admin_post_rk_village_workspace_save', 'ravenkey_handle_village_workspace_save');
