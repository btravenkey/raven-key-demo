<?php
/* Template Name: Staff Create Item */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');

if (!$can_access) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

ravenkey_render_staff_workspace_start('staff-create-item', 'Create Item', 'Direct archive item creation inside the new staff workspace.', [
    ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/'), 'primary' => true],
    ['label' => 'Archive Review', 'url' => home_url('/staff-archive-review/')],
]);
?>
<section class="rkx-staff-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Archive Intake</p>
      <h2>New item</h2>
    </div>
    <span class="rkx-chip">Portal -> Archive Service</span>
  </div>
  <form id="rk-create-item-form" class="contact-form">
    <div class="form-grid">
      <div class="field field-full">
        <label for="rk-item-title">Title <span aria-hidden="true">*</span></label>
        <input id="rk-item-title" name="title" type="text" required>
      </div>
      <div class="field">
        <label for="rk-item-identifier">Item ID <span aria-hidden="true">*</span></label>
        <input id="rk-item-identifier" name="identifier" type="text" required readonly>
        <p class="small">Auto-generated from class, type, community, and date.</p>
      </div>
      <div class="field">
        <label for="rk-item-set-id">Collection</label>
        <select id="rk-item-set-id" name="item_set_id">
          <option value="">No collection</option>
        </select>
      </div>
      <div class="field">
        <label for="rk-item-template-id">Resource template</label>
        <select id="rk-item-template-id" name="resource_template_id">
          <option value="">No template</option>
        </select>
      </div>
      <div class="field" id="rk-item-class-row" hidden>
        <label for="rk-item-class-id">Resource class</label>
        <select id="rk-item-class-id" name="resource_class_id">
          <option value="">No class</option>
        </select>
      </div>
      <div class="field field-full" id="rk-item-template-fields" hidden>
        <label>Template fields</label>
        <div class="form-grid" id="rk-item-template-fields-grid"></div>
      </div>
      <div class="field">
        <label for="rk-item-type">Type</label>
        <input id="rk-item-type" name="type" type="text" placeholder="e.g. Photograph, Audio">
      </div>
      <div class="field">
        <label for="rk-item-community">Community</label>
        <input id="rk-item-community" name="community" type="text">
      </div>
      <div class="field">
        <label for="rk-item-date">Date</label>
        <input id="rk-item-date" name="date" type="text" placeholder="YYYY or YYYY-MM-DD">
      </div>
      <div class="field">
        <label for="rk-item-creator">Creator</label>
        <input id="rk-item-creator" name="creator" type="text">
      </div>
      <div class="field">
        <label for="rk-item-contributor">Contributor</label>
        <input id="rk-item-contributor" name="contributor" type="text">
      </div>
      <div class="field field-full">
        <label for="rk-item-description">Description</label>
        <textarea id="rk-item-description" name="description" rows="6"></textarea>
      </div>
      <div class="field field-full">
        <label><input type="checkbox" name="is_public" value="1"> Publish immediately</label>
      </div>
    </div>
    <div class="cta-row">
      <button type="submit" class="btn btn-primary">Create Item</button>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/staff-create-item-set/')); ?>">Create Collection</a>
    </div>
  </form>
</section>
<div class="rk-feedback-modal" id="rk-create-item-modal" data-rk-create-item-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-create-item-close></div>
  <div class="rk-feedback-dialog rk-feedback-success" id="rk-create-item-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-create-item-modal-title">
    <button class="rk-feedback-close" id="rk-create-item-close-x" type="button" aria-label="Close message" data-rk-create-item-close>&times;</button>
    <h2 id="rk-create-item-modal-title">Item created</h2>
    <p id="rk-create-item-modal-body"></p>
    <div class="cta-row" id="rk-create-item-modal-actions"></div>
  </div>
