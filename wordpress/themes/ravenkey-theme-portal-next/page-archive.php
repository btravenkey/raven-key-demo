<?php
/* Template Name: Archive Gateway */
get_header();
$rk_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route">
  <section class="rkx-archive-utility-bar">
    <article class="rkx-archive-utility-intro">
      <p class="rkx-kicker">Archive Gateway</p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy">Search and browse live records with a cleaner, faster workflow.</p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url($rk_link_archive_records); ?>">Records</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_archive_collections); ?>">Collections</a>
      </div>
    </article>
    <article class="rkx-archive-utility-search">
      <p class="rkx-kicker">Live Search</p>
      <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search the archive" button="Search"]'); ?>
      <div class="archive-live-search-results" id="archive-live-search-results" role="listbox" aria-label="Archive search results" hidden></div>
    </article>
  </section>

  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="8" heading="Published Community Collections"]'); ?>
  </section>

  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_items limit="4" heading="Recently Added to the Archive"]'); ?>
  </section>
</main>
<script>
(function(){
  var results = document.getElementById('archive-live-search-results');
  var form = document.querySelector('.rkx-archive-utility-search form.rab-search-form');
  var input = form ? form.querySelector('input[type="search"]') : null;
  var apiBase = <?php echo json_encode(rest_url('ravenkey/v1/search')); ?>;
  var timer = null;
  var controller = null;
  if (!results || !form || !input) return;

  function renderHint() {
    results.removeAttribute('hidden');
    results.innerHTML = '<p class="rk-search-loading">Type at least 2 letters to search collections and records.</p>';
  }

  function hideResults() {
    results.setAttribute('hidden', '');
    results.innerHTML = '';
  }

  function escHtml(s) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(s)));
    return d.innerHTML;
  }

  input.addEventListener('focus', function(){ if (input.value.trim().length < 2) renderHint(); });
  input.addEventListener('input', function(){
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) { renderHint(); return; }
    timer = setTimeout(function(){
      if (controller) controller.abort();
      controller = new AbortController();
      results.removeAttribute('hidden');
      results.innerHTML = '<p class="rk-search-loading">Searching the archive...</p>';
      fetch(apiBase + '?scope=archive&q=' + encodeURIComponent(q) + '&limit=10', { signal: controller.signal })
        .then(function(r){ return r.json(); })
        .then(function(data){
          var archiveResults = (data.results || []).filter(function(r){ return r.source === 'archive'; });
          if (!archiveResults.length) {
            results.innerHTML = '<p class="rk-search-empty">No archive items or item sets found.</p>';
            return;
          }
          var html = '<ul class="rk-search-list">';
          archiveResults.forEach(function(r){
            var label = r.resource === 'item_set' ? 'Collection' : 'Item';
            html += '<li><a href="' + escHtml(r.url) + '" class="rk-search-item">' +
              '<span class="rkx-chip">' + escHtml(label) + '</span>' +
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
    }, 180);
  });

  document.addEventListener('click', function(event){ if (!results.parentElement.contains(event.target)) hideResults(); });
  form.addEventListener('submit', function(){ hideResults(); });
})();
</script>
<?php get_footer(); ?>
