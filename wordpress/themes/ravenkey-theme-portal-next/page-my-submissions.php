<?php
/**
 * Template Name: My Submissions
 */
get_header();
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');

$is_logged_in = is_user_logged_in();
$submissions = [];

if ($is_logged_in) {
    $submissions_query = new WP_Query([
        'post_type' => ravenkey_submission_cpt(),
        'post_status' => ['draft', 'pending_review', 'needs_followup', 'approved', 'rejected'],
        'author' => get_current_user_id(),
        'posts_per_page' => 25,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    $submissions = $submissions_query->posts;
}
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-app-page">
  <section class="rkx-app-hero rkx-app-hero-account">
    <div class="rkx-app-hero-copy">
      <span class="kicker rkx-kicker">Account</span>
      <h1 class="rkx-page-title">My submissions</h1>
      <p class="rkx-page-copy">Track your submitted records and current review status. Nothing is published automatically.</p>
    </div>
    <aside class="rkx-app-hero-rail">
      <span class="rkx-chip">Review status</span>
      <span class="rkx-chip">Contributor workspace</span>
    </aside>
  </section>

  <section class="rkx-app-workspace">
      <?php if (!$is_logged_in): ?>
      <div class="card my-submissions-card">
        <h3>Sign in required</h3>
        <p>Please sign in to view your submissions.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/my-submissions/')); ?>" data-login-modal-open>Portal Login</a>
          <?php if (get_option('users_can_register')): ?>
          <a class="btn btn-ghost" href="<?php echo esc_url(wp_registration_url()); ?>">Create Account</a>
          <?php endif; ?>
        </div>
      </div>
      <?php elseif (empty($submissions)): ?>
      <div class="card my-submissions-card">
        <h3>No submissions yet</h3>
        <p>When you submit a record, it will appear here with its review status.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url($rk_link_submit); ?>">Submit a Record</a>
        </div>
      </div>
      <?php else: ?>
      <div class="card my-submissions-card">
        <h3>Recent submissions</h3>
        <div class="my-submissions-table-wrap">
          <table class="my-submissions-table">
            <thead>
              <tr>
                <th scope="col">Title</th>
                <th scope="col">Status</th>
                <th scope="col">Submitted</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($submissions as $submission): ?>
              <tr>
                <td><?php echo esc_html($submission->post_title ?: 'Untitled submission'); ?></td>
                <td><span class="my-submission-status"><?php echo esc_html(ravenkey_submission_status_label((string) $submission->post_status)); ?></span></td>
                <td><?php echo esc_html(get_the_date('Y-m-d', $submission)); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
  </section>
</main>
<?php get_footer(); ?>
