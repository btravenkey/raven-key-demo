<?php
/* Template Name: Archive Item Detail */
get_header();
$item_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive</span>
      <h1>Archive item</h1>
      <p>Item detail rendered in the portal from Omeka API data.</p>
    </div>
  </section>
  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card" id="rk-archive-item-detail" data-item-id="<?php echo esc_attr((string) $item_id); ?>">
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
    root.innerHTML = '<p>Archive item id is required.</p>';
    return;
  }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item/')); ?> + itemId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<h2>' + esc(data.title || 'Untitled') + '</h2>';
      if (data.type) html += '<p><strong>Type:</strong> ' + esc(data.type) + '</p>';
      if (data.community) html += '<p><strong>Community:</strong> ' + esc(data.community) + '</p>';
      if (data.date) html += '<p><strong>Date:</strong> ' + esc(data.date) + '</p>';
      if (data.thumbnail) html += '<p><img src="' + esc(data.thumbnail) + '" alt="" style="max-width:320px;height:auto;border-radius:12px"></p>';
      if (data.description) html += '<p>' + esc(data.description) + '</p>';
      html += '<div class="cta-row">';
      html += '<a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Back to Archive Items</a>';
      html += '</div>';
      root.innerHTML = html;
    })
    .catch(function(){
      root.innerHTML = '<p>Archive item not found.</p>';
    });

  function esc(s){
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(s || '')));
    return d.innerHTML;
  }
})();
</script>
<?php get_footer(); ?>
