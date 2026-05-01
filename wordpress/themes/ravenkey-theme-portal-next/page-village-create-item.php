<?php
/* Template Name: Village Create Item */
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
            <a class="rkx-staff-nav-item" href="<?php echo esc_url(home_url('/village-create-item-set/')); ?>">
              <span class="rkx-staff-nav-glyph" aria-hidden="true">CL</span>
              <span class="rkx-staff-nav-copy"><strong>Create Collection</strong></span>
            </a>
            <a class="rkx-staff-nav-item is-active" href="<?php echo esc_url(home_url('/village-create-item/')); ?>" aria-current="page">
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
          <h1 class="rkx-staff-title">Create Item</h1>
          <small>Draft archive items for <?php echo esc_html($village_title); ?> without entering the main site admin.</small>
        </div>
        <div class="rkx-staff-shell-actions">
          <span class="rkx-chip">Village name: <?php echo esc_html($village_title); ?></span>
          <span class="rkx-chip">Archive identifier: <?php echo esc_html($village_key); ?></span>
          <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/village-create-item-set/')); ?>">Create Collection</a>
        </div>
      </header>

      <section class="rkx-staff-panel">
        <div class="rk-staff-shell-head">
          <div>
            <p class="rkx-kicker">Village Item</p>
            <h2>New draft item</h2>
            <p class="rkx-page-copy">This item is saved as a draft and tied to your village for staff review.</p>
          </div>
        </div>
        <form id="rk-village-create-item-form" class="contact-form">
          <div class="form-grid">
            <div class="field field-full">
              <label for="rk-village-item-title">Title <span aria-hidden="true">*</span></label>
              <input id="rk-village-item-title" name="title" type="text" required>
            </div>
            <div class="field">
              <label for="rk-village-item-identifier">Item ID</label>
              <input id="rk-village-item-identifier" name="identifier" type="text" readonly>
              <p class="small">Auto-generated for draft tracking.</p>
            </div>
            <div class="field">
              <label for="rk-village-item-set-id">Collection</label>
              <select id="rk-village-item-set-id" name="item_set_id">
                <option value="">No collection</option>
              </select>
            </div>
            <div class="field">
              <label for="rk-village-item-template-id">Item template</label>
              <select id="rk-village-item-template-id" name="resource_template_id">
                <option value="">No template</option>
              </select>
            </div>
            <div class="field" id="rk-village-item-class-row" hidden>
              <label for="rk-village-item-class-id">Resource class</label>
              <select id="rk-village-item-class-id" name="resource_class_id">
                <option value="">No class</option>
              </select>
            </div>
            <div class="field field-full" id="rk-village-item-template-fields" hidden>
              <label>Template fields</label>
              <div class="form-grid" id="rk-village-item-template-fields-grid"></div>
            </div>
            <div class="field">
              <label for="rk-village-item-type">Type</label>
              <select id="rk-village-item-type" name="type">
                <option value="">Select type</option>
                <option value="Photo">Photo</option>
                <option value="Media">Media</option>
                <option value="Audio">Audio</option>
                <option value="Document">Document</option>
              </select>
            </div>
            <div class="field">
              <label for="rk-village-item-community">Village name</label>
              <input id="rk-village-item-community" name="community" type="text" value="<?php echo esc_attr($village_title); ?>" readonly>
              <p class="small">Auto-filled from your assigned village workspace.</p>
            </div>
            <div class="field">
              <label for="rk-village-item-date">Date</label>
              <input id="rk-village-item-date" name="date" type="date" placeholder="YYYY-MM-DD">
            </div>
            <div class="field">
              <label for="rk-village-item-creator">Creator</label>
              <input id="rk-village-item-creator" name="creator" type="text" placeholder="Photographer, speaker, author, or maker">
            </div>
            <div class="field">
              <label for="rk-village-item-contributor">Contributor</label>
              <input id="rk-village-item-contributor" name="contributor" type="text">
            </div>
            <div class="field">
              <label for="rk-village-item-rights">Rights</label>
              <input id="rk-village-item-rights" name="rights" type="text" placeholder="Community permission, public domain, licensed use">
            </div>
            <div class="field">
              <label for="rk-village-item-source">Source</label>
              <input id="rk-village-item-source" name="source" type="text" placeholder="Contributor, repository, or source collection">
            </div>
            <div class="field field-full">
              <label for="rk-village-item-description">Description</label>
              <textarea id="rk-village-item-description" name="description" rows="6"></textarea>
            </div>
          </div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Save Draft Item</button>
            <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/village-workspace/')); ?>">Back to Workspace</a>
          </div>
        </form>
      </section>
    </div>
  </section>
</main>
<div class="rk-feedback-modal" id="rk-village-create-item-modal" data-rk-village-create-item-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-village-create-item-close></div>
  <div class="rk-feedback-dialog rk-feedback-success" id="rk-village-create-item-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-village-create-item-modal-title">
    <button class="rk-feedback-close" id="rk-village-create-item-close-x" type="button" aria-label="Close message" data-rk-village-create-item-close>&times;</button>
    <h2 id="rk-village-create-item-modal-title">Item saved</h2>
    <p id="rk-village-create-item-modal-body"></p>
    <div class="cta-row" id="rk-village-create-item-modal-actions"></div>
  </div>
