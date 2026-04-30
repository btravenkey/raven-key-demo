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
  <section class="section page-content-section rk-ops-workspace">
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
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-console'); ?>
      <?php endif; ?>
      <div class="rk-ops-home-grid">
        <article class="card rk-ops-panel rk-ops-panel-feature">
          <div class="rk-ops-panel-head">
            <div>
              <p class="rk-ops-panel-kicker">Operational Flow</p>
              <h2>Run intake, review, and governance without losing context</h2>
            </div>
            <span class="rk-ops-chip">Primary Workspace</span>
          </div>
          <p class="rk-ops-panel-copy">This console is the staff-side launch surface for the portal. Start new archive work, clear live queues, and drop into administration only when the workflow calls for it.</p>
          <div class="rk-ops-flow">
            <div class="rk-ops-flow-step">
              <strong>Intake</strong>
              <span>Create collections and archive items directly in the portal.</span>
            </div>
            <div class="rk-ops-flow-step">
              <strong>Review</strong>
              <span>Work submissions, access requests, and archive approvals from dedicated lanes.</span>
            </div>
            <div class="rk-ops-flow-step">
              <strong>Govern</strong>
              <span>Open settings, user controls, and admin tools only when needed.</span>
            </div>
          </div>
          <div class="rk-ops-link-row">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/submit/')); ?>">Open Public Submit Form</a>
          </div>
        </article>

        <aside class="card rk-ops-panel rk-ops-panel-queue">
          <div class="rk-ops-panel-head">
            <div>
              <p class="rk-ops-panel-kicker">Live Queues</p>
              <h2>What needs attention now</h2>
            </div>
          </div>
          <div class="rk-ops-mini-metrics">
            <div class="rk-ops-mini-metric">
              <span>Submissions Pending</span>
              <strong><?php echo esc_html((string) $counts['submission_pending']); ?></strong>
            </div>
            <div class="rk-ops-mini-metric">
              <span>Submission Follow-up</span>
              <strong><?php echo esc_html((string) $counts['submission_followup']); ?></strong>
            </div>
            <div class="rk-ops-mini-metric">
              <span>Access Pending</span>
              <strong><?php echo esc_html((string) $counts['access_pending']); ?></strong>
            </div>
            <div class="rk-ops-mini-metric">
              <span>Access Follow-up</span>
              <strong><?php echo esc_html((string) $counts['access_followup']); ?></strong>
            </div>
          </div>
          <div class="rk-ops-link-stack">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Review Submissions</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
          </div>
        </aside>
      </div>

      <div class="rk-ops-card-grid">
        <article class="card rk-ops-panel">
          <div class="rk-ops-panel-head">
            <div>
              <p class="rk-ops-panel-kicker">Archive Creation</p>
              <h3>Build new records fast</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Start new collections and items from the portal instead of routing staff through generic backend screens.</p>
          <div class="rk-ops-link-row">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">New Collection</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">New Item</a>
          </div>
        </article>

        <article class="card rk-ops-panel">
          <div class="rk-ops-panel-head">
            <div>
              <p class="rk-ops-panel-kicker">Administration</p>
              <h3>Portal and policy controls</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Use the admin hub and settings surface to manage publishing, workflow behavior, and system-level configuration.</p>
          <div class="rk-ops-link-row">
            <?php if ($can_open_admin_hub): ?>
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Open Admin Hub</a>
            <?php else: ?>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/request-access/')); ?>">Request Admin Access</a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Open Settings</a>
          </div>
        </article>

        <article class="card rk-ops-panel">
          <div class="rk-ops-panel-head">
            <div>
              <p class="rk-ops-panel-kicker">People</p>
              <h3>User and access management</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Manage staff roles, access approvals, and account provisioning from the same operational system.</p>
          <div class="rk-ops-link-row">
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Open Access Queue</a>
          </div>
        </article>

        <article class="card rk-ops-panel">
          <div class="rk-ops-panel-head">
            <div>
              <p class="rk-ops-panel-kicker">Archive Surface</p>
              <h3>Cross-check what goes live</h3>
            </div>
          </div>
          <p class="rk-ops-panel-copy">Jump into the public archive or archive review lane when you need to validate how portal actions land downstream.</p>
          <div class="rk-ops-link-row">
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive Portal</a>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Review Archive Items</a>
          </div>
        </article>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
