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

function ravenkey_staff_workspace_items(): array {
    $can_open_admin_hub = current_user_can('edit_theme_options') || current_user_can('manage_options') || current_user_can('edit_users');
    $items = [
        [
            'slug' => 'staff-console',
            'label' => 'Console',
            'title' => 'Staff Console',
            'summary' => 'Run intake, review, and governance from one compact workspace.',
            'desc' => 'Overview and launch points',
            'url' => home_url('/staff-console/'),
            'mark' => 'CN',
        ],
        [
            'slug' => 'staff-review-submissions',
            'label' => 'Submissions',
            'title' => 'Review Submissions',
            'summary' => 'Work pending community submissions without leaving the staff frame.',
            'desc' => 'Submission queue',
            'url' => home_url('/staff-review-submissions/'),
            'mark' => 'SB',
        ],
        [
            'slug' => 'staff-review-access-requests',
            'label' => 'Access',
            'title' => 'Access Requests',
            'summary' => 'Approve, reject, and follow up on portal access requests.',
            'desc' => 'Membership queue',
            'url' => home_url('/staff-review-access-requests/'),
            'mark' => 'AC',
        ],
        [
            'slug' => 'staff-archive-review',
            'label' => 'Archive Review',
            'title' => 'Archive Review',
            'summary' => 'Move unpublished archive records through the final review lane.',
            'desc' => 'Archive approvals',
            'url' => home_url('/staff-archive-review/'),
            'mark' => 'AR',
        ],
        [
            'slug' => 'staff-create-item-set',
            'label' => 'Collections',
            'title' => 'Create Collection',
            'summary' => 'Open a new collection shell before item creation begins.',
            'desc' => 'New collection',
            'url' => home_url('/staff-create-item-set/'),
            'mark' => 'CL',
        ],
        [
            'slug' => 'staff-create-item',
            'label' => 'Items',
            'title' => 'Create Item',
            'summary' => 'Create a new item directly in the staff workspace.',
            'desc' => 'New item',
            'url' => home_url('/staff-create-item/'),
            'mark' => 'IT',
        ],
        [
            'slug' => 'staff-settings',
            'label' => 'Settings',
            'title' => 'Settings',
            'summary' => 'Reach site and archive configuration without the admin maze.',
            'desc' => 'Portal and archive settings',
            'url' => home_url('/staff-settings/'),
            'mark' => 'ST',
        ],
    ];

    if (function_exists('ravenkey_current_user_can_manage_tools') && ravenkey_current_user_can_manage_tools()) {
        $items[] = [
            'slug' => 'staff-tools',
            'label' => 'Tools',
            'title' => 'Staff Tools',
            'summary' => 'Run guarded research and operational utilities from the staff workspace.',
            'desc' => 'Staff tools',
            'url' => home_url('/staff-tools/'),
            'mark' => 'TL',
        ];
        $items[] = [
            'slug' => 'staff-tools-harvester',
            'label' => 'Harvester',
            'title' => 'Village Intelligence Harvester',
            'summary' => 'Create staff-reviewed village research packets from approved public sources.',
            'desc' => 'Village research',
            'url' => home_url('/staff-tools-harvester/'),
            'mark' => 'VH',
        ];
    }

    if ($can_open_admin_hub) {
        $items[] = [
            'slug' => 'staff-admin',
            'label' => 'Admin',
            'title' => 'Staff Admin',
            'summary' => 'Jump into portal governance, themes, menus, and bridge controls.',
            'desc' => 'Administration',
            'url' => home_url('/staff-admin/'),
            'mark' => 'AD',
        ];
        $items[] = [
            'slug' => 'staff-manage-users',
            'label' => 'Users',
            'title' => 'Manage Users',
            'summary' => 'Provision accounts, align roles, and sync approved access requests.',
            'desc' => 'User management',
            'url' => home_url('/staff-manage-users/'),
            'mark' => 'US',
        ];
    }

    return $items;
}

