<?php
/* Template Name: Village Workspace */
get_header();

$assigned_village_id = function_exists('ravenkey_get_village_editor_assigned_post_id')
    ? ravenkey_get_village_editor_assigned_post_id()
    : 0;

if (!function_exists('ravenkey_current_user_can_village_workspace') || !ravenkey_current_user_can_village_workspace()) {
    if (function_exists('ravenkey_render_village_workspace_gate')) {
        ravenkey_render_village_workspace_gate();
    }
    get_footer();
    return;
}

if ($assigned_village_id < 1) {
    if (function_exists('ravenkey_render_village_workspace_gate')) {
        ravenkey_render_village_workspace_gate('Village assignment pending', 'Your account is approved, but a staff member still needs to connect it to a village workspace.');
    }
    get_footer();
    return;
}

$village = get_post($assigned_village_id);
if (!$village instanceof WP_Post || $village->post_type !== 'village') {
    if (function_exists('ravenkey_render_village_workspace_gate')) {
        ravenkey_render_village_workspace_gate('Village assignment unavailable', 'This account is no longer connected to a valid village page. Please contact RavenKey staff.');
    }
    get_footer();
    return;
}

$notice = function_exists('ravenkey_village_workspace_notice') ? ravenkey_village_workspace_notice() : ['status' => '', 'message' => ''];
$public_url = get_permalink($village);
$archive_gateway_url = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$archive_collections_url = function_exists('ravenkey_normalize_archive_url')
    ? ravenkey_normalize_archive_url((string) get_post_meta($assigned_village_id, 'ravenkey_omeka_url', true))
    : '';
