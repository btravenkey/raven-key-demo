<?php
/**
 * Template Name: Staff Settings
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$default_back_url = home_url('/staff-console/');
$back_url = wp_get_referer();
if (!is_string($back_url) || $back_url === '' || strpos($back_url, home_url('/')) !== 0 || untrailingslashit($back_url) === untrailingslashit(home_url('/staff-settings/'))) {
    $back_url = $default_back_url;
}

if (!$can_access_staff) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

$portal_links = [
    ['label' => 'Staff Console', 'url' => home_url('/staff-console/')],
    ['label' => 'Manage Users', 'url' => home_url('/staff-manage-users/')],
    ['label' => 'Access Requests', 'url' => home_url('/staff-review-access-requests/')],
    ['label' => 'Review Submissions', 'url' => home_url('/staff-review-submissions/')],
    ['label' => 'Archive Review', 'url' => home_url('/staff-archive-review/')],
    ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/')],
    ['label' => 'Create Item', 'url' => home_url('/staff-create-item/')],
    ['label' => 'Public Homepage', 'url' => home_url('/')],
];

$archive_links = [
    ['label' => 'Archive Gateway', 'url' => home_url('/archive/')],
    ['label' => 'Archive Records', 'url' => home_url('/archive-items/')],
    ['label' => 'Archive Collections', 'url' => home_url('/archive-item-sets/')],
    ['label' => 'Village Directory', 'url' => home_url('/villages/')],
    ['label' => 'Submit Idea', 'url' => home_url('/submit/')],
    ['label' => 'Request Access', 'url' => home_url('/request-access/')],
];

ravenkey_render_staff_workspace_start('staff-settings', 'Settings', 'Configure platform, archive, and access controls from one place.', [
    ['label' => 'Back', 'url' => $back_url, 'primary' => true],
    ['label' => 'Admin', 'url' => home_url('/staff-admin/')],
    ['label' => 'Console', 'url' => home_url('/staff-console/')],
]);
?>
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Portal Core</p>
    <h2>Settings and access control</h2>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Admin Hub</a>
    </div>
  </article>
  <article class="rkx-staff-panel rkx-staff-panel-rail">
    <p class="rkx-kicker">Bridge</p>
    <h2>Workspace navigation</h2>
    <div class="rkx-side-stack">
      <a class="btn btn-primary" href="<?php echo esc_url($back_url); ?>">Back to previous page</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Console</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Staff Admin</a>
    </div>
  </article>
</div>

<div class="rkx-staff-panel-grid">
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Portal</p>
    <h3>Site controls</h3>
    <div class="rkx-link-row">
      <?php foreach ($portal_links as $link): ?>
      <a class="btn btn-ghost" href="<?php echo esc_url((string) $link['url']); ?>"><?php echo esc_html((string) $link['label']); ?></a>
      <?php endforeach; ?>
    </div>
    <details style="margin-top:10px;">
      <summary class="btn btn-ghost">More site tools</summary>
      <div class="rkx-link-row" style="margin-top:10px;">
        <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/about/')); ?>">About Page</a>
        <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact Page</a>
      </div>
    </details>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Archive</p>
    <h3>Archive controls</h3>
    <div class="rkx-link-row">
      <?php foreach ($archive_links as $link): ?>
      <a class="btn btn-ghost" href="<?php echo esc_url((string) $link['url']); ?>"><?php echo esc_html((string) $link['label']); ?></a>
      <?php endforeach; ?>
    </div>
    <details style="margin-top:10px;">
      <summary class="btn btn-ghost">Archive maintenance</summary>
      <div class="rkx-link-row" style="margin-top:10px;">
        <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review Queue</a>
        <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Back to Staff Admin</a>
      </div>
    </details>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Public Surface</p>
    <h3>External experience checks</h3>
    <div class="rkx-side-stack">
      <a href="<?php echo esc_url(home_url('/')); ?>">Homepage</a>
      <a href="<?php echo esc_url(home_url('/about/')); ?>">About</a>
      <a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a>
      <a href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>
    </div>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
