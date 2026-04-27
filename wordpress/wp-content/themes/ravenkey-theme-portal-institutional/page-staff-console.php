<?php
/**
 * Template Name: Staff Console
 */
get_header();

$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$counts = function_exists('ravenkey_get_staff_console_counts') ? ravenkey_get_staff_console_counts() : [
    'submission_pending' => 0,
    'submission_followup' => 0,
    'access_pending' => 0,
    'access_followup' => 0,
];
$can_open_admin_hub = current_user_can('edit_theme_options') || current_user_can('manage_options') || current_user_can('edit_users');
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Operations</span>
      <h1>Staff console</h1>
      <p>Run review workflows from one portal hub while archive systems run behind the portal.</p>
    </div>
  </section>

  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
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
        <a class="rk-staff-tab is-active" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Portal</a>
        <?php if ($can_open_admin_hub): ?>
        <a class="rk-staff-tab" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Admin Hub</a>
        <?php endif; ?>
        <a class="rk-staff-tab" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Settings</a>
      </nav>
      <div class="grid-2">
        <div class="card">
          <h3>Create archive records</h3>
          <p>Create collections and items from portal-native staff forms.</p>
          <div class="cta-row rk-u-mt-14">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/submit/')); ?>">Open Submit Form</a>
          </div>
        </div>
        <div class="card">
          <h3>Archive review queue</h3>
          <p>Review unpublished archive items and approve directly from the portal workflow.</p>
          <div class="cta-row rk-u-mt-14">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Open Archive Review</a>
          </div>
        </div>
        <div class="card">
          <h3>Submission review queue</h3>
          <p><strong><?php echo esc_html((string) $counts['submission_pending']); ?></strong> pending review</p>
          <p><strong><?php echo esc_html((string) $counts['submission_followup']); ?></strong> needs follow-up</p>
          <div class="cta-row rk-u-mt-14">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Review Submissions</a>
          </div>
        </div>
        <div class="card">
          <h3>Access request queue</h3>
          <p><strong><?php echo esc_html((string) $counts['access_pending']); ?></strong> pending review</p>
          <p><strong><?php echo esc_html((string) $counts['access_followup']); ?></strong> needs follow-up</p>
          <div class="cta-row rk-u-mt-14">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
          </div>
        </div>
      </div>
      <div class="grid-2 rk-u-mt-18">
        <div class="card">
          <h3>Portal administration</h3>
          <p>Open the Admin hub and settings pages for unified portal and archive management.</p>
          <div class="cta-row rk-u-mt-14">
            <?php if ($can_open_admin_hub): ?>
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Open Admin Hub</a>
            <?php else: ?>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/request-access/')); ?>">Request Admin Access</a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Open Settings</a>
          </div>
        </div>
        <div class="card">
          <h3>User administration</h3>
          <p>Manage portal users, roles, and capability assignments.</p>
          <div class="cta-row rk-u-mt-14">
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
          </div>
        </div>
        <div class="card">
          <h3>Archive integration status</h3>
          <p>Archive operations are routed through the bridge API service layer. Use review queues first, then publish and sync actions as they are enabled.</p>
          <div class="cta-row rk-u-mt-14">
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive Portal</a>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
