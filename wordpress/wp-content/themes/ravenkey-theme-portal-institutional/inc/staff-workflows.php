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
        'staff-admin' => ['title' => 'Staff Admin', 'template' => 'page-staff-admin.php'],
        'staff-settings' => ['title' => 'Staff Settings', 'template' => 'page-staff-settings.php'],
        'staff-archive-review' => ['title' => 'Staff Archive Review', 'template' => 'page-staff-archive-review.php'],
        'staff-review-submissions' => ['title' => 'Staff Review Submissions', 'template' => 'page-staff-review-submissions.php'],
        'staff-review-access-requests' => ['title' => 'Staff Review Access Requests', 'template' => 'page-staff-review-access-requests.php'],
        'staff-manage-users' => ['title' => 'Staff Manage Users', 'template' => 'page-staff-manage-users.php'],
    ];
}

function ravenkey_staff_workspace_catalog(): array {
    return [
        'staff-console' => [
            'kicker' => 'Operations cockpit',
            'title' => 'Staff command deck',
            'summary' => 'Run intake, approvals, publishing, and archive flow from one dense workspace built for momentum instead of scrolling.',
            'tags' => ['Intake', 'Review', 'Publishing'],
            'actions' => [
                ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/')],
                ['label' => 'Review Submissions', 'url' => home_url('/staff-review-submissions/')],
                ['label' => 'Admin Hub', 'url' => home_url('/staff-admin/'), 'requires_admin' => true],
            ],
        ],
        'staff-admin' => [
            'kicker' => 'Control plane',
            'title' => 'Portal administration',
            'summary' => 'Launch WordPress, archive, and staff operations from a single orchestration layer with clean separation between global and workflow actions.',
            'tags' => ['WordPress', 'Archive', 'Accounts'],
            'actions' => [
                ['label' => 'Open Dashboard', 'url' => admin_url()],
                ['label' => 'Open Settings', 'url' => home_url('/staff-settings/')],
                ['label' => 'Archive Portal', 'url' => home_url('/archive/')],
            ],
        ],
        'staff-settings' => [
            'kicker' => 'System fabric',
            'title' => 'Settings control surface',
            'summary' => 'Keep portal and archive configuration in one place, with quick access to the system levers that shape staff operations.',
            'tags' => ['Configuration', 'Menus', 'Archive'],
            'actions' => [
                ['label' => 'Portal Users', 'url' => admin_url('users.php'), 'requires_admin' => true],
                ['label' => 'Menus', 'url' => admin_url('nav-menus.php'), 'requires_admin' => true],
                ['label' => 'Archive Portal', 'url' => home_url('/archive/')],
            ],
        ],
        'staff-create-item-set' => [
            'kicker' => 'Archive intake',
            'title' => 'Create archive collection',
            'summary' => 'Spin up new collection containers with just enough metadata, then flow directly into item creation without leaving the workspace.',
            'tags' => ['Collections', 'Metadata', 'Publish'],
            'actions' => [
                ['label' => 'Create Item', 'url' => home_url('/staff-create-item/')],
                ['label' => 'Review Queue', 'url' => home_url('/staff-review-submissions/')],
                ['label' => 'Console', 'url' => home_url('/staff-console/')],
            ],
        ],
        'staff-create-item' => [
            'kicker' => 'Archive intake',
            'title' => 'Create archive item',
            'summary' => 'Create records fast, preview identifiers live, and move from metadata entry to publish-ready archive objects in one pass.',
            'tags' => ['Items', 'Identifier', 'Archive'],
            'actions' => [
                ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/')],
                ['label' => 'Archive Portal', 'url' => home_url('/archive/')],
                ['label' => 'Console', 'url' => home_url('/staff-console/')],
            ],
        ],
        'staff-archive-review' => [
            'kicker' => 'Archive moderation',
            'title' => 'Archive review queue',
            'summary' => 'Move unpublished archive records through final review with a cleaner handoff between portal workflows and the archive surface.',
            'tags' => ['Moderation', 'Archive', 'Publish'],
            'actions' => [
                ['label' => 'Archive Portal', 'url' => home_url('/archive/')],
                ['label' => 'Create Item', 'url' => home_url('/staff-create-item/')],
                ['label' => 'Console', 'url' => home_url('/staff-console/')],
            ],
        ],
        'staff-review-submissions' => [
            'kicker' => 'Community intake',
            'title' => 'Review submissions',
            'summary' => 'Triage community submissions with a glanceable queue, bulk actions, and fast status changes that keep review work moving.',
            'tags' => ['Queue', 'Bulk actions', 'Follow-up'],
            'actions' => [
                ['label' => 'Access Requests', 'url' => home_url('/staff-review-access-requests/')],
                ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/')],
                ['label' => 'Console', 'url' => home_url('/staff-console/')],
            ],
        ],
        'staff-review-access-requests' => [
            'kicker' => 'Member approvals',
            'title' => 'Review access requests',
            'summary' => 'Approve, route, and follow up on member access requests from one continuous queue without bouncing into separate admin screens.',
            'tags' => ['Access', 'Approvals', 'Provisioning'],
            'actions' => [
                ['label' => 'Manage Users', 'url' => home_url('/staff-manage-users/'), 'requires_admin' => true],
                ['label' => 'Review Submissions', 'url' => home_url('/staff-review-submissions/')],
                ['label' => 'Console', 'url' => home_url('/staff-console/')],
            ],
        ],
        'staff-manage-users' => [
            'kicker' => 'Identity control',
            'title' => 'Manage users',
            'summary' => 'Create accounts, adjust roles, and sync approved requests inside a cleaner operational surface tuned for repeated admin work.',
            'tags' => ['Accounts', 'Roles', 'Provisioning'],
            'actions' => [
                ['label' => 'Access Requests', 'url' => home_url('/staff-review-access-requests/')],
                ['label' => 'Admin Hub', 'url' => home_url('/staff-admin/'), 'requires_admin' => true],
                ['label' => 'Console', 'url' => home_url('/staff-console/')],
            ],
        ],
    ];
}

