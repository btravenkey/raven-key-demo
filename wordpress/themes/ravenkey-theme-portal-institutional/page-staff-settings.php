<?php
/**
 * Template Name: Staff Settings
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$can_open_admin_hub = current_user_can('edit_theme_options') || current_user_can('manage_options') || current_user_can('edit_users');

$portal_settings_links = [
    ['label' => 'Portal General Settings', 'url' => admin_url('options-general.php')],
    ['label' => 'Portal Reading Settings', 'url' => admin_url('options-reading.php')],
    ['label' => 'Portal Permalinks', 'url' => admin_url('options-permalink.php')],
    ['label' => 'Portal Themes', 'url' => admin_url('themes.php')],
    ['label' => 'Portal Menus', 'url' => admin_url('nav-menus.php')],
    ['label' => 'Portal Plugins', 'url' => admin_url('plugins.php')],
    ['label' => 'Portal Users', 'url' => admin_url('users.php')],
    ['label' => 'Archive Bridge Settings', 'url' => admin_url('options-general.php?page=ravenkey-archive-bridge')],
];

$archive_admin_base = function_exists('ravenkey_get_archive_admin_url') ? rtrim(ravenkey_get_archive_admin_url(), '/') : '';
$archive_links = [];
if ($archive_admin_base !== '') {
    $archive_links = [
        ['label' => 'Archive Admin Dashboard', 'url' => $archive_admin_base],
        ['label' => 'Archive Sites', 'url' => $archive_admin_base . '/site'],
        ['label' => 'Archive Site Settings', 'url' => $archive_admin_base . '/setting'],
        ['label' => 'Archive Items', 'url' => $archive_admin_base . '/item'],
        ['label' => 'Archive Item Sets', 'url' => $archive_admin_base . '/item-set'],
        ['label' => 'Archive Resource Templates', 'url' => $archive_admin_base . '/resource-template'],
        ['label' => 'Archive Vocabularies', 'url' => $archive_admin_base . '/vocabulary'],
        ['label' => 'Archive Modules', 'url' => $archive_admin_base . '/module'],
        ['label' => 'Archive Themes', 'url' => $archive_admin_base . '/theme'],
        ['label' => 'Archive Users', 'url' => $archive_admin_base . '/user'],
    ];
}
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
      <?php ravenkey_render_staff_console_toolbar('staff-settings'); ?>
      <?php endif; ?>

      <div class="rk-ops-home-grid rk-ops-home-grid-equal">
        <article class="card rk-ops-panel rk-ops-panel-feature">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Portal Configuration</p>
              <h2>WordPress-side controls</h2>
            </div>
            <span class="rk-ops-chip">Portal</span>
          </div>
          <p class="rk-ops-panel-copy">These controls shape the public RavenKey portal experience, access behavior, themes, navigation, plugins, and the bridge that connects portal workflows to the archive.</p>
          <div class="rk-ops-link-row rk-admin-link-list">
            <?php foreach ($portal_settings_links as $link): ?>
            <a class="btn btn-ghost" href="<?php echo esc_url((string) $link['url']); ?>"><?php echo esc_html((string) $link['label']); ?></a>
            <?php endforeach; ?>
          </div>
        </article>

        <article class="card rk-ops-panel rk-ops-panel-queue">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rk-ops-panel-kicker">Archive Configuration</p>
              <h2>Omeka-side controls</h2>
            </div>
            <span class="rk-ops-chip">Archive</span>
          </div>
          <p class="rk-ops-panel-copy">Archive administration remains where it belongs, but the key entry points are surfaced here so staff can move between systems without friction.</p>
          <?php if (!empty($archive_links)): ?>
          <div class="rk-ops-link-row rk-admin-link-list">
            <?php foreach ($archive_links as $link): ?>
            <a class="btn btn-ghost" href="<?php echo esc_url((string) $link['url']); ?>"><?php echo esc_html((string) $link['label']); ?></a>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p class="rk-ops-panel-copy">Archive admin URL is not configured yet.</p>
          <?php endif; ?>
        </article>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
