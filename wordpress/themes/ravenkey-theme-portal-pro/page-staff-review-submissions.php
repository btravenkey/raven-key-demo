<?php
/* Template Name: Staff Review Submissions */
get_header();

$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$submission_type = function_exists('ravenkey_submission_cpt') ? ravenkey_submission_cpt() : 'ravenkey_submission';
$statuses = function_exists('ravenkey_submission_statuses') ? ravenkey_submission_statuses() : [];
$flash = function_exists('ravenkey_staff_workflow_status_summary') ? ravenkey_staff_workflow_status_summary('submissions') : ['status' => '', 'message' => ''];
$include_resolved = !empty($_GET['include_resolved']);
$queue_statuses = $include_resolved ? array_keys($statuses) : ['pending_review', 'needs_followup'];

$rows = [];
if ($can_access) {
    $q = new WP_Query([
        'post_type' => $submission_type,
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
      <h1>Review submissions</h1>
      <p>Portal-native review queue for community submissions.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>Staff access required.</p></div>
      <?php else: ?>
      <?php if ($flash['status'] !== '' && $flash['message'] !== ''): ?>
      <div class="card rk-staff-flash rk-staff-flash-<?php echo esc_attr($flash['status']); ?>"><p><strong><?php echo esc_html(ucfirst($flash['status'])); ?>:</strong> <?php echo esc_html($flash['message']); ?></p></div>
      <?php endif; ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>Submission queue</h3>
          <p><?php echo esc_html((string) count($rows)); ?> records</p>
        </div>
        <div class="cta-row">
          <?php if ($include_resolved): ?>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Show Active Queue</a>
          <?php else: ?>
          <a class="btn btn-ghost" href="<?php echo esc_url(add_query_arg('include_resolved', '1', home_url('/staff-review-submissions/'))); ?>">Show Resolved</a>
          <?php endif; ?>
        </div>
        <?php if (empty($rows)): ?>
        <p><?php echo $include_resolved ? 'No submissions found for this view.' : 'Queue is clear. No pending or follow-up submissions.'; ?></p>
        <?php else: ?>
        <?php foreach ($rows as $row): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card">
          <input type="hidden" name="action" value="rk_staff_submission_update">
          <input type="hidden" name="submission_id" value="<?php echo esc_attr((string) $row->ID); ?>">
          <?php wp_nonce_field('rk_staff_submission_update', 'rk_staff_submission_nonce'); ?>
          <div class="rk-staff-card-head">
            <p class="rk-staff-title"><?php echo esc_html((string) $row->post_title); ?></p>
            <span class="rk-status-pill rk-status-<?php echo esc_attr(str_replace('_', '-', (string) $row->post_status)); ?>"><?php echo esc_html(function_exists('ravenkey_submission_status_label') ? ravenkey_submission_status_label((string) $row->post_status) : (string) $row->post_status); ?></span>
          </div>
          <p class="small">Submitted: <?php echo esc_html(get_the_date('Y-m-d H:i', $row)); ?></p>
          <div class="rk-staff-row">
            <label class="rk-staff-label">Status</label>
            <select class="rk-select" name="submission_status">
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
