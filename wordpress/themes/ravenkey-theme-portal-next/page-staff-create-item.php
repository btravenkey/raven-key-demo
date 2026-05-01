<?php
/* Template Name: Staff Create Item */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');
$research_packet_id = (int) ($_GET['research_packet'] ?? 0);
$research_prefill = [];
if ($research_packet_id > 0 && function_exists('ravenkey_current_user_can_manage_tools') && ravenkey_current_user_can_manage_tools() && function_exists('ravenkey_harvester_prefill_for_item')) {
    $research_prefill = ravenkey_harvester_prefill_for_item($research_packet_id);
}
$creator_users = get_users([
    'orderby' => 'display_name',
    'order' => 'ASC',
    'fields' => ['ID', 'display_name', 'user_login', 'user_email'],
]);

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
        <label for="rk-item-template-id">Item template</label>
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
        <select id="rk-item-type" name="type">
          <option value="">Select type</option>
          <option value="Photo">Photo</option>
          <option value="Media">Media</option>
          <option value="Audio">Audio</option>
        </select>
      </div>
      <div class="field">
        <label for="rk-item-community">Community</label>
        <input id="rk-item-community" name="community" type="text">
      </div>
      <div class="field">
        <label for="rk-item-date">Date</label>
        <input id="rk-item-date" name="date" type="date" placeholder="YYYY-MM-DD">
        <p class="small">If empty, today is auto-filled when you focus this field.</p>
      </div>
      <div class="field">
        <label for="rk-item-creator-select">Creator</label>
        <select id="rk-item-creator-select" name="creator_select">
          <option value="">Select portal user (optional)</option>
          <?php foreach ($creator_users as $creator_user) :
              $creator_label = trim((string) $creator_user->display_name);
              if ($creator_label === '') {
                  $creator_label = (string) $creator_user->user_login;
              }
              $creator_meta = trim((string) $creator_user->user_email);
              $creator_value = $creator_label . ($creator_meta !== '' ? ' <' . $creator_meta . '>' : '');
          ?>
            <option value="<?php echo esc_attr($creator_value); ?>"><?php echo esc_html($creator_label); ?></option>
          <?php endforeach; ?>
          <option value="__custom__">Outside resource / custom creator</option>
        </select>
      </div>
      <div class="field" id="rk-item-creator-custom-row" hidden>
        <label for="rk-item-creator-custom">Custom creator</label>
        <input id="rk-item-creator-custom" name="creator_custom" type="text" placeholder="Enter creator name or attribution">
      </div>
      <div class="field">
        <label for="rk-item-contributor">Contributor</label>
        <input id="rk-item-contributor" name="contributor" type="text">
      </div>
      <div class="field">
        <label for="rk-item-rights">Rights</label>
        <input id="rk-item-rights" name="rights" type="text" placeholder="e.g. Public domain, community permission, licensed use">
      </div>
      <div class="field">
        <label for="rk-item-source">Source</label>
        <input id="rk-item-source" name="source" type="text" placeholder="e.g. Contributor name, repository, accession source">
      </div>
      <div class="field field-full">
        <label for="rk-item-description">Description</label>
        <textarea id="rk-item-description" name="description" rows="6"></textarea>
      </div>
      <div class="field field-full">
        <label><input type="checkbox" name="is_public" value="1"> Publish immediately</label>
      </div>
      <div class="field field-full">
        <label>Metadata Gate Checklist</label>
        <div id="rk-metadata-gate-grid" class="rkx-guardrail-grid">
          <label><input type="checkbox" name="metadata_gate_required[title]" value="1" checked disabled> Title (Required)</label>
          <label><input type="checkbox" name="metadata_gate_required[community]" value="1" checked disabled> Community (Required)</label>
          <label><input type="checkbox" name="metadata_gate_required[rights]" value="1" checked disabled> Rights (Required)</label>
          <label><input type="checkbox" name="metadata_gate_required[date]" value="1" checked> Date</label>
          <label><input type="checkbox" name="metadata_gate_required[source]" value="1" checked> Source</label>
          <label><input type="checkbox" name="metadata_gate_required[media]" value="1" checked> Media</label>
          <label><input type="checkbox" name="metadata_gate_required[creator]" value="1"> Creator</label>
          <label><input type="checkbox" name="metadata_gate_required[contributor]" value="1"> Contributor</label>
          <label><input type="checkbox" name="metadata_gate_required[description]" value="1"> Description</label>
          <label><input type="checkbox" name="metadata_gate_required[type]" value="1"> Type</label>
        </div>
        <label for="rk-item-metadata-gate-note">Checklist note (optional)</label>
        <textarea id="rk-item-metadata-gate-note" name="metadata_gate_note" rows="3" placeholder="Why optional checks were disabled for this item (stored in staff audit profile)."></textarea>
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
  var itemDateInput = document.getElementById('rk-item-date');
  var creatorSelect = document.getElementById('rk-item-creator-select');
  var creatorCustomRow = document.getElementById('rk-item-creator-custom-row');
  var creatorCustomInput = document.getElementById('rk-item-creator-custom');
  var templateFieldsWrap = document.getElementById('rk-item-template-fields');
  var templateFieldsGrid = document.getElementById('rk-item-template-fields-grid');
  var modal = document.getElementById('rk-create-item-modal');
  var modalDialog = document.getElementById('rk-create-item-dialog');
  var closeX = document.getElementById('rk-create-item-close-x');
  var modalTitle = document.getElementById('rk-create-item-modal-title');
  var modalBody = document.getElementById('rk-create-item-modal-body');
  var modalActions = document.getElementById('rk-create-item-modal-actions');
  if (!form || !identifierInput || !itemSetSelect || !templateSelect || !classSelect || !classRow || !itemDateInput || !creatorSelect || !creatorCustomRow || !creatorCustomInput || !templateFieldsWrap || !templateFieldsGrid || !modal || !modalDialog || !modalTitle || !modalBody || !modalActions) return;
  var itemSetsEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-templates?context=item')); ?>;
  var classesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-classes')); ?>;
  var identifierEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-identifier-preview')); ?>;
  var createEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-items')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  var researchPrefill = <?php echo wp_json_encode($research_prefill); ?> || {};
  var researchPacketId = <?php echo (int) $research_packet_id; ?>;
  var templateMap = {};
  var identifierRequestSerial = 0;
  var identifierDebounce = 0;
  var coreMappedTerms = {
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
  function setInvalid(input, invalid){ if (!(input instanceof Element)) return; if (invalid) { input.classList.add('rk-field-invalid'); input.setAttribute('aria-invalid', 'true'); input.style.borderColor = 'var(--rkx-danger)'; input.style.boxShadow = '0 0 0 2px color-mix(in srgb, var(--rkx-danger) 24%, transparent)'; return; } input.classList.remove('rk-field-invalid'); input.removeAttribute('aria-invalid'); input.style.removeProperty('border-color'); input.style.removeProperty('box-shadow'); }
  function clearValidationState(){ form.querySelectorAll('.rk-field-invalid').forEach(function(el){ setInvalid(el, false); }); }
  function localPrefixGuess(){ var classLabel = ''; if (classSelect && classSelect.selectedOptions && classSelect.selectedOptions[0]) { classLabel = String(classSelect.selectedOptions[0].textContent || ''); } var typeValue = String((document.getElementById('rk-item-type') || {}).value || ''); var haystack = (classLabel + ' ' + typeValue).toLowerCase(); if (/image|photo|photograph|stillimage|picture/.test(haystack)) return 'IMG'; if (/audio|sound|oral|interview|speech/.test(haystack)) return 'AUD'; if (/video|film|movingimage|movie/.test(haystack)) return 'VID'; if (/document|text|report|letter|manuscript|record/.test(haystack)) return 'DOC'; if (/map|cartograph|geospatial/.test(haystack)) return 'MAP'; if (/artifact|object|physical/.test(haystack)) return 'OBJ'; return 'GEN'; }
  function normalizeSegment(value, fallback){ var normalized = String(value || '').toUpperCase().replace(/[^A-Z0-9]+/g, ''); if (!normalized) normalized = fallback; normalized = normalized.slice(0, 3); while (normalized.length < 3) normalized += 'X'; return normalized; }
  function fallbackIdentifier(){ var prefix = localPrefixGuess(); var community = normalizeSegment(String((document.getElementById('rk-item-community') || {}).value || ''), 'COM'); var dateRaw = String((document.getElementById('rk-item-date') || {}).value || '').replace(/[^0-9]/g, ''); if (dateRaw.length === 4) { dateRaw += '0101000000'; } else if (dateRaw.length === 8) { dateRaw += '000000'; } if (dateRaw.length < 14) { var now = new Date(); var yyyy = String(now.getUTCFullYear()); var mm = String(now.getUTCMonth() + 1).padStart(2, '0'); var dd = String(now.getUTCDate()).padStart(2, '0'); var hh = String(now.getUTCHours()).padStart(2, '0'); var min = String(now.getUTCMinutes()).padStart(2, '0'); var ss = String(now.getUTCSeconds()).padStart(2, '0'); dateRaw = yyyy + mm + dd + hh + min + ss; } else { dateRaw = dateRaw.slice(0, 14); } var rand = Math.floor(Math.random() * 10000).toString().padStart(4, '0'); return 'RKI-' + prefix + '-' + community + '-' + dateRaw + '-' + rand; }
  function applyIdentifier(value){ identifierInput.value = String(value || '').trim(); if (!identifierInput.value) identifierInput.value = fallbackIdentifier(); }
  function refreshIdentifier(force){ if (!force && String(identifierInput.value || '').trim() !== '') return; identifierRequestSerial += 1; var serial = identifierRequestSerial; window.clearTimeout(identifierDebounce); identifierDebounce = window.setTimeout(function(){ var payload = { type: String((document.getElementById('rk-item-type') || {}).value || ''), community: String((document.getElementById('rk-item-community') || {}).value || ''), date: String((document.getElementById('rk-item-date') || {}).value || ''), resource_class_id: String(classSelect.value || '') }; fetch(identifierEndpoint, { method:'POST', credentials:'same-origin', headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce }, body: JSON.stringify(payload) }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not generate identifier.' }; return data; }); }).then(function(data){ if (serial !== identifierRequestSerial) return; applyIdentifier((data && data.identifier) ? data.identifier : ''); }).catch(function(){ if (serial !== identifierRequestSerial) return; applyIdentifier(''); }); }, 180); }
  function openModal(kind, title, bodyHtml, actionsHtml){ modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error'); modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success'); modalTitle.textContent = title; modalBody.innerHTML = bodyHtml; modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-create-item-close>OK</button>'; modal.removeAttribute('hidden'); modal.classList.add('is-open'); document.body.classList.add('feedback-modal-open'); }
  function closeModal(){ modal.classList.remove('is-open'); modal.setAttribute('hidden', ''); document.body.classList.remove('feedback-modal-open'); }
  function todayIsoLocal(){ var now = new Date(); var yyyy = String(now.getFullYear()); var mm = String(now.getMonth() + 1).padStart(2, '0'); var dd = String(now.getDate()).padStart(2, '0'); return yyyy + '-' + mm + '-' + dd; }
  function syncCreatorInputState(){ var value = String(creatorSelect.value || ''); var isCustom = value === '__custom__'; creatorCustomRow.hidden = !isCustom; if (!isCustom) { creatorCustomInput.value = ''; } }
  function normalizedCreatorValue(){ var selected = String(creatorSelect.value || '').trim(); if (selected === '__custom__') return String(creatorCustomInput.value || '').trim(); return selected; }
  function renderTemplateFields(properties){ templateFieldsGrid.innerHTML = ''; if (!properties.length) { templateFieldsWrap.hidden = true; return; } properties.forEach(function(field){ var propertyId = Number(field.id || 0); var term = String(field.term || ''); if (propertyId < 1 || term === '' || coreMappedTerms[term]) return; var wrapper = document.createElement('div'); wrapper.className = 'field'; var label = document.createElement('label'); label.textContent = String(field.label || field.term || 'Field') + (field.required ? ' *' : ''); var dataTypes = Array.isArray(field.data_types) ? field.data_types : []; var useInput = dataTypes.some(function(dt){ return String(dt).toLowerCase().indexOf('literal') !== -1; }) || dataTypes.length < 1; var input = useInput ? document.createElement('input') : document.createElement('textarea'); if (input.tagName === 'INPUT') { input.type = 'text'; } else { input.rows = 4; } input.name = 'template_values[' + propertyId + ']'; input.setAttribute('data-property-id', String(propertyId)); input.setAttribute('data-property-term', term); if (field.required) input.required = true; wrapper.appendChild(label); wrapper.appendChild(input); templateFieldsGrid.appendChild(wrapper); }); templateFieldsWrap.hidden = templateFieldsGrid.children.length < 1; }
  function loadTemplates(){ fetch(templatesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load templates.' }; return data; }); }).then(function(data){ var templates = (data && data.resource_templates) ? data.resource_templates : []; templateSelect.innerHTML = '<option value="">No template</option>'; templateMap = {}; templates.forEach(function(template){ templateMap[String(template.id)] = template; var option = document.createElement('option'); option.value = template.id; option.textContent = template.label; templateSelect.appendChild(option); }); }).catch(function(){ templateSelect.innerHTML = '<option value="">Templates unavailable</option>'; }); }
  function loadClasses(){ fetch(classesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load classes.' }; return data; }); }).then(function(data){ var classes = (data && data.resource_classes) ? data.resource_classes : []; classSelect.innerHTML = '<option value="">No class</option>'; classes.forEach(function(resourceClass){ var option = document.createElement('option'); option.value = resourceClass.id; option.textContent = resourceClass.label; classSelect.appendChild(option); }); classRow.hidden = classes.length < 1; refreshIdentifier(true); }).catch(function(){ classRow.hidden = true; }); }
  function loadItemSets(){ fetch(itemSetsEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load collections.' }; return data; }); }).then(function(data){ var itemSets = (data && data.item_sets) ? data.item_sets : []; itemSetSelect.innerHTML = '<option value="">No collection</option>'; itemSets.forEach(function(itemSet){ var option = document.createElement('option'); option.value = itemSet.id; option.textContent = itemSet.title; itemSetSelect.appendChild(option); }); }).catch(function(){ itemSetSelect.innerHTML = '<option value="">Collections unavailable</option>'; }); }
  function metadataGateRequiredMap(){
    var map = { title: 1, community: 1, rights: 1 };
    form.querySelectorAll('input[name^="metadata_gate_required["]').forEach(function(input){
      var match = String(input.name || '').match(/^metadata_gate_required\[([a-z_]+)\]$/i);
      if (!match) return;
      var key = String(match[1] || '').toLowerCase();
      if (!key || key === 'title' || key === 'community' || key === 'rights') return;
      map[key] = input.checked ? 1 : 0;
    });
    return map;
  }
  function applyResearchPrefill(){
    if (!researchPrefill || !researchPrefill.packet_id) return;
    var pairs = [
      ['rk-item-title', 'title'],
      ['rk-item-type', 'type'],
      ['rk-item-community', 'community'],
      ['rk-item-rights', 'rights'],
      ['rk-item-source', 'source'],
      ['rk-item-description', 'description']
    ];
    pairs.forEach(function(pair){
      var input = document.getElementById(pair[0]);
      if (input && researchPrefill[pair[1]]) input.value = researchPrefill[pair[1]];
    });
    identifierInput.value = '';
    refreshIdentifier(true);
  }
  templateSelect.addEventListener('change', function(){ var template = templateMap[String(templateSelect.value || '')] || null; renderTemplateFields(template && Array.isArray(template.properties) ? template.properties : []); });
  ['rk-item-type', 'rk-item-community', 'rk-item-date'].forEach(function(id){ var input = document.getElementById(id); if (input) { input.addEventListener('input', function(){ identifierInput.value = ''; refreshIdentifier(true); }); input.addEventListener('change', function(){ identifierInput.value = ''; refreshIdentifier(true); }); } });
  classSelect.addEventListener('change', function(){ identifierInput.value = ''; refreshIdentifier(true); });
  creatorSelect.addEventListener('change', syncCreatorInputState);
  itemDateInput.addEventListener('focus', function(){ if (!String(itemDateInput.value || '').trim()) { itemDateInput.value = todayIsoLocal(); identifierInput.value = ''; refreshIdentifier(true); } });
  modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
  if (closeX) closeX.addEventListener('click', closeModal);
  form.addEventListener('submit', function(event){
    event.preventDefault();
    clearValidationState();
    var formData = new FormData(form);
    var templateValues = [];
    var selectedTemplate = templateMap[String(templateSelect.value || '')] || null;
    var selectedProps = selectedTemplate && Array.isArray(selectedTemplate.properties) ? selectedTemplate.properties : [];
    var coreByTerm = {
      'dcterms:title': String(formData.get('title') || '').trim(),
      'dcterms:identifier': String(formData.get('identifier') || '').trim(),
      'dcterms:description': String(formData.get('description') || '').trim(),
      'dcterms:type': String(formData.get('type') || '').trim(),
      'dcterms:date': String(formData.get('date') || '').trim(),
      'dcterms:creator': String(normalizedCreatorValue() || '').trim(),
      'dcterms:contributor': String(formData.get('contributor') || '').trim(),
      'dcterms:spatial': String(formData.get('community') || '').trim()
    };
    selectedProps.forEach(function(prop){
      var propertyId = Number(prop.id || 0);
      var term = String(prop.term || '');
      if (propertyId < 1 || term === '') return;
      var value = '';
      if (coreByTerm[term]) {
        value = coreByTerm[term];
      } else {
        var input = form.querySelector('[data-property-id="' + String(propertyId) + '"]');
        value = input ? String(input.value || '').trim() : '';
      }
      if (value !== '') {
        templateValues.push({ property_id: propertyId, term: term, value: value });
      }
    });
    var payload = {
      title: formData.get('title') || '',
      identifier: formData.get('identifier') || '',
      item_set_id: formData.get('item_set_id') || '',
      resource_template_id: formData.get('resource_template_id') || '',
      resource_class_id: formData.get('resource_class_id') || '',
      type: formData.get('type') || '',
      community: formData.get('community') || '',
      date: formData.get('date') || '',
      creator: normalizedCreatorValue(),
      contributor: formData.get('contributor') || '',
      rights: formData.get('rights') || '',
      source: formData.get('source') || '',
      description: formData.get('description') || '',
      is_public: formData.get('is_public') ? 1 : 0,
      metadata_gate_required: metadataGateRequiredMap(),
      metadata_gate_note: formData.get('metadata_gate_note') || '',
      template_values: templateValues
    };
    fetch(createEndpoint, {
      method:'POST',
      credentials:'same-origin',
      headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce },
      body: JSON.stringify(payload)
    }).then(function(r){
      return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not create item.' }; return data; });
    }).then(function(data){
      var portalUrl = data && data.portal_url ? data.portal_url : '';
      var archiveUrl = data && data.archive_url ? data.archive_url : '';
      var actions = '';
      if (portalUrl) actions += '<a class="btn btn-primary" href="' + esc(portalUrl) + '" target="_blank" rel="noopener noreferrer">View Portal Item</a>';
      if (archiveUrl) actions += '<a class="btn btn-ghost" href="' + esc(archiveUrl) + '" target="_blank" rel="noopener noreferrer">View Archive Item</a>';
      actions += '<button type="button" class="btn btn-ghost" data-rk-create-item-close>Create Another</button>';
      openModal('success', 'Item created', esc((data && data.message) ? data.message : 'The item was created successfully.'), actions);
      form.reset();
      templateFieldsGrid.innerHTML = '';
      templateFieldsWrap.hidden = true;
      classSelect.value = '';
      syncCreatorInputState();
      refreshIdentifier(true);
      modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
    }).catch(function(error){
      openModal('error', 'Unable to create item', esc((error && error.message) ? error.message : 'Please review the form and try again.'));
      modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
    });
  });
  loadTemplates(); loadClasses(); loadItemSets(); syncCreatorInputState(); applyResearchPrefill(); refreshIdentifier(true); closeModal();
  if (researchPrefill && researchPrefill.packet_id && typeof window.rkStaffNotify === 'function') {
    window.rkStaffNotify('success', 'Research packet ' + String(researchPacketId) + ' loaded. Draft metadata was prefilled.');
  }
})();
</script>
<?php get_footer(); ?>
