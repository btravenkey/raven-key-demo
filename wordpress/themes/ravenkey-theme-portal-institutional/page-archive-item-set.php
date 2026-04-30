<?php
/* Template Name: Archive Collection Detail */
get_header();
$item_set_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
?>
<main>
  <section class="page-hero archive-gateway-hero archive-detail-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive</span>
      <h1>Archive collection</h1>
      <p>Collection detail rendered in the portal from archive data.</p>
    </div>
  </section>
  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card archive-search-card" id="rk-archive-item-set-detail" data-item-set-id="<?php echo esc_attr((string) $item_set_id); ?>">
        <p>Loading collection details...</p>
      </div>
      <?php if ($item_set_id > 0): ?>
      <div class="archive-gateway-layout archive-gateway-layout-single rk-u-mt-18">
        <div class="card archive-gateway-story">
          <?php echo do_shortcode('[ravenkey_omeka_items item_set_id="' . (int) $item_set_id . '" limit="24" heading="Items In This Collection"]'); ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<script>
(function(){
  var root = document.getElementById('rk-archive-item-set-detail');
  if (!root) return;
  var itemSetId = parseInt(root.getAttribute('data-item-set-id') || '0', 10);
  if (!itemSetId) {
    root.innerHTML = renderEmptyState('Archive collection id is required.');
    return;
  }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item-set/')); ?> + itemSetId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<h2>' + esc(data.title || 'Untitled Collection') + '</h2>';
      html += '<p>Collection-level context and linked records from the live archive.</p>';
      html += '<div class="rk-item-meta">';
      if (data.community) html += '<div class="rk-item-meta-pill"><span class="rk-item-meta-label">Community</span><span class="rk-item-meta-value">' + esc(data.community) + '</span></div>';
      if (typeof data.item_count === 'number') html += '<div class="rk-item-meta-pill"><span class="rk-item-meta-label">Item count</span><span class="rk-item-meta-value">' + esc(data.item_count) + '</span></div>';
      html += '</div>';
      if (data.thumbnail) html += '<p><img src="' + esc(data.thumbnail) + '" alt="" class="rk-archive-thumb"></p>';
      if (data.description) html += '<p class="rk-item-description">' + esc(data.description) + '</p>';
      html += '<div class="cta-row">';
      html += '<a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Back to Collections</a>';
      html += '<a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>';
      html += '</div>';
      root.innerHTML = html;
    })
    .catch(function(){
      root.innerHTML = renderEmptyState('Archive collection not found.');
    });

  function renderEmptyState(message){
    var html = '';
    html += '<div class="rk-empty-state">';
    html += '<h2>We could not load this collection</h2>';
    html += '<p>' + esc(message) + ' Try browsing archive collections from the gateway.</p>';
    html += '<div class="cta-row">';
    html += '<a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Browse Collections</a>';
    html += '<a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>';
    html += '</div>';
    html += '</div>';
    return html;
  }

  function esc(s){
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(s || '')));
    return d.innerHTML;
  }
})();
</script>
<?php get_footer(); ?>