function ravenkey_staff_workspace_sections(): array {
    $items = ravenkey_staff_workspace_items();
    $by_slug = [];
    foreach ($items as $item) {
        $by_slug[(string) $item['slug']] = $item;
    }

    $sections = [
        [
            'title' => 'Operations',
            'items' => [
                $by_slug['staff-console'] ?? null,
                $by_slug['staff-review-submissions'] ?? null,
                $by_slug['staff-review-access-requests'] ?? null,
            ],
        ],
        [
            'title' => 'Archive',
            'items' => [
                $by_slug['staff-archive-review'] ?? null,
                $by_slug['staff-create-item-set'] ?? null,
                $by_slug['staff-create-item'] ?? null,
            ],
        ],
        [
            'title' => 'Tools',
            'items' => [
                $by_slug['staff-tools'] ?? null,
                $by_slug['staff-tools-harvester'] ?? null,
            ],
        ],
        [
            'title' => 'Settings',
            'items' => [
                $by_slug['staff-settings'] ?? null,
                $by_slug['staff-admin'] ?? null,
                $by_slug['staff-manage-users'] ?? null,
            ],
        ],
    ];

    foreach ($sections as &$section) {
        $section['items'] = array_values(array_filter($section['items'], static fn($item) => is_array($item)));
    }
    unset($section);

    return array_values(array_filter($sections, static fn($section) => !empty($section['items'])));
}

function ravenkey_staff_workspace_current_item(string $active_slug): array {
    $active = sanitize_key($active_slug);
    $items = ravenkey_staff_workspace_items();
    foreach ($items as $item) {
        if ($active === $item['slug']) {
            return $item;
        }
    }
    return $items[0] ?? [
        'slug' => 'staff-console',
        'label' => 'Console',
        'title' => 'Staff Console',
        'summary' => 'Run RavenKey staff workflows from one compact workspace.',
        'desc' => 'Overview and launch points',
        'url' => home_url('/staff-console/'),
        'mark' => 'CN',
    ];
}

