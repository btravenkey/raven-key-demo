<?php
/* Template Name: Village Create Collection */
get_header();

$can_access = function_exists('ravenkey_current_user_can_village_workspace') && ravenkey_current_user_can_village_workspace();
$assigned_village_id = function_exists('ravenkey_get_village_editor_assigned_post_id')
    ? ravenkey_get_village_editor_assigned_post_id()
    : 0;

if (!$can_access) {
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

$rest_nonce = wp_create_nonce('wp_rest');
$notice = function_exists('ravenkey_village_workspace_notice') ? ravenkey_village_workspace_notice() : ['status' => '', 'message' => ''];
$village_title = function_exists('ravenkey_get_village_display_name') ? ravenkey_get_village_display_name($assigned_village_id) : (string) $village->post_title;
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
            <a class="rkx-staff-nav-item" href="<?php echo esc_url(function_exists('ravenkey_village_workspace_url') ? ravenkey_village_workspace_url() : home_url('/village-workspace/')); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">VG</span>
              <span class="rkx-staff-nav-copy"><strong>Workspace</strong></span>
            </a>
            <a class="rkx-staff-nav-item is-active" href="<?php echo esc_url(home_url('/village-create-item-set/')); ?>" aria-current="page">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">CL</span>
              <span class="rkx-staff-nav-copy"><strong>Create Collection</strong></span>
            </a>
            <a class="rkx-staff-nav-item" href="<?php echo esc_url(home_url('/village-create-item/')); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">IT</span>
              <span class="rkx-staff-nav-copy"><strong>Create Item</strong></span>
            </a>
            <a class="rkx-staff-nav-item" href="<?php echo esc_url(get_permalink($assigned_village_id)); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">PV</span>
              <span class="rkx-staff-nav-copy"><strong>Public Page</strong></span>
            </a>
          </div>
        </nav>
      </div>
    </aside>
    <div class="rkx-staff-main">
      <header class="rkx-staff-shell-top">
        <div>
          <p class="rkx-staff-overline">Village Intake</p>
          <h1 class="rkx-staff-title">Create Collection</h1>
          <small>Draft collection shells for <?php echo esc_html($village_title); ?> without entering the main site admin.</small>
        </div>
        <div class="rkx-staff-shell-actions">
          <span class="rkx-chip">Village name: <?php echo esc_html($village_title); ?></span>
          <span class="rkx-chip">Archive identifier: <?php echo esc_html($village_key); ?></span>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/village-create-item/')); ?>">Create Item</a>
        </div>
      </header>

      <section class="rkx-staff-panel">
        <div class="rk-staff-shell-head">
          <div>
            <p class="rkx-kicker">Village Collection</p>
            <h2>New draft collection</h2>
            <p class="rkx-page-copy">This collection is saved as a draft and tagged to your village for staff review.</p>
          </div>
        </div>
        <form id="rk-village-create-item-set-form" class="contact-form">
          <div class="form-grid">
            <div class="field field-full">
              <label for="rk-village-item-set-title">Title <span aria-hidden="true">*</span></label>
              <input id="rk-village-item-set-title" name="title" type="text" required>
            </div>
            <div class="field field-full">
              <label for="rk-village-item-set-community">Village name</label>
              <input id="rk-village-item-set-community" name="community" type="text" value="<?php echo esc_attr($village_title); ?>" readonly>
              <p class="small">Auto-filled from your assigned village workspace.</p>
            </div>
            <div class="field field-full">
              <label for="rk-village-item-set-template">Collection template</label>
              <select id="rk-village-item-set-template" name="resource_template_id">
                <option value="">No template</option>
              </select>
            </div>
            <div class="field field-full" id="rk-village-item-set-template-fields" hidden>
              <label>Template fields</label>
              <div class="form-grid" id="rk-village-item-set-template-fields-grid"></div>
            </div>
            <div class="field field-full">
              <label for="rk-village-item-set-description">Description</label>
              <textarea id="rk-village-item-set-description" name="description" rows="6"></textarea>
            </div>
          </div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Save Draft Collection</button>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/village-workspace/')); ?>">Back to Workspace</a>
          </div>
        </form>
      </section>
    </div>
  </section>
</main>
<div class="rk-feedback-modal" id="rk-village-create-item-set-modal" data-rk-village-create-item-set-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-village-create-item-set-close></div>
  <div class="rk-feedback-dialog rk-feedback-success" id="rk-village-create-item-set-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-village-create-item-set-modal-title">
    <button class="rk-feedback-close" id="rk-village-create-item-set-close-x" type="button" aria-label="Close message" data-rk-village-create-item-set-close>&times;</button>
    <h2 id="rk-village-create-item-set-modal-title">Collection saved</h2>
    <p id="rk-village-create-item-set-modal-body"></p>
    <div class="cta-row" id="rk-village-create-item-set-modal-actions"></div>
  </div>
</div>
<script>
(function(){
  var form = document.getElementById('rk-village-create-item-set-form');
  var templateSelect = document.getElementById('rk-village-item-set-template');
  var templateFieldsWrap = document.getElementById('rk-village-item-set-template-fields');
  var templateFieldsGrid = document.getElementById('rk-village-item-set-template-fields-grid');
  var modal = document.getElementById('rk-village-create-item-set-modal');
  var modalDialog = document.getElementById('rk-village-create-item-set-dialog');
  var closeX = document.getElementById('rk-village-create-item-set-close-x');
  var modalTitle = document.getElementById('rk-village-create-item-set-modal-title');
  var modalBody = document.getElementById('rk-village-create-item-set-modal-body');
  var modalActions = document.getElementById('rk-village-create-item-set-modal-actions');
  if (!form || !templateSelect || !templateFieldsWrap || !templateFieldsGrid || !modal || !modalDialog || !modalTitle || !modalBody || !modalActions) return;
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-resource-templates?context=collection')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  var templateMap = {};
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
  function openModal(kind, title, bodyHtml, actionsHtml){ modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error'); modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success'); modalTitle.textContent = title; modalBody.innerHTML = bodyHtml; modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-village-create-item-set-close>OK</button>'; modal.removeAttribute('hidden'); modal.classList.add('is-open'); document.body.classList.add('feedback-modal-open'); }
  function closeModal(){ modal.classList.remove('is-open'); modal.setAttribute('hidden', ''); document.body.classList.remove('feedback-modal-open'); }
  function renderTemplateFields(fields){ templateFieldsGrid.innerHTML = ''; if (!fields.length) { templateFieldsWrap.hidden = true; return; } fields.forEach(function(field){ var term = String(field.term || ''); if (term === 'dcterms:title' || term === 'dcterms:description' || term === 'dcterms:spatial') return; var wrapper = document.createElement('div'); wrapper.className = 'field'; var label = document.createElement('label'); label.textContent = String(field.label || field.term || 'Field') + (field.required ? ' *' : ''); var dataTypes = Array.isArray(field.data_types) ? field.data_types : []; var useInput = dataTypes.some(function(dt){ return String(dt).toLowerCase().indexOf('literal') !== -1; }) || dataTypes.length < 1; var input = useInput ? document.createElement('input') : document.createElement('textarea'); if (input.tagName === 'INPUT') { input.type = 'text'; } else { input.rows = 4; } if (field.required) input.required = true; input.name = 'template_fields[' + term + ']'; wrapper.appendChild(label); wrapper.appendChild(input); templateFieldsGrid.appendChild(wrapper); }); templateFieldsWrap.hidden = templateFieldsGrid.children.length < 1; }
  function loadTemplates(){ fetch(templatesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load templates.' }; return data; }); }).then(function(data){ var templates = (data && data.resource_templates) ? data.resource_templates : []; templateSelect.innerHTML = '<option value="">No template</option>'; templateMap = {}; templates.forEach(function(template){ templateMap[String(template.id)] = template; var option = document.createElement('option'); option.value = template.id; option.textContent = template.label; templateSelect.appendChild(option); }); }).catch(function(){ templateSelect.innerHTML = '<option value="">Templates unavailable</option>'; }); }
  templateSelect.addEventListener('change', function(){ var template = templateMap[String(templateSelect.value || '')] || null; renderTemplateFields(template && Array.isArray(template.properties) ? template.properties : []); });
  modal.querySelectorAll('[data-rk-village-create-item-set-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
  if (closeX) closeX.addEventListener('click', closeModal);
  form.addEventListener('submit', function(event){ event.preventDefault(); var formData = new FormData(form); var templateFields = {}; formData.forEach(function(value, key){ if (key.indexOf('template_fields[') === 0) { templateFields[key.replace(/^template_fields\[|\]$/g, '')] = value; } }); var payload = { title: formData.get('title') || '', community: formData.get('community') || '', resource_template_id: formData.get('resource_template_id') || '', description: formData.get('description') || '', template_fields: templateFields }; fetch(endpoint, { method:'POST', credentials:'same-origin', headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce }, body: JSON.stringify(payload) }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not create collection.' }; return data; }); }).then(function(data){ var portalUrl = data && data.item_set ? data.item_set.portal_url : ''; var archiveUrl = data && data.item_set ? data.item_set.archive_url : ''; var actions = ''; if (portalUrl) actions += '<a class="btn btn-primary" href="' + esc(portalUrl) + '" target="_blank" rel="noopener noreferrer">View Portal Collection</a>'; if (archiveUrl) actions += '<a class="btn btn-ghost" href="' + esc(archiveUrl) + '" target="_blank" rel="noopener noreferrer">View Archive Collection</a>'; actions += '<button type="button" class="btn btn-ghost" data-rk-village-create-item-set-close>Create Another</button>'; openModal('success', 'Collection saved', esc((data && data.message) ? data.message : 'The collection was saved as a draft.'), actions); form.reset(); document.getElementById('rk-village-item-set-community').value = <?php echo json_encode($village_title); ?>; templateFieldsGrid.innerHTML = ''; templateFieldsWrap.hidden = true; modal.querySelectorAll('[data-rk-village-create-item-set-close]').forEach(function(el){ el.addEventListener('click', closeModal); }); }).catch(function(error){ openModal('error', 'Unable to save collection', esc((error && error.message) ? error.message : 'Please review the form and try again.')); modal.querySelectorAll('[data-rk-village-create-item-set-close]').forEach(function(el){ el.addEventListener('click', closeModal); }); }); });
  loadTemplates(); closeModal();
})();
</script>
<?php get_footer(); ?>