$region = function_exists('ravenkey_get_meta') ? ravenkey_get_meta($assigned_village_id, 'ravenkey_region', 'Alaska') : 'Alaska';
$status = function_exists('ravenkey_get_meta') ? ravenkey_get_meta($assigned_village_id, 'ravenkey_status', 'Village') : 'Village';
$village_name = function_exists('ravenkey_get_village_display_name') ? ravenkey_get_village_display_name($assigned_village_id) : (string) $village->post_title;
$village_key = function_exists('ravenkey_get_village_key') ? ravenkey_get_village_key($assigned_village_id) : sanitize_title((string) $village->post_name);
?>
<main class="site-shell page-shell rkx-v3-shell rkx-staff-shell-v3">
  <?php if (!empty($notice['status']) && !empty($notice['message'])): ?>
  <div class="rkx-staff-toast-wrap">
    <div class="rkx-staff-toast rkx-staff-toast-<?php echo esc_attr((string) $notice['status']); ?>" role="status" aria-live="polite">
      <p><strong><?php echo esc_html(ucfirst((string) $notice['status'])); ?>:</strong> <?php echo esc_html((string) $notice['message']); ?></p>
    </div>
  </div>
  <?php endif; ?>
  <section class="rkx-staff-layout">
    <aside class="rkx-staff-sidebar" aria-label="Village workspace navigation">
      <div class="rkx-staff-sidebar-card">
        <a class="rkx-staff-sidecar-brand" href="<?php echo esc_url(function_exists('ravenkey_village_workspace_url') ? ravenkey_village_workspace_url() : home_url('/village-workspace/')); ?>">
          <strong>Village Workspace</strong>
        </a>
        <nav class="rkx-staff-nav">
          <div class="rkx-staff-nav-group">
            <p class="rkx-staff-nav-group-label">Village</p>
            <a class="rkx-staff-nav-item is-active" href="<?php echo esc_url(function_exists('ravenkey_village_workspace_url') ? ravenkey_village_workspace_url() : home_url('/village-workspace/')); ?>" aria-current="page">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">VG</span>
              <span class="rkx-staff-nav-copy"><strong>Workspace</strong></span>
            </a>
            <a class="rkx-staff-nav-item" href="<?php echo esc_url(home_url('/village-create-item-set/')); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">CL</span>
              <span class="rkx-staff-nav-copy"><strong>Create Collection</strong></span>
            </a>
            <a class="rkx-staff-nav-item" href="<?php echo esc_url(home_url('/village-create-item/')); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">IT</span>
              <span class="rkx-staff-nav-copy"><strong>Create Item</strong></span>
            </a>
            <a class="rkx-staff-nav-item" href="<?php echo esc_url($public_url); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">PV</span>
              <span class="rkx-staff-nav-copy"><strong>Public Page</strong></span>
            </a>
            <a class="rkx-staff-nav-item" href="<?php echo esc_url($archive_gateway_url); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">AR</span>
              <span class="rkx-staff-nav-copy"><strong>Archive Gateway</strong></span>
            </a>
          </div>
        </nav>
      </div>
    </aside>
    <div class="rkx-staff-main">
      <header class="rkx-staff-shell-top">
        <div>
          <p class="rkx-staff-overline">Village Portal</p>
          <h1 class="rkx-staff-title"><?php echo esc_html($village_name); ?></h1>
          <small>Manage only your village’s public RavenKey page and overview content from this isolated workspace.</small>
        </div>
        <div class="rkx-staff-shell-actions">
          <span class="rkx-chip">Village name: <?php echo esc_html($village_name); ?></span>
          <span class="rkx-chip">Archive identifier: <?php echo esc_html($village_key); ?></span>
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/village-create-item-set/')); ?>">Create Collection</a>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/village-create-item/')); ?>">Create Item</a>
          <a class="btn btn-primary" href="<?php echo esc_url($public_url); ?>">Open Public Page</a>
          <?php if ($archive_collections_url !== ''): ?>
          <a class="btn btn-ghost" href="<?php echo esc_url($archive_collections_url); ?>">Archive Collections</a>
          <?php endif; ?>
        </div>
      </header>

      <div class="rkx-staff-content-grid">
        <article class="rkx-staff-panel rkx-staff-panel-wide">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rkx-kicker">Public Content</p>
              <h2>Village page editor</h2>
              <p class="rkx-page-copy">Update the public-facing summary, overview, and village details without entering the main site admin.</p>
            </div>
          </div>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card">
            <input type="hidden" name="action" value="rk_village_workspace_save">
            <?php wp_nonce_field('rk_village_workspace_save', 'rk_village_workspace_nonce'); ?>
            <div class="form-grid">
              <div class="field">
                <label class="rk-staff-label" for="rk-village-title">Village title</label>
                <input id="rk-village-title" type="text" name="village_title" required value="<?php echo esc_attr($village_name); ?>">
              </div>
              <div class="field">
                <label class="rk-staff-label" for="rk-village-key">Archive identifier</label>
                <input id="rk-village-key" type="text" name="village_key" value="<?php echo esc_attr($village_key); ?>">
                <p class="small">Used for archive filtering and integrations. Leave as-is unless you mean to change the identifier.</p>
              </div>
              <div class="field">
                <label class="rk-staff-label" for="rk-village-region">Region</label>
                <input id="rk-village-region" type="text" name="village_region" value="<?php echo esc_attr((string) $region); ?>">
              </div>
              <div class="field field-full">
                <label class="rk-staff-label" for="rk-village-status">Status label</label>
                <input id="rk-village-status" type="text" name="village_status" value="<?php echo esc_attr((string) $status); ?>" placeholder="Village, Featured Village, Onboarding, etc.">
              </div>
              <div class="field field-full">
                <label class="rk-staff-label" for="rk-village-excerpt">Public intro</label>
                <textarea id="rk-village-excerpt" name="village_excerpt" rows="4" required><?php echo esc_textarea((string) get_the_excerpt($assigned_village_id)); ?></textarea>
              </div>
              <div class="field field-full">
                <label class="rk-staff-label" for="rk-village-overview">Village overview</label>
                <textarea id="rk-village-overview" name="village_overview" rows="14" required><?php echo esc_textarea((string) get_post_field('post_content', $assigned_village_id)); ?></textarea>
              </div>
            </div>
            <div class="cta-row">
              <button type="submit" class="btn btn-primary">Save Village Page</button>
              <a class="btn btn-ghost" href="<?php echo esc_url($public_url); ?>">Preview Public Page</a>
            </div>
          </form>
        </article>

        <aside class="rkx-staff-panel rkx-staff-panel-rail">
          <div class="rk-staff-shell-head">
            <div>
              <p class="rkx-kicker">Workspace Scope</p>
              <h2>Boundaries</h2>
            </div>
          </div>
          <div class="rkx-record-meta-grid">
            <div class="rkx-record-meta-pill"><span>Assigned village</span><strong><?php echo esc_html($village_name); ?></strong></div>
            <div class="rkx-record-meta-pill"><span>Archive identifier</span><strong><?php echo esc_html($village_key); ?></strong></div>
            <div class="rkx-record-meta-pill"><span>Region</span><strong><?php echo esc_html((string) $region); ?></strong></div>
            <div class="rkx-record-meta-pill"><span>Public page</span><strong>Editable here</strong></div>
            <div class="rkx-record-meta-pill"><span>Main site admin</span><strong>Blocked</strong></div>
          </div>
          <p class="rkx-page-copy" style="margin-top:12px;">This external workspace is limited to your village’s RavenKey page. Sitewide settings, staff review queues, and other village pages are not available from this account.</p>
        </aside>
      </div>

      <section class="rkx-staff-panel">
        <div class="rk-staff-shell-head">
          <div>
            <p class="rkx-kicker">Recent Activity</p>
            <h2>Latest village submissions</h2>
            <p class="rkx-page-copy">A quick look at the newest collections and items tied to this village.</p>
          </div>
        </div>
        <div class="rkx-recent-grid">
          <article class="rk-staff-card">
            <div class="rk-staff-card-head">
              <p class="rkx-staff-title" style="font-size:1rem; margin:0;">Recent collections</p>
              <span class="rk-status-pill">Village scope</span>
            </div>
            <div id="rk-village-recent-collections" class="rkx-recent-list">
              <p class="small">Loading recent collections...</p>
            </div>
          </article>
          <article class="rk-staff-card">
            <div class="rk-staff-card-head">
              <p class="rkx-staff-title" style="font-size:1rem; margin:0;">Recent items</p>
              <span class="rk-status-pill">Village scope</span>
            </div>
            <div id="rk-village-recent-items" class="rkx-recent-list">
              <p class="small">Loading recent items...</p>
            </div>
          </article>
        </div>
      </section>
    </div>
  </section>
