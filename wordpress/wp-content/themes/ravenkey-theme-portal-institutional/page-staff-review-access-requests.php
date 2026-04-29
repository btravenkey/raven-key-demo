<?php
/* Template Name: Staff Review Access Requests */
get_header();

$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$request_type = function_exists('ravenkey_account_request_cpt') ? ravenkey_account_request_cpt() : 'rk_account_request';
$meta = function_exists('ravenkey_account_request_meta_map') ? ravenkey_account_request_meta_map() : [];
$statuses = function_exists('ravenkey_account_request_statuses') ? ravenkey_account_request_statuses() : [];
$roles = function_exists('ravenkey_account_request_roles') ? ravenkey_account_request_roles() : [];
$flash = function_exists('ravenkey_staff_workflow_status_summary') ? ravenkey_staff_workflow_status_summary('access') : ['status' => '', 'message' => ''];
$include_resolved = !empty($_GET['include_resolved']);
$queue_statuses = $include_resolved ? array_keys($statuses) : ['pending_review', 'needs_followup'];

$rows = [];
if ($can_access) {
    $q = new WP_Query([
        'post_type' => $request_type,
        'post_status' => $queue_statuses,
        'posts_per_page' => 50,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    $rows = $q->posts;
}
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Review access requests</h1>
      <p>Portal-native review queue for account/login requests.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>Staff access required.</p></div>
      <?php else: ?>
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-review-access-requests'); ?>
      <?php endif; ?>
      <?php if ($flash['status'] !== '' && $flash['message'] !== ''): ?>
      <div class="card rk-staff-flash rk-staff-flash-<?php echo esc_attr($flash['status']); ?>"><p><strong><?php echo esc_html(ucfirst($flash['status'])); ?>:</strong> <?php echo esc_html($flash['message']); ?></p></div>
      <?php endif; ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>Access request queue</h3>
          <p><?php echo esc_html((string) count($rows)); ?> requests</p>
        </div>
        <div class="cta-row">
          <?php if ($include_resolved): ?>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Show Active Queue</a>
          <?php else: ?>
          <a class="btn btn-ghost" href="<?php echo esc_url(add_query_arg('include_resolved', '1', home_url('/staff-review-access-requests/'))); ?>">Show Resolved</a>
          <?php endif; ?>
        </div>
        <?php if (empty($rows)): ?>
        <p><?php echo $include_resolved ? 'No access requests found for this view.' : 'Queue is clear. No pending or follow-up access requests.'; ?></p>
        <?php else: ?>
        <?php foreach ($rows as $row): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card">
          <input type="hidden" name="action" value="rk_staff_access_update">
          <input type="hidden" name="request_id" value="<?php echo esc_attr((string) $row->ID); ?>">
          <?php wp_nonce_field('rk_staff_access_update', 'rk_staff_access_nonce'); ?>
          <div class="rk-staff-card-head">
            <p class="rk-staff-title"><?php echo esc_html((string) get_post_meta($row->ID, $meta['name'] ?? '', true)); ?></p>
            <span class="rk-status-pill rk-status-<?php echo esc_attr(str_replace('_', '-', (string) $row->post_status)); ?>"><?php echo esc_html((string) ($statuses[(string) $row->post_status] ?? (string) $row->post_status)); ?></span>
          </div>
          <p class="small"><?php echo esc_html((string) get_post_meta($row->ID, $meta['email'] ?? '', true)); ?> | Role: <?php echo esc_html((string) ($roles[(string) get_post_meta($row->ID, $meta['requested_role'] ?? '', true)] ?? '')); ?></p>
          <div class="rk-staff-row">
            <label class="rk-staff-label">Status</label>
            <select class="rk-select" name="request_status">
            <?php foreach ($statuses as $slug => $label): ?>
            <option value="<?php echo esc_attr($slug); ?>" <?php selected((string) $row->post_status, (string) $slug); ?>><?php echo esc_html((string) $label); ?></option>
            <?php endforeach; ?>
            </select>
          </div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Save</button>
          </div>
        </form>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
