<?php
/* Template Name: Staff Manage Users */
get_header();

$can_access = current_user_can('edit_users') && function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$users = $can_access ? get_users(['number' => 100, 'orderby' => 'registered', 'order' => 'DESC']) : [];
$default_back_url = home_url('/staff-settings/');
$back_url = wp_get_referer();
if (!is_string($back_url) || $back_url === '' || strpos($back_url, home_url('/')) !== 0 || untrailingslashit($back_url) === untrailingslashit(home_url('/staff-manage-users/'))) {
    $back_url = $default_back_url;
}
$assignable_roles = function_exists('ravenkey_staff_assignable_roles') ? ravenkey_staff_assignable_roles() : [
    'ravenkey_submitter' => 'Submitter',
    'ravenkey_archivist' => 'Archivist',
    'editor' => 'Editor',
];
$villages = $can_access ? get_posts([
    'post_type' => 'village',
    'post_status' => ['publish', 'draft', 'pending', 'private'],
    'posts_per_page' => 250,
    'orderby' => 'title',
    'order' => 'ASC',
]) : [];
$bulk_logs = function_exists('ravenkey_staff_get_bulk_user_action_log') ? ravenkey_staff_get_bulk_user_action_log() : [];
$sync_candidates = 0;
$new_request_count = 0;
if ($can_access && function_exists('ravenkey_account_request_cpt') && function_exists('ravenkey_account_request_meta_map')) {
    $meta = ravenkey_account_request_meta_map();
    $provision_key = (string) ($meta['provision_status'] ?? '');
    if ($provision_key !== '') {
        $rq = new WP_Query([
            'post_type' => ravenkey_account_request_cpt(),
            'post_status' => ['approved', 'needs_followup'],
            'posts_per_page' => 200,
            'fields' => 'ids',
        ]);
        foreach ((array) $rq->posts as $request_id) {
            if ((string) get_post_meta((int) $request_id, $provision_key, true) !== 'complete') {
                $sync_candidates++;
            }
        }
    }
    $pending_query = new WP_Query([
        'post_type' => ravenkey_account_request_cpt(),
        'post_status' => ['pending_review', 'needs_followup'],
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => false,
    ]);
    $new_request_count = (int) $pending_query->found_posts;
}

if (!$can_access) {
    ravenkey_render_staff_access_gate('User management permission required', 'This screen is available to staff with user management privileges.');
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-manage-users', 'Manage Users', 'Create accounts, update roles, and sync approved access requests.', [
    ['label' => 'Back', 'url' => $back_url, 'primary' => true],
    ['label' => 'Admin', 'url' => home_url('/staff-admin/')],
    ['label' => 'Settings', 'url' => home_url('/staff-settings/')],
    ['label' => 'Console', 'url' => home_url('/staff-console/')],
    ['label' => 'Access Queue', 'url' => home_url('/staff-review-access-requests/')],
]);
?>
<div class="rkx-staff-summary-grid">
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Users</p>
    <h2><?php echo esc_html((string) count($users)); ?></h2>
    <p class="rkx-page-copy">Accounts visible in this management view.</p>
  </article>
  <article class="rkx-staff-summary-card" id="rk-sync-summary">
    <p class="rkx-kicker">Sync Candidates</p>
    <h2><?php echo esc_html((string) $sync_candidates); ?></h2>
    <p class="rkx-page-copy">Approved requests still missing provisioning sync.</p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Requests</p>
    <h2><?php echo esc_html((string) $new_request_count); ?></h2>
    <p class="rkx-page-copy">New account requests awaiting review.</p>
    <div class="cta-row">
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Requests</a>
    </div>
  </article>
