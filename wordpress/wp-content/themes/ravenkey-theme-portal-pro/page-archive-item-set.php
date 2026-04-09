<?php
/* Template Name: Archive Collection Detail */
get_header();
$item_set_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive</span>
      <h1>Archive collection</h1>
      <p>Collection detail rendered in the portal from Omeka API data.</p>
    </div>
  </section>
  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card" id="rk-archive-item-set-detail" data-item-set-id="<?php echo esc_attr((string) $item_set_id); ?>">
        <p>Loading collection details...</p>
      </div>
      <?php if ($item_set_id > 0): ?>
      <div style="margin-top:18px">
        <?php echo do_shortcode('[ravenkey_omeka_items item_set_id="' . (int) $item_set_id . '" limit="24" heading="Items In This Collection"]'); ?>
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
    root.innerHTML = '<p>Archive collection id is required.</p>';
    return;
  }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item-set/')); ?> + itemSetId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<h2>' + esc(data.title || 'Untitled Collection') + '</h2>';
      if (data.community) html += '<p><strong>Community:</strong> ' + esc(data.community) + '</p>';
      if (typeof data.item_count === 'number') html += '<p><strong>Item count:</strong> ' + esc(data.item_count) + '</p>';
      if (data.thumbnail) html += '<p><img src="' + esc(data.thumbnail) + '" alt="" style="max-width:320px;height:auto;border-radius:12px"></p>';
      if (data.description) html += '<p>' + esc(data.description) + '</p>';
      html += '<div class="cta-row">';
      html += '<a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Back to Collections</a>';
      html += '</div>';
      root.innerHTML = html;
    })
    .catch(function(){
      root.innerHTML = '<p>Archive collection not found.</p>';
    });

  function esc(s){
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(s || '')));
    return d.innerHTML;
  }
})();
</script>
<?php get_footer(); ?>
