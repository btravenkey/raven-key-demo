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

$managed_catalog = function_exists('ravenkey_managed_link_catalog') ? ravenkey_managed_link_catalog() : [];
$managed_links = function_exists('ravenkey_get_managed_public_links') ? ravenkey_get_managed_public_links() : [];
$managed_suggestions = [];
foreach ($managed_catalog as $managed_key => $managed_config) {
    $managed_suggestions[] = (string) ($managed_config['path'] ?? '/');
}
$managed_suggestions = array_values(array_unique(array_filter($managed_suggestions)));
$is_advanced_admin = function_exists('ravenkey_is_advanced_admin') && ravenkey_is_advanced_admin();
$omeka_base = rtrim((string) get_option('ravenkey_omeka_url', ''), '/');

$archive_links = [
    ['label' => 'Archive Gateway', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/')],
    ['label' => 'Archive Records', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/')],
    ['label' => 'Archive Collections', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/')],
    ['label' => 'Village Directory', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/')],
    ['label' => 'Submit Idea', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/')],
    ['label' => 'Request Access', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/')],
];
$rk_link_about = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('about') : home_url('/about/');
$rk_link_contact = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');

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
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_about); ?>">About Page</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_contact); ?>">Contact Page</a>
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
      <a href="<?php echo esc_url($rk_link_about); ?>">About</a>
      <a href="<?php echo esc_url($rk_link_contact); ?>">Contact</a>
      <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>
    </div>
  </article>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Managed Links</p>
    <h3>Public route destinations</h3>
    <p class="rkx-page-copy">Use internal paths only. Direct links to WordPress admin and external Omeka hosts are blocked for standard staff workflows.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="contact-form">
      <input type="hidden" name="action" value="rk_staff_managed_links_save">
      <?php wp_nonce_field('rk_staff_managed_links_save', 'rk_staff_managed_links_nonce'); ?>
      <datalist id="rk-managed-link-suggestions">
        <?php foreach ($managed_suggestions as $suggestion): ?>
        <option value="<?php echo esc_attr($suggestion); ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <div class="form-grid">
        <?php foreach ($managed_catalog as $managed_key => $managed_config): ?>
        <div class="field">
          <label for="rk-managed-link-<?php echo esc_attr($managed_key); ?>"><?php echo esc_html((string) ($managed_config['label'] ?? $managed_key)); ?></label>
          <input id="rk-managed-link-<?php echo esc_attr($managed_key); ?>" name="managed_links[<?php echo esc_attr($managed_key); ?>]" type="text" list="rk-managed-link-suggestions" value="<?php echo esc_attr((string) ($managed_links[$managed_key] ?? $managed_config['path'] ?? '/')); ?>" pattern="^\/.*" required>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="cta-row">
        <button type="submit" class="btn btn-primary">Save Managed Links</button>
      </div>
    </form>
  </article>
  <?php if ($is_advanced_admin): ?>
  <article class="rkx-staff-panel">
    <p class="rkx-kicker">Advanced Admin</p>
    <h3>Restricted destinations</h3>
    <p class="rkx-page-copy">These routes are hidden from standard staff and should only be used for platform maintenance.</p>
    <div class="rkx-link-row">
      <a class="btn btn-ghost" href="<?php echo esc_url(admin_url()); ?>" target="_blank" rel="noopener noreferrer">WordPress Admin</a>
      <?php if ($omeka_base !== ''): ?>
      <a class="btn btn-ghost" href="<?php echo esc_url($omeka_base); ?>" target="_blank" rel="noopener noreferrer">Omeka Admin/Base</a>
      <?php endif; ?>
    </div>
  </article>
  <?php endif; ?>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