</div>
<section class="rkx-staff-panel" id="rk-user-list">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Users</p>
      <h2>User directory</h2>
    </div>
  </div>
  <div class="cta-row" style="margin: 6px 0 12px;">
    <button type="button" class="btn btn-ghost" data-rk-add-user-modal-open>Add User</button>
  </div>
  <div class="rkx-users-grid-wrap">
    <form id="rk-user-bulk-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rkx-user-bulk-toolbar">
      <input type="hidden" name="action" value="rk_staff_user_bulk_action">
      <input type="hidden" name="bulk_delete_confirm" id="rk-bulk-delete-confirm-token" value="">
      <input type="hidden" name="bulk_delete_second_confirm" id="rk-bulk-delete-second-confirm-token" value="">
      <?php wp_nonce_field('rk_staff_user_bulk_action', 'rk_staff_user_bulk_nonce'); ?>
      <div class="rkx-user-grid-controls" aria-label="User table controls">
        <label class="rkx-user-grid-search">
          <span class="rk-staff-label">Search users</span>
          <input type="search" id="rk-user-search" autocomplete="off" placeholder="Name, username, email">
        </label>
        <label>
          <span class="rk-staff-label">Role</span>
          <select id="rk-user-role-filter" class="rk-select">
            <option value="">All roles</option>
            <?php foreach ($assignable_roles as $slug => $label): ?>
            <option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          <span class="rk-staff-label">Rows</span>
          <select id="rk-user-page-size" class="rk-select">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
          </select>
        </label>
      </div>
      <div class="rkx-link-row">
        <select name="bulk_action" id="rk-bulk-action" class="rk-select">
          <option value="">Choose bulk action</option>
          <option value="send_reset">Send password reset email</option>
          <option value="delete_users">Delete selected users</option>
        </select>
        <button type="submit" class="btn btn-primary" id="rk-bulk-apply" disabled>Apply to selected</button>
        <span class="small" id="rk-bulk-count">0 selected</span>
      </div>
      <table class="rkx-users-grid-table" aria-label="User directory table">
        <thead>
          <tr>
            <th><input type="checkbox" id="rk-select-all-users" aria-label="Select all users"></th>
            <th><button type="button" class="rkx-sort-btn is-active" data-rk-sort="name" aria-sort="ascending">User</button></th>
            <th><button type="button" class="rkx-sort-btn" data-rk-sort="email">Email</button></th>
            <th><button type="button" class="rkx-sort-btn" data-rk-sort="role">Role</button></th>
            <th><button type="button" class="rkx-sort-btn" data-rk-sort="created">Created</button></th>
            <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $user): ?>
        <?php
          $user_role = (string) (((array) $user->roles)[0] ?? '');
          $user_created = (string) get_date_from_gmt((string) $user->user_registered, 'Y-m-d');
          $assigned_village_id = function_exists('ravenkey_get_village_editor_assigned_post_id') ? ravenkey_get_village_editor_assigned_post_id((int) $user->ID) : 0;
          $assigned_village_label = $assigned_village_id > 0 ? (string) get_the_title($assigned_village_id) : '';
          $search_index = strtolower(trim(implode(' ', [
              (string) $user->display_name,
              (string) $user->user_login,
              (string) $user->user_email,
              implode(' ', (array) $user->roles),
              $assigned_village_label,
          ])));
        ?>
        <tr class="rkx-user-row" data-user-id="<?php echo esc_attr((string) $user->ID); ?>" data-user-login="<?php echo esc_attr((string) $user->user_login); ?>" data-first-name="<?php echo esc_attr((string) $user->first_name); ?>" data-last-name="<?php echo esc_attr((string) $user->last_name); ?>" data-display-name="<?php echo esc_attr((string) $user->display_name); ?>" data-email="<?php echo esc_attr((string) $user->user_email); ?>" data-role="<?php echo esc_attr($user_role); ?>" data-created="<?php echo esc_attr($user_created); ?>" data-village-id="<?php echo esc_attr((string) $assigned_village_id); ?>" data-village-label="<?php echo esc_attr($assigned_village_label); ?>" data-search="<?php echo esc_attr($search_index); ?>">
          <td><input type="checkbox" class="rk-user-bulk-check" name="user_ids[]" value="<?php echo esc_attr((string) $user->ID); ?>" aria-label="Select <?php echo esc_attr((string) $user->display_name); ?>"></td>
          <td>
            <strong><?php echo esc_html((string) $user->display_name); ?></strong><br>
            <span class="small">@<?php echo esc_html((string) $user->user_login); ?> · ID <?php echo esc_html((string) $user->ID); ?></span>
          </td>
          <td><?php echo esc_html((string) $user->user_email); ?></td>
          <td><span class="rk-status-pill"><?php echo esc_html((string) implode(', ', (array) $user->roles)); ?></span></td>
          <td><?php echo esc_html($user_created); ?></td>
          <td>
            <div class="rkx-row-actions">
              <button type="button" class="btn btn-ghost rkx-user-select-btn">Edit</button>
              <details class="rkx-quick-menu">
                <summary aria-label="Open quick actions">⋯</summary>
                <div class="rkx-quick-menu-panel">
                  <button type="button" data-rk-row-action="edit">Open editor</button>
                  <button type="button" data-rk-row-action="reset">Send reset email</button>
                  <button type="button" data-rk-row-action="select">Select row</button>
                </div>
              </details>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
      <div class="rkx-user-grid-footer">
        <span class="small" id="rk-user-grid-status"></span>
        <div class="rkx-pagination-controls">
          <button type="button" class="btn btn-ghost" id="rk-user-prev-page">Previous</button>
          <button type="button" class="btn btn-ghost" id="rk-user-next-page">Next</button>
        </div>
      </div>
    </form>
  </div>
