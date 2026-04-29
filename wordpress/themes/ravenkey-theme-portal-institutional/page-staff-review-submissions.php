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
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-review-submissions'); ?>
      <?php endif; ?>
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
        <form id="rk-staff-submission-bulk-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-bulk-toolbar">
          <input type="hidden" name="action" value="rk_staff_submission_bulk_update">
          <?php wp_nonce_field('rk_staff_submission_bulk_update', 'rk_staff_submission_bulk_nonce'); ?>
          <?php if ($include_resolved): ?>
          <input type="hidden" name="include_resolved" value="1">
          <?php endif; ?>
          <label class="rk-staff-bulk-select-all">
            <input type="checkbox" id="rk-staff-select-all-submissions">
            <span>Select all</span>
          </label>
          <select class="rk-select rk-staff-bulk-action" name="bulk_action">
            <option value="">Bulk action</option>
            <option value="delete">Delete selected</option>
            <option value="delete_all_current_view">Delete all in this view</option>
          </select>
          <button type="submit" class="btn btn-primary">Apply</button>
          <p class="small rk-staff-bulk-count" id="rk-staff-bulk-count">0 selected</p>
        </form>
        <?php foreach ($rows as $row): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card">
          <input type="hidden" name="action" value="rk_staff_submission_update">
          <input type="hidden" name="submission_id" value="<?php echo esc_attr((string) $row->ID); ?>">
          <?php if ($include_resolved): ?>
          <input type="hidden" name="include_resolved" value="1">
          <?php endif; ?>
          <?php wp_nonce_field('rk_staff_submission_update', 'rk_staff_submission_nonce'); ?>
          <div class="rk-staff-card-head">
            <div class="rk-staff-card-title-row">
              <label class="rk-staff-row-check">
                <input form="rk-staff-submission-bulk-form" type="checkbox" class="rk-staff-submission-check" name="submission_ids[]" value="<?php echo esc_attr((string) $row->ID); ?>">
                <span class="sr-only">Select <?php echo esc_html((string) $row->post_title); ?></span>
              </label>
              <p class="rk-staff-title"><?php echo esc_html((string) $row->post_title); ?></p>
            </div>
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
        <script>
          (function () {
            var bulkForm = document.getElementById('rk-staff-submission-bulk-form');
            if (!bulkForm) return;
            var selectAll = document.getElementById('rk-staff-select-all-submissions');
            var countLabel = document.getElementById('rk-staff-bulk-count');
            var checkboxes = Array.prototype.slice.call(document.querySelectorAll('.rk-staff-submission-check'));
            var actionField = bulkForm.querySelector('select[name="bulk_action"]');

            function selectedCount() {
              return checkboxes.filter(function (box) { return box.checked; }).length;
            }

            function syncCount() {
              var count = selectedCount();
              if (countLabel) countLabel.textContent = String(count) + ' selected';
              if (selectAll) {
                selectAll.checked = count > 0 && count === checkboxes.length;
                selectAll.indeterminate = count > 0 && count < checkboxes.length;
              }
            }

            if (selectAll) {
              selectAll.addEventListener('change', function () {
                checkboxes.forEach(function (box) { box.checked = !!selectAll.checked; });
                syncCount();
              });
            }

            checkboxes.forEach(function (box) { box.addEventListener('change', syncCount); });

            bulkForm.addEventListener('submit', function (event) {
              var actionValue = actionField ? actionField.value : '';
              var count = selectedCount();
              if (!actionValue) {
                event.preventDefault();
                window.alert('Choose a bulk action first.');
                return;
              }
              if (actionValue === 'delete_all_current_view') {
                if (!window.confirm('Delete all submissions in the current view? This cannot be undone.')) {
                  event.preventDefault();
                }
                return;
              }
              if (count < 1) {
                event.preventDefault();
                window.alert('Select at least one submission.');
                return;
              }
              if (actionValue === 'delete' && !window.confirm('Delete ' + count + ' selected submission(s)? This cannot be undone.')) {
                event.preventDefault();
              }
            });

            syncCount();
          }());
        </script>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
