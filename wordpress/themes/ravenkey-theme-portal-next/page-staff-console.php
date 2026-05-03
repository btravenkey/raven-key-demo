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

if (!$can_access) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

$actions = [
    ['label' => 'Review Submissions', 'url' => home_url('/staff-review-submissions/'), 'primary' => true],
    ['label' => 'Create Item', 'url' => home_url('/staff-create-item/')],
];
if ($can_open_admin_hub) {
    $actions[] = ['label' => 'Admin', 'url' => home_url('/staff-admin/')];
}
ravenkey_render_staff_workspace_start('staff-console', 'Staff Console', 'Clear queues, launch intake work, and manage the portal from one compact workspace.', $actions);
?>
<div class="rkx-staff-summary-grid">
  <a class="rkx-staff-summary-card rkx-staff-summary-link" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">
    <p class="rkx-kicker">Pending</p>
    <h2><?php echo esc_html((string) $counts['submission_pending']); ?></h2>
    <p class="rkx-page-copy">Submissions waiting for first review.</p>
    <span class="rkx-staff-summary-cta">Open submissions queue</span>
  </a>
  <a class="rkx-staff-summary-card rkx-staff-summary-link" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">
    <p class="rkx-kicker">Follow-Up</p>
    <h2><?php echo esc_html((string) $counts['submission_followup']); ?></h2>
    <p class="rkx-page-copy">Submissions needing staff follow-up.</p>
    <span class="rkx-staff-summary-cta">Open submissions queue</span>
  </a>
  <a class="rkx-staff-summary-card rkx-staff-summary-link" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">
    <p class="rkx-kicker">Access</p>
    <h2><?php echo esc_html((string) $counts['access_pending']); ?></h2>
    <p class="rkx-page-copy">Access requests awaiting approval.</p>
    <span class="rkx-staff-summary-cta">Open access queue</span>
  </a>
  <a class="rkx-staff-summary-card rkx-staff-summary-link" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">
    <p class="rkx-kicker">Membership Follow-Up</p>
    <h2><?php echo esc_html((string) $counts['access_followup']); ?></h2>
    <p class="rkx-page-copy">Provisioning or response still needed.</p>
    <span class="rkx-staff-summary-cta">Open access queue</span>
  </a>
</div>
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Operational Flow</p>
    <h2>Keep staff work in one rhythm</h2>
    <p class="rkx-page-copy">This version of the console is intentionally denser: fewer stacked boxes, less dead space, and faster movement between intake, review, and governance.</p>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Open Access Queue</a>
    </div>
  </article>
  <aside class="rkx-staff-panel rkx-staff-panel-rail">
    <p class="rkx-kicker">Right Now</p>
    <h2>Fastest next actions</h2>
    <div class="rkx-side-stack">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Review Submissions</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
    </div>
  </aside>
</div>
<div class="rkx-staff-panel-grid">
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Intake</p>
    <h3>Build archive records</h3>
    <p class="rkx-page-copy">Create collection shells and item records without jumping through generic admin screens.</p>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Governance</p>
    <h3>Stay close to admin tools</h3>
    <p class="rkx-page-copy">Settings, menus, themes, and bridge configuration stay one click away, not buried above the queue.</p>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Open Settings</a>
      <?php if ($can_open_admin_hub): ?>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Open Admin</a>
      <?php endif; ?>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">People</p>
    <h3>Provision and review</h3>
    <p class="rkx-page-copy">User management and access approvals now live in the same frame as the rest of staff operations.</p>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access</a>
    </div>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