</section>
<section class="rkx-staff-panel is-collapsed" id="rk-user-editor" aria-expanded="false">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Selected User</p>
      <h2>Edit account details</h2>
      <p class="rkx-page-copy" id="rk-user-editor-hint">Select a user from the table above to edit.</p>
    </div>
  </div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card rkx-user-editor-form">
    <input type="hidden" name="action" value="rk_staff_user_edit">
    <input type="hidden" name="user_id" id="rk-edit-user-id" value="">
    <?php wp_nonce_field('rk_staff_user_edit', 'rk_staff_user_edit_nonce'); ?>
    <div class="form-grid">
      <div class="field">
        <label class="rk-staff-label">First name</label>
        <input type="text" id="rk-edit-first-name" name="first_name" value="">
      </div>
      <div class="field">
        <label class="rk-staff-label">Last name</label>
        <input type="text" id="rk-edit-last-name" name="last_name" value="">
      </div>
      <div class="field">
        <label class="rk-staff-label">Display name</label>
        <input type="text" id="rk-edit-display-name" name="display_name" value="">
      </div>
      <div class="field">
        <label class="rk-staff-label">Email</label>
        <input type="email" id="rk-edit-email" name="email" value="" required>
      </div>
      <div class="field">
        <label class="rk-staff-label">Role</label>
        <select class="rk-select" id="rk-edit-role" name="user_role">
        <?php foreach ($assignable_roles as $slug => $label): ?>
        <option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="rk-staff-label">Assigned village</label>
        <select class="rk-select" id="rk-edit-assigned-village" name="assigned_village_id">
          <option value="">No village assignment</option>
          <?php foreach ($villages as $village_option): ?>
          <option value="<?php echo esc_attr((string) $village_option->ID); ?>"><?php echo esc_html((string) $village_option->post_title); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="rk-staff-label">New password</label>
        <input type="password" name="password" minlength="10" autocomplete="new-password">
      </div>
      <div class="field">
        <label class="rk-staff-label">Confirm password</label>
        <input type="password" name="password_confirm" minlength="10" autocomplete="new-password">
      </div>
      <div class="field field-full">
        <label><input type="checkbox" name="send_reset_email" value="1"> Send password reset email</label>
      </div>
    </div>
    <div class="cta-row">
      <button type="submit" class="btn btn-primary" id="rk-edit-submit" disabled>Save Account</button>
    </div>
  </form>
</section>
<section class="rkx-staff-panel" id="rk-sync-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Provisioning</p>
      <h2>Sync approved access requests</h2>
    </div>
  </div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="rk_staff_sync_access_accounts">
    <?php wp_nonce_field('rk_staff_sync_access_accounts', 'rk_staff_sync_nonce'); ?>
    <div class="cta-row">
      <button type="submit" class="btn btn-primary">Sync Accounts</button>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Open Access Queue</a>
    </div>
  </form>
