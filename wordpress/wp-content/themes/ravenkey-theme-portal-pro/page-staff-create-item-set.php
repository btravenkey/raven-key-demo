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
        <div id="rk-create-item-set-feedback" class="rk-staff-card" hidden></div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php if ($can_access): ?>
<script>
(function(){
  var form = document.getElementById('rk-create-item-set-form');
  var feedback = document.getElementById('rk-create-item-set-feedback');
  var templateSelect = document.getElementById('rk-item-set-template');
  if (!form || !feedback || !templateSelect) return;
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-templates')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }

  function loadTemplates(){
    fetch(templatesEndpoint, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('templates_failed'); return r.json(); })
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
      .catch(function(){});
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
      feedback.hidden = false;
      feedback.innerHTML = '<p><strong>Collection created:</strong> ' + esc(itemSet.title || payload.title) + '</p>' +
        (itemSet.portal_url ? '<p><a class="btn btn-ghost" href="' + esc(itemSet.portal_url) + '">Open Collection</a></p>' : '');
      form.reset();
    })
    .catch(function(err){
      feedback.hidden = false;
      feedback.innerHTML = '<p><strong>Error:</strong> ' + esc(err && err.message ? err.message : 'Collection creation failed.') + '</p>';
    });
  });

  loadTemplates();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