function ravenkey_staff_console_menu_items(): array {
    return [
        [
            'slug' => 'staff-console',
            'label' => 'Console',
            'desc' => 'Overview',
            'url' => home_url('/staff-console/'),
            'icon' => '🛰',
        ],
        [
            'slug' => 'staff-review-submissions',
            'label' => 'Submissions',
            'desc' => 'Community queue',
            'url' => home_url('/staff-review-submissions/'),
            'icon' => '📬',
        ],
        [
            'slug' => 'staff-review-access-requests',
            'label' => 'Access',
            'desc' => 'Member approvals',
            'url' => home_url('/staff-review-access-requests/'),
            'icon' => '🛂',
        ],
        [
            'slug' => 'staff-create-item-set',
            'label' => 'Collections',
            'desc' => 'Create sets',
            'url' => home_url('/staff-create-item-set/'),
            'icon' => '🗂️',
        ],
        [
            'slug' => 'staff-create-item',
            'label' => 'Items',
            'desc' => 'Create records',
            'url' => home_url('/staff-create-item/'),
            'icon' => '📝',
        ],
        [
            'slug' => 'staff-archive-review',
            'label' => 'Archive',
            'desc' => 'Publish review',
            'url' => home_url('/staff-archive-review/'),
            'icon' => '📦',
        ],
        [
            'slug' => 'staff-admin',
            'label' => 'Admin',
            'desc' => 'Portal control',
            'url' => home_url('/staff-admin/'),
            'requires_admin' => true,
            'icon' => '⚙️',
        ],
        [
            'slug' => 'staff-settings',
            'label' => 'Settings',
            'desc' => 'System links',
            'url' => home_url('/staff-settings/'),
            'icon' => '🧩',
        ],
        [
            'slug' => 'staff-manage-users',
            'label' => 'Users',
            'desc' => 'Roles and access',
            'url' => home_url('/staff-manage-users/'),
            'requires_admin' => true,
            'icon' => '👤',
        ],
    ];
}

