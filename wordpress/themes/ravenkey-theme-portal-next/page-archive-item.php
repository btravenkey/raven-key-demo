<?php
/* Template Name: Archive Item Detail */
get_header();
$item_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route">
  <section class="rkx-portal-hero rkx-portal-hero-record-detail">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Archive Item</p>
      <h1>Record detail</h1>
      <p class="rkx-page-copy">Archive detail is rendered inside the portal while staying connected to live archive data.</p>
    </div>
  </section>

  <section class="rkx-signal-stage">
    <div class="rkx-record-detail-shell" id="rk-archive-item-detail" data-item-id="<?php echo esc_attr((string) $item_id); ?>">
      <p>Loading archive item details...</p>
    </div>
  </section>
</main>
<script>
(function(){
  var root = document.getElementById('rk-archive-item-detail');
  if (!root) return;
  var itemId = parseInt(root.getAttribute('data-item-id') || '0', 10);
  if (!itemId) { root.innerHTML = renderEmptyState('Archive item id is required.'); return; }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item/')); ?> + itemId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<article class="rkx-record-stage">';
      html += '<div class="rkx-record-stage-media">';
      if (data.thumbnail) {
        html += '<img class="rk-item-thumb" src="' + esc(data.thumbnail) + '" alt="">';
      } else {
        html += '<div class="rkx-record-stage-placeholder">Archive Record</div>';
      }
      html += '</div>';
      html += '<div class="rkx-record-stage-copy">';
      html += '<p class="rkx-kicker">Live from the archive</p>';
      html += '<h2>' + esc(data.title || 'Untitled') + '</h2>';
      html += '<div class="rkx-record-meta-grid">';
      var itemIdentifier = String(data.identifier || data.id || '').trim();
      if (itemIdentifier) html += '<div class="rkx-record-meta-pill"><span>Item ID</span><strong>' + esc(itemIdentifier) + '</strong></div>';
      if (data.type) html += '<div class="rkx-record-meta-pill"><span>Type</span><strong>' + esc(data.type) + '</strong></div>';
      if (data.community) html += '<div class="rkx-record-meta-pill"><span>Community</span><strong>' + esc(data.community) + '</strong></div>';
      if (data.date) html += '<div class="rkx-record-meta-pill"><span>Date</span><strong>' + esc(data.date) + '</strong></div>';
      html += '</div>';
      if (data.description) html += '<p class="rkx-record-description">' + esc(data.description) + '</p>';
      html += '</div>';
      html += '</article>';
      if (Array.isArray(data.media) && data.media.length) {
        html += '<section class="rkx-record-media-block">';
        html += '<div class="rkx-section-heading"><div><p class="rkx-kicker">Attached Media</p><h2>Media</h2></div></div>';
        html += '<div class="rkx-record-media-grid">';
        data.media.forEach(function(m){
          html += '<div class="rkx-record-media-card">';
          if (m.title) html += '<h3>' + esc(m.title) + '</h3>';
          if (m.is_audio && m.original_url) {
            html += '<audio class="rk-media-audio" controls preload="none"><source src="' + esc(m.original_url) + '" type="' + esc(m.media_type || 'audio/mpeg') + '">Your browser does not support audio playback.</audio>';
          } else if (m.is_image && m.original_url) {
            html += '<img class="rk-media-image" src="' + esc(m.original_url) + '" alt="">';
          } else if (m.thumbnail) {
            html += '<img class="rk-media-image rk-media-image--thumb" src="' + esc(m.thumbnail) + '" alt="">';
          }
          if (m.original_url) html += '<a href="' + esc(m.original_url) + '" target="_blank" rel="noopener">Open media file</a>';
          html += '</div>';
        });
        html += '</div></section>';
      }
      html += '<div class="rkx-record-actions">';
      html += '<a class="rkx-link-pill" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse Archive Items</a>';
      html += '<a class="rkx-link-pill rkx-link-pill-secondary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Browse Collections</a>';
      html += '</div>';
      root.innerHTML = html;
    })
    .catch(function(){ root.innerHTML = renderEmptyState('Archive item not found.'); });
  function renderEmptyState(message){
    var html = '';
    html += '<div class="rkx-record-empty">';
    html += '<p class="rkx-kicker">Archive lookup</p>';
    html += '<h2>We could not load this archive item</h2>';
    html += '<p>' + esc(message) + ' Try the archive routes below.</p>';
    html += '<div class="rkx-record-actions">';
    html += '<a class="rkx-link-pill" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse Archive Items</a>';
    html += '<a class="rkx-link-pill rkx-link-pill-secondary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Browse Collections</a>';
    html += '</div>';
    html += '</div>';
    return html;
  }
  function esc(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s || ''))); return d.innerHTML; }
})();
</script>
<?php get_footer(); ?>