</section>
<section class="rkx-staff-panel" id="rk-bulk-history">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Audit</p>
      <h2>Bulk action history</h2>
    </div>
  </div>
  <?php if (empty($bulk_logs)): ?>
  <p class="rkx-page-copy">No bulk actions logged yet.</p>
  <?php else: ?>
  <div class="rkx-users-grid-wrap">
    <table class="rkx-users-grid-table" aria-label="Bulk action log">
      <thead>
        <tr>
          <th>Time</th>
          <th>Actor</th>
          <th>Action</th>
          <th>Users</th>
          <th>Result</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (array_slice($bulk_logs, 0, 30) as $entry): ?>
        <?php
          $entry_time = isset($entry['time_gmt']) ? get_date_from_gmt((string) $entry['time_gmt'], 'Y-m-d H:i') : '';
          $entry_actor = (string) ($entry['actor_name'] ?? 'Unknown');
          $entry_action = (string) ($entry['action'] ?? '');
          $entry_count = (int) ($entry['user_count'] ?? 0);
          $entry_meta = is_array($entry['meta'] ?? null) ? $entry['meta'] : [];
          $entry_result = 'Success: ' . (int) ($entry_meta['success'] ?? 0) . ' / Failed: ' . (int) ($entry_meta['failed'] ?? 0);
          if ($entry_action === 'set_role' && !empty($entry_meta['role']) && isset($assignable_roles[(string) $entry_meta['role']])) {
              $entry_action = 'Set role: ' . (string) $assignable_roles[(string) $entry_meta['role']];
          } elseif ($entry_action === 'send_reset') {
              $entry_action = 'Send password reset';
          } elseif ($entry_action === 'delete_users') {
              $entry_action = 'Delete users';
          }
        ?>
        <tr>
          <td><?php echo esc_html($entry_time); ?></td>
          <td><?php echo esc_html($entry_actor); ?></td>
          <td><?php echo esc_html($entry_action); ?></td>
          <td><?php echo esc_html((string) $entry_count); ?></td>
          <td><?php echo esc_html($entry_result); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
<div class="rk-feedback-modal" id="rk-add-user-modal" data-rk-add-user-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-add-user-modal-close></div>
  <div class="rk-feedback-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-add-user-title">
    <button class="rk-feedback-close" type="button" aria-label="Close add user" data-rk-add-user-modal-close>&times;</button>
    <p class="rkx-kicker">Create User</p>
    <h2 id="rk-add-user-title">Add new account</h2>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="contact-form" style="margin-top:12px;">
      <input type="hidden" name="action" value="rk_staff_user_create">
      <?php wp_nonce_field('rk_staff_user_create', 'rk_staff_user_create_nonce'); ?>
      <div class="form-grid">
        <div class="field">
          <label for="rk-create-username">Username <span aria-hidden="true">*</span></label>
          <input id="rk-create-username" name="username" type="text" required autocomplete="off">
        </div>
        <div class="field">
          <label for="rk-create-email">Email <span aria-hidden="true">*</span></label>
          <input id="rk-create-email" name="email" type="email" required>
        </div>
        <div class="field">
          <label for="rk-create-first-name">First name</label>
          <input id="rk-create-first-name" name="first_name" type="text">
        </div>
        <div class="field">
          <label for="rk-create-last-name">Last name</label>
          <input id="rk-create-last-name" name="last_name" type="text">
        </div>
        <div class="field">
          <label for="rk-create-display-name">Display name</label>
          <input id="rk-create-display-name" name="display_name" type="text">
        </div>
        <div class="field">
          <label for="rk-create-role">Role</label>
          <select id="rk-create-role" class="rk-select" name="user_role">
            <?php foreach ($assignable_roles as $slug => $label): ?>
            <option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="rk-create-assigned-village">Assigned village</label>
          <select id="rk-create-assigned-village" class="rk-select" name="assigned_village_id">
            <option value="">No village assignment</option>
            <?php foreach ($villages as $village_option): ?>
            <option value="<?php echo esc_attr((string) $village_option->ID); ?>"><?php echo esc_html((string) $village_option->post_title); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="rk-create-password">Password</label>
          <input id="rk-create-password" name="password" type="password" minlength="10" autocomplete="new-password">
        </div>
        <div class="field">
          <label for="rk-create-password-confirm">Confirm password</label>
          <input id="rk-create-password-confirm" name="password_confirm" type="password" minlength="10" autocomplete="new-password">
        </div>
        <div class="field field-full">
          <label><input type="checkbox" name="send_reset_email" value="1" checked> Send password setup/reset email</label>
        </div>
      </div>
      <div class="cta-row">
        <button type="submit" class="btn btn-primary">Create User</button>
        <button type="button" class="btn btn-ghost" data-rk-add-user-modal-close>Cancel</button>
      </div>
    </form>
  </div>