function ravenkey_render_staff_console_toolbar(string $active_slug): void {
    if (!function_exists('ravenkey_current_user_can_staff_console') || !ravenkey_current_user_can_staff_console()) {
        return;
    }
    $can_open_admin_hub = current_user_can('edit_theme_options') || current_user_can('manage_options') || current_user_can('edit_users');
    $active = sanitize_key($active_slug);
    $workspace_catalog = ravenkey_staff_workspace_catalog();
    $workspace = $workspace_catalog[$active] ?? [
        'kicker' => 'Staff workspace',
        'title' => 'Staff operations',
        'summary' => 'Portal-native workflows for archive operations, reviews, and administration.',
        'tags' => ['Staff', 'Archive', 'Portal'],
        'actions' => [],
    ];
    $staff_counts = function_exists('ravenkey_get_staff_console_counts')
        ? ravenkey_get_staff_console_counts()
        : [
            'submission_pending' => 0,
            'submission_followup' => 0,
            'access_pending' => 0,
            'access_followup' => 0,
        ];
    $menu_items = ravenkey_staff_console_menu_items();
    $visible_actions = array_values(array_filter(
        (array) ($workspace['actions'] ?? []),
        static function (array $action) use ($can_open_admin_hub): bool {
            return !(($action['requires_admin'] ?? false) && !$can_open_admin_hub);
        }
    ));
?>
  <div class="rk-staff-toolbar rk-staff-orbit" id="rk-staff-command-rail" aria-label="Staff workspace">
    <div class="rk-staff-orbit-grid">
      <div class="rk-staff-orbit-copy">
        <p class="rk-staff-command-kicker"><?php echo esc_html((string) $workspace['kicker']); ?></p>
        <h1 class="rk-staff-orbit-title"><?php echo esc_html((string) $workspace['title']); ?></h1>
        <p class="rk-staff-orbit-summary"><?php echo esc_html((string) $workspace['summary']); ?></p>
        <?php if (!empty($workspace['tags']) && is_array($workspace['tags'])): ?>
        <div class="rk-staff-orbit-tags" aria-label="Workspace tags">
          <?php foreach ($workspace['tags'] as $tag): ?>
          <span class="rk-staff-orbit-tag"><?php echo esc_html((string) $tag); ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="rk-staff-orbit-panel" aria-label="Live operational counts">
        <div class="rk-staff-orbit-panel-head">
          <p class="rk-staff-orbit-panel-label">Live workload</p>
          <span class="rk-staff-orbit-panel-state">Portal synced</span>
        </div>
        <div class="rk-staff-quick-stats">
          <div class="rk-staff-stat">
            <span>Submissions Pending</span>
            <strong><?php echo esc_html((string) $staff_counts['submission_pending']); ?></strong>
          </div>
          <div class="rk-staff-stat">
            <span>Submission Follow-up</span>
            <strong><?php echo esc_html((string) $staff_counts['submission_followup']); ?></strong>
          </div>
          <div class="rk-staff-stat">
            <span>Access Pending</span>
            <strong><?php echo esc_html((string) $staff_counts['access_pending']); ?></strong>
          </div>
          <div class="rk-staff-stat">
            <span>Access Follow-up</span>
            <strong><?php echo esc_html((string) $staff_counts['access_followup']); ?></strong>
          </div>
        </div>
      </div>
    </div>
    <div class="rk-staff-command-dock">
      <div class="rk-staff-command-dock-head">
        <p class="rk-staff-command-dock-label">Jump between workflows</p>
        <?php if (!empty($visible_actions)): ?>
        <div class="rk-staff-command-actions">
          <?php foreach ($visible_actions as $index => $action): ?>
          <a class="btn <?php echo $index === 0 ? 'btn-primary' : 'btn-ghost'; ?>" href="<?php echo esc_url((string) $action['url']); ?>"><?php echo esc_html((string) $action['label']); ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <nav class="rk-staff-nav-grid" id="rk-staff-nav-grid" aria-label="Staff sections">
        <?php foreach ($menu_items as $item): ?>
        <?php if (($item['requires_admin'] ?? false) && !$can_open_admin_hub): ?>
        <?php continue; ?>
        <?php endif; ?>
        <a class="rk-staff-nav-item <?php echo $active === $item['slug'] ? 'is-active' : ''; ?>" href="<?php echo esc_url((string) $item['url']); ?>" <?php echo $active === $item['slug'] ? 'aria-current="page"' : ''; ?>>
          <span class="rk-staff-nav-icon" aria-hidden="true"><?php echo esc_html((string) $item['icon']); ?></span>
          <span class="rk-staff-nav-text">
            <span class="rk-staff-nav-main"><?php echo esc_html((string) $item['label']); ?></span>
            <span class="rk-staff-nav-sub"><?php echo esc_html((string) $item['desc']); ?></span>
          </span>
          <?php if ($item['slug'] === 'staff-review-submissions'): ?>
          <span class="rk-staff-nav-count" aria-label="Pending submission count"><?php echo esc_html((string) $staff_counts['submission_pending']); ?></span>
          <?php elseif ($item['slug'] === 'staff-review-access-requests'): ?>
          <span class="rk-staff-nav-count" aria-label="Pending access requests count"><?php echo esc_html((string) $staff_counts['access_pending']); ?></span>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
  <script>
(function () {
  var toolbar = document.getElementById('rk-staff-command-rail');
  if (!toolbar) return;

  var wrap = toolbar.closest('.page-content-section .wrap');
  if (wrap) {
    wrap.classList.add('rk-staff-has-command-rail', 'rk-staff-command-layout', 'rk-staff-command-shell');
  }
  var nav = toolbar.querySelector('.rk-staff-nav-grid');
  var activeLink = toolbar.querySelector('.rk-staff-nav-item.is-active');

  function syncScrollState() {
    toolbar.classList.toggle('is-scrolled', window.scrollY > 18);
  }

  if (activeLink && nav && typeof activeLink.scrollIntoView === 'function') {
    activeLink.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
  }

  syncScrollState();
  window.addEventListener('scroll', syncScrollState, { passive: true });
}());
</script>
<?php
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

function ravenkey_staff_submissions_redirect_with_message(string $status, string $message, bool $include_resolved = false): void {
    $args = [
        'staff_status' => $status,
        'staff_message' => $message,
    ];
    if ($include_resolved) {
        $args['include_resolved'] = '1';
    }
    wp_safe_redirect(add_query_arg($args, home_url('/staff-review-submissions/')));
    exit;
}

function ravenkey_staff_handle_submission_update(): void {
    $include_resolved = !empty($_POST['include_resolved']);
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        ravenkey_staff_submissions_redirect_with_message('error', 'Staff access required.', $include_resolved);
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_submission_nonce'] ?? ''), 'rk_staff_submission_update')) {
        ravenkey_staff_submissions_redirect_with_message('error', 'Security check failed.', $include_resolved);
    }

    $submission_id = (int) ($_POST['submission_id'] ?? 0);
    $submission_type = function_exists('ravenkey_submission_cpt') ? ravenkey_submission_cpt() : 'ravenkey_submission';
    $post = get_post($submission_id);
    if (!$post instanceof WP_Post || $post->post_type !== $submission_type) {
        ravenkey_staff_submissions_redirect_with_message('error', 'Submission not found.', $include_resolved);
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

    ravenkey_staff_submissions_redirect_with_message('success', 'Submission updated.', $include_resolved);
}
add_action('admin_post_rk_staff_submission_update', 'ravenkey_staff_handle_submission_update');

function ravenkey_staff_handle_submission_bulk_update(): void {
    $include_resolved = !empty($_POST['include_resolved']);
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        ravenkey_staff_submissions_redirect_with_message('error', 'Staff access required.', $include_resolved);
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_submission_bulk_nonce'] ?? ''), 'rk_staff_submission_bulk_update')) {
        ravenkey_staff_submissions_redirect_with_message('error', 'Security check failed.', $include_resolved);
    }

    $bulk_action = sanitize_key((string) ($_POST['bulk_action'] ?? ''));
    if ($bulk_action === '') {
        ravenkey_staff_submissions_redirect_with_message('error', 'Choose a bulk action first.', $include_resolved);
    }

    $submission_type = function_exists('ravenkey_submission_cpt') ? ravenkey_submission_cpt() : 'ravenkey_submission';
    $allowed_bulk_actions = ['delete', 'delete_all_current_view'];
    if (!in_array($bulk_action, $allowed_bulk_actions, true)) {
        ravenkey_staff_submissions_redirect_with_message('error', 'Unsupported bulk action.', $include_resolved);
    }

    $deleted = 0;
    $skipped = 0;
    $cache_invalidation_suspended = false;
    if (function_exists('wp_suspend_cache_invalidation')) {
        wp_suspend_cache_invalidation(true);
        $cache_invalidation_suspended = true;
    }
    if (function_exists('set_time_limit')) {
        @set_time_limit(0);
    }
    ignore_user_abort(true);

    if ($bulk_action === 'delete') {
        $raw_ids = isset($_POST['submission_ids']) && is_array($_POST['submission_ids']) ? $_POST['submission_ids'] : [];
        $submission_ids = array_values(array_unique(array_filter(array_map('intval', $raw_ids), static function (int $value): bool {
            return $value > 0;
        })));
        if (empty($submission_ids)) {
            if ($cache_invalidation_suspended && function_exists('wp_suspend_cache_invalidation')) {
                wp_suspend_cache_invalidation(false);
            }
            ravenkey_staff_submissions_redirect_with_message('error', 'Select at least one submission.', $include_resolved);
        }

        foreach ($submission_ids as $submission_id) {
            $post = get_post($submission_id);
            if (!$post instanceof WP_Post || $post->post_type !== $submission_type) {
                $skipped++;
                continue;
            }
            if (!current_user_can('delete_post', $submission_id)) {
                $skipped++;
                continue;
            }
            if (wp_delete_post($submission_id, true) instanceof WP_Post) {
                $deleted++;
                continue;
            }
            $skipped++;
        }
    } else {
        $statuses = function_exists('ravenkey_submission_statuses') ? ravenkey_submission_statuses() : [];
        $queue_statuses = $include_resolved ? array_keys($statuses) : ['pending_review', 'needs_followup'];
        $queue_statuses = array_values(array_filter(array_map('sanitize_key', $queue_statuses)));
        $max_rounds = 20;
        $round = 0;

        while ($round < $max_rounds) {
            $round++;
            $ids = get_posts([
                'post_type' => $submission_type,
                'post_status' => $queue_statuses,
                'posts_per_page' => 200,
                'orderby' => 'date',
                'order' => 'DESC',
                'fields' => 'ids',
                'suppress_filters' => true,
                'no_found_rows' => true,
            ]);
            if (empty($ids)) {
                break;
            }

            foreach ($ids as $submission_id) {
                $submission_id = (int) $submission_id;
                if ($submission_id < 1 || !current_user_can('delete_post', $submission_id)) {
                    $skipped++;
                    continue;
                }
                if (wp_delete_post($submission_id, true) instanceof WP_Post) {
                    $deleted++;
                    continue;
                }
                $skipped++;
            }
        }
    }

    if ($cache_invalidation_suspended && function_exists('wp_suspend_cache_invalidation')) {
        wp_suspend_cache_invalidation(false);
    }

    if ($deleted > 0) {
        $message = sprintf('Deleted %d submission%s.', $deleted, $deleted === 1 ? '' : 's');
        if ($skipped > 0) {
            $message .= sprintf(' Skipped %d.', $skipped);
        }
        if ($bulk_action === 'delete_all_current_view') {
            $statuses = function_exists('ravenkey_submission_statuses') ? ravenkey_submission_statuses() : [];
            $queue_statuses = $include_resolved ? array_keys($statuses) : ['pending_review', 'needs_followup'];
            $remaining_query = new WP_Query([
                'post_type' => $submission_type,
                'post_status' => $queue_statuses,
                'posts_per_page' => 1,
                'fields' => 'ids',
                'no_found_rows' => false,
            ]);
            $remaining = (int) $remaining_query->found_posts;
            if ($remaining > 0) {
                $message .= sprintf(' %d still remaining; run "Delete all in this view" again.', $remaining);
            }
        }
        ravenkey_staff_submissions_redirect_with_message('success', $message, $include_resolved);
    }

    ravenkey_staff_submissions_redirect_with_message('error', 'No submissions were deleted.', $include_resolved);
}
add_action('admin_post_rk_staff_submission_bulk_update', 'ravenkey_staff_handle_submission_bulk_update');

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

