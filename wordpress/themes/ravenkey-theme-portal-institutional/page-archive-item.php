<?php
/* Template Name: Archive Item Detail */
get_header();
$item_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
?>
<main>
  <section class="page-hero archive-gateway-hero archive-detail-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive</span>
      <h1>Archive item</h1>
      <p>Item detail rendered in the portal from archive data.</p>
    </div>
  </section>
  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card archive-search-card rk-archive-item-card" id="rk-archive-item-detail" data-item-id="<?php echo esc_attr((string) $item_id); ?>">
        <p>Loading archive item details...</p>
      </div>
    </div>
  </section>
</main>
<script>
(function(){
  var root = document.getElementById('rk-archive-item-detail');
  if (!root) return;
  var itemId = parseInt(root.getAttribute('data-item-id') || '0', 10);
  if (!itemId) {
    root.innerHTML = renderEmptyState('Archive item id is required.');
    return;
  }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item/')); ?> + itemId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<div class="rk-item-summary">';
      if (data.thumbnail) {
        html += '<div class="rk-item-summary-media"><img class="rk-item-thumb" src="' + esc(data.thumbnail) + '" alt=""></div>';
      }
      html += '<div class="rk-item-summary-content">';
      html += '<h2>' + esc(data.title || 'Untitled') + '</h2>';
      html += '<div class="rk-item-meta">';
      var itemIdentifier = String(data.identifier || data.id || '').trim();
      if (itemIdentifier) html += '<div class="rk-item-meta-pill"><span class="rk-item-meta-label">Item ID</span><span class="rk-item-meta-value">' + esc(itemIdentifier) + '</span></div>';
      if (data.type) html += '<div class="rk-item-meta-pill"><span class="rk-item-meta-label">Type</span><span class="rk-item-meta-value">' + esc(data.type) + '</span></div>';
      if (data.community) html += '<div class="rk-item-meta-pill"><span class="rk-item-meta-label">Community</span><span class="rk-item-meta-value">' + esc(data.community) + '</span></div>';
      if (data.date) html += '<div class="rk-item-meta-pill"><span class="rk-item-meta-label">Date</span><span class="rk-item-meta-value">' + esc(data.date) + '</span></div>';
      html += '</div>';
      if (data.description) html += '<p class="rk-item-description">' + esc(data.description) + '</p>';
      html += '</div>';
      html += '</div>';
      if (Array.isArray(data.media) && data.media.length) {
        html += '<section class="rk-media-block rk-u-mt-18">';
        html += '<h3 class="rk-media-heading">Media</h3>';
        data.media.forEach(function(m){
          html += '<div class="rk-media-inline">';
          if (m.title) html += '<p class="rk-media-title">' + esc(m.title) + '</p>';
          if (m.is_audio && m.original_url) {
            html += '<audio class="rk-media-audio" controls preload="none">';
            html += '<source src="' + esc(m.original_url) + '" type="' + esc(m.media_type || 'audio/mpeg') + '">';
            html += 'Your browser does not support audio playback.';
            html += '</audio>';
          } else if (m.is_image && m.original_url) {
            html += '<p><img class="rk-media-image" src="' + esc(m.original_url) + '" alt=""></p>';
          } else if (m.thumbnail) {
            html += '<p><img class="rk-media-image rk-media-image--thumb" src="' + esc(m.thumbnail) + '" alt=""></p>';
          }
          if (m.original_url) {
            html += '<p class="rk-media-link"><a href="' + esc(m.original_url) + '" target="_blank" rel="noopener">Open media file</a></p>';
          }
          html += '</div>';
        });
        html += '</section>';
      }
      html += '<div class="cta-row rk-item-actions">';
      html += '<a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Back to Archive Items</a>';
      html += '<a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>';
      html += '</div>';
      root.innerHTML = html;
    })
    .catch(function(){
      root.innerHTML = renderEmptyState('Archive item not found.');
    });

  function renderEmptyState(message){
    var html = '';
    html += '<div class="rk-empty-state">';
    html += '<h2>We could not load this archive item</h2>';
    html += '<p>' + esc(message) + ' Try browsing archive records or collections from the gateway.</p>';
    html += '<div class="cta-row rk-item-actions">';
    html += '<a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse Archive Items</a>';
    html += '<a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Browse Collections</a>';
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
