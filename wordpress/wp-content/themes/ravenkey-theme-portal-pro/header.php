<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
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
      <button class="header-search-toggle" id="rk-search-toggle" aria-label="Open search" aria-expanded="false" aria-controls="rk-search-panel">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
      <div class="header-search-panel" id="rk-search-panel" role="search" hidden>
        <label class="sr-only" for="rk-search-input">Search Ravenkey</label>
        <input type="search" id="rk-search-input" class="header-search-input" placeholder="Search portal and archive…" autocomplete="off" aria-label="Search portal and archive">
        <div class="header-search-results" id="rk-search-results" role="listbox" aria-label="Search results" hidden></div>
      </div>
    </div>
  </div>
</header>
<script>
(function(){
  var toggle = document.getElementById('rk-search-toggle');
  var panel  = document.getElementById('rk-search-panel');
  var input  = document.getElementById('rk-search-input');
  var results= document.getElementById('rk-search-results');
  var apiBase= <?php echo json_encode(rest_url('ravenkey/v1/search')); ?>;
  var timer;

  if (!toggle || !panel || !input) return;

  toggle.addEventListener('click', function(){
    var open = panel.hasAttribute('hidden');
    if (open) {
      panel.removeAttribute('hidden');
      toggle.setAttribute('aria-expanded', 'true');
      input.focus();
    } else {
      closePanel();
    }
  });

  document.addEventListener('click', function(e){
    if (!panel.contains(e.target) && e.target !== toggle) closePanel();
  });

  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') closePanel();
  });

  function closePanel(){
    panel.setAttribute('hidden', '');
    toggle.setAttribute('aria-expanded', 'false');
    input.value = '';
    results.setAttribute('hidden', '');
    results.innerHTML = '';
  }

  input.addEventListener('input', function(){
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) {
      results.setAttribute('hidden', '');
      results.innerHTML = '';
      return;
    }
    timer = setTimeout(function(){ doSearch(q); }, 280);
  });

  function doSearch(q){
    results.removeAttribute('hidden');
    results.innerHTML = '<p class="rk-search-loading">Searching…</p>';
    fetch(apiBase + '?q=' + encodeURIComponent(q) + '&limit=10')
      .then(function(r){ return r.json(); })
      .then(function(data){
        if (!data.results || data.results.length === 0){
          results.innerHTML = '<p class="rk-search-empty">No results for "<strong>' + escHtml(q) + '</strong>"</p>';
          return;
        }
        var html = '<ul class="rk-search-list">';
        data.results.forEach(function(r){
          var badge = r.source === 'archive' ? '<span class="rk-badge rk-badge-archive">Archive</span>' : '<span class="rk-badge rk-badge-portal">Portal</span>';
          html += '<li><a href="' + escHtml(r.url) + '" class="rk-search-item">' +
            badge +
            '<span class="rk-search-item-title">' + escHtml(r.title) + '</span>' +
            (r.excerpt ? '<span class="rk-search-item-excerpt">' + escHtml(r.excerpt) + '</span>' : '') +
            '</a></li>';
        });
        html += '</ul>';
        results.innerHTML = html;
      })
      .catch(function(){ results.innerHTML = '<p class="rk-search-empty">Search unavailable.</p>'; });
  }

  function escHtml(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s))); return d.innerHTML; }
})();
</script>