function ravenkey_render_staff_access_gate(string $title = 'Staff access required', string $message = 'This workspace is available to archivists, editors, and administrators.'): void {
    $request_access_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
    ?>
    <main class="site-shell page-shell rkx-v3-shell rkx-staff-shell-v3">
      <article class="rkx-prose">
        <p class="rkx-kicker">Access</p>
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

function ravenkey_staff_workspace_glyph(string $slug): string {
    $map = [
        'staff-console' => '⌘',
        'staff-review-submissions' => '✉',
        'staff-review-access-requests' => '🔐',
        'staff-archive-review' => '🗂',
        'staff-create-item-set' => '🗃',
        'staff-create-item' => '📄',
        'staff-settings' => '⚙',
        'staff-tools' => '⌁',
        'staff-tools-harvester' => '⌕',
        'staff-admin' => '🧭',
        'staff-manage-users' => '👥',
    ];
    return $map[$slug] ?? '•';
}

function ravenkey_render_staff_workspace_start(string $active_slug, ?string $title = null, ?string $summary = null, array $actions = []): void {
    if (!function_exists('ravenkey_current_user_can_staff_console') || !ravenkey_current_user_can_staff_console()) {
        return;
    }
    $staff_counts = function_exists('ravenkey_get_staff_console_counts')
        ? ravenkey_get_staff_console_counts()
        : [
            'submission_pending' => 0,
            'submission_followup' => 0,
            'access_pending' => 0,
            'access_followup' => 0,
        ];
    $current = ravenkey_staff_workspace_current_item($active_slug);
    $workspace_title = $title ?: (string) $current['title'];
    $workspace_summary = $summary ?: (string) $current['summary'];
    $queue_total = (int) $staff_counts['submission_pending'] + (int) $staff_counts['submission_followup'] + (int) $staff_counts['access_pending'] + (int) $staff_counts['access_followup'];
    $toast_kind = 'submissions';
    if (sanitize_key($active_slug) === 'staff-manage-users') {
        $toast_kind = 'users';
    } elseif (str_contains(sanitize_key($active_slug), 'access')) {
        $toast_kind = 'access';
    } elseif (str_contains(sanitize_key($active_slug), 'tools')) {
        $toast_kind = 'tools';
    }
    $toast = ravenkey_staff_workflow_status_summary($toast_kind);
    ?>
    <main class="site-shell page-shell rkx-v3-shell rkx-staff-shell-v3">
      <?php if ($toast['status'] !== '' && $toast['message'] !== ''): ?>
      <div class="rkx-staff-toast-wrap" data-rk-staff-toast-wrap>
        <div class="rkx-staff-toast rkx-staff-toast-<?php echo esc_attr($toast['status']); ?>" role="status" aria-live="polite">
          <p><strong><?php echo esc_html(ucfirst($toast['status'])); ?>:</strong> <?php echo esc_html($toast['message']); ?></p>
          <button type="button" class="rkx-staff-toast-close" data-rk-staff-toast-close aria-label="Dismiss status">&times;</button>
        </div>
      </div>
      <?php endif; ?>
      <section class="rkx-staff-layout">
        <aside class="rkx-staff-sidebar" aria-label="Staff navigation">
          <div class="rkx-staff-sidebar-card">
            <a class="rkx-staff-sidecar-brand" href="<?php echo esc_url(home_url('/staff-console/')); ?>">
              <strong>Workspace</strong>
            </a>
            <nav class="rkx-staff-nav">
              <?php foreach (ravenkey_staff_workspace_sections() as $section): ?>
              <div class="rkx-staff-nav-group">
                <p class="rkx-staff-nav-group-label"><?php echo esc_html((string) $section['title']); ?></p>
                <?php foreach ($section['items'] as $item): ?>
                <a class="rkx-staff-nav-item <?php echo sanitize_key($active_slug) === $item['slug'] ? 'is-active' : ''; ?>" href="<?php echo esc_url((string) $item['url']); ?>"<?php echo sanitize_key($active_slug) === $item['slug'] ? ' aria-current="page"' : ''; ?>>
                  <span class="rkx-staff-nav-glyph" aria-hidden="true"><?php echo esc_html(ravenkey_staff_workspace_glyph((string) $item['slug'])); ?></span>
                  <span class="rkx-staff-nav-copy">
                    <strong><?php echo esc_html((string) $item['label']); ?></strong>
                  </span>
                </a>
                <?php endforeach; ?>
              </div>
              <?php endforeach; ?>
            </nav>
          </div>
        </aside>
        <div class="rkx-staff-main">
          <header class="rkx-staff-shell-top">
            <div>
              <p class="rkx-staff-overline">RavenKey Operations</p>
              <h1 class="rkx-staff-title"><?php echo esc_html($workspace_title); ?></h1>
              <small><?php echo esc_html($workspace_summary); ?></small>
            </div>
            <div class="rkx-staff-shell-actions">
              <span class="rkx-chip">Open queue: <?php echo esc_html((string) $queue_total); ?></span>
              <?php foreach ($actions as $action): ?>
              <a class="btn <?php echo !empty($action['primary']) ? 'btn-primary' : 'btn-ghost'; ?>" href="<?php echo esc_url((string) ($action['url'] ?? '#')); ?>"><?php echo esc_html((string) ($action['label'] ?? 'Open')); ?></a>
              <?php endforeach; ?>
            </div>
          </header>
    <?php
}

function ravenkey_render_staff_workspace_end(): void {
    ?>
    <script>
    (function(){
      var dismissTimer = null;

      function removeWrap(wrap, toast){
        if (!wrap || !toast) return;
        toast.classList.add('is-leaving');
        window.setTimeout(function(){ if (wrap.parentNode) wrap.parentNode.removeChild(wrap); }, 220);
      }

      function bindToast(wrap){
        if (!wrap) return;
        var toast = wrap.querySelector('.rkx-staff-toast');
        var close = wrap.querySelector('[data-rk-staff-toast-close]');
        if (!toast || !close) return;
        close.addEventListener('click', function(){ removeWrap(wrap, toast); });
        if (dismissTimer) window.clearTimeout(dismissTimer);
        dismissTimer = window.setTimeout(function(){ removeWrap(wrap, toast); }, 4800);
      }

      window.rkStaffNotify = function(status, message){
        var kind = status === 'error' ? 'error' : 'success';
        var msg = String(message || '').trim();
        if (!msg) return;
        var existing = document.querySelector('[data-rk-staff-toast-wrap]');
        if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
        var wrap = document.createElement('div');
        wrap.className = 'rkx-staff-toast-wrap';
        wrap.setAttribute('data-rk-staff-toast-wrap', '');
        wrap.innerHTML = '<div class="rkx-staff-toast rkx-staff-toast-' + kind + '" role="status" aria-live="polite"><p><strong>' + (kind === 'error' ? 'Error' : 'Success') + ':</strong> ' + msg.replace(/[&<>"]/g, function(ch){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'})[ch]; }) + '</p><button type="button" class="rkx-staff-toast-close" data-rk-staff-toast-close aria-label="Dismiss status">&times;</button></div>';
        document.body.appendChild(wrap);
        bindToast(wrap);
      };

      bindToast(document.querySelector('[data-rk-staff-toast-wrap]'));
    })();
    </script>
    <?php
    echo "\n        </div>\n      </section>\n    </main>\n";
}

function ravenkey_render_staff_console_toolbar(string $active_slug): void {
    $current = ravenkey_staff_workspace_current_item($active_slug);
    ?>
    <div class="rkx-toolbar-strip">
      <span class="rkx-chip"><?php echo esc_html((string) $current['label']); ?></span>
      <span class="small"><?php echo esc_html((string) $current['summary']); ?></span>
    </div>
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
        $cookie_payload = isset($_COOKIE['rk_staff_toast']) ? wp_unslash((string) $_COOKIE['rk_staff_toast']) : '';
        if ($cookie_payload !== '') {
            $decoded = json_decode($cookie_payload, true);
            if (is_array($decoded)) {
                $status = sanitize_key((string) ($decoded['status'] ?? ''));
                $message = sanitize_text_field((string) ($decoded['message'] ?? ''));
            }
            setcookie('rk_staff_toast', '', time() - 3600, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
        }
    }
    if ($status === '' || $message === '') {
        return ['status' => '', 'message' => ''];
    }
    if (!in_array($status, ['success', 'error'], true)) {
        return ['status' => '', 'message' => ''];
    }
    if ($kind === 'users' && !current_user_can('edit_users')) {
        return ['status' => 'error', 'message' => 'You do not have permission to manage users.'];
    }
    if ($kind === 'tools' && (!function_exists('ravenkey_current_user_can_manage_tools') || !ravenkey_current_user_can_manage_tools())) {
        return ['status' => 'error', 'message' => 'You do not have tool management access.'];
    }
    if (($kind === 'submissions' || $kind === 'access') && !ravenkey_current_user_can_staff_console()) {
        return ['status' => 'error', 'message' => 'You do not have staff access.'];
    }
    return ['status' => $status, 'message' => $message];
}

function ravenkey_staff_set_toast_cookie(string $status, string $message): void {
    $payload = wp_json_encode([
        'status' => sanitize_key($status),
        'message' => sanitize_text_field($message),
        'time' => gmdate('c'),
    ]);
    if (!is_string($payload) || $payload === '') {
        return;
    }
    setcookie('rk_staff_toast', $payload, time() + 120, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
}

function ravenkey_staff_redirect_with_message(string $basePath, string $status, string $message): void {
    ravenkey_staff_set_toast_cookie($status, $message);
    wp_safe_redirect(add_query_arg([
        'staff_status' => $status,
        'staff_message' => $message,
    ], home_url($basePath)));
    exit;
}

function ravenkey_staff_submissions_redirect_with_message(string $status, string $message, bool $include_resolved = false): void {
    ravenkey_staff_set_toast_cookie($status, $message);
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

function ravenkey_staff_handle_managed_links_save(): void {
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        ravenkey_staff_redirect_with_message('/staff-settings/', 'error', 'Staff access required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_managed_links_nonce'] ?? ''), 'rk_staff_managed_links_save')) {
        ravenkey_staff_redirect_with_message('/staff-settings/', 'error', 'Security check failed.');
    }
    if (!function_exists('ravenkey_managed_link_catalog') || !function_exists('ravenkey_sanitize_managed_link_path')) {
        ravenkey_staff_redirect_with_message('/staff-settings/', 'error', 'Managed link settings are unavailable.');
    }

    $catalog = ravenkey_managed_link_catalog();
    $existing = function_exists('ravenkey_get_managed_public_links') ? ravenkey_get_managed_public_links() : [];
    $next = [];

    foreach ($catalog as $key => $config) {
        $raw = (string) ($_POST['managed_links'][$key] ?? '');
        $sanitized = ravenkey_sanitize_managed_link_path($raw);
        $default_path = (string) ($config['path'] ?? '/');
        if ($sanitized === '') {
            $sanitized = (string) ($existing[$key] ?? $default_path);
        }
        $next[$key] = $sanitized;
    }

    update_option('ravenkey_managed_public_links', $next, false);
    ravenkey_staff_redirect_with_message('/staff-settings/', 'success', 'Public link destinations updated.');
}
add_action('admin_post_rk_staff_managed_links_save', 'ravenkey_staff_handle_managed_links_save');

function ravenkey_staff_handle_template_catalog_save(): void {
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        ravenkey_staff_redirect_with_message('/staff-settings/', 'error', 'Staff access required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_template_catalog_nonce'] ?? ''), 'rk_staff_template_catalog_save')) {
        ravenkey_staff_redirect_with_message('/staff-settings/', 'error', 'Security check failed.');
    }
    if (!function_exists('ravenkey_template_catalog_option_key')) {
        ravenkey_staff_redirect_with_message('/staff-settings/', 'error', 'Template catalog settings are unavailable.');
    }

    $incoming = $_POST['template_catalog'] ?? [];
    if (!is_array($incoming)) {
        $incoming = [];
    }

    $next = [];
    foreach ($incoming as $templateId => $row) {
        if (!is_array($row)) {
            continue;
        }

        $id = (int) ($row['id'] ?? $templateId);
        if ($id < 1) {
            continue;
        }

        $label = sanitize_text_field((string) ($row['label'] ?? ''));
        $notes = sanitize_textarea_field((string) ($row['notes'] ?? ''));
        $enabled = !empty($row['enabled']);
        $items = !empty($row['items']);
        $collections = !empty($row['collections']);

        if (!$enabled && $label === '' && !$items && !$collections && $notes === '') {
            continue;
        }

        $next[$id] = [
            'id' => $id,
            'label' => $label,
            'enabled' => $enabled,
            'items' => $items,
            'collections' => $collections,
            'notes' => $notes,
        ];
    }

    if (!empty($next)) {
        update_option(ravenkey_template_catalog_option_key(), $next, false);
    } else {
        delete_option(ravenkey_template_catalog_option_key());
    }

    ravenkey_staff_redirect_with_message('/staff-settings/', 'success', 'Template catalog updated.');
}
add_action('admin_post_rk_staff_template_catalog_save', 'ravenkey_staff_handle_template_catalog_save');

