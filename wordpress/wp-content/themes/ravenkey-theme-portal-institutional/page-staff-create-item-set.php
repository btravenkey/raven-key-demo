<?php
/* Template Name: Staff Create Item Set */
get_header();
$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rest_nonce = wp_create_nonce('wp_rest');
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Staff Workflow</span>
      <h1>Create archive collection</h1>
      <p>Create Omeka item sets from the portal.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>Staff access required.</p></div>
      <?php else: ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>New collection</h3>
          <p>Portal -> Omeka API</p>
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
              <label for="rk-item-set-template">Resource template</label>
              <select id="rk-item-set-template" name="resource_template_id">
                <option value="">No template</option>
              </select>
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
      </div>
      <div class="rk-feedback-modal" id="rk-create-item-set-modal" data-rk-create-item-set-modal hidden>
        <div class="rk-feedback-backdrop" data-rk-create-item-set-close></div>
        <div class="rk-feedback-dialog rk-feedback-success" id="rk-create-item-set-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-create-item-set-modal-title">
          <button class="rk-feedback-close" id="rk-create-item-set-close-x" type="button" aria-label="Close message" data-rk-create-item-set-close>&times;</button>
          <h2 id="rk-create-item-set-modal-title">Collection created</h2>
          <p id="rk-create-item-set-modal-body"></p>
          <div class="cta-row" id="rk-create-item-set-modal-actions"></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php if ($can_access): ?>
<script>
(function(){
  var form = document.getElementById('rk-create-item-set-form');
  var templateSelect = document.getElementById('rk-item-set-template');
  var modal = document.getElementById('rk-create-item-set-modal');
  var modalDialog = document.getElementById('rk-create-item-set-dialog');
  var closeX = document.getElementById('rk-create-item-set-close-x');
  var modalTitle = document.getElementById('rk-create-item-set-modal-title');
  var modalBody = document.getElementById('rk-create-item-set-modal-body');
  var modalActions = document.getElementById('rk-create-item-set-modal-actions');
  if (!form || !templateSelect || !modal || !modalDialog || !modalTitle || !modalBody || !modalActions) return;
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-templates')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
  function openModal(kind, title, bodyHtml, actionsHtml){
    modalDialog.classList.remove('rk-feedback-success', 'rk-feedback-error');
    modalDialog.classList.add(kind === 'error' ? 'rk-feedback-error' : 'rk-feedback-success');
    modalTitle.textContent = title;
    modalBody.innerHTML = bodyHtml;
    modalActions.innerHTML = actionsHtml || '<button type="button" class="btn btn-primary" data-rk-create-item-set-close>OK</button>';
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
  modal.querySelectorAll('[data-rk-create-item-set-close]').forEach(function(el){
    el.addEventListener('click', closeModal);
  });
  if (closeX) closeX.addEventListener('click', closeModal);
  modal.addEventListener('click', function(e){
    var target = e.target;
    if (target instanceof Element && target.closest('[data-rk-create-item-set-close]')) {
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
          var opt = document.createElement('option');
          opt.value = String(t.id);
          opt.textContent = t.label ? (t.label + ' (#' + t.id + ')') : ('Template #' + t.id);
          templateSelect.appendChild(opt);
        });
      })
      .catch(function(err){
        console.warn('Templates unavailable', err && err.message ? err.message : err);
      });
  }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    var fd = new FormData(form);
    var payload = {
      title: String(fd.get('title') || '').trim(),
      community: String(fd.get('community') || '').trim(),
      description: String(fd.get('description') || '').trim(),
      resource_template_id: String(fd.get('resource_template_id') || '').trim(),
      is_public: fd.get('is_public') ? 1 : 0
    };
    fetch(endpoint, {
      method:'POST',
      credentials:'same-origin',
      headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce },
      body: JSON.stringify(payload)
    })
    .then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data; return data; }); })
    .then(function(data){
      var itemSet = data.item_set || {};
      var title = esc(itemSet.title || payload.title || 'Untitled Collection');
      var actions = '<button type="button" class="btn btn-primary" data-rk-create-item-set-close>OK</button>';
      if (itemSet.portal_url) {
        actions = '<a class="btn btn-primary" href="' + esc(itemSet.portal_url) + '">Open Collection</a> ' + actions;
      }
      openModal('success', 'Collection created', 'Collection created: <strong>' + title + '</strong>', actions);
      form.reset();
    })
    .catch(function(err){
      openModal('error', 'Collection creation failed', esc(err && err.message ? err.message : 'Collection creation failed.'));
    });
  });

  loadTemplates();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
