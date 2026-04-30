<?php
/**
 * Template Name: Staff Settings
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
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

if (!$can_access_staff) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-settings', 'Settings', 'Reach site and archive control layers without losing the staff workspace context.', [
    ['label' => 'Admin', 'url' => home_url('/staff-admin/'), 'primary' => true],
]);
?>
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Portal Configuration</p>
    <h2>Site-side controls</h2>
    <div class="rkx-link-row">
      <?php foreach ($portal_settings_links as $link): ?>
      <a class="btn btn-ghost" href="<?php echo esc_url((string) $link['url']); ?>"><?php echo esc_html((string) $link['label']); ?></a>
      <?php endforeach; ?>
    </div>
  </article>
  <article class="rkx-staff-panel rkx-staff-panel-rail">
    <p class="rkx-kicker">Archive Configuration</p>
    <h2>Archive-side controls</h2>
    <?php if (!empty($archive_links)): ?>
    <div class="rkx-side-stack">
      <?php foreach ($archive_links as $link): ?>
      <a href="<?php echo esc_url((string) $link['url']); ?>"><?php echo esc_html((string) $link['label']); ?></a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="rkx-page-copy">Archive admin URL is not configured yet.</p>
    <?php endif; ?>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
