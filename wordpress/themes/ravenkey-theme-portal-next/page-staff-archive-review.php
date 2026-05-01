<?php
/* Template Name: Staff Archive Review */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');
$villages = get_posts([
    'post_type' => 'village',
    'post_status' => ['publish', 'draft', 'pending', 'private'],
    'posts_per_page' => 200,
    'orderby' => 'title',
    'order' => 'ASC',
]);
$active_village_filter = sanitize_text_field((string) ($_GET['community'] ?? ''));

if (!$can_access) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-archive-review', 'Archive Review', 'Approve unpublished archive items without leaving the staff workspace.', [
    ['label' => 'Public Archive', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/'), 'primary' => true],
]);
?>
<section class="rkx-staff-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Archive Queue</p>
      <h2>Pending archive items</h2>
    </div>
    <div class="rkx-staff-shell-actions">
      <select id="rk-archive-review-village-filter" class="rk-select" style="min-width:220px;">
        <option value="">All villages</option>
        <?php foreach ($villages as $village): ?>
          <option value="<?php echo esc_attr((string) $village->post_title); ?>"<?php selected($active_village_filter, (string) $village->post_title); ?>><?php echo esc_html((string) $village->post_title); ?></option>
        <?php endforeach; ?>
      </select>
      <p id="rk-archive-review-count" class="small">Loading...</p>
    </div>
  </div>
  <div id="rk-archive-review-list">
    <div class="rk-staff-card"><p>Loading queue...</p></div>
  </div>
</section>
<section class="rkx-staff-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Archive Queue</p>
      <h2>Pending collections</h2>
    </div>
    <p id="rk-archive-review-collection-count" class="small">Loading...</p>
  </div>
  <div id="rk-archive-review-collection-list">
    <div class="rk-staff-card"><p>Loading queue...</p></div>
  </div>