function ravenkey_staff_assignable_roles(): array {
    $roles = [
        'ravenkey_submitter' => 'Submitter',
        'ravenkey_archivist' => 'Archivist',
        'editor' => 'Editor',
    ];
    if (current_user_can('manage_options')) {
        $roles['administrator'] = 'Administrator';
    }
    return $roles;
}

function ravenkey_staff_handle_user_create(): void {
    if (!is_user_logged_in() || !current_user_can('edit_users')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_user_create_nonce'] ?? ''), 'rk_staff_user_create')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Security check failed.');
    }

    $username = sanitize_user((string) ($_POST['username'] ?? ''), true);
    $email = sanitize_email((string) ($_POST['email'] ?? ''));
    $first_name = sanitize_text_field((string) ($_POST['first_name'] ?? ''));
    $last_name = sanitize_text_field((string) ($_POST['last_name'] ?? ''));
    $display_name = sanitize_text_field((string) ($_POST['display_name'] ?? ''));
    $role = sanitize_key((string) ($_POST['user_role'] ?? 'ravenkey_submitter'));
    $password = (string) ($_POST['password'] ?? '');
    $password_confirm = (string) ($_POST['password_confirm'] ?? '');
    $send_reset = !empty($_POST['send_reset_email']);

    $allowed_roles = array_keys(ravenkey_staff_assignable_roles());
    if ($username === '' || $email === '') {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Username and email are required.');
    }
    if (!is_email($email)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Please provide a valid email address.');
    }
    if (username_exists($username)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Username already exists.');
    }
    if (email_exists($email)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Email already exists.');
    }
    if (!in_array($role, $allowed_roles, true)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Invalid role.');
    }
    if ($password !== '' || $password_confirm !== '') {
        if ($password !== $password_confirm) {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Password confirmation does not match.');
        }
        if (strlen($password) < 10) {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Password must be at least 10 characters.');
        }
    }

    if ($password === '') {
        $password = wp_generate_password(24, true, true);
        $send_reset = true;
    }

    $user_id = wp_create_user($username, $password, $email);
    if (is_wp_error($user_id)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Could not create user: ' . $user_id->get_error_message());
    }

    $update_args = [
        'ID' => (int) $user_id,
        'role' => $role,
    ];
    if ($first_name !== '') {
        $update_args['first_name'] = $first_name;
    }
    if ($last_name !== '') {
        $update_args['last_name'] = $last_name;
    }
    if ($display_name !== '') {
        $update_args['display_name'] = $display_name;
    } elseif ($first_name !== '' || $last_name !== '') {
        $update_args['display_name'] = trim($first_name . ' ' . $last_name);
    }
    wp_update_user($update_args);

    if ($send_reset) {
        retrieve_password($username);
    } else {
        wp_new_user_notification((int) $user_id, null, 'user');
    }

    ravenkey_staff_redirect_with_message('/staff-manage-users/', 'success', 'User account created.');
}
add_action('admin_post_rk_staff_user_create', 'ravenkey_staff_handle_user_create');

