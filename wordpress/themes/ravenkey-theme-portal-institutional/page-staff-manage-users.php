<?php
/* Template Name: Staff Manage Users */
get_header();

$can_access = current_user_can('edit_users') && function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$flash = function_exists('ravenkey_staff_workflow_status_summary') ? ravenkey_staff_workflow_status_summary('users') : ['status' => '', 'message' => ''];
$users = $can_access ? get_users(['number' => 100, 'orderby' => 'registered', 'order' => 'DESC']) : [];
$assignable_roles = function_exists('ravenkey_staff_assignable_roles') ? ravenkey_staff_assignable_roles() : [
    'ravenkey_submitter' => 'Submitter',
    'ravenkey_archivist' => 'Archivist',
    'editor' => 'Editor',
];
$sync_candidates = 0;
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
}
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Manage users</h1>
      <p>Portal-native user role management for staff accounts.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>User management permission required.</p></div>
      <?php else: ?>
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-manage-users'); ?>
      <?php endif; ?>
      <?php if ($flash['status'] !== '' && $flash['message'] !== ''): ?>
      <div class="card rk-staff-flash rk-staff-flash-<?php echo esc_attr($flash['status']); ?>"><p><strong><?php echo esc_html(ucfirst($flash['status'])); ?>:</strong> <?php echo esc_html($flash['message']); ?></p></div>
      <?php endif; ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>Create user account</h3>
          <p>Standard account creation for submitters, archivists, editors, and administrators.</p>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="contact-form">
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
          </div>
        </form>
      </div>
      <div class="card rk-staff-shell rk-u-mt-18">
        <div class="rk-staff-shell-head">
          <h3>Sync approved access requests</h3>
          <p><?php echo esc_html((string) $sync_candidates); ?> request<?php echo $sync_candidates === 1 ? '' : 's'; ?> need provisioning sync.</p>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
          <input type="hidden" name="action" value="rk_staff_sync_access_accounts">
          <?php wp_nonce_field('rk_staff_sync_access_accounts', 'rk_staff_sync_nonce'); ?>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Sync Accounts</button>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Open Access Queue</a>
          </div>
        </form>
      </div>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>User accounts</h3>
          <p><?php echo esc_html((string) count($users)); ?> users</p>
        </div>
        <?php foreach ($users as $user): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card">
          <input type="hidden" name="action" value="rk_staff_user_edit">
          <input type="hidden" name="user_id" value="<?php echo esc_attr((string) $user->ID); ?>">
          <?php wp_nonce_field('rk_staff_user_edit', 'rk_staff_user_edit_nonce'); ?>
          <div class="rk-staff-card-head">
            <p class="rk-staff-title"><?php echo esc_html((string) $user->display_name); ?></p>
            <span class="rk-status-pill"><?php echo esc_html((string) implode(', ', (array) $user->roles)); ?></span>
          </div>
          <p class="small"><?php echo esc_html((string) $user->user_email); ?> | @<?php echo esc_html((string) $user->user_login); ?> | ID <?php echo esc_html((string) $user->ID); ?></p>
          <div class="form-grid">
            <div class="field">
              <label class="rk-staff-label">First name</label>
              <input type="text" name="first_name" value="<?php echo esc_attr((string) $user->first_name); ?>">
            </div>
            <div class="field">
              <label class="rk-staff-label">Last name</label>
              <input type="text" name="last_name" value="<?php echo esc_attr((string) $user->last_name); ?>">
            </div>
            <div class="field">
              <label class="rk-staff-label">Display name</label>
              <input type="text" name="display_name" value="<?php echo esc_attr((string) $user->display_name); ?>">
            </div>
            <div class="field">
              <label class="rk-staff-label">Email</label>
              <input type="email" name="email" value="<?php echo esc_attr((string) $user->user_email); ?>" required>
            </div>
            <div class="field">
              <label class="rk-staff-label">Role</label>
              <select class="rk-select" name="user_role">
              <?php foreach ($assignable_roles as $slug => $label): ?>
              <option value="<?php echo esc_attr($slug); ?>" <?php selected(in_array($slug, (array) $user->roles, true)); ?>><?php echo esc_html($label); ?></option>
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
            <button type="submit" class="btn btn-primary">Save Account</button>
          </div>
        </form>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
