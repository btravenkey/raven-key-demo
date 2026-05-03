  </div>
  <?php
  $current_slug = '';
  $queried = get_queried_object();
  if ($queried instanceof WP_Post) {
      $current_slug = (string) ($queried->post_name ?? '');
  }
  $is_staff_route = $current_slug !== '' && str_starts_with($current_slug, 'staff-');
  $is_staff_console = $current_slug === 'staff-console';
  $rk_link_villages = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/');
  $rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
  $rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
  $rk_link_contact = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
  ?>
  <?php if (!$is_staff_console): ?>
  <footer class="site-footer<?php echo $is_staff_route ? ' site-footer-staff-compact' : ''; ?>">
    <?php if ($is_staff_route): ?>
    <div class="site-shell rkx-footer-staff-compact-inner">
      <p class="rkx-footer-staff-label">You are in the Staff Portal</p>
      <p class="rkx-footer-staff-copy">© <?php echo esc_html(date('Y')); ?> RavenKey. Internal staff workspace for review, governance, and archive operations.</p>
    </div>
    <?php else: ?>
    <div class="site-shell rkx-footer-stage">
      <section class="rkx-footer-marquee">
        <h2>Designed to move people from place, to story, to record without losing context.</h2>
        <p class="rkx-page-copy">RavenKey connects public interpretation, village-led history, contributor workflows, and live archival discovery in one cohesive digital archive experience.</p>
      </section>
      <div class="rkx-footer-grid">
        <section class="rkx-footer-card">
          <h3>Explore</h3>
          <div class="rkx-footer-links">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
            <a href="<?php echo esc_url($rk_link_villages); ?>">Villages</a>
            <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive</a>
            <a href="<?php echo esc_url(home_url('/funding-partnerships/')); ?>">Funding & Partnerships</a>
          </div>
        </section>
        <section class="rkx-footer-card">
          <h3>Collections</h3>
          <div class="rkx-footer-links">
            <a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Oral Histories</a>
            <a href="<?php echo esc_url(home_url('/photographs/')); ?>">Photographs</a>
            <a href="<?php echo esc_url(home_url('/documents/')); ?>">Documents</a>
          </div>
        </section>
        <section class="rkx-footer-card">
          <h3>Legal</h3>
          <div class="rkx-footer-links">
            <a href="<?php echo esc_url(home_url('/privacy/')); ?>">Privacy Notice</a>
            <a href="<?php echo esc_url(home_url('/terms/')); ?>">Terms of Use</a>
            <a href="<?php echo esc_url(home_url('/accessibility/')); ?>">Accessibility</a>
            <a href="<?php echo esc_url(home_url('/cultural-use-policy/')); ?>">Cultural Use Policy</a>
          </div>
        </section>
        <section class="rkx-footer-card">
          <h3>Portal</h3>
          <div class="rkx-footer-links">
            <a href="<?php echo esc_url($rk_link_request_access); ?>">Request Access</a>
            <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>
            <a href="<?php echo esc_url($rk_link_contact); ?>">Contact</a>
            <button type="button" class="rkx-footer-link-button" data-rk-cookie-open>Cookie Settings</button>
          </div>
        </section>
      </div>
    </div>
    <div class="site-shell rkx-footer-meta">
      <p>© <?php echo esc_html(date('Y')); ?> RavenKey. All rights reserved.</p>
      <p>Public portal content and archival materials may carry community-specific rights, permissions, and cultural use considerations.</p>
    </div>
    <?php endif; ?>
  </footer>
  <?php if (!$is_staff_route): ?>
  <section class="rkx-cookie-banner" data-rk-cookie-banner role="region" aria-label="Cookie notice" hidden>
    <div class="rkx-cookie-copy">
      <p class="rkx-cookie-kicker">Cookie notice</p>
      <p>This site uses essential cookies for login and core functionality. Optional analytics stays off until you choose to allow it.</p>
    </div>
    <div class="rkx-cookie-actions">
      <button type="button" class="rkx-cookie-btn rkx-cookie-btn-primary" data-rk-cookie-choice="essential">Essential only</button>
      <button type="button" class="rkx-cookie-btn rkx-cookie-btn-ghost" data-rk-cookie-choice="allow_analytics">Allow analytics</button>
      <button type="button" class="rkx-cookie-btn rkx-cookie-btn-ghost" data-rk-cookie-open>Manage settings</button>
    </div>
  </section>
  <div class="rkx-cookie-modal" data-rk-cookie-modal hidden>
    <div class="rkx-cookie-modal-backdrop" data-rk-cookie-close></div>
    <div class="rkx-cookie-modal-panel" role="dialog" aria-modal="true" aria-labelledby="rk-cookie-title">
      <button type="button" class="rkx-cookie-close" aria-label="Close cookie settings" data-rk-cookie-close>&times;</button>
      <h2 id="rk-cookie-title">Cookie Preferences</h2>
      <p>We keep data collection minimal and site-related. Essential cookies support login and core experience. Optional analytics helps improve pages and is disabled by default.</p>
      <div class="rkx-cookie-actions">
        <button type="button" class="rkx-cookie-btn rkx-cookie-btn-primary" data-rk-cookie-choice="essential">Use Essential Only</button>
        <button type="button" class="rkx-cookie-btn rkx-cookie-btn-ghost" data-rk-cookie-choice="allow_analytics">Allow Analytics</button>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
