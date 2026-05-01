<?php
/* Template Name: Staff Archive Review */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');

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
    <p id="rk-archive-review-count" class="small">Loading...</p>
  </div>
  <div id="rk-archive-review-list">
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
  if (!list || !count) return;
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-review-items')); ?>;
  var approveBase = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-review-items/')); ?>;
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

  function load(){
    fetch(endpoint, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('load_failed'); return r.json(); })
      .then(function(data){ render((data && data.items) ? data.items : []); })
      .catch(function(){ list.innerHTML = '<div class="rk-staff-card"><p>Unable to load archive review queue right now.</p></div>'; count.textContent='Unavailable'; });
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

  load();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
