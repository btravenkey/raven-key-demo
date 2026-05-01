<?php
/**
 * RavenKey account request workflow.
 *
 * Public request form + staff review + approve provisioning into portal and Omeka systems.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_account_request_cpt(): string {
    return 'rk_account_request';
}

function ravenkey_account_request_statuses(): array {
    return [
        'pending_review' => 'Pending Review',
        'needs_followup' => 'Needs Follow-up',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
}

function ravenkey_account_request_roles(): array {
    return [
        'submitter' => 'Submitter',
        'archivist' => 'Archivist',
        'editor' => 'Editor',
        'village_editor' => 'Village Workspace Manager',
    ];
}

function ravenkey_account_request_login_methods(): array {
    return [
        'portal' => 'Portal login (email + password)',
        'google' => 'Google (planned)',
        'microsoft' => 'Microsoft (planned)',
        'apple' => 'Apple (planned)',
    ];
}

function ravenkey_account_request_meta_map(): array {
    return [
        'name' => '_rk_account_request_name',
        'email' => '_rk_account_request_email',
        'phone' => '_rk_account_request_phone',
        'requested_role' => '_rk_account_request_role',
        'login_method' => '_rk_account_request_login_method',
        'password_encrypted' => '_rk_account_request_password_enc',
        'reason' => '_rk_account_request_reason',
        'organization' => '_rk_account_request_org',
        'village_name' => function_exists('ravenkey_village_requested_name_meta_key') ? ravenkey_village_requested_name_meta_key() : '_rk_account_request_village_name',
        'review_notes' => '_rk_account_request_review_notes',
        'provision_status' => '_rk_account_request_provision_status',
        'provision_error' => '_rk_account_request_provision_error',
        'wp_user_id' => '_rk_account_request_wp_user_id',
        'omeka_user_id' => '_rk_account_request_omeka_user_id',
    ];
}

function ravenkey_encrypt_account_request_secret(string $plaintext): string {
    $plaintext = trim($plaintext);
    if ($plaintext === '') {
        return '';
    }
    if (!function_exists('openssl_encrypt')) {
        return '';
    }
    $key = hash('sha256', (string) wp_salt('auth'), true);
    $iv = random_bytes(16);
    $ciphertext = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false) {
        return '';
    }
    return base64_encode($iv) . ':' . base64_encode($ciphertext);
}

function ravenkey_decrypt_account_request_secret(string $encoded): string {
    $encoded = trim($encoded);
    if ($encoded === '' || !function_exists('openssl_decrypt')) {
        return '';
    }
    $parts = explode(':', $encoded, 2);
    if (count($parts) !== 2) {
        return '';
    }
    $iv = base64_decode($parts[0], true);
    $ciphertext = base64_decode($parts[1], true);
    if (!is_string($iv) || !is_string($ciphertext) || strlen($iv) !== 16) {
        return '';
    }
    $key = hash('sha256', (string) wp_salt('auth'), true);
    $plaintext = openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return is_string($plaintext) ? $plaintext : '';
}

function ravenkey_account_request_can_review(): bool {
    if (function_exists('ravenkey_current_user_can_review_submissions') && ravenkey_current_user_can_review_submissions()) {
        return true;
    }
    return current_user_can('manage_options');
}

function ravenkey_notify_account_request_received(int $post_id): void {
    $meta = ravenkey_account_request_meta_map();
    $name = (string) get_post_meta($post_id, $meta['name'], true);
    $email = (string) get_post_meta($post_id, $meta['email'], true);
    $role = (string) get_post_meta($post_id, $meta['requested_role'], true);
    $login_method = (string) get_post_meta($post_id, $meta['login_method'], true);
    $village_name = (string) get_post_meta($post_id, $meta['village_name'], true);
    $login_methods = ravenkey_account_request_login_methods();

    $admin_to = (string) get_option('admin_email');
    $subject = '[RavenKey] New account request';
    $body = implode("\n", [
        'A new account access request has been submitted.',
        '',
        'Request ID: ' . $post_id,
        'Name: ' . $name,
        'Email: ' . $email,
        'Requested role: ' . $role,
        'Village: ' . ($village_name !== '' ? $village_name : 'Not provided'),
        'Preferred login method: ' . ($login_methods[$login_method] ?? $login_method),
        'Review URL: ' . admin_url('post.php?post=' . $post_id . '&action=edit'),
    ]);
    wp_mail($admin_to, $subject, $body, ['Content-Type: text/plain; charset=UTF-8']);

    if (is_email($email)) {
        wp_mail(
            $email,
            'RavenKey access request received',
            "Your account request has been received and is pending review.\n\nWe will contact you when your request is processed.",
            ['Content-Type: text/plain; charset=UTF-8']
        );
    }
}

function ravenkey_notify_account_request_provisioned(int $post_id): void {
    $meta = ravenkey_account_request_meta_map();
    $email = (string) get_post_meta($post_id, $meta['email'], true);
    if (!is_email($email)) {
        return;
    }
    wp_mail(
        $email,
        'RavenKey access approved',
        "Your access request has been approved.\n\nYour portal and archive accounts have been provisioned. Please use the RavenKey portal login.",
        ['Content-Type: text/plain; charset=UTF-8']
    );
}

function ravenkey_register_account_request_cpt(): void {
    register_post_type(ravenkey_account_request_cpt(), [
        'labels' => [
            'name' => 'Account Requests',
            'singular_name' => 'Account Request',
            'menu_name' => 'Account Requests',
            'add_new_item' => 'Add Account Request',
            'edit_item' => 'Review Account Request',
            'view_item' => 'View Account Request',
            'search_items' => 'Search Account Requests',
            'not_found' => 'No account requests found',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_position' => 26,
        'menu_icon' => 'dashicons-id',
        'show_in_admin_bar' => false,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'supports' => ['title'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
}
add_action('init', 'ravenkey_register_account_request_cpt', 14);

function ravenkey_register_account_request_statuses(): void {
    foreach (ravenkey_account_request_statuses() as $slug => $label) {
        register_post_status($slug, [
            'label' => $label,
            'public' => false,
            'internal' => false,
            'exclude_from_search' => true,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop($label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>'),
        ]);
    }
}
add_action('init', 'ravenkey_register_account_request_statuses', 15);

function ravenkey_ensure_account_request_page(): void {
    if (!function_exists('ravenkey_ensure_submission_page')) {
        return;
    }
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    ravenkey_ensure_submission_page('request-access', 'Request Access', 'page-request-access.php');
}
add_action('after_switch_theme', 'ravenkey_ensure_account_request_page');
add_action('admin_init', 'ravenkey_ensure_account_request_page');

function ravenkey_get_account_request_form_state(): array {
    $state = [
        'submitted' => false,
        'success' => false,
        'errors' => [],
        'request_id' => 0,
        'values' => [
            'name' => '',
            'email' => '',
            'phone' => '',
            'requested_role' => 'submitter',
            'login_method' => 'portal',
            'organization' => '',
            'village_name' => '',
            'reason' => '',
        ],
    ];

    $result = sanitize_key((string) ($_GET['rk_account_request'] ?? ''));
    $feedback_key = sanitize_key((string) ($_GET['rk_account_request_feedback'] ?? ''));
    if (($result === 'success' || $result === 'error') && $feedback_key !== '') {
        $payload = get_transient('rk_account_request_feedback_' . $feedback_key);
        if (is_array($payload)) {
            if (!empty($payload['values']) && is_array($payload['values'])) {
                $state['values'] = array_merge($state['values'], $payload['values']);
            }
            if (!empty($payload['errors']) && is_array($payload['errors'])) {
                $state['errors'] = array_values(array_map('strval', $payload['errors']));
            }
            if (!empty($payload['request_id'])) {
                $state['request_id'] = (int) $payload['request_id'];
            }
            delete_transient('rk_account_request_feedback_' . $feedback_key);
        }
        $state['submitted'] = true;
        $state['success'] = ($result === 'success');
        return $state;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $state;
    }
    if (($_POST['ravenkey_account_request_action'] ?? '') !== 'request_access') {
        return $state;
    }
    $state['submitted'] = true;

    if (!isset($_POST['ravenkey_account_request_nonce']) || !wp_verify_nonce((string) $_POST['ravenkey_account_request_nonce'], 'ravenkey_account_request')) {
        $state['errors'][] = 'Security check failed. Please refresh and try again.';
        return $state;
    }

    $honeypot = trim((string) ($_POST['website'] ?? ''));
    if ($honeypot !== '') {
        $state['success'] = true;
        return $state;
    }

    $values = [
        'name' => sanitize_text_field((string) ($_POST['name'] ?? '')),
        'email' => sanitize_email((string) ($_POST['email'] ?? '')),
        'phone' => sanitize_text_field((string) ($_POST['phone'] ?? '')),
        'requested_role' => sanitize_key((string) ($_POST['requested_role'] ?? 'submitter')),
        'login_method' => sanitize_key((string) ($_POST['login_method'] ?? 'portal')),
        'organization' => sanitize_text_field((string) ($_POST['organization'] ?? '')),
        'village_name' => sanitize_text_field((string) ($_POST['village_name'] ?? '')),
        'reason' => sanitize_textarea_field((string) ($_POST['reason'] ?? '')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $password_confirm = (string) ($_POST['password_confirm'] ?? '');
    $state['values'] = $values;

    if ($values['name'] === '') {
        $state['errors'][] = 'Name is required.';
    }
    if (!is_email($values['email'])) {
        $state['errors'][] = 'A valid email address is required.';
    }
    if (!array_key_exists($values['requested_role'], ravenkey_account_request_roles())) {
        $state['errors'][] = 'Please select a valid access role.';
    }
    if ($values['requested_role'] === 'village_editor' && $values['village_name'] === '') {
        $state['errors'][] = 'Village / community is required for a village workspace request.';
    }
    if (!array_key_exists($values['login_method'], ravenkey_account_request_login_methods())) {
        $state['errors'][] = 'Please select a valid preferred login method.';
    }
    if ($values['reason'] === '') {
        $state['errors'][] = 'Please tell us why you need access.';
    }
    if (strlen($password) < 10) {
        $state['errors'][] = 'Password must be at least 10 characters.';
    }
    if ($password !== $password_confirm) {
        $state['errors'][] = 'Password confirmation does not match.';
    }

    if (!empty($state['errors'])) {
        return $state;
    }

    $post_id = wp_insert_post([
        'post_type' => ravenkey_account_request_cpt(),
        'post_status' => 'pending_review',
        'post_title' => sprintf('Access Request: %s (%s)', $values['name'], $values['requested_role']),
    ], true);
    if (is_wp_error($post_id)) {
        $state['errors'][] = 'Unable to save request right now. Please try again.';
        return $state;
    }
    $post_id = (int) $post_id;

    $meta_map = ravenkey_account_request_meta_map();
    update_post_meta($post_id, $meta_map['name'], $values['name']);
    update_post_meta($post_id, $meta_map['email'], $values['email']);
    update_post_meta($post_id, $meta_map['phone'], $values['phone']);
    update_post_meta($post_id, $meta_map['requested_role'], $values['requested_role']);
    update_post_meta($post_id, $meta_map['login_method'], $values['login_method']);
    update_post_meta($post_id, $meta_map['password_encrypted'], ravenkey_encrypt_account_request_secret($password));
    update_post_meta($post_id, $meta_map['organization'], $values['organization']);
    update_post_meta($post_id, $meta_map['village_name'], $values['village_name']);
    update_post_meta($post_id, $meta_map['reason'], $values['reason']);
    update_post_meta($post_id, $meta_map['provision_status'], 'pending_review');
    update_post_meta($post_id, $meta_map['provision_error'], '');
    ravenkey_notify_account_request_received($post_id);

    $state['request_id'] = $post_id;
    $state['success'] = true;
    return $state;
}

function ravenkey_handle_account_request_submission(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    $default_request_access_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
    $redirect_to = esc_url_raw((string) ($_POST['redirect_to'] ?? $default_request_access_url));
    if ($redirect_to === '') {
        $redirect_to = $default_request_access_url;
    }

    $state = ravenkey_get_account_request_form_state();
    if (!$state['submitted']) {
        wp_safe_redirect(add_query_arg('rk_account_request', 'error', $redirect_to));
        exit;
    }

    $feedback_key = wp_generate_password(12, false, false);
    set_transient('rk_account_request_feedback_' . $feedback_key, [
        'errors' => $state['errors'] ?? [],
        'values' => $state['values'] ?? [],
        'request_id' => (int) ($state['request_id'] ?? 0),
    ], 15 * MINUTE_IN_SECONDS);

    wp_safe_redirect(add_query_arg([
        'rk_account_request' => !empty($state['success']) ? 'success' : 'error',
        'rk_account_request_feedback' => $feedback_key,
    ], $redirect_to));
    exit;
}
add_action('admin_post_nopriv_ravenkey_submit_account_request', 'ravenkey_handle_account_request_submission');
add_action('admin_post_ravenkey_submit_account_request', 'ravenkey_handle_account_request_submission');

function ravenkey_account_request_admin_columns(array $columns): array {
    $updated = [];
    foreach ($columns as $key => $label) {
        $updated[$key] = $label;
        if ($key === 'title') {
            $updated['rk_email'] = 'Email';
            $updated['rk_role'] = 'Requested Role';
            $updated['rk_provision'] = 'Provisioning';
        }
    }
    return $updated;
}
add_filter('manage_' . ravenkey_account_request_cpt() . '_posts_columns', 'ravenkey_account_request_admin_columns');

function ravenkey_render_account_request_admin_column(string $column, int $post_id): void {
    $meta = ravenkey_account_request_meta_map();
    if ($column === 'rk_email') {
        echo esc_html((string) get_post_meta($post_id, $meta['email'], true));
        return;
    }
    if ($column === 'rk_role') {
        $role = (string) get_post_meta($post_id, $meta['requested_role'], true);
        $roles = ravenkey_account_request_roles();
        echo esc_html($roles[$role] ?? $role);
        return;
    }
    if ($column === 'rk_provision') {
        echo esc_html((string) get_post_meta($post_id, $meta['provision_status'], true));
    }
}
add_action('manage_' . ravenkey_account_request_cpt() . '_posts_custom_column', 'ravenkey_render_account_request_admin_column', 10, 2);

function ravenkey_add_account_request_meta_boxes(): void {
    add_meta_box(
        'ravenkey_account_request_details',
        'Request Details',
        'ravenkey_render_account_request_details_meta_box',
        ravenkey_account_request_cpt(),
        'normal',
        'high'
    );

    if (ravenkey_account_request_can_review()) {
        add_meta_box(
            'ravenkey_account_request_review',
            'Review & Provision',
            'ravenkey_render_account_request_review_meta_box',
            ravenkey_account_request_cpt(),
            'side',
            'high'
        );
    }
}
add_action('add_meta_boxes_' . ravenkey_account_request_cpt(), 'ravenkey_add_account_request_meta_boxes');

function ravenkey_render_account_request_details_meta_box(WP_Post $post): void {
    $meta = ravenkey_account_request_meta_map();
    $roles = ravenkey_account_request_roles();
    $login_methods = ravenkey_account_request_login_methods();
    $requested_role = (string) get_post_meta($post->ID, $meta['requested_role'], true);
    $login_method = (string) get_post_meta($post->ID, $meta['login_method'], true);

    echo '<table class="widefat striped" style="border:none"><tbody>';
    echo '<tr><th style="width:220px">Name</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['name'], true)) . '</td></tr>';
    echo '<tr><th>Email</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['email'], true)) . '</td></tr>';
    echo '<tr><th>Phone</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['phone'], true)) . '</td></tr>';
    echo '<tr><th>Organization</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['organization'], true)) . '</td></tr>';
    echo '<tr><th>Requested Role</th><td>' . esc_html($roles[$requested_role] ?? $requested_role) . '</td></tr>';
    echo '<tr><th>Preferred Login</th><td>' . esc_html($login_methods[$login_method] ?? $login_method) . '</td></tr>';
    echo '<tr><th>Reason</th><td>' . nl2br(esc_html((string) get_post_meta($post->ID, $meta['reason'], true))) . '</td></tr>';
    echo '</tbody></table>';
}

function ravenkey_render_account_request_review_meta_box(WP_Post $post): void {
    $meta = ravenkey_account_request_meta_map();
    wp_nonce_field('ravenkey_account_request_review_update', 'ravenkey_account_request_review_nonce');

    $provision_status = (string) get_post_meta($post->ID, $meta['provision_status'], true);
    $provision_error = (string) get_post_meta($post->ID, $meta['provision_error'], true);
    $wp_user_id = (int) get_post_meta($post->ID, $meta['wp_user_id'], true);
    $omeka_user_id = (string) get_post_meta($post->ID, $meta['omeka_user_id'], true);

    echo '<p><label for="ravenkey_account_request_status"><strong>Status</strong></label><br>';
    echo '<select id="ravenkey_account_request_status" name="ravenkey_account_request_status" style="width:100%;">';
    foreach (array_merge(['draft' => 'Draft'], ravenkey_account_request_statuses()) as $slug => $label) {
        echo '<option value="' . esc_attr($slug) . '"' . selected((string) $post->post_status, $slug, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></p>';

    echo '<p><label for="ravenkey_account_request_review_notes"><strong>Review Notes</strong></label>';
    echo '<textarea id="ravenkey_account_request_review_notes" name="ravenkey_account_request_review_notes" rows="6" style="width:100%;">' . esc_textarea((string) get_post_meta($post->ID, $meta['review_notes'], true)) . '</textarea></p>';
    echo '<p><strong>Decision</strong><br>';
    echo '<label style="display:block;margin-bottom:6px"><input type="checkbox" id="rk-account-approve" name="rk_account_request_decision_approve" value="1"' . checked((string) $post->post_status, 'approved', false) . '> Approved</label>';
    echo '<label style="display:block"><input type="checkbox" id="rk-account-reject" name="rk_account_request_decision_reject" value="1"' . checked((string) $post->post_status, 'rejected', false) . '> Not approved</label></p>';
    echo '<script>(function(){var a=document.getElementById("rk-account-approve"),r=document.getElementById("rk-account-reject");if(!a||!r){return;}a.addEventListener("change",function(){if(a.checked){r.checked=false;}});r.addEventListener("change",function(){if(r.checked){a.checked=false;}});}());</script>';

    echo '<p><strong>Provision status:</strong> ' . esc_html($provision_status !== '' ? $provision_status : 'pending_review') . '</p>';
    if ($wp_user_id > 0) {
        echo '<p><strong>WP user:</strong> ' . esc_html((string) $wp_user_id) . '</p>';
    }
    if ($omeka_user_id !== '') {
        echo '<p><strong>Archive user:</strong> ' . esc_html($omeka_user_id) . '</p>';
    }
    if ($provision_error !== '') {
        echo '<p class="description" style="color:#b32d2e;"><strong>Provision error:</strong><br>' . esc_html($provision_error) . '</p>';
    }
}

function ravenkey_save_account_request_review_meta(int $post_id, WP_Post $post): void {
    if ($post->post_type !== ravenkey_account_request_cpt()) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (!ravenkey_account_request_can_review()) {
        return;
    }
    if (!isset($_POST['ravenkey_account_request_review_nonce']) || !wp_verify_nonce((string) $_POST['ravenkey_account_request_review_nonce'], 'ravenkey_account_request_review_update')) {
        return;
    }

    $meta = ravenkey_account_request_meta_map();
    update_post_meta($post_id, $meta['review_notes'], sanitize_textarea_field((string) ($_POST['ravenkey_account_request_review_notes'] ?? '')));

    $approve = !empty($_POST['rk_account_request_decision_approve']);
    $reject = !empty($_POST['rk_account_request_decision_reject']);
    if ($approve xor $reject) {
        $requested_status = $approve ? 'approved' : 'rejected';
    } else {
        $requested_status = sanitize_key((string) ($_POST['ravenkey_account_request_status'] ?? ''));
    }
    $allowed_statuses = array_merge(['draft'], array_keys(ravenkey_account_request_statuses()));
    if ($requested_status === '' || !in_array($requested_status, $allowed_statuses, true)) {
        return;
    }
    if ($requested_status === $post->post_status) {
        return;
    }

    remove_action('save_post', 'ravenkey_save_account_request_review_meta', 10);
    wp_update_post([
        'ID' => $post_id,
        'post_status' => $requested_status,
    ]);
    add_action('save_post', 'ravenkey_save_account_request_review_meta', 10, 2);
}
add_action('save_post', 'ravenkey_save_account_request_review_meta', 10, 2);

function ravenkey_account_request_admin_guard(): void {
    if (!is_admin()) {
        return;
    }
    $post_type = '';
    if (isset($_GET['post_type'])) {
        $post_type = sanitize_key((string) $_GET['post_type']);
    } elseif (isset($_GET['post'])) {
        $post_type = (string) get_post_type((int) $_GET['post']);
    }
    if ($post_type !== ravenkey_account_request_cpt()) {
        return;
    }
    if (ravenkey_account_request_can_review()) {
        return;
    }
    wp_safe_redirect(admin_url());
    exit;
}
add_action('admin_init', 'ravenkey_account_request_admin_guard');

function ravenkey_requested_role_to_wp_role(string $requested_role): string {
    if ($requested_role === 'archivist') {
        return 'ravenkey_archivist';
    }
    if ($requested_role === 'editor') {
        return 'editor';
    }
    if ($requested_role === 'village_editor') {
        return function_exists('ravenkey_village_editor_role') ? ravenkey_village_editor_role() : 'ravenkey_village_editor';
    }
    return 'ravenkey_submitter';
}

function ravenkey_requested_role_to_omeka_role(string $requested_role): string {
    if ($requested_role === 'archivist') {
        return 'reviewer';
    }
    if ($requested_role === 'editor') {
        return 'editor';
    }
    if ($requested_role === 'village_editor') {
        return 'author';
    }
    return 'author';
}

function ravenkey_account_request_get_omeka_api_credentials(): array {
    $identity = trim((string) getenv('OMEKA_ACCOUNT_PROVISION_KEY_IDENTITY'));
    $credential = trim((string) getenv('OMEKA_ACCOUNT_PROVISION_KEY_CREDENTIAL'));

    if ($identity === '' || $credential === '') {
        $bridge = get_option('ravenkey_archive_bridge_options', []);
        if (is_array($bridge)) {
            if ($identity === '') {
                $identity = trim((string) ($bridge['publish_api_key_identity'] ?? ''));
            }
            if ($credential === '') {
                $credential = trim((string) ($bridge['publish_api_key_credential'] ?? ''));
            }
        }
    }

    return [
        'identity' => $identity,
        'credential' => $credential,
    ];
}

function ravenkey_account_request_create_omeka_user(string $name, string $email, string $requested_role) {
    $base_url = function_exists('ravenkey_get_archive_base_url')
        ? ravenkey_get_archive_base_url()
        : rtrim((string) getenv('OMEKA_URL'), '/');
    if ($base_url === '') {
        return new WP_Error('omeka_base_missing', 'Archive API base URL is not configured.');
    }

    $credentials = ravenkey_account_request_get_omeka_api_credentials();
    if ($credentials['identity'] === '' || $credentials['credential'] === '') {
        return new WP_Error(
            'omeka_credentials_missing',
            'Archive publish API credentials are not configured for account provisioning.'
        );
    }

    $url = add_query_arg([
        'key_identity' => $credentials['identity'],
        'key_credential' => $credentials['credential'],
    ], $base_url . '/api/users');

    $payload = [
        'o:name' => $name,
        'o:email' => $email,
        'o:role' => ravenkey_requested_role_to_omeka_role($requested_role),
        'o:is_active' => true,
    ];

    $response = wp_remote_request($url, [
        'method' => 'POST',
        'timeout' => 30,
        'headers' => [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode($payload),
    ]);

    if (is_wp_error($response)) {
        return $response;
    }
    $status = (int) wp_remote_retrieve_response_code($response);
    $body = (string) wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);

    if ($status >= 200 && $status < 300 && is_array($decoded)) {
        return [
            'id' => (string) ($decoded['o:id'] ?? ''),
            'raw' => $decoded,
        ];
    }

    return new WP_Error(
        'omeka_provision_failed',
        'Archive user provisioning failed.',
        ['status' => $status, 'body' => $body]
    );
}

function ravenkey_provision_account_request(int $post_id): void {
    $meta = ravenkey_account_request_meta_map();
    $name = trim((string) get_post_meta($post_id, $meta['name'], true));
    $email = trim((string) get_post_meta($post_id, $meta['email'], true));
    $requested_role = trim((string) get_post_meta($post_id, $meta['requested_role'], true));
    $login_method = trim((string) get_post_meta($post_id, $meta['login_method'], true));
    $village_name = trim((string) get_post_meta($post_id, $meta['village_name'], true));

    if ($name === '' || !is_email($email) || $requested_role === '') {
        update_post_meta($post_id, $meta['provision_status'], 'failed');
        update_post_meta($post_id, $meta['provision_error'], 'Missing required request data for provisioning.');
        return;
    }

    $existing_user = get_user_by('email', $email);
    if ($existing_user instanceof WP_User) {
        $wp_user_id = (int) $existing_user->ID;
        $existing_user->set_role(ravenkey_requested_role_to_wp_role($requested_role));
    } else {
        $base_login = sanitize_user(strtolower(preg_replace('/[^a-z0-9]/i', '', strstr($email, '@', true) ?: $name)));
        if ($base_login === '') {
            $base_login = 'ravenkeyuser';
        }
        $login = $base_login;
        $suffix = 1;
        while (username_exists($login)) {
            $suffix++;
            $login = $base_login . $suffix;
        }

        $requested_password = ravenkey_decrypt_account_request_secret((string) get_post_meta($post_id, $meta['password_encrypted'], true));
        if ($login_method === 'portal' && strlen($requested_password) >= 10) {
            $password = $requested_password;
        } else {
            $password = wp_generate_password(24, true, true);
        }
        $created_user_id = wp_create_user($login, $password, $email);
        if (is_wp_error($created_user_id)) {
            update_post_meta($post_id, $meta['provision_status'], 'failed');
            update_post_meta($post_id, $meta['provision_error'], 'Portal account creation failed: ' . $created_user_id->get_error_message());
            return;
        }
        $wp_user_id = (int) $created_user_id;
        wp_update_user([
            'ID' => $wp_user_id,
            'display_name' => $name,
            'role' => ravenkey_requested_role_to_wp_role($requested_role),
        ]);
        wp_new_user_notification($wp_user_id, null, 'user');
    }
    update_post_meta($post_id, $meta['wp_user_id'], $wp_user_id);
    if ($requested_role === 'village_editor' && function_exists('ravenkey_find_village_by_name') && function_exists('ravenkey_set_village_editor_assigned_post_id')) {
        ravenkey_set_village_editor_assigned_post_id($wp_user_id, ravenkey_find_village_by_name($village_name));
    }

    $omeka_result = ravenkey_account_request_create_omeka_user($name, $email, $requested_role);
    if (is_wp_error($omeka_result)) {
        update_post_meta($post_id, $meta['provision_status'], 'needs_followup');
        update_post_meta($post_id, $meta['provision_error'], $omeka_result->get_error_message());
        if (get_post_status($post_id) === 'approved') {
            remove_action('transition_post_status', 'ravenkey_account_request_status_transition', 10);
            wp_update_post([
                'ID' => $post_id,
                'post_status' => 'needs_followup',
            ]);
            add_action('transition_post_status', 'ravenkey_account_request_status_transition', 10, 3);
        }
        return;
    }

    update_post_meta($post_id, $meta['omeka_user_id'], (string) ($omeka_result['id'] ?? ''));
    update_post_meta($post_id, $meta['provision_status'], 'complete');
    update_post_meta($post_id, $meta['provision_error'], '');
    ravenkey_notify_account_request_provisioned($post_id);
}

function ravenkey_account_request_status_transition(string $new_status, string $old_status, WP_Post $post): void {
    if ($post->post_type !== ravenkey_account_request_cpt()) {
        return;
    }
    if ($new_status !== 'approved' || $old_status === 'approved') {
        return;
    }
    ravenkey_provision_account_request((int) $post->ID);
}
add_action('transition_post_status', 'ravenkey_account_request_status_transition', 10, 3);