</div>
<div class="rk-feedback-modal" id="rk-user-bulk-confirm-modal" data-rk-user-bulk-confirm-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-user-bulk-confirm-close></div>
  <div class="rk-feedback-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-user-bulk-confirm-title">
    <button class="rk-feedback-close" type="button" aria-label="Close bulk confirmation" data-rk-user-bulk-confirm-close>&times;</button>
    <p class="rkx-kicker">Confirm Bulk Action</p>
    <h2 id="rk-user-bulk-confirm-title">Apply action to selected users?</h2>
    <p class="rkx-page-copy" id="rk-user-bulk-confirm-message"></p>
    <div class="field field-full" id="rk-bulk-delete-confirm-wrap" hidden>
      <label for="rk-bulk-delete-confirm-input">Type DELETE to confirm</label>
      <input id="rk-bulk-delete-confirm-input" type="text" autocomplete="off" placeholder="DELETE">
      <label class="rkx-confirm-check">
        <input id="rk-bulk-delete-second-confirm-input" type="checkbox">
        I understand this permanently removes the selected accounts.
      </label>
    </div>
    <div class="cta-row">
      <button type="button" class="btn btn-primary" id="rk-user-bulk-confirm-apply" disabled>Confirm Action</button>
      <button type="button" class="btn btn-ghost" data-rk-user-bulk-confirm-close>Cancel</button>
    </div>
  </div>