</div>
<script>
(function(){
  var form = document.getElementById('rk-village-create-item-form');
  var identifierInput = document.getElementById('rk-village-item-identifier');
  var itemSetSelect = document.getElementById('rk-village-item-set-id');
  var templateSelect = document.getElementById('rk-village-item-template-id');
  var classRow = document.getElementById('rk-village-item-class-row');
  var classSelect = document.getElementById('rk-village-item-class-id');
  var itemDateInput = document.getElementById('rk-village-item-date');
  var templateFieldsWrap = document.getElementById('rk-village-item-template-fields');
  var templateFieldsGrid = document.getElementById('rk-village-item-template-fields-grid');
  var modal = document.getElementById('rk-village-create-item-modal');
  var modalDialog = document.getElementById('rk-village-create-item-dialog');
  var closeX = document.getElementById('rk-village-create-item-close-x');
  var modalTitle = document.getElementById('rk-village-create-item-modal-title');
  var modalBody = document.getElementById('rk-village-create-item-modal-body');
  var modalActions = document.getElementById('rk-village-create-item-modal-actions');
  if (!form || !identifierInput || !itemSetSelect || !templateSelect || !classSelect || !classRow || !itemDateInput || !templateFieldsWrap || !templateFieldsGrid || !modal || !modalDialog || !modalTitle || !modalBody || !modalActions) return;
  var itemSetsEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-resource-templates?context=item')); ?>;
  var classesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-resource-classes')); ?>;
  var identifierEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-item-identifier-preview')); ?>;
  var createEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/village/archive-items')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  var villageTitle = <?php echo json_encode($village_title); ?>;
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
  function setInvalid(input, invalid){ if (!(input instanceof Element)) return; if (invalid) { input.classList.add('rk-field-invalid'); input.setAttribute('aria-invalid', 'true'); input.style.borderColor = 'var(--rkx-danger)'; input.style.boxShadow = '0 0 0 2px color-mix(in srgb, var(--rkx-danger) 24%, transparent)'; return; } input.classList.remove('rk-field-invalid'); input.removeAttribute('aria-invalid'); input.style.removeProperty('border-color'); input.style.removeProperty('box-shadow'); }
  function clearValidationState(){ [identifierInput, itemSetSelect, templateSelect, classSelect, itemDateInput].forEach(function(input){ setInvalid(input, false); }); }
  function applyIdentifier(identifier){ identifierInput.value = String(identifier || ''); }
  function todayIsoLocal(){ var now = new Date(); var yyyy = String(now.getFullYear()); var mm = String(now.getMonth() + 1).padStart(2, '0'); var dd = String(now.getDate()).padStart(2, '0'); return yyyy + '-' + mm + '-' + dd; }
  function normalizeLabelText(s){ return String(s || '').replace(/\s+/g, ' ').trim().toLowerCase(); }
  function openModal(kind, title, bodyHtml, actionsHtml){ modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error'); modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success'); modalTitle.textContent = title; modalBody.innerHTML = bodyHtml; modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-village-create-item-close>OK</button>'; modal.removeAttribute('hidden'); modal.classList.add('is-open'); document.body.classList.add('feedback-modal-open'); }
  function closeModal(){ modal.classList.remove('is-open'); modal.setAttribute('hidden', ''); document.body.classList.remove('feedback-modal-open'); }
  function renderTemplateFields(properties){ templateFieldsGrid.innerHTML = ''; if (!properties.length) { templateFieldsWrap.hidden = true; return; } properties.forEach(function(field){ var propertyId = Number(field.id || 0); var term = String(field.term || ''); if (propertyId < 1 || term === '' || coreMappedTerms[term]) return; var wrapper = document.createElement('div'); wrapper.className = 'field'; var label = document.createElement('label'); label.textContent = String(field.label || field.term || 'Field') + (field.required ? ' *' : ''); var dataTypes = Array.isArray(field.data_types) ? field.data_types : []; var useInput = dataTypes.some(function(dt){ return String(dt).toLowerCase().indexOf('literal') !== -1; }) || dataTypes.length < 1; var input = useInput ? document.createElement('input') : document.createElement('textarea'); if (input.tagName === 'INPUT') { input.type = 'text'; } else { input.rows = 4; } input.name = 'template_values[' + propertyId + ']'; input.setAttribute('data-property-id', String(propertyId)); input.setAttribute('data-property-term', term); if (field.required) input.required = true; wrapper.appendChild(label); wrapper.appendChild(input); templateFieldsGrid.appendChild(wrapper); }); templateFieldsWrap.hidden = templateFieldsGrid.children.length < 1; }
  function loadTemplates(){ fetch(templatesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load templates.' }; return data; }); }).then(function(data){ var templates = (data && data.resource_templates) ? data.resource_templates : []; templateSelect.innerHTML = '<option value="">No template</option>'; templateMap = {}; templates.forEach(function(template){ templateMap[String(template.id)] = template; var option = document.createElement('option'); option.value = template.id; option.textContent = template.label; templateSelect.appendChild(option); }); }).catch(function(){ templateSelect.innerHTML = '<option value="">Templates unavailable</option>'; }); }
  function loadClasses(){ fetch(classesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load classes.' }; return data; }); }).then(function(data){ var classes = (data && data.resource_classes) ? data.resource_classes : []; classSelect.innerHTML = '<option value="">No class</option>'; classes.forEach(function(resourceClass){ var option = document.createElement('option'); option.value = resourceClass.id; option.textContent = resourceClass.label; classSelect.appendChild(option); }); classRow.hidden = classes.length < 1; refreshIdentifier(true); }).catch(function(){ classRow.hidden = true; }); }
  function loadItemSets(){ fetch(itemSetsEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load collections.' }; return data; }); }).then(function(data){ var itemSets = (data && data.item_sets) ? data.item_sets : []; itemSetSelect.innerHTML = '<option value="">No collection</option>'; itemSets.forEach(function(itemSet){ var option = document.createElement('option'); option.value = itemSet.id; option.textContent = itemSet.title; itemSetSelect.appendChild(option); }); }).catch(function(){ itemSetSelect.innerHTML = '<option value="">Collections unavailable</option>'; }); }
  function refreshIdentifier(force){ if (!force && String(identifierInput.value || '').trim() !== '') return; identifierRequestSerial += 1; var serial = identifierRequestSerial; window.clearTimeout(identifierDebounce); identifierDebounce = window.setTimeout(function(){ var payload = { type: String((document.getElementById('rk-village-item-type') || {}).value || ''), community: String(villageTitle || ''), date: String(itemDateInput.value || ''), resource_class_id: String(classSelect.value || '') }; var url = identifierEndpoint + '?type=' + encodeURIComponent(payload.type) + '&community=' + encodeURIComponent(payload.community) + '&date=' + encodeURIComponent(payload.date) + '&resource_class_id=' + encodeURIComponent(payload.resource_class_id); fetch(url, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not generate identifier.' }; return data; }); }).then(function(data){ if (serial !== identifierRequestSerial) return; applyIdentifier((data && data.identifier) ? data.identifier : ''); }).catch(function(){ if (serial !== identifierRequestSerial) return; applyIdentifier(''); }); }, 180); }
  function normalizedCreatorValue(){ return String(document.getElementById('rk-village-item-creator').value || '').trim(); }
  templateSelect.addEventListener('change', function(){ var template = templateMap[String(templateSelect.value || '')] || null; renderTemplateFields(template && Array.isArray(template.properties) ? template.properties : []); identifierInput.value = ''; refreshIdentifier(true); });
  ['rk-village-item-type', 'rk-village-item-date'].forEach(function(id){ var input = document.getElementById(id); if (input) { input.addEventListener('input', function(){ identifierInput.value = ''; refreshIdentifier(true); }); input.addEventListener('change', function(){ identifierInput.value = ''; refreshIdentifier(true); }); } });
  classSelect.addEventListener('change', function(){ identifierInput.value = ''; refreshIdentifier(true); });
  itemDateInput.addEventListener('focus', function(){ if (!String(itemDateInput.value || '').trim()) { itemDateInput.value = todayIsoLocal(); identifierInput.value = ''; refreshIdentifier(true); } });
  modal.querySelectorAll('[data-rk-village-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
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
      'dcterms:spatial': String(villageTitle || '').trim()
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
      community: villageTitle || '',
      date: formData.get('date') || '',
      creator: normalizedCreatorValue(),
      contributor: formData.get('contributor') || '',
      rights: formData.get('rights') || '',
      source: formData.get('source') || '',
      description: formData.get('description') || '',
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
      var portalUrl = data && data.item ? data.item.portal_url : '';
      var archiveUrl = data && data.item ? data.item.archive_url : '';
      var actions = '';
      if (portalUrl) actions += '<a class="btn btn-primary" href="' + esc(portalUrl) + '" target="_blank" rel="noopener noreferrer">View Portal Item</a>';
      if (archiveUrl) actions += '<a class="btn btn-ghost" href="' + esc(archiveUrl) + '" target="_blank" rel="noopener noreferrer">View Archive Item</a>';
      actions += '<button type="button" class="btn btn-ghost" data-rk-village-create-item-close>Create Another</button>';
      openModal('success', 'Item saved', esc((data && data.message) ? data.message : 'The item was saved as a draft.'), actions);
      form.reset();
      document.getElementById('rk-village-item-community').value = villageTitle;
      templateFieldsGrid.innerHTML = '';
      templateFieldsWrap.hidden = true;
      classSelect.value = '';
      identifierInput.value = '';
      refreshIdentifier(true);
      modal.querySelectorAll('[data-rk-village-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
    }).catch(function(error){
      openModal('error', 'Unable to save item', esc((error && error.message) ? error.message : 'Please review the form and try again.'));
      modal.querySelectorAll('[data-rk-village-create-item-close]').forEach(function(el){ el.addEventListener('click', closeModal); });
    });
  });
  loadTemplates(); loadClasses(); loadItemSets(); refreshIdentifier(true); closeModal();
})();
</script>
<?php get_footer(); ?>
