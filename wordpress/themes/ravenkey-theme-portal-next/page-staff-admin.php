<?php
/**
 * Template Name: Staff Admin
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$archive_admin_url = function_exists('ravenkey_get_archive_admin_url') ? ravenkey_get_archive_admin_url() : '';
$bridge_settings_url = admin_url('options-general.php?page=ravenkey-archive-bridge');

if (!$can_access_staff) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-admin', 'Staff Admin', 'Portal governance, publishing tools, and archive bridge controls.', [
    ['label' => 'Dashboard', 'url' => admin_url(), 'primary' => true],
    ['label' => 'Settings', 'url' => home_url('/staff-settings/')],
]);
?>
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Portal Core</p>
    <h2>Publishing and content control</h2>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(admin_url()); ?>">Open Dashboard</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit.php')); ?>">Posts</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit.php?post_type=page')); ?>">Pages</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('upload.php')); ?>">Media Library</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit-comments.php')); ?>">Comments</a>
    </div>
  </article>
  <article class="rkx-staff-panel rkx-staff-panel-rail">
    <p class="rkx-kicker">Bridge</p>
    <h2>Workflow to governance</h2>
    <div class="rkx-side-stack">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Back to Console</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Submission Queue</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Access Queue</a>
    </div>
  </article>
</div>
<div class="rkx-staff-panel-grid">
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Presentation</p>
    <h3>Theme and navigation</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(admin_url('themes.php')); ?>">Themes</a>
      <a href="<?php echo esc_url(admin_url('nav-menus.php')); ?>">Menus</a>
      <a href="<?php echo esc_url(admin_url('widgets.php')); ?>">Widgets</a>
      <a href="<?php echo esc_url($bridge_settings_url); ?>">Archive Bridge Settings</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Security</p>
    <h3>User and profile controls</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Portal User Management</a>
      <a href="<?php echo esc_url(admin_url('users.php')); ?>">Portal Users</a>
      <a href="<?php echo esc_url(admin_url('profile.php')); ?>">My Profile</a>
      <a href="<?php echo esc_url(wp_lostpassword_url()); ?>">Password Reset</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Archive Admin</p>
    <h3>Archive control layer</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive Portal</a>
      <?php if ($archive_admin_url !== ''): ?>
      <a href="<?php echo esc_url($archive_admin_url); ?>">Open Archive Admin</a>
      <?php endif; ?>
    </div>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
