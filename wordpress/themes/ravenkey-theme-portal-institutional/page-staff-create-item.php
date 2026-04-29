<?php
/* Template Name: Staff Create Item */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Create archive item</h1>
      <p>Create archive items from the portal.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>Staff access required.</p></div>
      <?php else: ?>
      <?php if (function_exists('ravenkey_render_staff_console_toolbar')): ?>
      <?php ravenkey_render_staff_console_toolbar('staff-create-item'); ?>
      <?php endif; ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>New item</h3>
          <p>Portal -> Archive Service</p>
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
              <p class="small">Auto-generated from class/type/community/date.</p>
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
      </div>
      <div class="rk-feedback-modal" id="rk-create-item-modal" data-rk-create-item-modal hidden>
        <div class="rk-feedback-backdrop" data-rk-create-item-close></div>
        <div class="rk-feedback-dialog rk-feedback-success" id="rk-create-item-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-create-item-modal-title">
          <button class="rk-feedback-close" id="rk-create-item-close-x" type="button" aria-label="Close message" data-rk-create-item-close>&times;</button>
          <h2 id="rk-create-item-modal-title">Item created</h2>
          <p id="rk-create-item-modal-body"></p>
          <div class="cta-row" id="rk-create-item-modal-actions"></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php if ($can_access): ?>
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
  function fieldLabel(input){
    if (!(input instanceof Element)) return 'Required field';
    var id = input.getAttribute('id');
    if (id) {
      var label = form.querySelector('label[for="' + rkEscSelector(id) + '"]');
      if (label) return String(label.textContent || '').replace('*', '').trim() || 'Required field';
    }
    return input.getAttribute('name') || 'Required field';
  }
  function setInvalid(input, invalid){
    if (!(input instanceof Element)) return;
    if (invalid) {
      input.classList.add('rk-field-invalid');
      input.setAttribute('aria-invalid', 'true');
      input.style.borderColor = '#b42318';
      input.style.boxShadow = '0 0 0 2px rgba(180,35,24,0.2)';
      return;
    }
    input.classList.remove('rk-field-invalid');
    input.removeAttribute('aria-invalid');
    input.style.removeProperty('border-color');
    input.style.removeProperty('box-shadow');
  }
  function clearValidationState(){
    form.querySelectorAll('.rk-field-invalid').forEach(function(el){ setInvalid(el, false); });
  }
  function localPrefixGuess(){
    var classLabel = '';
    if (classSelect && classSelect.selectedOptions && classSelect.selectedOptions[0]) {
      classLabel = String(classSelect.selectedOptions[0].textContent || '');
    }
    var typeValue = String((document.getElementById('rk-item-type') || {}).value || '');
    var haystack = (classLabel + ' ' + typeValue).toLowerCase();
    if (/image|photo|photograph|stillimage|picture/.test(haystack)) return 'IMG';
    if (/audio|sound|oral|interview|speech/.test(haystack)) return 'AUD';
    if (/video|film|movingimage|movie/.test(haystack)) return 'VID';
    if (/document|text|report|letter|manuscript|record/.test(haystack)) return 'DOC';
    if (/map|cartograph|geospatial/.test(haystack)) return 'MAP';
    if (/artifact|object|physical/.test(haystack)) return 'OBJ';
    return 'GEN';
  }
  function normalizeSegment(value, fallback){
    var normalized = String(value || '').toUpperCase().replace(/[^A-Z0-9]+/g, '');
    if (!normalized) normalized = fallback;
    normalized = normalized.slice(0, 3);
    while (normalized.length < 3) normalized += 'X';
    return normalized;
  }
  function fallbackIdentifier(){
    var prefix = localPrefixGuess();
    var community = normalizeSegment(String((document.getElementById('rk-item-community') || {}).value || ''), 'COM');
    var dateRaw = String((document.getElementById('rk-item-date') || {}).value || '').replace(/[^0-9]/g, '');
    if (dateRaw.length === 4) {
      dateRaw += '0101000000';
    } else if (dateRaw.length === 8) {
      dateRaw += '000000';
    }
    if (dateRaw.length < 14) {
      var now = new Date();
      var yyyy = String(now.getUTCFullYear());
      var mm = String(now.getUTCMonth() + 1).padStart(2, '0');
      var dd = String(now.getUTCDate()).padStart(2, '0');
      var hh = String(now.getUTCHours()).padStart(2, '0');
      var min = String(now.getUTCMinutes()).padStart(2, '0');
      var ss = String(now.getUTCSeconds()).padStart(2, '0');
      dateRaw = yyyy + mm + dd + hh + min + ss;
    } else {
      dateRaw = dateRaw.slice(0, 14);
    }
    var rand = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    return 'RKI-' + prefix + '-' + community + '-' + dateRaw + '-' + rand;
  }
  function applyIdentifier(value){
    identifierInput.value = String(value || '').trim();
    if (!identifierInput.value) identifierInput.value = fallbackIdentifier();
  }
  function refreshIdentifier(force){
    if (!force && String(identifierInput.value || '').trim() !== '') return;
    identifierRequestSerial += 1;
    var serial = identifierRequestSerial;
    var params = new URLSearchParams();
    var typeInput = document.getElementById('rk-item-type');
    var communityInput = document.getElementById('rk-item-community');
    var dateInput = document.getElementById('rk-item-date');
    if (classSelect && classSelect.value) params.set('resource_class_id', String(classSelect.value));
    if (typeInput && typeInput.value) params.set('type', String(typeInput.value));
    if (communityInput && communityInput.value) params.set('community', String(communityInput.value));
    if (dateInput && dateInput.value) params.set('date', String(dateInput.value));

    fetch(identifierEndpoint + '?' + params.toString(), { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } })
      .then(function(r){
        return r.json().then(function(data){
          if (!r.ok) throw data || { message: 'Could not generate item ID.' };
          return data;
        });
      })
      .then(function(data){
        if (serial !== identifierRequestSerial) return;
        applyIdentifier(String((data || {}).identifier || ''));
      })
      .catch(function(){
        if (serial !== identifierRequestSerial) return;
        applyIdentifier('');
      });
  }
  function scheduleIdentifierRefresh(force){
    if (identifierDebounce) window.clearTimeout(identifierDebounce);
    identifierDebounce = window.setTimeout(function(){ refreshIdentifier(force); }, 150);
  }
  function validateForm(){
    clearValidationState();
    var missing = [];
    var firstMissing = null;
    form.querySelectorAll('input[required], select[required], textarea[required]').forEach(function(input){
      if (!(input instanceof Element)) return;
      if (input.closest('[hidden]')) return;
      var value = String(input.value || '').trim();
      if (value !== '') return;
      setInvalid(input, true);
      missing.push(fieldLabel(input));
      if (!firstMissing) firstMissing = input;
    });

    if (missing.length > 0 && firstMissing) {
      firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
      firstMissing.focus();
      var uniqueMissing = Array.from(new Set(missing));
      var summary = '<p>Please complete the required fields:</p><ul style="margin:0.5rem 0 0 1.25rem;">'
        + uniqueMissing.map(function(name){ return '<li>' + esc(name) + '</li>'; }).join('')
        + '</ul>';
      openModal('error', 'Missing required fields', summary);
      return false;
    }
    return true;
  }
  function highlightFieldByLabel(labelText){
    var target = normalizeLabelText(labelText);
    if (!target) return false;
    var labels = form.querySelectorAll('label[for]');
    for (var i = 0; i < labels.length; i++) {
      var label = labels[i];
      var norm = normalizeLabelText(String(label.textContent || '').replace('*', ''));
      if (norm !== target) continue;
      var id = label.getAttribute('for');
      var input = id ? form.querySelector('#' + rkEscSelector(id)) : null;
      if (!(input instanceof HTMLElement)) return false;
      setInvalid(input, true);
      input.scrollIntoView({ behavior: 'smooth', block: 'center' });
      input.focus();
      return true;
    }
    return false;
  }
  function handleServerRequiredError(message){
    var m = String(message || '').match(/requires a "([^"]+)" value/i);
    if (!m || !m[1]) return false;
    return highlightFieldByLabel(m[1]);
  }
  function openModal(kind, title, bodyHtml, actionsHtml){
    modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error');
    modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success');
    modalTitle.textContent = title;
    modalBody.innerHTML = bodyHtml;
    modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-create-item-close>OK</button>';
    modal.removeAttribute('hidden');
    modal.classList.add('is-open');
    document.body.classList.add('feedback-modal-open');
  }
  function closeModal(){
    modal.classList.remove('is-open');
    modal.setAttribute('hidden', '');
    document.body.classList.remove('feedback-modal-open');
  }
  // Force a clean initial state in case the browser restores page state on refresh.
  closeModal();
  modal.querySelectorAll('[data-rk-create-item-close]').forEach(function(el){
    el.addEventListener('click', closeModal);
  });
  if (closeX) closeX.addEventListener('click', closeModal);
  modal.addEventListener('click', function(e){
    var target = e.target;
    if (target instanceof Element && target.closest('[data-rk-create-item-close]')) {
      closeModal();
    }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
  });
  window.addEventListener('pageshow', function(){
    closeModal();
  });
  window.addEventListener('pagehide', function(){
    closeModal();
  });
  window.addEventListener('load', function(){
    closeModal();
    window.setTimeout(closeModal, 0);
    window.setTimeout(closeModal, 250);
  });

  function loadCollections(){
    fetch(itemSetsEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } })
      .then(function(r){
        return r.json().then(function(data){
          if(!r.ok) throw data || { message: 'Could not load collections.' };
          return data;
        });
      })
      .then(function(data){
        var sets = (data && data.item_sets) ? data.item_sets : [];
        sets.forEach(function(set){
          if (!set.id) return;
          var opt = document.createElement('option');
          opt.value = String(set.id);
          opt.textContent = set.title ? (set.title + ' (#' + set.id + ')') : ('Collection #' + set.id);
          itemSetSelect.appendChild(opt);
        });
      })
      .catch(function(err){
        console.warn('Collections unavailable', err && err.message ? err.message : err);
      });
  }

  function loadTemplates(){
    fetch(templatesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } })
      .then(function(r){
        return r.json().then(function(data){
          if(!r.ok) throw data || { message: 'Could not load templates.' };
          return data;
        });
      })
      .then(function(data){
        var templates = (data && data.resource_templates) ? data.resource_templates : [];
        templates.forEach(function(t){
          if (!t.id) return;
          templateMap[String(t.id)] = t;
          var opt = document.createElement('option');
          opt.value = String(t.id);
          opt.textContent = t.label ? (t.label + ' (#' + t.id + ')') : ('Template #' + t.id);
          templateSelect.appendChild(opt);
        });
        renderTemplateFields(templateSelect.value);
      })
      .catch(function(err){
        console.warn('Templates unavailable', err && err.message ? err.message : err);
      });
  }

  function loadClasses(){
    fetch(classesEndpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } })
      .then(function(r){
        return r.json().then(function(data){
          if(!r.ok) throw data || { message: 'Could not load classes.' };
          return data;
        });
      })
      .then(function(data){
        var classes = (data && data.resource_classes) ? data.resource_classes : [];
        classes.forEach(function(c){
          if (!c.id) return;
          var opt = document.createElement('option');
          opt.value = String(c.id);
          opt.textContent = c.label ? (c.label + ' (' + (c.term || 'class') + ')') : ('Class #' + c.id);
          classSelect.appendChild(opt);
        });
        // Re-apply template-driven class selection once options exist.
        renderTemplateFields(templateSelect.value);
      })
      .catch(function(err){
        console.warn('Classes unavailable', err && err.message ? err.message : err);
      });
  }

  function renderTemplateFields(templateId){
    var selected = templateMap[String(templateId)] || null;
    templateFieldsGrid.innerHTML = '';
    classRow.hidden = !selected;
    if (!selected) {
      classSelect.value = '';
      templateFieldsWrap.hidden = true;
      scheduleIdentifierRefresh(true);
      return;
    }

    if (selected.resource_class_id) {
      classSelect.value = String(selected.resource_class_id);
    }

    var props = Array.isArray(selected.properties) ? selected.properties : [];
    props.forEach(function(prop){
      var propId = parseInt(prop.id || 0, 10);
      var term = String(prop.term || '').trim();
      if (!propId || !term || excludedTerms[term]) return;

      var field = document.createElement('div');
      field.className = 'field';
      var label = document.createElement('label');
      label.setAttribute('for', 'rk-template-prop-' + propId);
      label.textContent = String(prop.label || term);
      if (prop.required) {
        var req = document.createElement('span');
        req.setAttribute('aria-hidden', 'true');
        req.textContent = ' *';
        label.appendChild(req);
      }

      var input = document.createElement('input');
      input.type = 'text';
      input.id = 'rk-template-prop-' + propId;
      input.className = 'rk-template-input';
      input.setAttribute('data-property-id', String(propId));
      input.setAttribute('data-property-term', term);
      if (prop.required) input.required = true;
      input.addEventListener('input', function(){ setInvalid(input, false); });
      input.addEventListener('change', function(){ setInvalid(input, false); });

      field.appendChild(label);
      field.appendChild(input);
      templateFieldsGrid.appendChild(field);
    });

    templateFieldsWrap.hidden = templateFieldsGrid.children.length === 0;
    scheduleIdentifierRefresh(true);
  }

  templateSelect.addEventListener('change', function(){
    renderTemplateFields(templateSelect.value);
  });
  classSelect.addEventListener('change', function(){ scheduleIdentifierRefresh(true); });
  ['rk-item-type', 'rk-item-community', 'rk-item-date'].forEach(function(id){
    var input = document.getElementById(id);
    if (!input) return;
    input.addEventListener('input', function(){ scheduleIdentifierRefresh(true); });
    input.addEventListener('change', function(){ scheduleIdentifierRefresh(true); });
  });

  form.addEventListener('submit', function(e){
    e.preventDefault();
    if (!validateForm()) return;
    var fd = new FormData(form);
    var payload = {
      title: String(fd.get('title') || '').trim(),
      identifier: String(fd.get('identifier') || '').trim(),
      item_set_id: String(fd.get('item_set_id') || '').trim(),
      resource_template_id: String(fd.get('resource_template_id') || '').trim(),
      resource_class_id: String(fd.get('resource_class_id') || '').trim(),
      type: String(fd.get('type') || '').trim(),
      community: String(fd.get('community') || '').trim(),
      date: String(fd.get('date') || '').trim(),
      creator: String(fd.get('creator') || '').trim(),
      contributor: String(fd.get('contributor') || '').trim(),
      description: String(fd.get('description') || '').trim(),
      is_public: fd.get('is_public') ? 1 : 0
    };
    var templateValues = [];
    templateFieldsGrid.querySelectorAll('.rk-template-input').forEach(function(input){
      var value = String(input.value || '').trim();
      var propertyId = parseInt(String(input.getAttribute('data-property-id') || '0'), 10);
      var propertyTerm = String(input.getAttribute('data-property-term') || '').trim();
      if (!value || !propertyId || !propertyTerm) return;
      templateValues.push({
        property_id: propertyId,
        term: propertyTerm,
        value: value
      });
    });
    if (templateValues.length) {
      payload.template_values = templateValues;
    }
    fetch(createEndpoint, {
      method:'POST',
      credentials:'same-origin',
      headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce },
      body: JSON.stringify(payload)
    })
    .then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data; return data; }); })
    .then(function(data){
      var item = data.item || {};
      var title = esc(item.title || payload.title || 'Untitled');
      var itemId = String(item.id || '').trim();
      var itemIdentifier = String(item.identifier || itemId || payload.identifier || '').trim();
      var actions = '<button type="button" class="btn btn-primary" data-rk-create-item-close>OK</button>';
      if (item.portal_url) {
        actions = '<a class="btn btn-primary" href="' + esc(item.portal_url) + '">Open Item</a> ' + actions;
      }
      var body = 'Item created: <strong>' + title + '</strong>';
      if (itemIdentifier) {
        body += '<br>Item ID: <strong>' + esc(itemIdentifier) + '</strong>';
      }
      openModal('success', 'Item created', body, actions);
      form.reset();
      clearValidationState();
      renderTemplateFields('');
      scheduleIdentifierRefresh(true);
    })
    .catch(function(err){
      var message = String(err && err.message ? err.message : 'Item creation failed.');
      handleServerRequiredError(message);
      openModal('error', 'Item creation failed', esc(message));
    });
  });

  form.querySelectorAll('input, select, textarea').forEach(function(input){
    input.addEventListener('input', function(){ setInvalid(input, false); });
    input.addEventListener('change', function(){ setInvalid(input, false); });
  });

  scheduleIdentifierRefresh(true);
  loadCollections();
  loadTemplates();
  loadClasses();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
