<?php
/**
 * Template Name: Submit a Record
 * RavenKey submission intake page.
 */
get_header();
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');

$form_state = function_exists('ravenkey_get_submission_form_state')
    ? ravenkey_get_submission_form_state()
    : [
        'submitted' => false,
        'success' => false,
        'errors' => ['Submission workflow is not available right now. Please contact RavenKey support.'],
        'values' => [],
      ];
$values = $form_state['values'] ?? [];
$type_options = function_exists('ravenkey_submission_type_options') ? ravenkey_submission_type_options() : [];
$sensitivity_options = function_exists('ravenkey_submission_sensitivity_options') ? ravenkey_submission_sensitivity_options() : [];
$contact_options = function_exists('ravenkey_submission_contact_method_options') ? ravenkey_submission_contact_method_options() : [];
$max_upload_size = function_exists('ravenkey_submission_max_upload_size') ? ravenkey_submission_max_upload_size() : 20971520;
$show_feedback_modal = !empty($form_state['submitted']) && (!empty($form_state['success']) || !empty($form_state['errors']));
$feedback_modal_title = !empty($form_state['success']) ? 'Submission received' : 'Please correct the following';
$feedback_modal_type = !empty($form_state['success']) ? 'success' : 'error';
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-app-page">
  <section class="rkx-app-hero rkx-app-hero-submit">
    <div class="rkx-app-hero-copy">
      <span class="kicker rkx-kicker">Community Submission</span>
      <h1 class="rkx-page-title">Your story matters</h1>
      <p class="rkx-page-copy">Share photos, documents, oral histories, language materials, and community knowledge for archival review. Nothing is published automatically. Every submission is reviewed before inclusion.</p>
    </div>
    <aside class="rkx-app-hero-rail">
      <span class="rkx-chip">Private review</span>
      <span class="rkx-chip">Archive-ready metadata</span>
      <span class="rkx-chip">Community context first</span>
    </aside>
  </section>

  <section class="rkx-app-workspace">
      <div class="grid-2 rkx-app-grid">
        <div>
          <div class="card my-submissions-card rk-u-mb-18">
            <?php if (is_user_logged_in()): ?>
            <p>You are signed in. You can track this submission on <a href="<?php echo esc_url(home_url('/my-submissions/')); ?>">My Submissions</a>.</p>
            <?php else: ?>
            <p>Submitting records requires an account. Sign in to continue, or request access if you need one.</p>
            <div class="cta-row">
              <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_submit); ?>" data-login-modal-open>Portal Login</a>
              <?php if (get_option('users_can_register')): ?>
              <a class="btn btn-ghost" href="<?php echo esc_url(wp_registration_url()); ?>">Create Account</a>
              <?php endif; ?>
              <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_request_access); ?>">Request Access</a>
            </div>
            <?php endif; ?>
          </div>

          <?php if (!is_user_logged_in()): ?>
          <div class="card">
            <h3>Login required</h3>
            <p>Please log in to submit archival materials. Once signed in, return to this page to access the submission form.</p>
          </div>
          <?php elseif (empty($form_state['success'])): ?>
          <form class="contact-form" method="post" action="#submission-form" enctype="multipart/form-data" id="submission-form">
            <input type="hidden" name="ravenkey_submission_action" value="submit_record">
            <?php wp_nonce_field('ravenkey_submit_record', 'ravenkey_submission_nonce'); ?>

            <!-- Honeypot -->
            <div class="contact-honeypot" aria-hidden="true">
              <label for="website">Leave blank</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-grid">
              <div class="field">
                <label for="contributor_name">Contributor name <span aria-hidden="true">*</span></label>
                <input type="text" id="contributor_name" name="contributor_name" required value="<?php echo esc_attr($values['contributor_name'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="contributor_email">Email <span aria-hidden="true">*</span></label>
                <input type="email" id="contributor_email" name="contributor_email" required value="<?php echo esc_attr($values['contributor_email'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="phone">Phone (optional)</label>
                <input type="text" id="phone" name="phone" value="<?php echo esc_attr($values['phone'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="village">Village / community <span aria-hidden="true">*</span></label>
                <input type="text" id="village" name="village" required placeholder="e.g. Nulato" value="<?php echo esc_attr($values['village'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="submission_type">Submission type <span aria-hidden="true">*</span></label>
                <select id="submission_type" name="submission_type" required>
                  <?php foreach ($type_options as $type_value => $type_label): ?>
                  <option value="<?php echo esc_attr($type_value); ?>" <?php selected($values['submission_type'] ?? '', $type_value); ?>><?php echo esc_html($type_label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="preferred_contact_method">Preferred contact method <span aria-hidden="true">*</span></label>
                <select id="preferred_contact_method" name="preferred_contact_method" required>
                  <?php foreach ($contact_options as $contact_value => $contact_label): ?>
                  <option value="<?php echo esc_attr($contact_value); ?>" <?php selected($values['preferred_contact_method'] ?? '', $contact_value); ?>><?php echo esc_html($contact_label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field field-full">
                <label for="record_title">Title of record <span aria-hidden="true">*</span></label>
                <input type="text" id="record_title" name="record_title" required value="<?php echo esc_attr($values['record_title'] ?? ''); ?>">
              </div>
              <div class="field field-full">
                <label for="record_description">Description / story <span aria-hidden="true">*</span></label>
                <textarea id="record_description" name="record_description" rows="6" placeholder="Share as much context as you can: people, language, dates, events, and place names."><?php echo esc_textarea($values['record_description'] ?? ''); ?></textarea>
              </div>
              <div class="field field-full">
                <label for="cultural_sensitivity">Cultural sensitivity level <span aria-hidden="true">*</span></label>
                <select id="cultural_sensitivity" name="cultural_sensitivity" required>
                  <?php foreach ($sensitivity_options as $sensitivity_value => $sensitivity_label): ?>
                  <option value="<?php echo esc_attr($sensitivity_value); ?>" <?php selected($values['cultural_sensitivity'] ?? '', $sensitivity_value); ?>><?php echo esc_html($sensitivity_label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field field-full">
                <label for="submission_files">Upload file(s) — images, PDF, audio <span aria-hidden="true">*</span></label>
                <input type="file" id="submission_files" name="submission_files[]" multiple accept="image/*,audio/*,.pdf">
                <p class="small rk-u-mt-6">Maximum <?php echo esc_html(size_format($max_upload_size)); ?> per file. Accepted: JPG, PNG, GIF, WEBP, PDF, MP3, WAV, M4A, AAC, FLAC.</p>
              </div>
              <div class="field field-full">
                <label for="archivist_notes_public">Optional notes for archivist</label>
                <textarea id="archivist_notes_public" name="archivist_notes_public" rows="4" placeholder="Anything our review team should know about context, permissions, or handling."><?php echo esc_textarea($values['archivist_notes_public'] ?? ''); ?></textarea>
              </div>
              <div class="field field-full">
                <label>
                  <input type="checkbox" name="consent_confirm" value="1" <?php checked(!empty($values['consent_confirm'])); ?>>
                  I confirm that I want RavenKey to review these materials for potential archival inclusion.
                  <span aria-hidden="true">*</span>
                </label>
              </div>
              <div class="field field-full">
                <label>
                  <input type="checkbox" name="rights_confirm" value="1" <?php checked(!empty($values['rights_confirm'])); ?>>
                  I confirm that I have the rights/permission to share this material.
                  <span aria-hidden="true">*</span>
                </label>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary" id="submit-contribution">Submit for review</button>
            </div>
          </form>
          <?php endif; ?>

        </div>
        <aside class="rkx-submit-aside">
          <div class="card rkx-submit-help-card">
            <h3>What happens next?</h3>
            <ul class="list">
              <li>Every submission is stored in a private review workflow.</li>
              <li>Nothing is published automatically.</li>
              <li>An archivist reviews your submission and may follow up for context.</li>
              <li>Culturally sensitive materials can be marked for restricted review.</li>
              <li>Approved submissions can later be prepared for archival publication.</li>
            </ul>
          </div>
          <div class="card rk-u-mt-18 rkx-submit-help-card rkx-submit-help-card-soft">
            <h3>Respectful handling</h3>
            <ul class="list">
              <li>RavenKey supports community-led archival stewardship.</li>
              <li>Use the sensitivity field to flag materials that need extra care.</li>
              <li>You may be contacted for additional context or clarification.</li>
            </ul>
          </div>
        </aside>
      </div>
  </section>
</main>
<?php if ($show_feedback_modal): ?>
<div class="rk-feedback-modal is-open" id="rk-submit-feedback-modal" data-feedback-modal>
  <div class="rk-feedback-backdrop" data-feedback-modal-close></div>
  <div class="rk-feedback-dialog rk-feedback-<?php echo esc_attr($feedback_modal_type); ?>" role="dialog" aria-modal="true" aria-labelledby="rk-feedback-title">
    <button class="rk-feedback-close" type="button" aria-label="Close message" data-feedback-modal-close>&times;</button>
    <h2 id="rk-feedback-title"><?php echo esc_html($feedback_modal_title); ?></h2>
    <?php if (!empty($form_state['success'])): ?>
    <p>Thank you for helping preserve community memory. A RavenKey reviewer will evaluate your submission and may follow up using your preferred contact method.</p>
    <?php else: ?>
    <ul class="rk-feedback-list">
      <?php foreach ($form_state['errors'] as $err): ?>
      <li><?php echo esc_html($err); ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <div class="cta-row">
      <button type="button" class="btn btn-primary" data-feedback-modal-close>OK</button>
      <?php if (!empty($form_state['success'])): ?>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/my-submissions/')); ?>">View My Submissions</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
(function(){
  var modal = document.querySelector('[data-feedback-modal]');
  if (!modal) return;
  var closers = modal.querySelectorAll('[data-feedback-modal-close]');
  var closeModal = function(){
    modal.classList.remove('is-open');
    modal.setAttribute('hidden', '');
    document.body.classList.remove('feedback-modal-open');
  };
  document.body.classList.add('feedback-modal-open');
  closers.forEach(function(btn){ btn.addEventListener('click', closeModal); });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
  });
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
