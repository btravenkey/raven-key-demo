<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
$rk_banner_host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$rk_env_banner_class = 'rk-env-banner--production';
if (strpos($rk_banner_host, 'dev.') !== false) {
    $rk_env_banner_class = 'rk-env-banner--dev';
} elseif (strpos($rk_banner_host, 'staging.') !== false) {
    $rk_env_banner_class = 'rk-env-banner--staging';
}
?>
<div class="rk-env-banner <?php echo esc_attr($rk_env_banner_class); ?>" role="status" aria-live="polite">
  <div class="wrap">
    <strong>Development Notice:</strong> RavenKey LLC portal and archive are currently in active development.
  </div>
</div>
<?php
$rk_login_status = sanitize_key((string) ($_GET['rk_login'] ?? ''));
$rk_show_login_modal = !$rk_login_status ? false : in_array($rk_login_status, ['failed', 'missing', 'nonce_failed'], true);
$rk_current_path = (string) wp_unslash((string) ($_SERVER['REQUEST_URI'] ?? '/'));
$rk_current_url = home_url($rk_current_path);
$rk_login_error = '';
if ($rk_login_status === 'failed') {
    $rk_login_error = 'Login failed. Check your username/email and password.';
} elseif ($rk_login_status === 'missing') {
    $rk_login_error = 'Please enter your username/email and password.';
} elseif ($rk_login_status === 'nonce_failed') {
    $rk_login_error = 'Security check failed. Please try again.';
}
$rk_is_staff_user = is_user_logged_in() && function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rk_dashboard_url = function_exists('ravenkey_portal_dashboard_url') ? ravenkey_portal_dashboard_url() : home_url('/my-submissions/');
$rk_guest_links = function_exists('ravenkey_get_menu_links_by_location') ? ravenkey_get_menu_links_by_location('access_guest') : [];
$rk_member_links = function_exists('ravenkey_get_menu_links_by_location') ? ravenkey_get_menu_links_by_location('access_member') : [];
$rk_staff_links = function_exists('ravenkey_get_menu_links_by_location') ? ravenkey_get_menu_links_by_location('access_staff') : [];
?>
<header class="site-header">
  <div class="wrap header-inner">
    <div class="branding">
      <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="RavenKey LLC home">
        <img src="<?php echo esc_url(ravenkey_logo_url()); ?>" alt="RavenKey LLC logo">
      </a>
    </div>
    <button
      class="nav-toggle"
      type="button"
      aria-expanded="false"
      aria-controls="primary-navigation"
      aria-label="Toggle navigation"
      data-nav-toggle
    >
      <span></span>
      <span></span>
      <span></span>
    </button>
    <div class="site-nav-shell" id="primary-navigation" data-nav-panel>
      <nav class="site-nav" aria-label="Primary Navigation">
        <?php
        wp_nav_menu(array(
          'theme_location' => 'primary',
          'container'      => false,
          'fallback_cb'    => 'ravenkey_fallback_menu',
          'menu_class'     => 'site-menu',
        ));
        ?>
      </nav>
      <div class="nav-utility-links" aria-label="RavenKey LLC quick links">
        <?php if ($rk_is_staff_user): ?>
        <details class="nav-login-dropdown nav-staff-dropdown">
          <summary class="nav-login-summary">Staff Portal</summary>
          <div class="nav-login-menu" role="menu" aria-label="Staff actions">
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Console</a>
            <?php if (!empty($rk_staff_links)): ?>
              <?php foreach ($rk_staff_links as $rk_link): ?>
                <?php
                $rk_staff_path = trailingslashit((string) (wp_parse_url((string) $rk_link['url'], PHP_URL_PATH) ?? ''));
                if ($rk_staff_path === '/staff-admin/') {
                    continue;
                }
                ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link['url']); ?>"<?php echo $rk_link['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($rk_link['title']); ?></a>
              <?php endforeach; ?>
            <?php else: ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Create Item</a>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review</a>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-review-submissions/')); ?>">Review Submissions</a>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Review Access Requests</a>
            <?php if (current_user_can('list_users')): ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
            <?php endif; ?>
            <?php endif; ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Logout</a>
          </div>
        </details>
        <?php else: ?>
        <details class="nav-login-dropdown">
          <summary class="nav-login-summary">Access</summary>
          <div class="nav-login-menu" role="menu" aria-label="Login links">
            <?php if (is_user_logged_in()): ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/my-submissions/')); ?>">My Submissions</a>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_dashboard_url); ?>">Portal Dashboard</a>
              <?php if (!empty($rk_member_links)): ?>
                <?php foreach ($rk_member_links as $rk_link): ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link['url']); ?>"<?php echo $rk_link['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($rk_link['title']); ?></a>
                <?php endforeach; ?>
              <?php endif; ?>
            <?php else: ?>
            <button class="nav-utility-login nav-login-open" type="button" role="menuitem" data-login-modal-open>Portal Login</button>
              <?php if (!empty($rk_guest_links)): ?>
                <?php foreach ($rk_guest_links as $rk_link): ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link['url']); ?>"<?php echo $rk_link['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($rk_link['title']); ?></a>
                <?php endforeach; ?>
              <?php else: ?>
                <?php if (get_option('users_can_register')): ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(wp_registration_url()); ?>">Create Account</a>
                <?php endif; ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/request-access/')); ?>">Request Access</a>
              <?php endif; ?>
            <?php endif; ?>
            <?php if (is_user_logged_in()): ?>
            <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Logout</a>
            <?php endif; ?>
          </div>
        </details>
        <?php endif; ?>
      </div>
    </div>
    <div class="header-search">
      <button class="header-search-toggle" id="rk-search-toggle" aria-label="Search the archive" aria-expanded="false" aria-controls="rk-search-panel">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
      <div class="header-search-backdrop" id="rk-search-backdrop" hidden></div>
      <div class="header-search-panel" id="rk-search-panel" role="search" hidden>
        <div class="header-search-head">
          <p class="header-search-label">Search the archive</p>
          <span class="header-search-hint">/</span>
        </div>
        <label class="sr-only" for="rk-search-input">Search the archive</label>
        <div class="header-search-input-shell">
          <svg class="header-search-input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="search" id="rk-search-input" class="header-search-input" placeholder="Search the archive..." autocomplete="off" aria-label="Search the archive">
        </div>
        <div class="header-search-results" id="rk-search-results" role="listbox" aria-label="Search results" hidden></div>
      </div>
    </div>
  </div>