</section>
<?php
ravenkey_render_staff_workspace_end();
?>
<?php if ($can_access): ?>
<script>
(function(){
  var list = document.getElementById('rk-archive-review-list');
  var count = document.getElementById('rk-archive-review-count');
  var filter = document.getElementById('rk-archive-review-village-filter');
  var collectionList = document.getElementById('rk-archive-review-collection-list');
  var collectionCount = document.getElementById('rk-archive-review-collection-count');
  if (!list || !count || !collectionList || !collectionCount) return;
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-review-items')); ?>;
  var approveBase = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-review-items/')); ?>;
  var collectionEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-review-item-sets')); ?>;
  var collectionApproveBase = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-review-item-sets/')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;

  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }

  function render(items){
    count.textContent = items.length + ' items';
    if (!items.length) {
      list.innerHTML = '<div class="rk-staff-card"><p>No unpublished archive items in queue.</p></div>';
      return;
    }
    var html = '';
    items.forEach(function(item){
      html += '<div class="rk-staff-card" data-item-id="' + esc(item.id) + '">';
      html += '<div class="rk-staff-card-head"><p class="rk-staff-title">' + esc(item.title) + '</p><span class="rk-status-pill">Unpublished</span></div>';
      html += '<p class="small">' + esc(item.type || 'Archive Item') + (item.community ? ' | ' + esc(item.community) : '') + (item.date ? ' | ' + esc(item.date) : '') + '</p>';
      html += '<div class="cta-row">';
      if (item.portal_url) html += '<a class="btn btn-ghost" href="' + esc(item.portal_url) + '" target="_blank" rel="noopener noreferrer">View</a>';
      html += '<button class="btn btn-primary" type="button" data-approve="' + esc(item.id) + '">Approve</button>';
      html += '</div></div>';
    });
    list.innerHTML = html;
  }

  function renderCollections(itemSets){
    collectionCount.textContent = itemSets.length + ' collections';
    if (!itemSets.length) {
      collectionList.innerHTML = '<div class="rk-staff-card"><p>No unpublished collections in queue.</p></div>';
      return;
    }
    var html = '';
    itemSets.forEach(function(itemSet){
      html += '<div class="rk-staff-card" data-item-set-id="' + esc(itemSet.id) + '">';
      html += '<div class="rk-staff-card-head"><p class="rk-staff-title">' + esc(itemSet.title) + '</p><span class="rk-status-pill">Unpublished</span></div>';
      html += '<p class="small">' + (itemSet.community ? esc(itemSet.community) : 'Village collection') + '</p>';
      html += '<div class="cta-row">';
      if (itemSet.portal_url) html += '<a class="btn btn-ghost" href="' + esc(itemSet.portal_url) + '" target="_blank" rel="noopener noreferrer">View</a>';
      html += '<button class="btn btn-primary" type="button" data-approve-item-set="' + esc(itemSet.id) + '">Approve</button>';
      html += '</div></div>';
    });
    collectionList.innerHTML = html;
  }

  function load(){
    var url = endpoint;
    var collectionUrl = collectionEndpoint;
    if (filter && String(filter.value || '').trim() !== '') {
      url += '?community=' + encodeURIComponent(String(filter.value || '').trim());
      collectionUrl += '?community=' + encodeURIComponent(String(filter.value || '').trim());
    }
    fetch(url, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('load_failed'); return r.json(); })
      .then(function(data){ render((data && data.items) ? data.items : []); })
      .catch(function(){ list.innerHTML = '<div class="rk-staff-card"><p>Unable to load archive review queue right now.</p></div>'; count.textContent='Unavailable'; });
    fetch(collectionUrl, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('load_failed'); return r.json(); })
      .then(function(data){ renderCollections((data && data.item_sets) ? data.item_sets : []); })
      .catch(function(){ collectionList.innerHTML = '<div class="rk-staff-card"><p>Unable to load collection review queue right now.</p></div>'; collectionCount.textContent='Unavailable'; });
  }

  if (filter) {
    filter.addEventListener('change', load);
  }

  list.addEventListener('click', function(e){
    var btn = e.target.closest('button[data-approve]');
    if (!btn) return;
    var id = btn.getAttribute('data-approve');
    if (!id) return;
    btn.disabled = true;
    btn.textContent = 'Approving...';
    fetch(approveBase + encodeURIComponent(id) + '/approve', {
      method:'POST',
      credentials:'same-origin',
      headers:{ 'X-WP-Nonce': nonce }
    })
    .then(function(r){
      return r.json().then(function(data){
        if (!r.ok) {
          throw data || { message: 'Approval failed.' };
        }
        return data;
      });
    })
    .then(function(){ load(); })
    .catch(function(error){
      btn.disabled = false;
      btn.textContent = 'Approve';
      if (typeof window.rkStaffNotify === 'function') {
        window.rkStaffNotify('error', (error && error.message) ? String(error.message) : 'Approval failed. Please try again.');
      }
    });
  });

  collectionList.addEventListener('click', function(e){
    var btn = e.target.closest('button[data-approve-item-set]');
    if (!btn) return;
    var id = btn.getAttribute('data-approve-item-set');
    if (!id) return;
    btn.disabled = true;
    btn.textContent = 'Approving...';
    fetch(collectionApproveBase + encodeURIComponent(id) + '/approve', {
      method:'POST',
      credentials:'same-origin',
      headers:{ 'X-WP-Nonce': nonce }
    })
    .then(function(r){
      return r.json().then(function(data){
        if (!r.ok) {
          throw data || { message: 'Approval failed.' };
        }
        return data;
      });
    })
    .then(function(){ load(); })
    .catch(function(error){
      btn.disabled = false;
      btn.textContent = 'Approve';
      if (typeof window.rkStaffNotify === 'function') {
        window.rkStaffNotify('error', (error && error.message) ? String(error.message) : 'Approval failed. Please try again.');
      }
    });
  });

  load();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
