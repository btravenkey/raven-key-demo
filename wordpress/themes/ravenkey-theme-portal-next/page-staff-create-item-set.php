<?php
/* Template Name: Staff Create Item Set */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');
$research_packet_id = (int) ($_GET['research_packet'] ?? 0);
$research_prefill = [];
if ($research_packet_id > 0 && function_exists('ravenkey_current_user_can_manage_tools') && ravenkey_current_user_can_manage_tools() && function_exists('ravenkey_harvester_prefill_for_collection')) {
    $research_prefill = ravenkey_harvester_prefill_for_collection($research_packet_id);
}

if (!$can_access) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-create-item-set', 'Create Collection', 'Open a collection shell before new archive items are created.', [
    ['label' => 'Create Item', 'url' => home_url('/staff-create-item/'), 'primary' => true],
]);
?>
<section class="rkx-staff-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Archive Intake</p>
      <h2>New collection</h2>
    </div>
    <span class="rkx-chip">Portal -> Archive Service</span>
  </div>
  <form id="rk-create-item-set-form" class="contact-form">
    <div class="form-grid">
      <div class="field field-full">
        <label for="rk-item-set-title">Title <span aria-hidden="true">*</span></label>
        <input id="rk-item-set-title" name="title" type="text" required>
      </div>
      <div class="field field-full">
        <label for="rk-item-set-community">Community</label>
        <input id="rk-item-set-community" name="community" type="text">
      </div>
      <div class="field field-full">
        <label for="rk-item-set-template">Collection template</label>
        <select id="rk-item-set-template" name="resource_template_id">
          <option value="">No template</option>
        </select>
      </div>
      <div class="field field-full" id="rk-item-set-template-fields" hidden>
        <label>Template fields</label>
        <div class="form-grid" id="rk-item-set-template-fields-grid"></div>
      </div>
      <div class="field field-full">
        <label for="rk-item-set-description">Description</label>
        <textarea id="rk-item-set-description" name="description" rows="6"></textarea>
      </div>
      <div class="field field-full">
        <label><input type="checkbox" name="is_public" value="1"> Publish immediately</label>
      </div>
    </div>
    <div class="cta-row">
      <button type="submit" class="btn btn-primary">Create Collection</button>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item/')); ?>">Next: Create Item</a>
    </div>
  </form>
</section>
<div class="rk-feedback-modal" id="rk-create-item-set-modal" data-rk-create-item-set-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-create-item-set-close></div>
  <div class="rk-feedback-dialog rk-feedback-success" id="rk-create-item-set-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-create-item-set-modal-title">
    <button class="rk-feedback-close" id="rk-create-item-set-close-x" type="button" aria-label="Close message" data-rk-create-item-set-close>&times;</button>
    <h2 id="rk-create-item-set-modal-title">Collection created</h2>
    <p id="rk-create-item-set-modal-body"></p>
    <div class="cta-row" id="rk-create-item-set-modal-actions"></div>
  </div>