function ravenkey_staff_handle_user_details_update(): void {
    if (!is_user_logged_in() || !current_user_can('edit_users')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_user_edit_nonce'] ?? ''), 'rk_staff_user_edit')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Security check failed.');
    }

    $user_id = (int) ($_POST['user_id'] ?? 0);
    $user = get_user_by('id', $user_id);
    if (!$user instanceof WP_User) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User not found.');
    }

    $email = sanitize_email((string) ($_POST['email'] ?? ''));
    $first_name = sanitize_text_field((string) ($_POST['first_name'] ?? ''));
    $last_name = sanitize_text_field((string) ($_POST['last_name'] ?? ''));
    $display_name = sanitize_text_field((string) ($_POST['display_name'] ?? ''));
    $role = sanitize_key((string) ($_POST['user_role'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $password_confirm = (string) ($_POST['password_confirm'] ?? '');
    $send_reset = !empty($_POST['send_reset_email']);

    $allowed_roles = array_keys(ravenkey_staff_assignable_roles());
    if ($email === '' || !is_email($email)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Please provide a valid email address.');
    }
    $existing = get_user_by('email', $email);
    if ($existing instanceof WP_User && (int) $existing->ID !== (int) $user_id) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'That email is already assigned to another account.');
    }
    if (!in_array($role, $allowed_roles, true)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Invalid role.');
    }
    if ((int) $user_id === (int) get_current_user_id() && $role !== 'administrator' && current_user_can('manage_options')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'You cannot remove your own administrator access.');
    }
    if ($password !== '' || $password_confirm !== '') {
        if ($password !== $password_confirm) {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Password confirmation does not match.');
        }
        if (strlen($password) < 10) {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Password must be at least 10 characters.');
        }
    }

    $update_args = [
        'ID' => $user_id,
        'user_email' => $email,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'display_name' => $display_name !== '' ? $display_name : trim($first_name . ' ' . $last_name),
        'role' => $role,
    ];
    if ($password !== '') {
        $update_args['user_pass'] = $password;
    }
    $updated = wp_update_user($update_args);
    if (is_wp_error($updated)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Could not update user: ' . $updated->get_error_message());
    }

    if ($send_reset) {
        retrieve_password((string) $user->user_login);
    }

    ravenkey_staff_redirect_with_message('/staff-manage-users/', 'success', 'User account updated.');
}
add_action('admin_post_rk_staff_user_edit', 'ravenkey_staff_handle_user_details_update');

