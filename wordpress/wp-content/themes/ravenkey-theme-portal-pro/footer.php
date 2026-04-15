/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <p class="footer-title">Ravenkey</p>
        <p class="small">A portal for tribal village history, oral histories, photographs, language materials, documents, and community memory.</p>
        <p class="small">Built to begin with Nulato and expand community by community over time.</p>
      </div>
      <div class="footer-links">
        <p class="footer-heading">Explore</p>
        <ul class="footer-list">
          <li><a href="<?php echo esc_url(home_url('/about/')); ?>">About</a></li>
          <li><a href="<?php echo esc_url(home_url('/villages/')); ?>">Villages</a></li>
          <li><a href="<?php echo esc_url(home_url('/archive/')); ?>">Archive</a></li>
          <li><a href="<?php echo esc_url(home_url('/submit/')); ?>">Submit a Record</a></li>
          <li><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a></li>
          <li><a href="<?php echo esc_url(home_url('/funding-partnerships/')); ?>">Funding & Partnerships</a></li>
        </ul>
      </div>
      <div class="footer-links">
        <p class="footer-heading">Legal</p>
        <ul class="footer-list">
          <li><a href="<?php echo esc_url(home_url('/privacy/')); ?>">Privacy Notice</a></li>
          <li><a href="<?php echo esc_url(home_url('/terms/')); ?>">Terms of Use</a></li>
          <li><a href="<?php echo esc_url(home_url('/accessibility/')); ?>">Accessibility</a></li>
          <li><a href="<?php echo esc_url(home_url('/cultural-use-policy/')); ?>">Cultural Use Policy</a></li>
        </ul>
      </div>
      <div class="footer-contact">
        <p class="footer-heading">Contact</p>
        <p class="small"><a href="mailto:info@ravenkey.org">info@ravenkey.org</a></p>
        <p class="small"><a href="tel:+19074447150">907-444-7150</a></p>
        <p class="small"><a href="tel:+19072901400">907-290-1400</a></p>
        <p class="small">For partnerships, archival stewardship, and metadata review.</p>
      </div>
    </div>
    <div class="footer-meta">
      <p class="small">© <?php echo esc_html(date('Y')); ?> Ravenkey. All rights reserved.</p>
      <p class="small">Public portal content and archival materials may carry community-specific rights, permissions, and cultural use considerations.</p>
    </div>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
