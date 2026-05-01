<?php
/**
 * Template Name: Staff Tools
 */
get_header();

$can_access = function_exists('ravenkey_current_user_can_manage_tools') && ravenkey_current_user_can_manage_tools();
if (!$can_access) {
    ravenkey_render_staff_access_gate('Tool management permission required', 'This workspace is available to staff with tool management privileges.');
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-tools', 'Staff Tools', 'Guarded utilities for research, review, and archive preparation.', [
    ['label' => 'Harvester', 'url' => home_url('/staff-tools-harvester/'), 'primary' => true],
    ['label' => 'Settings', 'url' => home_url('/staff-settings/')],
    ['label' => 'Console', 'url' => home_url('/staff-console/')],
]);
?>
<div class="rkx-staff-content-grid">
  <article class="rkx-staff-panel rkx-staff-panel-wide">
    <p class="rkx-kicker">Research</p>
    <h2>Village Intelligence Harvester</h2>
    <p class="rkx-page-copy">Create staff-reviewed research packets from approved public sources before any content reaches the public archive.</p>
    <div class="rkx-link-row">
      <a class="btn btn-primary" href="<?php echo esc_url(home_url('/staff-tools-harvester/')); ?>">Open Harvester</a>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
    </div>
  </article>
  <article class="rkx-staff-panel rkx-staff-panel-rail">
    <p class="rkx-kicker">Guardrails</p>
    <h2>Tools Policy</h2>
    <div class="rkx-side-stack">
      <span>Staff-only access</span>
      <span>Queued jobs</span>
      <span>Source allowlist</span>
      <span>Review before publish</span>
    </div>
  </article>
</div>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
