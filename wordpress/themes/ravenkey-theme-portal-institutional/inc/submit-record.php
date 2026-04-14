<?php
/**
 * Ravenkey "Submit a Record" workflow.
 *
 * Handles:
 * - public submission intake
 * - non-public review storage
 * - admin review metadata
 * - future Omeka sync stub
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_submission_cpt(): string {
    return 'ravenkey_submission';
}

function ravenkey_submission_capabilities(): array {
    return [
        'edit_post' => 'edit_ravenkey_submission',
        'read_post' => 'read_ravenkey_submission',
        'delete_post' => 'delete_ravenkey_submission',
        'edit_posts' => 'edit_ravenkey_submissions',
        'edit_others_posts' => 'edit_others_ravenkey_submissions',
        'publish_posts' => 'publish_ravenkey_submissions',
        'read_private_posts' => 'read_private_ravenkey_submissions',
        'delete_posts' => 'delete_ravenkey_submissions',
        'delete_private_posts' => 'delete_private_ravenkey_submissions',
        'delete_published_posts' => 'delete_published_ravenkey_submissions',
        'delete_others_posts' => 'delete_others_ravenkey_submissions',
        'edit_private_posts' => 'edit_private_ravenkey_submissions',
        'edit_published_posts' => 'edit_published_ravenkey_submissions',
        'create_posts' => 'edit_ravenkey_submissions',
    ];
}

function ravenkey_submission_review_capability(): string {
    return 'review_ravenkey_submissions';
}

function ravenkey_submission_capability_grants_by_role(): array {
    return [
        'ravenkey_submitter' => [
            'read',
            'upload_files',
            'edit_ravenkey_submission',
            'read_ravenkey_submission',
            'delete_ravenkey_submission',
            'edit_ravenkey_submissions',
            'delete_ravenkey_submissions',
            'edit_published_ravenkey_submissions',
        ],
        'ravenkey_archivist' => [
            'read',
            'upload_files',
            'edit_ravenkey_submission',
            'read_ravenkey_submission',
            'delete_ravenkey_submission',
            'edit_ravenkey_submissions',
            'edit_others_ravenkey_submissions',
            'publish_ravenkey_submissions',
            'read_private_ravenkey_submissions',
            'delete_ravenkey_submissions',
            'delete_private_ravenkey_submissions',
            'delete_published_ravenkey_submissions',
            'delete_others_ravenkey_submissions',
            'edit_private_ravenkey_submissions',
            'edit_published_ravenkey_submissions',
            ravenkey_submission_review_capability(),
        ],
        'editor' => array_values(array_unique(array_merge(
            array_values(ravenkey_submission_capabilities()),
            [ravenkey_submission_review_capability()]
        ))),
        'administrator' => array_values(array_unique(array_merge(
            array_values(ravenkey_submission_capabilities()),
            [ravenkey_submission_review_capability()]
        ))),
    ];
}

function ravenkey_sync_submission_roles_and_caps(): void {
    if (!get_role('ravenkey_submitter')) {
        add_role('ravenkey_submitter', 'Submitter', ['read' => true]);
    }
    if (!get_role('ravenkey_archivist')) {
        add_role('ravenkey_archivist', 'Archivist', ['read' => true]);
    }

    foreach (ravenkey_submission_capability_grants_by_role() as $role_name => $caps) {
        $role = get_role($role_name);
        if (!$role instanceof WP_Role) {
            continue;
        }
        foreach ($caps as $cap) {
            $role->add_cap($cap);
        }
    }
}
add_action('init', 'ravenkey_sync_submission_roles_and_caps', 11);
add_action('after_switch_theme', 'ravenkey_sync_submission_roles_and_caps');

function ravenkey_current_user_can_review_submissions(): bool {
    return current_user_can(ravenkey_submission_review_capability()) || current_user_can('manage_options');
}

function ravenkey_submission_statuses(): array {
    return [
        'pending_review' => 'Pending Review',
        'needs_followup' => 'Needs Follow-up',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];
}

function ravenkey_submission_type_options(): array {
    return [
        'story' => 'Story',
        'oral-history' => 'Oral History',
        'photograph' => 'Photograph',
        'document' => 'Document',
        'language-material' => 'Language Material',
        'artifact-information' => 'Artifact Information',
        'other' => 'Other',
    ];
}

function ravenkey_submission_sensitivity_options(): array {
    return [
        'public' => 'Public',
        'review-required' => 'Review required',
        'restricted' => 'Restricted / culturally sensitive',
    ];
}

function ravenkey_submission_contact_method_options(): array {
    return [
        'email' => 'Email',
        'phone' => 'Phone',
        'either' => 'Either',
    ];
}

function ravenkey_submission_allowed_mimes(): array {
    return [
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'flac' => 'audio/flac',
    ];
}

function ravenkey_submission_max_upload_size(): int {
    return (int) apply_filters('ravenkey_submission_max_upload_size', 20 * 1024 * 1024);
}

function ravenkey_submission_default_values(): array {
    return [
        'contributor_name' => '',
        'contributor_email' => '',
        'phone' => '',
        'village' => '',
        'submission_type' => 'story',
        'record_title' => '',
        'record_description' => '',
        'cultural_sensitivity' => 'review-required',
        'consent_confirm' => false,
        'rights_confirm' => false,
        'preferred_contact_method' => 'email',
        'archivist_notes_public' => '',
    ];
}

function ravenkey_submission_meta_map(): array {
    return [
        'contributor_name' => '_rk_submission_contributor_name',
        'contributor_email' => '_rk_submission_contributor_email',
        'phone' => '_rk_submission_phone',
        'village' => '_rk_submission_village',
        'submission_type' => '_rk_submission_type',
        'record_title' => '_rk_submission_record_title',
        'record_description' => '_rk_submission_record_description',
        'cultural_sensitivity' => '_rk_submission_cultural_sensitivity',
        'consent_confirm' => '_rk_submission_consent_confirm',
        'rights_confirm' => '_rk_submission_rights_confirm',
        'preferred_contact_method' => '_rk_submission_preferred_contact_method',
        'archivist_notes_public' => '_rk_submission_archivist_notes_public',
        'reviewer_notes' => '_rk_submission_reviewer_notes',
        'ready_to_sync' => '_rk_submission_ready_to_sync',
        'attachment_ids' => '_rk_submission_attachment_ids',
        'omeka_sync_status' => '_rk_submission_omeka_sync_status',
        'submitter_user_id' => '_rk_submission_submitter_user_id',
    ];
}

function ravenkey_register_submission_cpt(): void {
    register_post_type(ravenkey_submission_cpt(), [
        'labels' => [
            'name' => 'Submissions',
            'singular_name' => 'Submission',
            'menu_name' => 'Submissions',
            'add_new_item' => 'Add Submission',
            'edit_item' => 'Review Submission',
            'view_item' => 'View Submission',
            'search_items' => 'Search Submissions',
            'not_found' => 'No submissions found',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_admin_bar' => false,
        'show_in_nav_menus' => false,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'has_archive' => false,
        'rewrite' => false,
        'supports' => ['title'],
        'menu_icon' => 'dashicons-forms',
        'map_meta_cap' => true,
        'capability_type' => ['ravenkey_submission', 'ravenkey_submissions'],
        'capabilities' => ravenkey_submission_capabilities(),
    ]);
}
add_action('init', 'ravenkey_register_submission_cpt', 12);

function ravenkey_register_submission_statuses(): void {
    foreach (ravenkey_submission_statuses() as $slug => $label) {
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
add_action('init', 'ravenkey_register_submission_statuses', 13);

function ravenkey_ensure_submission_page(string $slug, string $title, string $template): void {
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
        $updates = ['ID' => $page_id];
        $needs_update = false;
        if ($page->post_status !== 'publish') {
            $updates['post_status'] = 'publish';
            $needs_update = true;
        }
        if (trim((string) $page->post_title) === '') {
            $updates['post_title'] = $title;
            $needs_update = true;
        }
        if ($needs_update) {
            wp_update_post($updates);
        }
    }

    if ((int) $page_id > 0) {
        update_post_meta((int) $page_id, '_wp_page_template', $template);
    }
}

function ravenkey_ensure_submit_page(): void {
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    ravenkey_ensure_submission_page('submit', 'Submit a Record', 'page-submit.php');
    ravenkey_ensure_submission_page('my-submissions', 'My Submissions', 'page-my-submissions.php');
}
add_action('after_switch_theme', 'ravenkey_ensure_submit_page');
add_action('admin_init', 'ravenkey_ensure_submit_page');

function ravenkey_get_submission_form_state(): array {
    $defaults = ravenkey_submission_default_values();
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        if ($user instanceof WP_User) {
            $defaults['contributor_name'] = (string) $user->display_name;
            $defaults['contributor_email'] = (string) $user->user_email;
        }
    }

    $state = [
        'submitted' => false,
        'success' => false,
        'errors' => [],
        'submission_id' => 0,
        'values' => $defaults,
    ];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $state;
    }

    if (($_POST['ravenkey_submission_action'] ?? '') !== 'submit_record') {
        return $state;
    }

    $state['submitted'] = true;

    // Public visitors may view the page, but submissions require a signed-in account.
    if (!is_user_logged_in()) {
        $state['errors'][] = 'Please sign in before submitting a record.';
        return $state;
    }

    if (!wp_verify_nonce((string) ($_POST['ravenkey_submission_nonce'] ?? ''), 'ravenkey_submit_record')) {
        $state['errors'][] = 'Security check failed. Please refresh and submit again.';
        return $state;
    }

    $honeypot = trim((string) ($_POST['website'] ?? ''));
    if ($honeypot !== '') {
        // Silent spam trap.
        $state['success'] = true;
        return $state;
    }

    $values = ravenkey_submission_default_values();
    $values['contributor_name'] = sanitize_text_field((string) ($_POST['contributor_name'] ?? ''));
    $values['contributor_email'] = sanitize_email((string) ($_POST['contributor_email'] ?? ''));
    $values['phone'] = sanitize_text_field((string) ($_POST['phone'] ?? ''));
    $values['village'] = sanitize_text_field((string) ($_POST['village'] ?? ''));
    $values['submission_type'] = sanitize_key((string) ($_POST['submission_type'] ?? ''));
    $values['record_title'] = sanitize_text_field((string) ($_POST['record_title'] ?? ''));
    $values['record_description'] = sanitize_textarea_field((string) ($_POST['record_description'] ?? ''));
    $values['cultural_sensitivity'] = sanitize_key((string) ($_POST['cultural_sensitivity'] ?? ''));
    $values['consent_confirm'] = !empty($_POST['consent_confirm']);
    $values['rights_confirm'] = !empty($_POST['rights_confirm']);
    $values['preferred_contact_method'] = sanitize_key((string) ($_POST['preferred_contact_method'] ?? ''));
    $values['archivist_notes_public'] = sanitize_textarea_field((string) ($_POST['archivist_notes_public'] ?? ''));

    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        if ($user instanceof WP_User) {
            if ($values['contributor_name'] === '') {
                $values['contributor_name'] = sanitize_text_field((string) $user->display_name);
            }
            if ($values['contributor_email'] === '') {
                $values['contributor_email'] = sanitize_email((string) $user->user_email);
            }
        }
    }

    $state['values'] = $values;

    if ($values['contributor_name'] === '') {
        $state['errors'][] = 'Contributor name is required.';
    }
    if (!is_email($values['contributor_email'])) {
        $state['errors'][] = 'A valid email address is required.';
    }
    if ($values['village'] === '') {
        $state['errors'][] = 'Village or community is required.';
    }
    if ($values['record_title'] === '') {
        $state['errors'][] = 'Title of record is required.';
    }
    if ($values['record_description'] === '') {
        $state['errors'][] = 'Description / story is required.';
    }
    if (!$values['consent_confirm']) {
        $state['errors'][] = 'Please confirm consent before submitting.';
    }
    if (!$values['rights_confirm']) {
        $state['errors'][] = 'Please confirm you have permission to share these materials.';
    }
    if (!array_key_exists($values['submission_type'], ravenkey_submission_type_options())) {
        $state['errors'][] = 'Please choose a valid submission type.';
    }
    if (!array_key_exists($values['cultural_sensitivity'], ravenkey_submission_sensitivity_options())) {
        $state['errors'][] = 'Please choose a valid cultural sensitivity level.';
    }
    if (!array_key_exists($values['preferred_contact_method'], ravenkey_submission_contact_method_options())) {
        $state['errors'][] = 'Please choose a valid preferred contact method.';
    }

    $uploads = $_FILES['submission_files'] ?? null;
    $upload_indexes = [];
    $max_upload_size = ravenkey_submission_max_upload_size();
    $allowed_mimes = array_values(ravenkey_submission_allowed_mimes());

    if (!is_array($uploads) || empty($uploads['name']) || !is_array($uploads['name'])) {
        $state['errors'][] = 'At least one file is required.';
    } else {
        foreach ($uploads['name'] as $idx => $original_name) {
            $original_name = (string) $original_name;
            if ($original_name === '') {
                continue;
            }

            $upload_error = (int) ($uploads['error'][$idx] ?? UPLOAD_ERR_NO_FILE);
            $tmp_name = (string) ($uploads['tmp_name'][$idx] ?? '');
            $size = (int) ($uploads['size'][$idx] ?? 0);
            $safe_name = sanitize_file_name($original_name);

            if ($upload_error !== UPLOAD_ERR_OK) {
                $state['errors'][] = sprintf('Upload failed for "%s".', $safe_name ?: 'unnamed file');
                continue;
            }
            if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
                $state['errors'][] = sprintf('Uploaded file could not be validated: "%s".', $safe_name ?: 'unnamed file');
                continue;
            }
            if ($size < 1 || $size > $max_upload_size) {
                $state['errors'][] = sprintf('File exceeds upload limit (%s): "%s".', size_format($max_upload_size), $safe_name ?: 'unnamed file');
                continue;
            }

            $file_info = wp_check_filetype_and_ext($tmp_name, $safe_name, ravenkey_submission_allowed_mimes());
            $mime_type = (string) ($file_info['type'] ?? '');
            if ($mime_type === '' || !in_array($mime_type, $allowed_mimes, true)) {
                $state['errors'][] = sprintf('Unsupported file type: "%s".', $safe_name ?: 'unnamed file');
                continue;
            }

            $upload_indexes[] = (int) $idx;
        }
    }

    if (empty($upload_indexes)) {
        $state['errors'][] = 'Add at least one valid file (image, PDF, or audio).';
    }

    if (!empty($state['errors'])) {
        return $state;
    }

    $submission_post = [
        'post_type' => ravenkey_submission_cpt(),
        'post_status' => 'pending_review',
        'post_title' => $values['record_title'],
        'post_content' => $values['record_description'],
        'post_author' => is_user_logged_in() ? (int) get_current_user_id() : 0,
    ];
    $submission_id = wp_insert_post($submission_post, true);
    if (is_wp_error($submission_id)) {
        $state['errors'][] = 'Submission could not be saved. Please try again.';
        return $state;
    }
    $submission_id = (int) $submission_id;

    $meta_map = ravenkey_submission_meta_map();
    foreach ($meta_map as $key => $meta_key) {
        if (!array_key_exists($key, $values)) {
            continue;
        }
        update_post_meta($submission_id, $meta_key, $values[$key]);
    }
    update_post_meta($submission_id, $meta_map['ready_to_sync'], 0);
    update_post_meta($submission_id, $meta_map['omeka_sync_status'], 'not_synced');
    if (is_user_logged_in()) {
        update_post_meta($submission_id, $meta_map['submitter_user_id'], (int) get_current_user_id());
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $attachment_ids = [];
    foreach ($upload_indexes as $idx) {
        $file_key = 'ravenkey_submission_file_' . $idx;
        $_FILES[$file_key] = [
            'name' => (string) ($uploads['name'][$idx] ?? ''),
            'type' => (string) ($uploads['type'][$idx] ?? ''),
            'tmp_name' => (string) ($uploads['tmp_name'][$idx] ?? ''),
            'error' => (int) ($uploads['error'][$idx] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int) ($uploads['size'][$idx] ?? 0),
        ];

        $attachment_id = media_handle_upload(
            $file_key,
            $submission_id,
            [],
            [
                'test_form' => false,
                'mimes' => ravenkey_submission_allowed_mimes(),
            ]
        );
        unset($_FILES[$file_key]);

        if (is_wp_error($attachment_id)) {
            $state['errors'][] = sprintf(
                'One or more files could not be processed (%s). Please try again.',
                esc_html($attachment_id->get_error_message())
            );
            break;
        }
        $attachment_ids[] = (int) $attachment_id;
    }

    if (!empty($state['errors'])) {
        foreach ($attachment_ids as $attachment_id) {
            wp_delete_attachment((int) $attachment_id, true);
        }
        wp_delete_post($submission_id, true);
        return $state;
    }

    update_post_meta($submission_id, $meta_map['attachment_ids'], $attachment_ids);
    $state['submission_id'] = $submission_id;
    $state['success'] = true;
    $state['values'] = ravenkey_submission_default_values();

    ravenkey_notify_submission_received($submission_id);

    return $state;
}

function ravenkey_notify_submission_received(int $submission_id): void {
    if ($submission_id < 1) {
        return;
    }
    $meta = ravenkey_submission_meta_map();
    $contributor_name = (string) get_post_meta($submission_id, $meta['contributor_name'], true);
    $contributor_email = (string) get_post_meta($submission_id, $meta['contributor_email'], true);
    $record_title = (string) get_post_meta($submission_id, $meta['record_title'], true);
    $sensitivity = (string) get_post_meta($submission_id, $meta['cultural_sensitivity'], true);

    $review_email = (string) get_option('ravenkey_submission_email', (string) get_option('admin_email'));
    $admin_subject = sprintf('[Ravenkey] New submission: %s', $record_title !== '' ? $record_title : 'Untitled');
    $admin_body = implode("\n", [
        'A new Ravenkey submission is pending review.',
        '',
        'Submission ID: ' . $submission_id,
        'Contributor: ' . $contributor_name,
        'Email: ' . $contributor_email,
        'Sensitivity: ' . $sensitivity,
        'Review URL: ' . admin_url('post.php?post=' . $submission_id . '&action=edit'),
    ]);
    wp_mail($review_email, $admin_subject, $admin_body, ['Content-Type: text/plain; charset=UTF-8']);

    if (is_email($contributor_email)) {
        $contributor_subject = 'Thank you for your Ravenkey submission';
        $contributor_body = implode("\n", [
            'Your story matters.',
            '',
            'Thank you for submitting materials to Ravenkey.',
            'Nothing is published automatically. All submissions are reviewed before inclusion.',
            '',
            'If needed, our archivists will contact you for follow-up.',
        ]);
        wp_mail($contributor_email, $contributor_subject, $contributor_body, ['Content-Type: text/plain; charset=UTF-8']);
    }
}

function ravenkey_submission_status_label(string $status): string {
    if ($status === 'draft') {
        return 'Draft';
    }
    $statuses = ravenkey_submission_statuses();
    return $statuses[$status] ?? ucwords(str_replace('_', ' ', $status));
}

function ravenkey_submission_admin_columns(array $columns): array {
    $updated = [];
    foreach ($columns as $key => $label) {
        $updated[$key] = $label;
        if ($key === 'title') {
            $updated['rk_contributor'] = 'Contributor';
            $updated['rk_type'] = 'Type';
            $updated['rk_village'] = 'Village';
            $updated['rk_sensitivity'] = 'Sensitivity';
        }
    }
    return $updated;
}
add_filter('manage_' . 'ravenkey_submission' . '_posts_columns', 'ravenkey_submission_admin_columns');

function ravenkey_render_submission_admin_column(string $column, int $post_id): void {
    $meta = ravenkey_submission_meta_map();
    switch ($column) {
        case 'rk_contributor':
            echo esc_html((string) get_post_meta($post_id, $meta['contributor_name'], true));
            break;
        case 'rk_type':
            $value = (string) get_post_meta($post_id, $meta['submission_type'], true);
            $options = ravenkey_submission_type_options();
            echo esc_html($options[$value] ?? $value);
            break;
        case 'rk_village':
            echo esc_html((string) get_post_meta($post_id, $meta['village'], true));
            break;
        case 'rk_sensitivity':
            $value = (string) get_post_meta($post_id, $meta['cultural_sensitivity'], true);
            $options = ravenkey_submission_sensitivity_options();
            echo esc_html($options[$value] ?? $value);
            break;
    }
}
add_action('manage_ravenkey_submission_posts_custom_column', 'ravenkey_render_submission_admin_column', 10, 2);

function ravenkey_add_submission_meta_boxes(): void {
    add_meta_box(
        'ravenkey_submission_details',
        'Submission Details',
        'ravenkey_render_submission_details_meta_box',
        ravenkey_submission_cpt(),
        'normal',
        'high'
    );
    if (ravenkey_current_user_can_review_submissions()) {
        add_meta_box(
            'ravenkey_submission_review',
            'Review Workflow',
            'ravenkey_render_submission_review_meta_box',
            ravenkey_submission_cpt(),
            'side',
            'high'
        );
    }
}
add_action('add_meta_boxes_' . 'ravenkey_submission', 'ravenkey_add_submission_meta_boxes');

function ravenkey_render_submission_details_meta_box(WP_Post $post): void {
    $meta = ravenkey_submission_meta_map();
    $type_options = ravenkey_submission_type_options();
    $sensitivity_options = ravenkey_submission_sensitivity_options();
    $contact_options = ravenkey_submission_contact_method_options();
    $type = (string) get_post_meta($post->ID, $meta['submission_type'], true);
    $sensitivity = (string) get_post_meta($post->ID, $meta['cultural_sensitivity'], true);
    $contact = (string) get_post_meta($post->ID, $meta['preferred_contact_method'], true);
    $attachments = get_post_meta($post->ID, $meta['attachment_ids'], true);
    if (!is_array($attachments)) {
        $attachments = [];
    }

    echo '<table class="widefat striped" style="border:none">';
    echo '<tbody>';
    echo '<tr><th style="width:220px">Contributor name</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['contributor_name'], true)) . '</td></tr>';
    echo '<tr><th>Contributor email</th><td><a href="mailto:' . esc_attr((string) get_post_meta($post->ID, $meta['contributor_email'], true)) . '">' . esc_html((string) get_post_meta($post->ID, $meta['contributor_email'], true)) . '</a></td></tr>';
    echo '<tr><th>Phone</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['phone'], true)) . '</td></tr>';
    echo '<tr><th>Village / community</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['village'], true)) . '</td></tr>';
    echo '<tr><th>Submission type</th><td>' . esc_html($type_options[$type] ?? $type) . '</td></tr>';
    echo '<tr><th>Record title</th><td>' . esc_html((string) get_post_meta($post->ID, $meta['record_title'], true)) . '</td></tr>';
    echo '<tr><th>Description / story</th><td>' . nl2br(esc_html((string) get_post_meta($post->ID, $meta['record_description'], true))) . '</td></tr>';
    echo '<tr><th>Cultural sensitivity</th><td><strong>' . esc_html($sensitivity_options[$sensitivity] ?? $sensitivity) . '</strong></td></tr>';
    echo '<tr><th>Consent confirmed</th><td>' . (!empty(get_post_meta($post->ID, $meta['consent_confirm'], true)) ? 'Yes' : 'No') . '</td></tr>';
    echo '<tr><th>Rights confirmed</th><td>' . (!empty(get_post_meta($post->ID, $meta['rights_confirm'], true)) ? 'Yes' : 'No') . '</td></tr>';
    echo '<tr><th>Preferred contact method</th><td>' . esc_html($contact_options[$contact] ?? $contact) . '</td></tr>';
    echo '<tr><th>Notes for archivist</th><td>' . nl2br(esc_html((string) get_post_meta($post->ID, $meta['archivist_notes_public'], true))) . '</td></tr>';
    echo '</tbody>';
    echo '</table>';

    echo '<p><strong>Uploaded files</strong></p>';
    if (empty($attachments)) {
        echo '<p>No files attached.</p>';
        return;
    }
    echo '<ul>';
    foreach ($attachments as $attachment_id) {
        $attachment_id = (int) $attachment_id;
        if ($attachment_id < 1) {
            continue;
        }
        $name = (string) get_the_title($attachment_id);
        $url = wp_get_attachment_url($attachment_id);
        if (!$url) {
            continue;
        }
        echo '<li><a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($name !== '' ? $name : basename((string) $url)) . '</a></li>';
    }
    echo '</ul>';
}

function ravenkey_render_submission_review_meta_box(WP_Post $post): void {
    $meta = ravenkey_submission_meta_map();
    wp_nonce_field('ravenkey_submission_review_update', 'ravenkey_submission_review_nonce');

    $current_status = (string) $post->post_status;
    $reviewer_notes = (string) get_post_meta($post->ID, $meta['reviewer_notes'], true);
    $ready_to_sync = !empty(get_post_meta($post->ID, $meta['ready_to_sync'], true));
    $sync_status = (string) get_post_meta($post->ID, $meta['omeka_sync_status'], true);

    echo '<p><label for="ravenkey_submission_status"><strong>Workflow status</strong></label><br>';
    echo '<select id="ravenkey_submission_status" name="ravenkey_submission_status" style="width:100%;">';
    echo '<option value="draft"' . selected($current_status, 'draft', false) . '>Draft</option>';
    foreach (ravenkey_submission_statuses() as $slug => $label) {
        echo '<option value="' . esc_attr($slug) . '"' . selected($current_status, $slug, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></p>';

    echo '<p><label for="ravenkey_submission_reviewer_notes"><strong>Reviewer notes (internal only)</strong></label>';
    echo '<textarea id="ravenkey_submission_reviewer_notes" name="ravenkey_submission_reviewer_notes" rows="6" style="width:100%;">' . esc_textarea($reviewer_notes) . '</textarea></p>';

    echo '<p><label><input type="checkbox" name="ravenkey_submission_ready_to_sync" value="1"' . checked($ready_to_sync, true, false) . '> Mark as ready to sync</label></p>';

    echo '<p><strong>Archive sync status:</strong> ' . esc_html($sync_status !== '' ? $sync_status : 'not_synced') . '</p>';
    echo '<p class="description">Submissions are never published automatically. Keep sensitive material in review states until approved.</p>';
}

function ravenkey_save_submission_review_meta(int $post_id, WP_Post $post): void {
    if ($post->post_type !== ravenkey_submission_cpt()) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (!ravenkey_current_user_can_review_submissions()) {
        return;
    }
    if (!isset($_POST['ravenkey_submission_review_nonce']) || !wp_verify_nonce((string) $_POST['ravenkey_submission_review_nonce'], 'ravenkey_submission_review_update')) {
        return;
    }

    $meta = ravenkey_submission_meta_map();
    $reviewer_notes = sanitize_textarea_field((string) ($_POST['ravenkey_submission_reviewer_notes'] ?? ''));
    update_post_meta($post_id, $meta['reviewer_notes'], $reviewer_notes);
    update_post_meta($post_id, $meta['ready_to_sync'], !empty($_POST['ravenkey_submission_ready_to_sync']) ? 1 : 0);

    $requested_status = sanitize_key((string) ($_POST['ravenkey_submission_status'] ?? ''));
    $allowed_statuses = array_merge(['draft'], array_keys(ravenkey_submission_statuses()));
    if ($requested_status === '' || !in_array($requested_status, $allowed_statuses, true)) {
        return;
    }
    if ($requested_status === $post->post_status) {
        return;
    }

    remove_action('save_post', 'ravenkey_save_submission_review_meta', 10);
    wp_update_post([
        'ID' => $post_id,
        'post_status' => $requested_status,
    ]);
    add_action('save_post', 'ravenkey_save_submission_review_meta', 10, 2);
}
add_action('save_post', 'ravenkey_save_submission_review_meta', 10, 2);

function ravenkey_submission_admin_help_notice(): void {
    if (!is_admin()) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== ravenkey_submission_cpt()) {
        return;
    }
    echo '<div class="notice notice-info"><p><strong>Submit a Record workflow:</strong> public submissions are stored as non-public records for review. Nothing is published automatically. Reviewer notes remain internal.</p></div>';
}
add_action('admin_notices', 'ravenkey_submission_admin_help_notice');

function ravenkey_limit_submission_edit_redirect(): void {
    if (!is_admin() || wp_doing_ajax()) {
        return;
    }
    if (!is_user_logged_in() || ravenkey_current_user_can_review_submissions()) {
        return;
    }
    if (!isset($_GET['post'], $_GET['action'])) {
        return;
    }
    if ((string) $_GET['action'] !== 'edit') {
        return;
    }
    $post_id = (int) $_GET['post'];
    if ($post_id < 1 || get_post_type($post_id) !== ravenkey_submission_cpt()) {
        return;
    }
    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return;
    }
    if ((int) $post->post_author !== (int) get_current_user_id()) {
        wp_safe_redirect(home_url('/my-submissions/'));
        exit;
    }
}
add_action('admin_init', 'ravenkey_limit_submission_edit_redirect');

class Ravenkey_Omeka_Submission_Sync {
    /**
     * Placeholder for future Omeka submission sync configuration.
     *
     * This class intentionally avoids network side effects for now.
     */
    public function get_config(): array {
        return [
            'base_url' => rtrim((string) (getenv('OMEKA_INTERNAL_URL') ?: getenv('OMEKA_PUBLIC_URL') ?: getenv('OMEKA_URL') ?: get_option('ravenkey_omeka_submission_base_url', '')), '/'),
            'api_key' => (string) (getenv('OMEKA_SUBMISSION_API_KEY') ?: get_option('ravenkey_omeka_submission_api_key', '')),
            'item_set_map' => (string) (getenv('OMEKA_SUBMISSION_ITEM_SET_MAP') ?: get_option('ravenkey_omeka_submission_item_set_map', '')),
            'resource_template_map' => (string) (getenv('OMEKA_SUBMISSION_TEMPLATE_MAP') ?: get_option('ravenkey_omeka_submission_template_map', '')),
        ];
    }

    public function mark_ready_to_sync(int $submission_id): bool {
        if ($submission_id < 1) {
            return false;
        }
        $meta = ravenkey_submission_meta_map();
        update_post_meta($submission_id, $meta['ready_to_sync'], 1);
        update_post_meta($submission_id, $meta['omeka_sync_status'], 'ready_to_sync');
        return true;
    }

    public function send_submission(int $submission_id) {
        if ($submission_id < 1) {
            return new WP_Error('invalid_submission', 'Invalid submission id.');
        }
        return new WP_Error(
            'not_implemented',
            'Archive submission sync is not implemented yet. This stub is intentionally in place for future integration.'
        );
    }
}
