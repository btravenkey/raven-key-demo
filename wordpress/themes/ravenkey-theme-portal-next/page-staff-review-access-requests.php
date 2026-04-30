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

if (!$can_access) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-review-access-requests', 'Review Access Requests', 'Provisioning and membership review in a tighter queue surface.', [
    ['label' => $include_resolved ? 'Show Active Queue' : 'Show Resolved', 'url' => $include_resolved ? home_url('/staff-review-access-requests/') : add_query_arg('include_resolved', '1', home_url('/staff-review-access-requests/')), 'primary' => true],
    ['label' => 'Manage Users', 'url' => home_url('/staff-manage-users/')],
]);
?>
<div class="rkx-staff-summary-grid">
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Current View</p>
    <h2><?php echo esc_html((string) count($rows)); ?></h2>
    <p class="rkx-page-copy"><?php echo $include_resolved ? 'Resolved and historical requests.' : 'Pending and follow-up requests.'; ?></p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Mode</p>
    <h2><?php echo $include_resolved ? 'Resolved' : 'Active'; ?></h2>
    <p class="rkx-page-copy">Swap views without losing your place.</p>
  </article>
</div>
<?php if ($flash['status'] !== '' && $flash['message'] !== ''): ?>
<div class="rk-staff-flash rk-staff-flash-<?php echo esc_attr($flash['status']); ?> rkx-prose">
  <p><strong><?php echo esc_html(ucfirst($flash['status'])); ?>:</strong> <?php echo esc_html($flash['message']); ?></p>
</div>
<?php endif; ?>
<section class="rkx-staff-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Membership Queue</p>
      <h2>Access requests</h2>
    </div>
  </div>
  <?php if (empty($rows)): ?>
  <p class="rkx-page-copy"><?php echo $include_resolved ? 'No access requests found for this view.' : 'Queue is clear. No pending or follow-up access requests.'; ?></p>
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
</section>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