function ravenkey_staff_handle_access_request_update(): void {
    $redirect_to = esc_url_raw((string) ($_POST['redirect_to'] ?? home_url('/staff-review-access-requests/')));
    if ($redirect_to === '' || strpos($redirect_to, home_url('/')) !== 0) {
        $redirect_to = home_url('/staff-review-access-requests/');
    }
    if (!is_user_logged_in() || !ravenkey_current_user_can_staff_console()) {
        wp_safe_redirect(add_query_arg(['staff_status' => 'error', 'staff_message' => 'Staff access required.'], $redirect_to));
        exit;
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_access_nonce'] ?? ''), 'rk_staff_access_update')) {
        wp_safe_redirect(add_query_arg(['staff_status' => 'error', 'staff_message' => 'Security check failed.'], $redirect_to));
        exit;
    }

    $request_id = (int) ($_POST['request_id'] ?? 0);
    $request_type = function_exists('ravenkey_account_request_cpt') ? ravenkey_account_request_cpt() : 'rk_account_request';
    $post = get_post($request_id);
    if (!$post instanceof WP_Post || $post->post_type !== $request_type) {
        wp_safe_redirect(add_query_arg(['staff_status' => 'error', 'staff_message' => 'Access request not found.'], $redirect_to));
        exit;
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
    if (function_exists('ravenkey_account_request_meta_map')) {
        $meta = ravenkey_account_request_meta_map();
        if (!empty($meta['review_notes'])) {
            update_post_meta($request_id, (string) $meta['review_notes'], sanitize_textarea_field((string) ($_POST['review_notes'] ?? '')));
        }
    }

    wp_safe_redirect(add_query_arg(['staff_status' => 'success', 'staff_message' => 'Access request updated.'], $redirect_to));
    exit;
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
        function_exists('ravenkey_village_editor_role') ? ravenkey_village_editor_role() : 'ravenkey_village_editor' => 'Village Workspace Manager',
    ];
    if (current_user_can('manage_options')) {
        $roles['administrator'] = 'Administrator';
    }
    return $roles;
}

