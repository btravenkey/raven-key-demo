<?php
/* Template Name: Staff Archive Review */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Archive review</h1>
      <p>Approve unpublished archive items directly from the portal.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>Staff access required.</p></div>
      <?php else: ?>
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-archive-review'); ?>
      <?php endif; ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>Pending archive items</h3>
          <p id="rk-archive-review-count">Loading…</p>
        </div>
        <div id="rk-archive-review-list" class="rk-staff-shell">
          <div class="rk-staff-card"><p>Loading queue...</p></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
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
    .then(function(r){ if(!r.ok) throw new Error('approve_failed'); return r.json(); })
    .then(function(){ load(); })
    .catch(function(){ btn.disabled = false; btn.textContent = 'Approve'; alert('Approval failed. Please try again.'); });
  });

  load();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
