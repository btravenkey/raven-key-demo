<?php
/**
 * Template Name: Request Access
 */
get_header();
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');

$form_state = function_exists('ravenkey_get_account_request_form_state')
    ? ravenkey_get_account_request_form_state()
    : [
        'submitted' => false,
        'success' => false,
        'errors' => ['Account request workflow is not available right now.'],
        'values' => [],
    ];
$values = $form_state['values'] ?? [];
$role_options = function_exists('ravenkey_account_request_roles') ? ravenkey_account_request_roles() : [];
$login_method_options = function_exists('ravenkey_account_request_login_methods') ? ravenkey_account_request_login_methods() : [];
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-app-page">
  <section class="rkx-app-hero rkx-app-hero-access">
    <div class="rkx-app-hero-copy">
      <span class="kicker rkx-kicker">Access Request</span>
      <h1 class="rkx-page-title">Request account access</h1>
      <p class="rkx-page-copy">Request a RavenKey portal/archive account. Staff review each request before access is granted.</p>
    </div>
    <aside class="rkx-app-hero-rail">
      <span class="rkx-chip">Staff-reviewed</span>
      <span class="rkx-chip">Portal account</span>
      <span class="rkx-chip">Archive workflow</span>
    </aside>
  </section>

  <section class="rkx-app-workspace">
      <div class="grid-2 rkx-app-grid">
        <div>
          <?php if (empty($form_state['success'])): ?>
          <form class="contact-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="access-request-form">
            <input type="hidden" name="action" value="ravenkey_submit_account_request">
            <input type="hidden" name="redirect_to" value="<?php echo esc_url($rk_link_request_access); ?>">
            <input type="hidden" name="ravenkey_account_request_action" value="request_access">
            <?php wp_nonce_field('ravenkey_account_request', 'ravenkey_account_request_nonce'); ?>

            <div class="contact-honeypot" aria-hidden="true">
              <label for="website">Leave blank</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-grid">
              <div class="field">
                <label for="name">Full name <span aria-hidden="true">*</span></label>
                <input type="text" id="name" name="name" required value="<?php echo esc_attr($values['name'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="email">Email <span aria-hidden="true">*</span></label>
                <input type="email" id="email" name="email" required value="<?php echo esc_attr($values['email'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="phone">Phone (optional)</label>
                <input type="text" id="phone" name="phone" value="<?php echo esc_attr($values['phone'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="organization">Organization (optional)</label>
                <input type="text" id="organization" name="organization" value="<?php echo esc_attr($values['organization'] ?? ''); ?>">
              </div>
              <div class="field">
                <label for="village_name">Village / community</label>
                <input type="text" id="village_name" name="village_name" value="<?php echo esc_attr($values['village_name'] ?? ''); ?>" placeholder="Required for village workspace requests">
              </div>
              <div class="field field-full">
                <label for="requested_role">Requested access <span aria-hidden="true">*</span></label>
                <select id="requested_role" name="requested_role" required>
                  <?php foreach ($role_options as $slug => $label): ?>
                  <option value="<?php echo esc_attr($slug); ?>" <?php selected(($values['requested_role'] ?? 'submitter'), $slug); ?>><?php echo esc_html($label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field field-full">
                <label for="login_method">Preferred login option <span aria-hidden="true">*</span></label>
                <select id="login_method" name="login_method" required>
                  <?php foreach ($login_method_options as $slug => $label): ?>
                  <option value="<?php echo esc_attr($slug); ?>" <?php selected(($values['login_method'] ?? 'portal'), $slug); ?>><?php echo esc_html($label); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="password">Password <span aria-hidden="true">*</span></label>
                <input type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
              </div>
              <div class="field">
                <label for="password_confirm">Confirm password <span aria-hidden="true">*</span></label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="10" autocomplete="new-password">
              </div>
              <div class="field field-full">
                <label for="reason">Why do you need access? <span aria-hidden="true">*</span></label>
                <textarea id="reason" name="reason" rows="6" required><?php echo esc_textarea($values['reason'] ?? ''); ?></textarea>
              </div>
            </div>
            <div class="form-actions">
              <button type="submit" class="btn btn-primary">Submit Access Request</button>
            </div>
          </form>
          <?php endif; ?>
        </div>
        <aside class="rkx-request-aside">
          <div class="card rkx-request-help-card">
            <h3>Review workflow</h3>
            <ul class="list">
              <li>Requests are reviewed by RavenKey staff.</li>
              <li>Approved requests provision the portal account and archive access.</li>
              <li>Village workspace requests are scoped to one village only.</li>
              <li>You will receive an email when access is processed.</li>
            </ul>
          </div>
        </aside>
      </div>
  </section>
</main>
<?php
$show_feedback_modal = !empty($form_state['submitted']) && (!empty($form_state['success']) || !empty($form_state['errors']));
?>
<?php if ($show_feedback_modal): ?>
<div class="rk-feedback-modal is-open" id="rk-request-feedback-modal" data-feedback-modal>
  <div class="rk-feedback-backdrop" data-feedback-modal-close></div>
  <div class="rk-feedback-dialog <?php echo !empty($form_state['success']) ? 'rk-feedback-success' : 'rk-feedback-error'; ?>" role="dialog" aria-modal="true" aria-labelledby="rk-request-feedback-title">
    <button class="rk-feedback-close" type="button" aria-label="Close message" data-feedback-modal-close>&times;</button>
    <h2 id="rk-request-feedback-title"><?php echo !empty($form_state['success']) ? 'Request submitted' : 'Please correct the following'; ?></h2>
    <?php if (!empty($form_state['success'])): ?>
    <p>Your account request was submitted and is now pending staff review.</p>
    <?php else: ?>
    <ul class="rk-feedback-list">
      <?php foreach ($form_state['errors'] as $err): ?>
      <li><?php echo esc_html($err); ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <div class="cta-row">
      <button type="button" class="btn btn-primary" data-feedback-modal-close>OK</button>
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