function ravenkey_staff_get_bulk_user_action_log(): array {
    $entries = get_option('ravenkey_staff_user_bulk_action_log', []);
    return is_array($entries) ? $entries : [];
}

function ravenkey_staff_log_bulk_user_action(string $action, array $user_ids, array $meta = []): void {
    $entries = ravenkey_staff_get_bulk_user_action_log();
    $actor_id = (int) get_current_user_id();
    $actor = $actor_id > 0 ? get_user_by('id', $actor_id) : null;
    $actor_name = $actor instanceof WP_User ? (string) ($actor->display_name ?: $actor->user_login) : 'Unknown';
    $clean_ids = array_values(array_unique(array_filter(array_map('intval', $user_ids), static fn($id) => $id > 0)));

    array_unshift($entries, [
        'time_gmt' => gmdate('c'),
        'actor_id' => $actor_id,
        'actor_name' => $actor_name,
        'action' => $action,
        'user_count' => count($clean_ids),
        'user_ids' => $clean_ids,
        'meta' => $meta,
    ]);

    if (count($entries) > 100) {
        $entries = array_slice($entries, 0, 100);
    }
    update_option('ravenkey_staff_user_bulk_action_log', $entries, false);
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
    $assigned_village_id = (int) ($_POST['assigned_village_id'] ?? 0);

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
    if (function_exists('ravenkey_set_village_editor_assigned_post_id')) {
        ravenkey_set_village_editor_assigned_post_id((int) $user_id, $role === (function_exists('ravenkey_village_editor_role') ? ravenkey_village_editor_role() : 'ravenkey_village_editor') ? $assigned_village_id : 0);
    }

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
    $assigned_village_id = (int) ($_POST['assigned_village_id'] ?? 0);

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
    if (function_exists('ravenkey_set_village_editor_assigned_post_id')) {
        ravenkey_set_village_editor_assigned_post_id($user_id, $role === (function_exists('ravenkey_village_editor_role') ? ravenkey_village_editor_role() : 'ravenkey_village_editor') ? $assigned_village_id : 0);
    }

    if ($send_reset) {
        retrieve_password((string) $user->user_login);
    }

    ravenkey_staff_redirect_with_message('/staff-manage-users/', 'success', 'User account updated.');
}
add_action('admin_post_rk_staff_user_edit', 'ravenkey_staff_handle_user_details_update');

