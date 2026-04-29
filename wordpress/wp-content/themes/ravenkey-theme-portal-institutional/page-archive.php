<?php
/* Template Name: Archive Gateway */
get_header();
$has_archive_sidebar = is_active_sidebar('archive-sidebar');
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive gateway</span>
      <h1><?php the_title(); ?></h1>
      <p>This page connects the public RavenKey LLC portal to the archive, giving visitors a clear path from village context into searchable records and published collections.</p>
      <?php ravenkey_seed_notice(); ?>
    </div>
  </section>

  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card archive-search-card">
        <h2>Search the Archive</h2>
        <p>Search across the public archive or move directly into recent community collections and published records.</p>
        <div class="archive-live-search" id="archive-live-search">
          <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search the RavenKey LLC archive" button="Search Archive"]'); ?>
          <div class="archive-live-search-results" id="archive-live-search-results" role="listbox" aria-label="Archive search results" hidden></div>
        </div>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse all archive records</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Browse all collections</a>
        </div>
      </div>

      <div class="archive-gateway-grid">
        <?php ravenkey_render_archive_grid(); ?>
      </div>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap archive-gateway-shell">
      <div class="<?php echo $has_archive_sidebar ? 'split-layout archive-gateway-layout' : 'archive-gateway-layout archive-gateway-layout-single'; ?>">
      <div class="card archive-gateway-story">
        <h2>How the archive fits into RavenKey LLC</h2>
        <p>RavenKey LLC provides public-facing context and navigation, while the archive provides the structured layer for records, collections, metadata, and search.</p>
        <ul class="list">
          <li>Village pages can lead visitors into specific archive views.</li>
          <li>Published item sets can be surfaced as featured collections.</li>
          <li>New oral histories, images, and documents can be highlighted here.</li>
          <li>This page acts as the main handoff from public storytelling to archival discovery.</li>
        </ul>
        <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="6" heading="Published Community Collections"]'); ?>
        <hr class="rk-divider-soft">
        <?php echo do_shortcode('[ravenkey_omeka_items limit="4" heading="Recently Added to the Archive"]'); ?>
      </div>
      <?php if ($has_archive_sidebar) : ?>
      <aside class="sidebar-stack archive-gateway-side">
        <?php dynamic_sidebar( 'archive-sidebar' ); ?>
      </aside>
      <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<script>
(function(){
  var root = document.getElementById('archive-live-search');
  if (!root) return;

  var form = root.querySelector('form.rab-search-form');
  var input = form ? form.querySelector('input[type=\"search\"]') : null;
  var results = document.getElementById('archive-live-search-results');
  var apiBase = <?php echo json_encode(rest_url('ravenkey/v1/search')); ?>;
  var timer = null;
  var controller = null;

  if (!form || !input || !results) return;

  function renderHint() {
    results.removeAttribute('hidden');
    results.innerHTML = '<p class=\"rk-search-loading\">Type at least 2 letters to search collections and records.</p>';
  }

  function hideResults() {
    results.setAttribute('hidden', '');
    results.innerHTML = '';
  }

  function escHtml(s){
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(s)));
    return d.innerHTML;
  }

  input.addEventListener('focus', function(){
    if (input.value.trim().length < 2) {
      renderHint();
    }
  });

  input.addEventListener('input', function(){
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) {
      renderHint();
      return;
    }
    timer = setTimeout(function(){
      if (controller) controller.abort();
      controller = new AbortController();
      results.removeAttribute('hidden');
      results.innerHTML = '<p class=\"rk-search-loading\">Searching the archive...</p>';
      fetch(apiBase + '?scope=archive&q=' + encodeURIComponent(q) + '&limit=10', { signal: controller.signal })
        .then(function(r){ return r.json(); })
        .then(function(data){
          var archiveResults = (data.results || []).filter(function(r){ return r.source === 'archive'; });
          if (archiveResults.length === 0){
            results.innerHTML = '<p class=\"rk-search-empty\">No archive items or item sets found.</p>';
            return;
          }
          var html = '<ul class=\"rk-search-list\">';
          archiveResults.forEach(function(r){
            var label = r.resource === 'item_set' ? 'Collection' : 'Item';
            html += '<li><a href=\"' + escHtml(r.url) + '\" class=\"rk-search-item\">' +
              '<span class=\"rk-badge rk-badge-archive\">' + escHtml(label) + '</span>' +
              '<span class=\"rk-search-item-title\">' + escHtml(r.title) + '</span>' +
              (r.excerpt ? '<span class=\"rk-search-item-excerpt\">' + escHtml(r.excerpt) + '</span>' : '') +
              '</a></li>';
          });
          html += '</ul>';
          results.innerHTML = html;
        })
        .catch(function(err){
          if (err && err.name === 'AbortError') return;
          results.innerHTML = '<p class=\"rk-search-empty\">Search unavailable.</p>';
        });
    }, 180);
  });

  document.addEventListener('click', function(e){
    if (!root.contains(e.target)) {
      hideResults();
    }
  });

  form.addEventListener('submit', function(){
    // Keep regular submit behavior (Omeka search page), just clear transient UI.
    hideResults();
  });
})();
</script>
<?php get_footer(); ?>