</header>
<?php if (!is_user_logged_in()): ?>
<div class="rk-login-modal<?php echo $rk_show_login_modal ? ' is-open' : ''; ?>" id="rk-login-modal" data-login-modal<?php echo $rk_show_login_modal ? '' : ' hidden'; ?>>
  <div class="rk-login-backdrop" data-login-modal-close></div>
  <div class="rk-login-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-login-title">
    <button class="rk-login-close" type="button" aria-label="Close login" data-login-modal-close>&times;</button>
    <p class="rk-login-kicker">Welcome Back</p>
    <h2 id="rk-login-title">Portal Login</h2>
    <p class="rk-login-copy">Sign in to manage submissions and access your RavenKey LLC account dashboard.</p>
    <?php if ($rk_login_error !== ''): ?>
    <p class="rk-login-error"><?php echo esc_html($rk_login_error); ?></p>
    <?php endif; ?>
    <form method="post" class="rk-login-form" action="<?php echo esc_url($rk_current_url); ?>">
      <input type="hidden" name="ravenkey_portal_login_action" value="1">
      <?php wp_nonce_field('ravenkey_portal_login', 'ravenkey_portal_login_nonce'); ?>
      <input type="hidden" name="redirect_to" value="<?php echo esc_url($rk_current_url); ?>">
      <label for="rk-login-identifier">Username or Email</label>
      <input id="rk-login-identifier" name="ravenkey_login_identifier" type="text" required autocomplete="username">
      <label for="rk-login-password">Password</label>
      <input id="rk-login-password" name="ravenkey_login_password" type="password" required autocomplete="current-password">
      <label class="rk-login-remember">
        <input type="checkbox" name="ravenkey_login_remember" value="1">
        Keep me signed in
      </label>
      <button class="btn btn-primary" type="submit">Login</button>
    </form>
    <div class="rk-login-links">
      <a href="<?php echo esc_url(home_url('/request-access/')); ?>">Request Account Access</a>
      <?php if (get_option('users_can_register')): ?>
      <a href="<?php echo esc_url(wp_registration_url()); ?>">Create a Portal Account</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>