</div>
<?php
ravenkey_render_staff_workspace_end();
?>
<script>
(function(){
  var form = document.getElementById('rk-create-item-set-form');
  var templateSelect = document.getElementById('rk-item-set-template');
  var templateFieldsWrap = document.getElementById('rk-item-set-template-fields');
  var templateFieldsGrid = document.getElementById('rk-item-set-template-fields-grid');
  var modal = document.getElementById('rk-create-item-set-modal');
  var modalDialog = document.getElementById('rk-create-item-set-dialog');
  var closeX = document.getElementById('rk-create-item-set-close-x');
  var modalTitle = document.getElementById('rk-create-item-set-modal-title');
  var modalBody = document.getElementById('rk-create-item-set-modal-body');
  var modalActions = document.getElementById('rk-create-item-set-modal-actions');
  if (!form || !templateSelect || !templateFieldsWrap || !templateFieldsGrid || !modal || !modalDialog || !modalTitle || !modalBody || !modalActions) return;
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-templates?context=collection')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  var researchPrefill = <?php echo wp_json_encode($research_prefill); ?> || {};
  var researchPacketId = <?php echo (int) $research_packet_id; ?>;
  var templateMap = {};
  var excludedTerms = { 'dcterms:title': true, 'dcterms:description': true, 'dcterms:spatial': true };
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
  function openModal(kind, title, bodyHtml, actionsHtml){ modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error'); modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success'); modalTitle.textContent = title; modalBody.innerHTML = bodyHtml; modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-create-item-set-close>OK</button>'; modal.removeAttribute('hidden'); modal.classList.add('is-open'); document.body.classList.add('feedback-modal-open'); }
  function closeModal(){ modal.classList.remove('is-open'); modal.setAttribute('hidden', ''); document.body.classList.remove('feedback-modal-open'); }
  function renderTemplateFields(fields){ templateFieldsGrid.innerHTML = ''; if (!fields.length) { templateFieldsWrap.hidden = true; return; } fields.forEach(function(field){ var term = String(field.term || ''); if (excludedTerms[term]) return; var wrapper = document.createElement('div'); wrapper.className = 'field'; var label = document.createElement('label'); label.textContent = String(field.label || field.term || 'Field') + (field.required ? ' *' : ''); var dataTypes = Array.isArray(field.data_types) ? field.data_types : []; var useInput = dataTypes.some(function(dt){ return String(dt).toLowerCase().indexOf('literal') !== -1; }) || dataTypes.length < 1; var input = useInput ? document.createElement('input') : document.createElement('textarea'); if (input.tagName === 'INPUT') { input.type = 'text'; } else { input.rows = 4; } if (field.required) input.required = true; input.name = 'template_fields[' + term + ']'; wrapper.appendChild(label); wrapper.appendChild(input); templateFieldsGrid.appendChild(wrapper); }); templateFieldsWrap.hidden = templateFieldsGrid.children.length < 1; }
  function loadTemplates(){ fetch(templatesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load templates.' }; return data; }); }).then(function(data){ var templates = (data && data.resource_templates) ? data.resource_templates : []; templateSelect.innerHTML = '<option value="">No template</option>'; templateMap = {}; templates.forEach(function(template){ templateMap[String(template.id)] = template; var option = document.createElement('option'); option.value = template.id; option.textContent = template.label; templateSelect.appendChild(option); }); }).catch(function(){ templateSelect.innerHTML = '<option value="">Templates unavailable</option>'; }); }
  function applyResearchPrefill(){ if (!researchPrefill || !researchPrefill.packet_id) return; [['rk-item-set-title','title'], ['rk-item-set-community','community'], ['rk-item-set-description','description']].forEach(function(pair){ var input = document.getElementById(pair[0]); if (input && researchPrefill[pair[1]]) input.value = researchPrefill[pair[1]]; }); }
  templateSelect.addEventListener('change', function(){ var template = templateMap[String(templateSelect.value || '')] || null; renderTemplateFields(template && Array.isArray(template.properties) ? template.properties : []); });
  modal.querySelectorAll('[data-rk-create-item-set-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
  if (closeX) closeX.addEventListener('click', closeModal);
  form.addEventListener('submit', function(event){ event.preventDefault(); var formData = new FormData(form); var templateFields = {}; formData.forEach(function(value, key){ if (key.indexOf('template_fields[') === 0) { templateFields[key.replace(/^template_fields\[|\]$/g, '')] = value; } }); var payload = { title: formData.get('title') || '', community: formData.get('community') || '', resource_template_id: formData.get('resource_template_id') || '', description: formData.get('description') || '', is_public: formData.get('is_public') ? 1 : 0, template_fields: templateFields }; fetch(endpoint, { method:'POST', credentials:'same-origin', headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce }, body: JSON.stringify(payload) }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not create collection.' }; return data; }); }).then(function(data){ var portalUrl = data && data.portal_url ? data.portal_url : ''; var archiveUrl = data && data.archive_url ? data.archive_url : ''; var actions = ''; if (portalUrl) actions += '<a class="btn btn-primary" href="' + esc(portalUrl) + '" target="_blank" rel="noopener noreferrer">View Portal Collection</a>'; if (archiveUrl) actions += '<a class="btn btn-ghost" href="' + esc(archiveUrl) + '" target="_blank" rel="noopener noreferrer">View Archive Collection</a>'; actions += '<button type="button" class="btn btn-ghost" data-rk-create-item-set-close>Create Another</button>'; openModal('success', 'Collection created', esc((data && data.message) ? data.message : 'The collection was created successfully.'), actions); form.reset(); templateFieldsGrid.innerHTML = ''; templateFieldsWrap.hidden = true; modal.querySelectorAll('[data-rk-create-item-set-close]').forEach(function(el){ el.addEventListener('click', closeModal); }); }).catch(function(error){ openModal('error', 'Unable to create collection', esc((error && error.message) ? error.message : 'Please review the form and try again.')); modal.querySelectorAll('[data-rk-create-item-set-close]').forEach(function(el){ el.addEventListener('click', closeModal); }); }); });
  loadTemplates(); applyResearchPrefill(); closeModal();
  if (researchPrefill && researchPrefill.packet_id && typeof window.rkStaffNotify === 'function') {
    window.rkStaffNotify('success', 'Research packet ' + String(researchPacketId) + ' loaded. Draft metadata was prefilled.');
  }
})();
</script>
<?php get_footer(); ?>
