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
    <strong>Development Notice:</strong> Ravenkey portal and archive are currently in active development.
  </div>
</div>
<header class="site-header">
  <div class="wrap header-inner">
    <div class="branding">
      <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Ravenkey home">
        <img src="<?php echo esc_url(ravenkey_logo_url()); ?>" alt="Ravenkey logo">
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
<script>
(function(){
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
