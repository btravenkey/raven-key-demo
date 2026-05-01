<?php
/* Template Name: Archive Collection Detail */
get_header();
$item_set_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route">
  <section class="rkx-portal-hero rkx-portal-hero-record-detail">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Archive Collection</p>
      <h1>Collection detail</h1>
      <p class="rkx-page-copy">Collection detail is rendered inside the portal from live archive data.</p>
    </div>
  </section>
  <section class="rkx-signal-stage">
    <div class="rkx-record-detail-shell" id="rk-archive-item-set-detail" data-item-set-id="<?php echo esc_attr((string) $item_set_id); ?>">
      <p>Loading collection details...</p>
    </div>
  </section>
  <?php if ($item_set_id > 0): ?>
  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_items item_set_id="' . (int) $item_set_id . '" limit="24" heading="Items In This Collection"]'); ?>
  </section>
  <?php endif; ?>
</main>
<script>
(function(){
  var root = document.getElementById('rk-archive-item-set-detail');
  if (!root) return;
  var itemSetId = parseInt(root.getAttribute('data-item-set-id') || '0', 10);
  if (!itemSetId) { root.innerHTML = renderEmptyState('Archive collection id is required.'); return; }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item-set/')); ?> + itemSetId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<article class="rkx-record-stage">';
      html += '<div class="rkx-record-stage-media">';
      if (data.thumbnail) {
        html += '<img class="rk-archive-thumb" src="' + esc(data.thumbnail) + '" alt="">';
      } else {
        html += '<div class="rkx-record-stage-placeholder">Collection</div>';
      }
      html += '</div>';
      html += '<div class="rkx-record-stage-copy">';
      html += '<p class="rkx-kicker">Live from the archive</p>';
      html += '<h2>' + esc(data.title || 'Untitled Collection') + '</h2>';
      html += '<div class="rkx-record-meta-grid">';
      if (data.community) html += '<div class="rkx-record-meta-pill"><span>Community</span><strong>' + esc(data.community) + '</strong></div>';
      if (typeof data.item_count === 'number') html += '<div class="rkx-record-meta-pill"><span>Item count</span><strong>' + esc(data.item_count) + '</strong></div>';
      html += '</div>';
      if (data.description) html += '<p class="rkx-record-description">' + esc(data.description) + '</p>';
      html += '</div>';
      html += '</article>';
      html += '<div class="rkx-record-actions">';
      html += '<a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_collections); ?>">Browse Collections</a>';
      html += '<a class="rkx-link-pill rkx-link-pill-secondary" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>';
      html += '</div>';
      root.innerHTML = html;
    })
    .catch(function(){ root.innerHTML = renderEmptyState('Archive collection not found.'); });
  function renderEmptyState(message){
    var html = '';
    html += '<div class="rkx-record-empty">';
    html += '<p class="rkx-kicker">Archive lookup</p>';
    html += '<h2>We could not load this collection</h2>';
    html += '<p>' + esc(message) + ' Try the archive routes below.</p>';
    html += '<div class="rkx-record-actions">';
    html += '<a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_collections); ?>">Browse Collections</a>';
    html += '<a class="rkx-link-pill rkx-link-pill-secondary" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>';
    html += '</div>';
    html += '</div>';
    return html;
  }
  function esc(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s || ''))); return d.innerHTML; }
})();
</script>
<?php get_footer(); ?>