<script>
(function(){
  function closeTransientFeedbackModals(){
    var feedbackModals = document.querySelectorAll('.rk-feedback-modal');
    feedbackModals.forEach(function(modal){
      modal.classList.remove('is-open');
      modal.setAttribute('hidden', '');
    });
    document.body.classList.remove('feedback-modal-open');
  }

  // When browser back/forward cache restores a page, clear stale transient
  // success/error popups so users don't see old messages after navigation.
  window.addEventListener('pageshow', function(event){
    if (event && event.persisted) {
      closeTransientFeedbackModals();
    }
  });
  window.addEventListener('pagehide', function(){
    closeTransientFeedbackModals();
  });
  // Defensive cleanup: browsers can restore DOM state aggressively across
  // navigation paths, so close stale feedback modals on normal boot/focus too.
  closeTransientFeedbackModals();
  document.addEventListener('DOMContentLoaded', closeTransientFeedbackModals);
  window.addEventListener('load', closeTransientFeedbackModals);
  window.addEventListener('focus', closeTransientFeedbackModals);
  document.addEventListener('visibilitychange', function(){
    if (!document.hidden) {
      closeTransientFeedbackModals();
    }
  });
  window.setTimeout(closeTransientFeedbackModals, 0);
  window.setTimeout(closeTransientFeedbackModals, 250);

  var loginModal = document.querySelector('[data-login-modal]');
  var loginOpeners = document.querySelectorAll('[data-login-modal-open]');
  var loginClosers = document.querySelectorAll('[data-login-modal-close]');
  if (loginModal) {
    var openLoginModal = function() {
      loginModal.classList.add('is-open');
      loginModal.removeAttribute('hidden');
      document.body.classList.add('login-modal-open');
      var firstInput = loginModal.querySelector('input');
      if (firstInput) firstInput.focus();
    };
    var closeLoginModal = function() {
      loginModal.classList.remove('is-open');
      loginModal.setAttribute('hidden', '');
      document.body.classList.remove('login-modal-open');
    };
    loginOpeners.forEach(function(btn){
      btn.addEventListener('click', function(e){
        e.preventDefault();
        openLoginModal();
      });
    });
    loginClosers.forEach(function(btn){ btn.addEventListener('click', closeLoginModal); });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && loginModal.classList.contains('is-open')) closeLoginModal();
    });
  }

  var toggle = document.getElementById('rk-search-toggle');
  var panel = document.getElementById('rk-search-panel');
  var input = document.getElementById('rk-search-input');
  var results = document.getElementById('rk-search-results');
  var backdrop = document.getElementById('rk-search-backdrop');
  var apiBase = <?php echo json_encode(rest_url('ravenkey/v1/search')); ?>;
  var timer;
  var controller = null;
  var isOpen = false;

  if (!toggle || !panel || !input) return;

  toggle.addEventListener('click', function(){
    if (isOpen) {
      closePanel();
      return;
    }
    openPanel();
  });

  document.addEventListener('keydown', function(e){
    var active = document.activeElement;
    var isTypingTarget = active && (
      active.tagName === 'INPUT' ||
      active.tagName === 'TEXTAREA' ||
      active.isContentEditable
    );
    if (e.key === 'Escape' && isOpen) closePanel();
    if (e.key === '/' && !e.metaKey && !e.ctrlKey && !e.altKey && !isTypingTarget) {
      e.preventDefault();
      openPanel();
    }
    if ((e.key === 'k' || e.key === 'K') && (e.metaKey || e.ctrlKey)) {
      e.preventDefault();
      openPanel();
    }
  });

  if (backdrop) {
    backdrop.addEventListener('click', closePanel);
  }

  document.addEventListener('click', function(e){
    if (!isOpen) return;
    if (!panel.contains(e.target) && !toggle.contains(e.target)) closePanel();
  });

  function openPanel(){
    isOpen = true;
    panel.removeAttribute('hidden');
    if (backdrop) backdrop.removeAttribute('hidden');
    toggle.setAttribute('aria-expanded', 'true');
    document.body.classList.add('search-open');
    renderHint();
    window.requestAnimationFrame(function(){ input.focus(); });
  }

  function closePanel(){
    isOpen = false;
    panel.setAttribute('hidden', '');
    if (backdrop) backdrop.setAttribute('hidden', '');
    toggle.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('search-open');
    input.value = '';
    results.setAttribute('hidden', '');
    results.innerHTML = '';
    if (controller) controller.abort();
    controller = null;
  }

  function renderHint(){
    results.removeAttribute('hidden');
    results.innerHTML = '<p class="rk-search-loading">Type at least 2 letters to search collections and records.</p>';
  }

  input.addEventListener('input', function(){
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) {
      renderHint();
      return;
    }
    timer = setTimeout(function(){ doSearch(q); }, 180);
  });

  function doSearch(q){
    if (controller) controller.abort();
    controller = new AbortController();
    results.removeAttribute('hidden');
    results.innerHTML = '<p class="rk-search-loading">Searching the archive...</p>';
    fetch(apiBase + '?scope=archive&q=' + encodeURIComponent(q) + '&limit=10', { signal: controller.signal })
      .then(function(r){ return r.json(); })
      .then(function(data){
        var archiveResults = (data.results || []).filter(function(r){ return r.source === 'archive'; });
        if (archiveResults.length === 0){
          results.innerHTML = '<p class="rk-search-empty">No archive items or item sets found.</p>';
          return;
        }
        var html = '<ul class="rk-search-list">';
        archiveResults.forEach(function(r){
          var label = r.resource === 'item_set' ? 'Collection' : 'Item';
          var badge = '<span class="rk-badge rk-badge-archive">' + escHtml(label) + '</span>';
          html += '<li><a href="' + escHtml(r.url) + '" class="rk-search-item">' +
            badge +
            '<span class="rk-search-item-title">' + escHtml(r.title) + '</span>' +
            (r.excerpt ? '<span class="rk-search-item-excerpt">' + escHtml(r.excerpt) + '</span>' : '') +
            '</a></li>';
        });
        html += '</ul>';
        results.innerHTML = html;
      })
      .catch(function(err){
        if (err && err.name === 'AbortError') return;
        results.innerHTML = '<p class="rk-search-empty">Search unavailable.</p>';
      });
  }

  function escHtml(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s))); return d.innerHTML; }
})();
</script>