function ravenkey_staff_handle_sync_access_accounts(): void {
    if (!is_user_logged_in() || !current_user_can('edit_users')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_sync_nonce'] ?? ''), 'rk_staff_sync_access_accounts')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Security check failed.');
    }
    if (!function_exists('ravenkey_account_request_cpt') || !function_exists('ravenkey_provision_account_request')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Account request sync is not available.');
    }

    $request_type = ravenkey_account_request_cpt();
    $meta = function_exists('ravenkey_account_request_meta_map') ? ravenkey_account_request_meta_map() : [];
    $provision_key = (string) ($meta['provision_status'] ?? '');
    if ($provision_key === '') {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Account request metadata is not configured.');
    }

    $query = new WP_Query([
        'post_type' => $request_type,
        'post_status' => ['approved', 'needs_followup'],
        'posts_per_page' => 200,
        'orderby' => 'date',
        'order' => 'DESC',
        'fields' => 'ids',
    ]);

    $synced = 0;
    $followup = 0;
    foreach ((array) $query->posts as $request_id) {
        $current = (string) get_post_meta((int) $request_id, $provision_key, true);
        if ($current === 'complete') {
            continue;
        }
        ravenkey_provision_account_request((int) $request_id);
        $after = (string) get_post_meta((int) $request_id, $provision_key, true);
        if ($after === 'complete') {
            $synced++;
        } else {
            $followup++;
        }
    }

    ravenkey_staff_redirect_with_message(
        '/staff-manage-users/',
        'success',
        sprintf('Account sync complete. Synced: %d. Needs follow-up: %d.', $synced, $followup)
    );
}
add_action('admin_post_rk_staff_sync_access_accounts', 'ravenkey_staff_handle_sync_access_accounts');
