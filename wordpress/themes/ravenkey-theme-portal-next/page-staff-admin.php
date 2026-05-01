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
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Portal Core</p>
    <h2>Operations control</h2>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Console</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Submissions</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Access Requests</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Users</a>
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
    <p class="rkx-kicker">Build</p>
    <h3>Content and structure</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
      <a href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
      <a href="<?php echo esc_url($rk_link_archive_collections); ?>">Public Collections View</a>
      <a href="<?php echo esc_url($rk_link_archive_records); ?>">Public Records View</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Security</p>
    <h3>User and access controls</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Portal User Management</a>
      <a href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Access Queue</a>
      <a href="<?php echo esc_url($rk_link_request_access); ?>">Request Access Page</a>
      <a href="<?php echo esc_url(home_url('/my-submissions/')); ?>">My Submissions</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Public Surface</p>
    <h3>What visitors see</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(home_url('/')); ?>">Homepage</a>
      <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>
      <a href="<?php echo esc_url($rk_link_villages); ?>">Village Directory</a>
      <a href="<?php echo esc_url($rk_link_submit); ?>">Submit Idea</a>
    </div>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
