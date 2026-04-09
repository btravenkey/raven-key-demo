<?php
/* Template Name: Staff Manage Users */
get_header();

$can_access = current_user_can('edit_users') && function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$flash = function_exists('ravenkey_staff_workflow_status_summary') ? ravenkey_staff_workflow_status_summary('users') : ['status' => '', 'message' => ''];
$users = $can_access ? get_users(['number' => 100, 'orderby' => 'registered', 'order' => 'DESC']) : [];
$assignable_roles = [
    'ravenkey_submitter' => 'Submitter',
    'ravenkey_archivist' => 'Archivist',
    'editor' => 'Editor',
];
if (current_user_can('manage_options')) {
    $assignable_roles['administrator'] = 'Administrator';
}
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Manage users</h1>
      <p>Portal-native user role management for staff accounts.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>User management permission required.</p></div>
      <?php else: ?>
      <?php if ($flash['status'] !== '' && $flash['message'] !== ''): ?>
      <div class="card rk-staff-flash rk-staff-flash-<?php echo esc_attr($flash['status']); ?>"><p><strong><?php echo esc_html(ucfirst($flash['status'])); ?>:</strong> <?php echo esc_html($flash['message']); ?></p></div>
      <?php endif; ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>User accounts</h3>
          <p><?php echo esc_html((string) count($users)); ?> users</p>
        </div>
        <?php foreach ($users as $user): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card">
          <input type="hidden" name="action" value="rk_staff_user_update">
          <input type="hidden" name="user_id" value="<?php echo esc_attr((string) $user->ID); ?>">
          <?php wp_nonce_field('rk_staff_user_update', 'rk_staff_user_nonce'); ?>
          <div class="rk-staff-card-head">
            <p class="rk-staff-title"><?php echo esc_html((string) $user->display_name); ?></p>
            <span class="rk-status-pill"><?php echo esc_html((string) implode(', ', (array) $user->roles)); ?></span>
          </div>
          <p class="small"><?php echo esc_html((string) $user->user_email); ?></p>
          <div class="rk-staff-row">
            <label class="rk-staff-label">Assign role</label>
            <select class="rk-select" name="user_role">
            <?php foreach ($assignable_roles as $slug => $label): ?>
            <option value="<?php echo esc_attr($slug); ?>" <?php selected(in_array($slug, (array) $user->roles, true)); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
            </select>
          </div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Update Role</button>
          </div>
        </form>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