</div>
<?php
ravenkey_render_staff_workspace_end();
?>
<script>
(function(){
  var form = document.getElementById('rk-create-item-form');
  var identifierInput = document.getElementById('rk-item-identifier');
  var itemSetSelect = document.getElementById('rk-item-set-id');
  var templateSelect = document.getElementById('rk-item-template-id');
  var classRow = document.getElementById('rk-item-class-row');
  var classSelect = document.getElementById('rk-item-class-id');
  var templateFieldsWrap = document.getElementById('rk-item-template-fields');
  var templateFieldsGrid = document.getElementById('rk-item-template-fields-grid');
  var modal = document.getElementById('rk-create-item-modal');
  var modalDialog = document.getElementById('rk-create-item-dialog');
  var closeX = document.getElementById('rk-create-item-close-x');
  var modalTitle = document.getElementById('rk-create-item-modal-title');
  var modalBody = document.getElementById('rk-create-item-modal-body');
  var modalActions = document.getElementById('rk-create-item-modal-actions');
  if (!form || !identifierInput || !itemSetSelect || !templateSelect || !classSelect || !classRow || !templateFieldsWrap || !templateFieldsGrid || !modal || !modalDialog || !modalTitle || !modalBody || !modalActions) return;
  var itemSetsEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-templates')); ?>;
  var classesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-classes')); ?>;
  var identifierEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-identifier-preview')); ?>;
  var createEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-items')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  var templateMap = {};
  var identifierRequestSerial = 0;
  var identifierDebounce = 0;
  var excludedTerms = {
    'dcterms:title': true,
    'dcterms:identifier': true,
    'dcterms:description': true,
    'dcterms:type': true,
    'dcterms:date': true,
    'dcterms:creator': true,
    'dcterms:contributor': true,
    'dcterms:spatial': true
  };
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
  function rkEscSelector(s){ return (window.CSS && typeof window.CSS.escape === 'function') ? window.CSS.escape(String(s || '')) : String(s || '').replace(/([^a-zA-Z0-9_-])/g, '\\$1'); }
  function normalizeLabelText(s){ return String(s || '').replace(/\s+/g, ' ').trim().toLowerCase(); }
  function fieldLabel(input){ if (!(input instanceof Element)) return 'Required field'; var id = input.getAttribute('id'); if (id) { var label = form.querySelector('label[for="' + rkEscSelector(id) + '"]'); if (label) return String(label.textContent || '').replace('*', '').trim() || 'Required field'; } return input.getAttribute('name') || 'Required field'; }
  function setInvalid(input, invalid){ if (!(input instanceof Element)) return; if (invalid) { input.classList.add('rk-field-invalid'); input.setAttribute('aria-invalid', 'true'); input.style.borderColor = '#b42318'; input.style.boxShadow = '0 0 0 2px rgba(180,35,24,0.2)'; return; } input.classList.remove('rk-field-invalid'); input.removeAttribute('aria-invalid'); input.style.removeProperty('border-color'); input.style.removeProperty('box-shadow'); }
  function clearValidationState(){ form.querySelectorAll('.rk-field-invalid').forEach(function(el){ setInvalid(el, false); }); }
  function localPrefixGuess(){ var classLabel = ''; if (classSelect && classSelect.selectedOptions && classSelect.selectedOptions[0]) { classLabel = String(classSelect.selectedOptions[0].textContent || ''); } var typeValue = String((document.getElementById('rk-item-type') || {}).value || ''); var haystack = (classLabel + ' ' + typeValue).toLowerCase(); if (/image|photo|photograph|stillimage|picture/.test(haystack)) return 'IMG'; if (/audio|sound|oral|interview|speech/.test(haystack)) return 'AUD'; if (/video|film|movingimage|movie/.test(haystack)) return 'VID'; if (/document|text|report|letter|manuscript|record/.test(haystack)) return 'DOC'; if (/map|cartograph|geospatial/.test(haystack)) return 'MAP'; if (/artifact|object|physical/.test(haystack)) return 'OBJ'; return 'GEN'; }
  function normalizeSegment(value, fallback){ var normalized = String(value || '').toUpperCase().replace(/[^A-Z0-9]+/g, ''); if (!normalized) normalized = fallback; normalized = normalized.slice(0, 3); while (normalized.length < 3) normalized += 'X'; return normalized; }
  function fallbackIdentifier(){ var prefix = localPrefixGuess(); var community = normalizeSegment(String((document.getElementById('rk-item-community') || {}).value || ''), 'COM'); var dateRaw = String((document.getElementById('rk-item-date') || {}).value || '').replace(/[^0-9]/g, ''); if (dateRaw.length === 4) { dateRaw += '0101000000'; } else if (dateRaw.length === 8) { dateRaw += '000000'; } if (dateRaw.length < 14) { var now = new Date(); var yyyy = String(now.getUTCFullYear()); var mm = String(now.getUTCMonth() + 1).padStart(2, '0'); var dd = String(now.getUTCDate()).padStart(2, '0'); var hh = String(now.getUTCHours()).padStart(2, '0'); var min = String(now.getUTCMinutes()).padStart(2, '0'); var ss = String(now.getUTCSeconds()).padStart(2, '0'); dateRaw = yyyy + mm + dd + hh + min + ss; } else { dateRaw = dateRaw.slice(0, 14); } var rand = Math.floor(Math.random() * 10000).toString().padStart(4, '0'); return 'RKI-' + prefix + '-' + community + '-' + dateRaw + '-' + rand; }
  function applyIdentifier(value){ identifierInput.value = String(value || '').trim(); if (!identifierInput.value) identifierInput.value = fallbackIdentifier(); }
  function refreshIdentifier(force){ if (!force && String(identifierInput.value || '').trim() !== '') return; identifierRequestSerial += 1; var serial = identifierRequestSerial; window.clearTimeout(identifierDebounce); identifierDebounce = window.setTimeout(function(){ var payload = { type: String((document.getElementById('rk-item-type') || {}).value || ''), community: String((document.getElementById('rk-item-community') || {}).value || ''), date: String((document.getElementById('rk-item-date') || {}).value || ''), resource_class_id: String(classSelect.value || '') }; fetch(identifierEndpoint, { method:'POST', credentials:'same-origin', headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce }, body: JSON.stringify(payload) }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not generate identifier.' }; return data; }); }).then(function(data){ if (serial !== identifierRequestSerial) return; applyIdentifier((data && data.identifier) ? data.identifier : ''); }).catch(function(){ if (serial !== identifierRequestSerial) return; applyIdentifier(''); }); }, 180); }
  function openModal(kind, title, bodyHtml, actionsHtml){ modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error'); modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success'); modalTitle.textContent = title; modalBody.innerHTML = bodyHtml; modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-create-item-close>OK</button>'; modal.removeAttribute('hidden'); modal.classList.add('is-open'); document.body.classList.add('feedback-modal-open'); }
  function closeModal(){ modal.classList.remove('is-open'); modal.setAttribute('hidden', ''); document.body.classList.remove('feedback-modal-open'); }
  function renderTemplateFields(fields){ templateFieldsGrid.innerHTML = ''; if (!fields.length) { templateFieldsWrap.hidden = true; return; } fields.forEach(function(field){ var term = String(field.term || ''); if (excludedTerms[term]) return; var wrapper = document.createElement('div'); wrapper.className = 'field'; if (field.repeatable) wrapper.className += ' field-full'; var label = document.createElement('label'); label.textContent = String(field.label || field.term || 'Field'); var input = field.data_type === 'literal' ? document.createElement('input') : document.createElement('textarea'); if (input.tagName === 'INPUT') { input.type = 'text'; } else { input.rows = 4; } input.name = 'template_fields[' + term + ']'; wrapper.appendChild(label); wrapper.appendChild(input); templateFieldsGrid.appendChild(wrapper); }); templateFieldsWrap.hidden = templateFieldsGrid.children.length < 1; }
  function loadTemplates(){ fetch(templatesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load templates.' }; return data; }); }).then(function(data){ var templates = (data && data.resource_templates) ? data.resource_templates : []; templateSelect.innerHTML = '<option value="">No template</option>'; templateMap = {}; templates.forEach(function(template){ templateMap[String(template.id)] = template; var option = document.createElement('option'); option.value = template.id; option.textContent = template.label; templateSelect.appendChild(option); }); }).catch(function(){ templateSelect.innerHTML = '<option value="">Templates unavailable</option>'; }); }
  function loadClasses(){ fetch(classesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load classes.' }; return data; }); }).then(function(data){ var classes = (data && data.resource_classes) ? data.resource_classes : []; classSelect.innerHTML = '<option value="">No class</option>'; classes.forEach(function(resourceClass){ var option = document.createElement('option'); option.value = resourceClass.id; option.textContent = resourceClass.label; classSelect.appendChild(option); }); classRow.hidden = classes.length < 1; refreshIdentifier(true); }).catch(function(){ classRow.hidden = true; }); }
  function loadItemSets(){ fetch(itemSetsEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load collections.' }; return data; }); }).then(function(data){ var itemSets = (data && data.item_sets) ? data.item_sets : []; itemSetSelect.innerHTML = '<option value="">No collection</option>'; itemSets.forEach(function(itemSet){ var option = document.createElement('option'); option.value = itemSet.id; option.textContent = itemSet.title; itemSetSelect.appendChild(option); }); }).catch(function(){ itemSetSelect.innerHTML = '<option value="">Collections unavailable</option>'; }); }
  templateSelect.addEventListener('change', function(){ var template = templateMap[String(templateSelect.value || '')] || null; renderTemplateFields(template && Array.isArray(template.fields) ? template.fields : []); });
  ['rk-item-type', 'rk-item-community', 'rk-item-date'].forEach(function(id){ var input = document.getElementById(id); if (input) { input.addEventListener('input', function(){ identifierInput.value = ''; refreshIdentifier(true); }); } });
  classSelect.addEventListener('change', function(){ identifierInput.value = ''; refreshIdentifier(true); });
  modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
  if (closeX) closeX.addEventListener('click', closeModal);
  form.addEventListener('submit', function(event){ event.preventDefault(); clearValidationState(); var formData = new FormData(form); var templateFields = {}; formData.forEach(function(value, key){ if (key.indexOf('template_fields[') === 0) { templateFields[key.replace(/^template_fields\[|\]$/g, '')] = value; } }); var payload = { title: formData.get('title') || '', identifier: formData.get('identifier') || '', item_set_id: formData.get('item_set_id') || '', resource_template_id: formData.get('resource_template_id') || '', resource_class_id: formData.get('resource_class_id') || '', type: formData.get('type') || '', community: formData.get('community') || '', date: formData.get('date') || '', creator: formData.get('creator') || '', contributor: formData.get('contributor') || '', description: formData.get('description') || '', is_public: formData.get('is_public') ? 1 : 0, template_fields: templateFields }; fetch(createEndpoint, { method:'POST', credentials:'same-origin', headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce }, body: JSON.stringify(payload) }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not create item.' }; return data; }); }).then(function(data){ var portalUrl = data && data.portal_url ? data.portal_url : ''; var archiveUrl = data && data.archive_url ? data.archive_url : ''; var actions = ''; if (portalUrl) actions += '<a class="btn btn-primary" href="' + esc(portalUrl) + '" target="_blank" rel="noopener noreferrer">View Portal Item</a>'; if (archiveUrl) actions += '<a class="btn btn-ghost" href="' + esc(archiveUrl) + '" target="_blank" rel="noopener noreferrer">View Archive Item</a>'; actions += '<button type="button" class="btn btn-ghost" data-rk-create-item-close>Create Another</button>'; openModal('success', 'Item created', esc((data && data.message) ? data.message : 'The item was created successfully.'), actions); form.reset(); templateFieldsGrid.innerHTML = ''; templateFieldsWrap.hidden = true; classSelect.value = ''; refreshIdentifier(true); modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); }); }).catch(function(error){ openModal('error', 'Unable to create item', esc((error && error.message) ? error.message : 'Please review the form and try again.')); modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); }); }); });
  loadTemplates(); loadClasses(); loadItemSets(); refreshIdentifier(true); closeModal();
})();
</script>
<?php get_footer(); ?>
