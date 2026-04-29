<?php
/**
 * Template Name: Staff Admin
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$archive_admin_url = function_exists('ravenkey_get_archive_admin_url') ? ravenkey_get_archive_admin_url() : '';
$bridge_settings_url = admin_url('options-general.php?page=ravenkey-archive-bridge');
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Portal administration</h1>
      <p>Use one staff hub to launch portal and archive management tasks while staying inside the RavenKey LLC workflow.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access_staff): ?>
      <div class="card my-submissions-card">
        <h3>Staff access required</h3>
        <p>This workspace is available to archivists, editors, and administrators.</p>
        <div class="cta-row">
          <?php if (!is_user_logged_in()): ?>
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-console/')); ?>" data-login-modal-open>Portal Login</a>
          <?php endif; ?>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/request-access/')); ?>">Request Access</a>
        </div>
      </div>
      <?php else: ?>
      <nav class="rk-staff-tabs" aria-label="Staff sections">
        <a class="rk-staff-tab" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Portal</a>
        <a class="rk-staff-tab is-active" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Admin Hub</a>
        <a class="rk-staff-tab" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Settings</a>
      </nav>
      <div class="grid-2">
        <div class="card rk-staff-shell">
          <div class="rk-staff-shell-head">
            <h3>Portal workspace</h3>
            <p>Core dashboard and publishing tools.</p>
          </div>
          <div class="rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(admin_url()); ?>">Open Dashboard</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit.php')); ?>">Posts</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit.php?post_type=page')); ?>">Pages</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('upload.php')); ?>">Media Library</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit-comments.php')); ?>">Comments</a>
          </div>
        </div>

        <div class="card rk-staff-shell">
          <div class="rk-staff-shell-head">
            <h3>Staff operations</h3>
            <p>Use portal-native workflows for archive intake and review.</p>
          </div>
          <div class="rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Console</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Review Submissions</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
          </div>
        </div>
      </div>

      <div class="grid-2 rk-u-mt-18">
        <div class="card rk-staff-shell">
          <div class="rk-staff-shell-head">
            <h3>Settings control plane</h3>
            <p>Open the unified settings tab with true admin links for portal and archive systems.</p>
          </div>
          <div class="rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Open Settings</a>
          </div>
        </div>

        <?php if (current_user_can('edit_theme_options') || current_user_can('manage_options')): ?>
        <div class="card rk-staff-shell">
          <div class="rk-staff-shell-head">
            <h3>Theme and navigation</h3>
            <p>Manage menus, theme settings, and plugin-level integration controls.</p>
          </div>
          <div class="rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(admin_url('themes.php')); ?>">Themes</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('nav-menus.php')); ?>">Menus</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('widgets.php')); ?>">Widgets</a>
            <a class="btn btn-ghost" href="<?php echo esc_url($bridge_settings_url); ?>">Archive Bridge Settings</a>
          </div>
        </div>
        <?php endif; ?>

        <?php if (current_user_can('edit_users') || current_user_can('manage_options')): ?>
        <div class="card rk-staff-shell">
          <div class="rk-staff-shell-head">
            <h3>User and security management</h3>
            <p>Manage accounts, permissions, and passwords.</p>
          </div>
          <div class="rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Portal User Management</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('users.php')); ?>">Portal Users</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('profile.php')); ?>">My Profile</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Password Reset</a>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <div class="card rk-staff-shell rk-u-mt-18">
        <div class="rk-staff-shell-head">
          <h3>Archive administration</h3>
          <p>Archive admin remains in Omeka while sharing the same integrated portal experience.</p>
        </div>
        <div class="rk-admin-link-list rk-admin-link-list-inline">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive Portal</a>
          <?php if ($archive_admin_url !== '' && (current_user_can('manage_options') || current_user_can('edit_posts'))): ?>
          <a class="btn btn-ghost" href="<?php echo esc_url($archive_admin_url); ?>">Open Archive Admin</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
