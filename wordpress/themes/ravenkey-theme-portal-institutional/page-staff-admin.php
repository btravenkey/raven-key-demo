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
  <section class="section page-content-section rk-ops-workspace">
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
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-admin'); ?>
      <?php endif; ?>
      <div class="rk-ops-home-grid rk-ops-home-grid-equal">
        <article class="card rk-ops-panel rk-ops-panel-feature">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Portal Core</p>
              <h2>Publishing and content control</h2>
            </div>
            <span class="rk-ops-chip">Portal</span>
          </div>
          <p class="rk-ops-panel-copy">These are the operational admin tools most likely to matter in day-to-day portal management, surfaced without forcing staff through a generic backend maze.</p>
          <div class="rk-ops-link-row rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(admin_url()); ?>">Open Dashboard</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit.php')); ?>">Posts</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit.php?post_type=page')); ?>">Pages</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('upload.php')); ?>">Media Library</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('edit-comments.php')); ?>">Comments</a>
          </div>
        </article>

        <article class="card rk-ops-panel rk-ops-panel-queue">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Operations Bridge</p>
              <h2>Switch between governance and workflow</h2>
            </div>
            <span class="rk-ops-chip">Bridge</span>
          </div>
          <p class="rk-ops-panel-copy">Portal governance and staff workflow should feel like one connected system. These shortcuts keep them in the same lane.</p>
          <div class="rk-ops-link-row rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Console</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Review Submissions</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
          </div>
        </article>
      </div>

      <div class="rk-ops-card-grid">
        <article class="card rk-ops-panel">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Control Plane</p>
              <h3>Settings surface</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Use the settings workspace when you need deeper control over portal behavior, navigation, or archive-connected configuration.</p>
          <div class="rk-ops-link-row rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Open Settings</a>
          </div>
        </article>

        <?php if (current_user_can('edit_theme_options') || current_user_can('manage_options')): ?>
        <article class="card rk-ops-panel">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Presentation</p>
              <h3>Theme and navigation</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Menus, widgets, themes, and bridge controls live here when staff need to shape how the portal experience behaves publicly.</p>
          <div class="rk-ops-link-row rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(admin_url('themes.php')); ?>">Themes</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('nav-menus.php')); ?>">Menus</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('widgets.php')); ?>">Widgets</a>
            <a class="btn btn-ghost" href="<?php echo esc_url($bridge_settings_url); ?>">Archive Bridge Settings</a>
          </div>
        </article>
        <?php endif; ?>

        <?php if (current_user_can('edit_users') || current_user_can('manage_options')): ?>
        <article class="card rk-ops-panel">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Security</p>
              <h3>User and security management</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Keep user access and staff permissions aligned while staying close to the operational portal instead of disappearing into backend settings.</p>
          <div class="rk-ops-link-row rk-admin-link-list">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Portal User Management</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('users.php')); ?>">Portal Users</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(admin_url('profile.php')); ?>">My Profile</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(wp_lostpassword_url()); ?>">Password Reset</a>
          </div>
        </article>
        <?php endif; ?>
      </div>

      <article class="card rk-ops-panel rk-ops-panel-wide">
        <div class="rk-staff-shell-head">
          <div>
            <p class="rk-ops-panel-kicker">Archive Admin</p>
            <h3>Archive administration</h3>
          </div>
          <span class="rk-ops-chip">Omeka</span>
        </div>
        <p class="rk-ops-panel-copy">Archive administration still lives in Omeka, but the important launch points belong in this staff workspace so it feels like one product, not two disconnected systems.</p>
        <div class="rk-ops-link-row rk-admin-link-list rk-admin-link-list-inline">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive Portal</a>
          <?php if ($archive_admin_url !== '' && (current_user_can('manage_options') || current_user_can('edit_posts'))): ?>
          <a class="btn btn-ghost" href="<?php echo esc_url($archive_admin_url); ?>">Open Archive Admin</a>
          <?php endif; ?>
        </div>
      </article>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