</main>
<script>
(function(){
  var collectionsEl = document.getElementById('rk-village-recent-collections');
  var itemsEl = document.getElementById('rk-village-recent-items');
  if (!collectionsEl || !itemsEl) return;
  var nonce = <?php echo json_encode(wp_create_nonce('wp_rest')); ?>;
  var collectionsEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-item-sets')); ?>;
  var itemsEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-items')); ?>;
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
  function renderList(target, rows, emptyLabel){
    if (!rows.length) {
      target.innerHTML = '<p class="small">' + esc(emptyLabel) + '</p>';
      return;
    }
    var html = '';
    rows.slice(0, 5).forEach(function(row){
      html += '<div class="rkx-recent-row">';
      html += '<div>';
      html += '<strong>' + esc(row.title || 'Untitled') + '</strong>';
      html += '<p class="small">' + esc(row.community || 'Village scope') + (row.date ? ' | ' + esc(row.date) : '') + (row.type ? ' | ' + esc(row.type) : '') + '</p>';
      html += '</div>';
      if (row.portal_url) {
        html += '<a class="btn btn-ghost" href="' + esc(row.portal_url) + '" target="_blank" rel="noopener noreferrer">View</a>';
      }
      html += '</div>';
    });
    target.innerHTML = html;
  }
  fetch(collectionsEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } })
    .then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || {}; return data; }); })
    .then(function(data){ renderList(collectionsEl, (data && data.item_sets) ? data.item_sets : [], 'No collections yet.'); })
    .catch(function(){ collectionsEl.innerHTML = '<p class="small">Unable to load recent collections right now.</p>'; });
  fetch(itemsEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } })
    .then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || {}; return data; }); })
    .then(function(data){ renderList(itemsEl, (data && data.items) ? data.items : [], 'No items yet.'); })
    .catch(function(){ itemsEl.innerHTML = '<p class="small">Unable to load recent items right now.</p>'; });
})();
</script>
<?php get_footer(); ?>