function ravenkey_staff_handle_user_bulk_action(): void {
    if (!is_user_logged_in() || !current_user_can('edit_users')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'User management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_staff_user_bulk_nonce'] ?? ''), 'rk_staff_user_bulk_action')) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Security check failed.');
    }

    $action = sanitize_key((string) ($_POST['bulk_action'] ?? ''));
    $allowed_actions = ['send_reset', 'delete_users'];
    if (!in_array($action, $allowed_actions, true)) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Invalid bulk action.');
    }

    $raw_ids = isset($_POST['user_ids']) && is_array($_POST['user_ids']) ? (array) $_POST['user_ids'] : [];
    $user_ids = array_values(array_unique(array_filter(array_map('intval', $raw_ids), static fn($id) => $id > 0)));
    if (count($user_ids) < 1) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Select at least one user.');
    }
    if (count($user_ids) > 100) {
        ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Bulk actions are limited to 100 users at a time.');
    }

    $success = 0;
    $failed = 0;
    $meta = [];

    if ($action === 'set_role') {
        $role = sanitize_key((string) ($_POST['bulk_role'] ?? ''));
        $allowed_roles = array_keys(ravenkey_staff_assignable_roles());
        if (!in_array($role, $allowed_roles, true)) {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Invalid bulk role.');
        }
        $meta['role'] = $role;
        foreach ($user_ids as $user_id) {
            $user = get_user_by('id', $user_id);
            if (!$user instanceof WP_User) {
                $failed++;
                continue;
            }
            if ((int) $user_id === (int) get_current_user_id() && current_user_can('manage_options') && $role !== 'administrator') {
                $failed++;
                continue;
            }
            $user->set_role($role);
            $success++;
        }
    } elseif ($action === 'send_reset') {
        foreach ($user_ids as $user_id) {
            $user = get_user_by('id', $user_id);
            if (!$user instanceof WP_User) {
                $failed++;
                continue;
            }
            if (!current_user_can('edit_user', $user_id)) {
                $failed++;
                continue;
            }
            retrieve_password((string) $user->user_login);
            $success++;
        }
    } elseif ($action === 'delete_users') {
        if (!current_user_can('delete_users') || !current_user_can('manage_options')) {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Administrator permission required for bulk delete.');
        }
        $confirm_token = strtoupper(trim((string) ($_POST['bulk_delete_confirm'] ?? '')));
        if ($confirm_token !== 'DELETE') {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Bulk delete confirmation text did not match.');
        }
        if ((string) ($_POST['bulk_delete_second_confirm'] ?? '') !== '1') {
            ravenkey_staff_redirect_with_message('/staff-manage-users/', 'error', 'Bulk delete second confirmation was not accepted.');
        }
        foreach ($user_ids as $user_id) {
            if ((int) $user_id === (int) get_current_user_id()) {
                $failed++;
                continue;
            }
            $user = get_user_by('id', $user_id);
            if (!$user instanceof WP_User) {
                $failed++;
                continue;
            }
            if (!current_user_can('delete_user', $user_id)) {
                $failed++;
                continue;
            }
            if (in_array('administrator', (array) $user->roles, true)) {
                $failed++;
                continue;
            }
            $deleted = wp_delete_user($user_id);
            if ($deleted) {
                $success++;
            } else {
                $failed++;
            }
        }
    }

    ravenkey_staff_log_bulk_user_action($action, $user_ids, $meta + [
        'success' => $success,
        'failed' => $failed,
        'ip' => sanitize_text_field((string) ($_SERVER['REMOTE_ADDR'] ?? '')),
        'user_agent' => substr(sanitize_text_field((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
    ]);

    $label = 'password reset';
    if ($action === 'delete_users') {
        $label = 'user deletion';
    }
    ravenkey_staff_redirect_with_message(
        '/staff-manage-users/',
        'success',
        sprintf('Bulk %s complete. Success: %d. Failed: %d.', $label, $success, $failed)
    );
}
add_action('admin_post_rk_staff_user_bulk_action', 'ravenkey_staff_handle_user_bulk_action');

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
