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
      <p>Create Omeka items from the portal.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <?php if (!$can_access): ?>
      <div class="card"><p>Staff access required.</p></div>
      <?php else: ?>
      <div class="card rk-staff-shell">
        <div class="rk-staff-shell-head">
          <h3>New item</h3>
          <p>Portal -> Omeka API</p>
        </div>
        <form id="rk-create-item-form" class="contact-form">
          <div class="form-grid">
            <div class="field field-full">
              <label for="rk-item-title">Title <span aria-hidden="true">*</span></label>
              <input id="rk-item-title" name="title" type="text" required>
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
            <div class="field">
              <label for="rk-item-class-id">Resource class</label>
              <select id="rk-item-class-id" name="resource_class_id">
                <option value="">No class</option>
              </select>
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
        <div id="rk-create-item-feedback" class="rk-staff-card" hidden></div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php if ($can_access): ?>
<script>
(function(){
  var form = document.getElementById('rk-create-item-form');
  var feedback = document.getElementById('rk-create-item-feedback');
  var itemSetSelect = document.getElementById('rk-item-set-id');
  var templateSelect = document.getElementById('rk-item-template-id');
  var classSelect = document.getElementById('rk-item-class-id');
  if (!form || !feedback || !itemSetSelect || !templateSelect || !classSelect) return;
  var itemSetsEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-item-sets')); ?>;
  var templatesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-templates')); ?>;
  var classesEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-resource-classes')); ?>;
  var createEndpoint = <?php echo json_encode(rest_url('ravenkey/v1/staff/archive-items')); ?>;
  var nonce = <?php echo json_encode($rest_nonce); ?>;
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }

  function loadCollections(){
    fetch(itemSetsEndpoint, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('load_failed'); return r.json(); })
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
      .catch(function(){});
  }

  function loadTemplates(){
    fetch(templatesEndpoint, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('load_failed'); return r.json(); })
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

  function loadClasses(){
    fetch(classesEndpoint, { credentials:'same-origin' })
      .then(function(r){ if(!r.ok) throw new Error('load_failed'); return r.json(); })
      .then(function(data){
        var classes = (data && data.resource_classes) ? data.resource_classes : [];
        classes.forEach(function(c){
          if (!c.id) return;
          var opt = document.createElement('option');
          opt.value = String(c.id);
          opt.textContent = c.label ? (c.label + ' (' + (c.term || 'class') + ')') : ('Class #' + c.id);
          classSelect.appendChild(opt);
        });
      })
      .catch(function(){});
  }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    var fd = new FormData(form);
    var payload = {
      title: String(fd.get('title') || '').trim(),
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
    fetch(createEndpoint, {
      method:'POST',
      credentials:'same-origin',
      headers:{ 'Content-Type':'application/json', 'X-WP-Nonce': nonce },
      body: JSON.stringify(payload)
    })
    .then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data; return data; }); })
    .then(function(data){
      var item = data.item || {};
      feedback.hidden = false;
      feedback.innerHTML = '<p><strong>Item created:</strong> ' + esc(item.title || payload.title) + '</p>' +
        (item.portal_url ? '<p><a class="btn btn-ghost" href="' + esc(item.portal_url) + '">Open Item</a></p>' : '');
      form.reset();
    })
    .catch(function(err){
      feedback.hidden = false;
      feedback.innerHTML = '<p><strong>Error:</strong> ' + esc(err && err.message ? err.message : 'Item creation failed.') + '</p>';
    });
  });

  loadCollections();
  loadTemplates();
  loadClasses();
})();
</script>
<?php endif; ?>
<?php get_footer(); ?>
