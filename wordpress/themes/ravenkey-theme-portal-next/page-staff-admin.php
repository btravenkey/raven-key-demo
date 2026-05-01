<?php
/**
 * Template Name: Staff Admin
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$default_back_url = home_url('/staff-console/');
$back_url = wp_get_referer();
if (!is_string($back_url) || $back_url === '' || strpos($back_url, home_url('/')) !== 0 || untrailingslashit($back_url) === untrailingslashit(home_url('/staff-admin/'))) {
    $back_url = $default_back_url;
}

if (!$can_access_staff) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
$rk_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$rk_link_villages = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/');
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');

ravenkey_render_staff_workspace_start('staff-admin', 'Staff Admin', 'Portal governance, publishing tools, and archive bridge controls.', [
    ['label' => 'Back', 'url' => $back_url, 'primary' => true],
    ['label' => 'Console', 'url' => home_url('/staff-console/')],
    ['label' => 'Settings', 'url' => home_url('/staff-settings/')],
]);
?>
<div class="rkx-staff-summary-grid">
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Portal</p>
    <h2>Admin hub</h2>
    <p class="rkx-page-copy">Governance, publishing, and access work in one place.</p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Build</p>
    <h2>Archive structure</h2>
    <p class="rkx-page-copy">Create collections, items, and review the live archive surface.</p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Surface</p>
    <h2>Public checks</h2>
    <p class="rkx-page-copy">Jump to the public pages without leaving staff workflows.</p>
  </article>
</div>
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Portal Core</p>
    <h2>Operations control</h2>
    <p class="rkx-page-copy">Move between the main operational hubs without dropping back into generic admin screens.</p>
    <div class="rkx-link-row">
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Console</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Submissions</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Access Requests</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
    </div>
  </article>
  <article class="rkx-staff-panel rkx-staff-panel-rail">
    <p class="rkx-kicker">Bridge</p>
    <h2>Fastest next steps</h2>
    <div class="rkx-side-stack">
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Back to Console</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Open Settings</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
    </div>
  </article>
</div>
<div class="rkx-staff-panel-grid">
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Build</p>
    <h3>Content and structure</h3>
    <p class="rkx-page-copy">Use these tools to create archive structure without switching contexts.</p>
    <div class="rkx-side-stack">
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
      <a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_collections); ?>">Public Collections View</a>
      <a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_records); ?>">Public Records View</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Security</p>
    <h3>User and access controls</h3>
    <p class="rkx-page-copy">Keep account and permission work in the same frame as the rest of the staff system.</p>
    <div class="rkx-side-stack">
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Portal User Management</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Access Queue</a>
      <a class="rkx-link-pill" href="<?php echo esc_url($rk_link_request_access); ?>">Request Access Page</a>
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/my-submissions/')); ?>">My Submissions</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Public Surface</p>
    <h3>What visitors see</h3>
    <p class="rkx-page-copy">These links let staff verify the public-facing pages without leaving the portal.</p>
    <div class="rkx-side-stack">
      <a class="rkx-link-pill" href="<?php echo esc_url(home_url('/')); ?>">Homepage</a>
      <a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>
      <a class="rkx-link-pill" href="<?php echo esc_url($rk_link_villages); ?>">Village Directory</a>
      <a class="rkx-link-pill" href="<?php echo esc_url($rk_link_submit); ?>">Submit Idea</a>
    </div>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