</div>
<?php
ravenkey_render_staff_workspace_end();
?>
<script>
(function(){
  var rows = Array.prototype.slice.call(document.querySelectorAll('.rkx-user-row'));
  if (!rows.length) return;
  var hint = document.getElementById('rk-user-editor-hint');
  var submit = document.getElementById('rk-edit-submit');
  var editor = document.getElementById('rk-user-editor');
  var bulkForm = document.getElementById('rk-user-bulk-form');
  var bulkAction = document.getElementById('rk-bulk-action');
  var bulkApply = document.getElementById('rk-bulk-apply');
  var bulkCount = document.getElementById('rk-bulk-count');
  var selectAll = document.getElementById('rk-select-all-users');
  var bulkChecks = Array.prototype.slice.call(document.querySelectorAll('.rk-user-bulk-check'));
  var addUserModal = document.querySelector('[data-rk-add-user-modal]');
  var addUserOpeners = document.querySelectorAll('[data-rk-add-user-modal-open]');
  var addUserClosers = document.querySelectorAll('[data-rk-add-user-modal-close]');
  var bulkConfirmModal = document.querySelector('[data-rk-user-bulk-confirm-modal]');
  var bulkConfirmClosers = document.querySelectorAll('[data-rk-user-bulk-confirm-close]');
  var bulkConfirmMessage = document.getElementById('rk-user-bulk-confirm-message');
  var bulkConfirmApply = document.getElementById('rk-user-bulk-confirm-apply');
  var bulkDeleteConfirmToken = document.getElementById('rk-bulk-delete-confirm-token');
  var bulkDeleteSecondConfirmToken = document.getElementById('rk-bulk-delete-second-confirm-token');
  var bulkDeleteConfirmWrap = document.getElementById('rk-bulk-delete-confirm-wrap');
  var bulkDeleteConfirmInput = document.getElementById('rk-bulk-delete-confirm-input');
  var bulkDeleteSecondConfirmInput = document.getElementById('rk-bulk-delete-second-confirm-input');
  var userSearch = document.getElementById('rk-user-search');
  var roleFilter = document.getElementById('rk-user-role-filter');
  var pageSizeControl = document.getElementById('rk-user-page-size');
  var gridStatus = document.getElementById('rk-user-grid-status');
  var prevPage = document.getElementById('rk-user-prev-page');
  var nextPage = document.getElementById('rk-user-next-page');
  var sortButtons = Array.prototype.slice.call(document.querySelectorAll('[data-rk-sort]'));
  var bulkSubmitPending = false;
  var currentPage = 1;
  var sortKey = 'name';
  var sortDirection = 'asc';
  var visibleRows = rows.slice();
  var fields = {
    userId: document.getElementById('rk-edit-user-id'),
    firstName: document.getElementById('rk-edit-first-name'),
    lastName: document.getElementById('rk-edit-last-name'),
    displayName: document.getElementById('rk-edit-display-name'),
    email: document.getElementById('rk-edit-email'),
    role: document.getElementById('rk-edit-role'),
    village: document.getElementById('rk-edit-assigned-village')
  };
  if (!fields.userId || !fields.firstName || !fields.lastName || !fields.displayName || !fields.email || !fields.role || !fields.village || !submit || !editor) return;

  function rowSortValue(row, key){
    if (key === 'email') return String(row.getAttribute('data-email') || '').toLowerCase();
    if (key === 'role') return String(row.getAttribute('data-role') || '').toLowerCase();
    if (key === 'created') return String(row.getAttribute('data-created') || '');
    return String(row.getAttribute('data-display-name') || row.getAttribute('data-user-login') || '').toLowerCase();
  }

  function getPageSize(){
    var size = pageSizeControl ? parseInt(pageSizeControl.value, 10) : 25;
    return isNaN(size) || size < 1 ? 25 : size;
  }

  function selectedRows(){
    return bulkChecks.filter(function(c){ return c.checked; }).map(function(c){ return c.closest('.rkx-user-row'); }).filter(Boolean);
  }

  function syncSortButtons(){
    sortButtons.forEach(function(button){
      var active = button.getAttribute('data-rk-sort') === sortKey;
      button.classList.toggle('is-active', active);
      if (active) {
        button.setAttribute('aria-sort', sortDirection === 'asc' ? 'ascending' : 'descending');
      } else {
        button.removeAttribute('aria-sort');
      }
    });
  }

  function applyUserGrid(){
    var term = userSearch ? String(userSearch.value || '').trim().toLowerCase() : '';
    var role = roleFilter ? String(roleFilter.value || '') : '';
    var pageSize = getPageSize();
    visibleRows = rows.filter(function(row){
      var matchesTerm = term === '' || String(row.getAttribute('data-search') || '').indexOf(term) !== -1;
      var matchesRole = role === '' || String(row.getAttribute('data-role') || '') === role;
      return matchesTerm && matchesRole;
    }).sort(function(a, b){
      var av = rowSortValue(a, sortKey);
      var bv = rowSortValue(b, sortKey);
      if (av < bv) return sortDirection === 'asc' ? -1 : 1;
      if (av > bv) return sortDirection === 'asc' ? 1 : -1;
      return 0;
    });

    var totalPages = Math.max(1, Math.ceil(visibleRows.length / pageSize));
    currentPage = Math.min(Math.max(currentPage, 1), totalPages);
    var start = (currentPage - 1) * pageSize;
    var end = start + pageSize;
    rows.forEach(function(row){ row.hidden = true; });
    visibleRows.slice(start, end).forEach(function(row){ row.hidden = false; });

    if (gridStatus) {
      var shownStart = visibleRows.length ? start + 1 : 0;
      var shownEnd = Math.min(end, visibleRows.length);
      gridStatus.textContent = 'Showing ' + shownStart + '-' + shownEnd + ' of ' + visibleRows.length + ' users';
    }
    if (prevPage) prevPage.disabled = currentPage <= 1;
    if (nextPage) nextPage.disabled = currentPage >= totalPages;
    syncSortButtons();
    syncBulkUI();
  }

  function syncBulkUI(){
    if (!bulkChecks.length || !bulkApply || !bulkCount) return;
    var selected = bulkChecks.filter(function(c){ return c.checked; }).length;
    var hasAction = bulkAction ? String(bulkAction.value || '').trim() !== '' : false;
    var currentViewRows = visibleRows.filter(function(row){ return !row.hidden; });
    var currentViewChecks = currentViewRows.map(function(row){ return row.querySelector('.rk-user-bulk-check'); }).filter(Boolean);
    var currentViewSelected = currentViewChecks.filter(function(c){ return c.checked; }).length;
    bulkApply.disabled = selected < 1 || !hasAction;
    bulkCount.textContent = String(selected) + ' selected';
    if (selectAll) {
      selectAll.checked = currentViewChecks.length > 0 && currentViewSelected === currentViewChecks.length;
      selectAll.indeterminate = currentViewSelected > 0 && currentViewSelected < currentViewChecks.length;
    }
  }

  function deleteConfirmReady(){
    var textOk = bulkDeleteConfirmInput && String(bulkDeleteConfirmInput.value || '').trim().toUpperCase() === 'DELETE';
    var secondOk = bulkDeleteSecondConfirmInput && bulkDeleteSecondConfirmInput.checked;
    return !!textOk && !!secondOk;
  }

  function openBulkConfirm(){
    var selected = selectedRows().length;
    if (selected < 1 || !bulkAction || String(bulkAction.value || '').trim() === '') return;
    var actionLabel = bulkAction.options[bulkAction.selectedIndex].text;
    var isDeleteAction = bulkAction.value === 'delete_users';
    if (bulkConfirmMessage) {
      bulkConfirmMessage.textContent = isDeleteAction
        ? 'Delete ' + selected + ' user account(s)? This cannot be undone. This action will be logged.'
        : 'Apply "' + actionLabel + '" to ' + selected + ' user account(s)? This action will be logged.';
    }
    if (bulkDeleteConfirmWrap && bulkDeleteConfirmInput && bulkConfirmApply) {
      bulkDeleteConfirmWrap.hidden = !isDeleteAction;
      bulkDeleteConfirmInput.value = '';
      if (bulkDeleteSecondConfirmInput) bulkDeleteSecondConfirmInput.checked = false;
      bulkConfirmApply.disabled = !!isDeleteAction;
    }
    if (bulkConfirmModal) {
      bulkConfirmModal.removeAttribute('hidden');
      bulkConfirmModal.classList.add('is-open');
      document.body.classList.add('feedback-modal-open');
      if (isDeleteAction && bulkDeleteConfirmInput) bulkDeleteConfirmInput.focus();
    }
  }

  function clearSelection(){
    rows.forEach(function(r){ r.classList.remove('is-selected'); });
    fields.userId.value = '';
    fields.firstName.value = '';
    fields.lastName.value = '';
    fields.displayName.value = '';
    fields.email.value = '';
    fields.role.value = '';
    fields.village.value = '';
    submit.disabled = true;
    if (hint) hint.textContent = 'Select a user from the table above to edit.';
    editor.classList.add('is-collapsed');
    editor.setAttribute('aria-expanded', 'false');
  }

  function selectRow(row){
    rows.forEach(function(r){ r.classList.remove('is-selected'); });
    row.classList.add('is-selected');
    fields.userId.value = row.getAttribute('data-user-id') || '';
    fields.firstName.value = row.getAttribute('data-first-name') || '';
    fields.lastName.value = row.getAttribute('data-last-name') || '';
    fields.displayName.value = row.getAttribute('data-display-name') || '';
    fields.email.value = row.getAttribute('data-email') || '';
    fields.role.value = row.getAttribute('data-role') || '';
    fields.village.value = row.getAttribute('data-village-id') || '';
    submit.disabled = !fields.userId.value;
    editor.classList.remove('is-collapsed');
    editor.setAttribute('aria-expanded', 'true');
    if (hint) hint.textContent = 'Editing: ' + (row.getAttribute('data-display-name') || row.getAttribute('data-user-login') || 'selected user');
    if (editor) editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  rows.forEach(function(row){
    row.addEventListener('click', function(event){
      if (event.target && event.target.closest('button')) return;
      if (event.target && event.target.closest('details')) return;
      selectRow(row);
    });
    var btn = row.querySelector('.rkx-user-select-btn');
    if (btn) {
      btn.addEventListener('click', function(event){
        event.preventDefault();
        selectRow(row);
      });
    }
    row.querySelectorAll('[data-rk-row-action]').forEach(function(actionButton){
      actionButton.addEventListener('click', function(event){
        event.preventDefault();
        event.stopPropagation();
        var menu = actionButton.closest('details');
        if (menu) menu.removeAttribute('open');
        var action = actionButton.getAttribute('data-rk-row-action');
        if (action === 'edit') {
          selectRow(row);
          return;
        }
        var check = row.querySelector('.rk-user-bulk-check');
        if (action === 'select' && check) {
          check.checked = !check.checked;
          syncBulkUI();
          return;
        }
        if (action === 'reset' && check && bulkAction) {
          bulkChecks.forEach(function(item){ item.checked = false; });
          check.checked = true;
          bulkAction.value = 'send_reset';
          syncBulkUI();
          openBulkConfirm();
        }
      });
    });
  });

  bulkChecks.forEach(function(check){
    check.addEventListener('click', function(event){ event.stopPropagation(); syncBulkUI(); });
    check.addEventListener('change', syncBulkUI);
  });
  if (selectAll) {
    selectAll.addEventListener('change', function(){
      visibleRows.filter(function(row){ return !row.hidden; }).forEach(function(row){
        var check = row.querySelector('.rk-user-bulk-check');
        if (check) check.checked = !!selectAll.checked;
      });
      syncBulkUI();
    });
  }
  if (bulkAction) bulkAction.addEventListener('change', syncBulkUI);
  if (userSearch) userSearch.addEventListener('input', function(){ currentPage = 1; applyUserGrid(); });
  if (roleFilter) roleFilter.addEventListener('change', function(){ currentPage = 1; applyUserGrid(); });
  if (pageSizeControl) pageSizeControl.addEventListener('change', function(){ currentPage = 1; applyUserGrid(); });
  if (prevPage) prevPage.addEventListener('click', function(){ currentPage--; applyUserGrid(); });
  if (nextPage) nextPage.addEventListener('click', function(){ currentPage++; applyUserGrid(); });
  sortButtons.forEach(function(button){
    button.addEventListener('click', function(){
      var key = button.getAttribute('data-rk-sort') || 'name';
      if (sortKey === key) {
        sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
      } else {
        sortKey = key;
        sortDirection = key === 'created' ? 'desc' : 'asc';
      }
      currentPage = 1;
      applyUserGrid();
    });
  });
  if (bulkForm) {
    bulkForm.addEventListener('submit', function(event){
      if (bulkSubmitPending) {
        bulkSubmitPending = false;
        return;
      }
      var selected = bulkChecks.filter(function(c){ return c.checked; }).length;
      if (selected < 1) {
        event.preventDefault();
        return;
      }
      if (!bulkAction || String(bulkAction.value || '').trim() === '') {
        event.preventDefault();
        return;
      }
      event.preventDefault();
      openBulkConfirm();
    });
  }

  document.addEventListener('keydown', function(event){
    if (event.key === 'Escape') {
      clearSelection();
      if (addUserModal && !addUserModal.hasAttribute('hidden')) {
        addUserModal.classList.remove('is-open');
        addUserModal.setAttribute('hidden', '');
        document.body.classList.remove('feedback-modal-open');
      }
      if (bulkConfirmModal && !bulkConfirmModal.hasAttribute('hidden')) {
        bulkConfirmModal.classList.remove('is-open');
        bulkConfirmModal.setAttribute('hidden', '');
        document.body.classList.remove('feedback-modal-open');
        if (bulkDeleteConfirmToken) bulkDeleteConfirmToken.value = '';
        if (bulkDeleteSecondConfirmToken) bulkDeleteSecondConfirmToken.value = '';
      }
    }
  });

  if (addUserModal) {
    function openAddUserModal(){
      addUserModal.removeAttribute('hidden');
      addUserModal.classList.add('is-open');
      document.body.classList.add('feedback-modal-open');
    }
    function closeAddUserModal(){
      addUserModal.classList.remove('is-open');
      addUserModal.setAttribute('hidden', '');
      document.body.classList.remove('feedback-modal-open');
    }
    addUserOpeners.forEach(function(btn){ btn.addEventListener('click', openAddUserModal); });
    addUserClosers.forEach(function(btn){ btn.addEventListener('click', closeAddUserModal); });
  }
  if (bulkConfirmModal) {
    function closeBulkConfirmModal(preserveTokens){
      bulkConfirmModal.classList.remove('is-open');
      bulkConfirmModal.setAttribute('hidden', '');
      document.body.classList.remove('feedback-modal-open');
      if (!preserveTokens) {
        if (bulkDeleteConfirmToken) bulkDeleteConfirmToken.value = '';
        if (bulkDeleteSecondConfirmToken) bulkDeleteSecondConfirmToken.value = '';
      }
    }
    bulkConfirmClosers.forEach(function(btn){
      btn.addEventListener('click', function(){ closeBulkConfirmModal(false); });
    });
    if (bulkConfirmApply && bulkForm) {
      bulkConfirmApply.addEventListener('click', function(){
        if (bulkAction && bulkAction.value === 'delete_users') {
          if (!deleteConfirmReady()) {
            return;
          }
          if (bulkDeleteConfirmToken) bulkDeleteConfirmToken.value = 'DELETE';
          if (bulkDeleteSecondConfirmToken) bulkDeleteSecondConfirmToken.value = '1';
        } else if (bulkDeleteConfirmToken) {
          bulkDeleteConfirmToken.value = '';
          if (bulkDeleteSecondConfirmToken) bulkDeleteSecondConfirmToken.value = '';
        }
        bulkSubmitPending = true;
        closeBulkConfirmModal(true);
        bulkForm.requestSubmit();
      });
    }
    if (bulkDeleteConfirmInput && bulkConfirmApply) {
      bulkDeleteConfirmInput.addEventListener('input', function(){
        bulkConfirmApply.disabled = !deleteConfirmReady();
      });
    }
    if (bulkDeleteSecondConfirmInput && bulkConfirmApply) {
      bulkDeleteSecondConfirmInput.addEventListener('change', function(){
        bulkConfirmApply.disabled = !deleteConfirmReady();
      });
    }
  }
  applyUserGrid();
})();
</script>
<?php
get_footer();
