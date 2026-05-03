<?php
/**
 * Template Name: Staff Settings
 */
get_header();

$can_access_staff = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$default_back_url = home_url('/staff-console/');
$back_url = wp_get_referer();
if (!is_string($back_url) || $back_url === '' || strpos($back_url, home_url('/')) !== 0 || untrailingslashit($back_url) === untrailingslashit(home_url('/staff-settings/'))) {
    $back_url = $default_back_url;
}

if (!$can_access_staff) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

$portal_links = [
    ['label' => 'Staff Console', 'url' => home_url('/staff-console/')],
    ['label' => 'Manage Users', 'url' => home_url('/staff-manage-users/')],
    ['label' => 'Access Requests', 'url' => home_url('/staff-review-access-requests/')],
    ['label' => 'Review Submissions', 'url' => home_url('/staff-review-submissions/')],
    ['label' => 'Archive Review', 'url' => home_url('/staff-archive-review/')],
    ['label' => 'Create Collection', 'url' => home_url('/staff-create-item-set/')],
    ['label' => 'Create Item', 'url' => home_url('/staff-create-item/')],
    ['label' => 'Public Homepage', 'url' => home_url('/')],
];

$managed_catalog = function_exists('ravenkey_managed_link_catalog') ? ravenkey_managed_link_catalog() : [];
$managed_links = function_exists('ravenkey_get_managed_public_links') ? ravenkey_get_managed_public_links() : [];
$managed_suggestions = [];
foreach ($managed_catalog as $managed_key => $managed_config) {
    $managed_suggestions[] = (string) ($managed_config['path'] ?? '/');
}
$managed_suggestions = array_values(array_unique(array_filter($managed_suggestions)));
$is_advanced_admin = function_exists('ravenkey_is_advanced_admin') && ravenkey_is_advanced_admin();
$omeka_base = rtrim((string) get_option('ravenkey_omeka_url', ''), '/');
$rest_nonce = wp_create_nonce('wp_rest');

$archive_links = [
    ['label' => 'Archive Gateway', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/')],
    ['label' => 'Archive Records', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/')],
    ['label' => 'Archive Collections', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/')],
    ['label' => 'Village Directory', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/')],
    ['label' => 'Submit Idea', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/')],
    ['label' => 'Request Access', 'url' => function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/')],
];
$rk_link_about = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('about') : home_url('/about/');
$rk_link_contact = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');

ravenkey_render_staff_workspace_start('staff-settings', 'Settings', 'Configure platform, archive, and access controls from one place.', [
    ['label' => 'Back', 'url' => $back_url, 'primary' => true],
    ['label' => 'Admin', 'url' => home_url('/staff-admin/')],
    ['label' => 'Console', 'url' => home_url('/staff-console/')],
]);
?>
<div class="rkx-settings-shell">
  <aside class="rkx-settings-rail">
    <article class="rkx-staff-panel rkx-settings-panel">
      <p class="rkx-kicker">Sections</p>
      <h3>Jump to a setting group</h3>
      <div class="rkx-settings-nav">
        <a href="#rk-settings-portal">Portal links</a>
        <a href="#rk-settings-archive">Archive links</a>
        <a href="#rk-settings-templates">Template catalog</a>
        <a href="#rk-settings-managed">Managed routes</a>
        <a href="#rk-settings-public">Public checks</a>
        <?php if ($is_advanced_admin): ?>
        <a href="#rk-settings-advanced">Advanced admin</a>
        <?php endif; ?>
      </div>
    </article>
    <article class="rkx-staff-panel rkx-settings-panel">
      <p class="rkx-kicker">Primary</p>
      <h3>Main work areas</h3>
      <div class="rkx-settings-nav rkx-settings-nav-compact">
        <a href="<?php echo esc_url(home_url('/staff-review-access-requests/')); ?>">Access requests</a>
        <a href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage users</a>
        <a href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive review</a>
        <a href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Admin hub</a>
      </div>
    </article>
  </aside>

  <div class="rkx-settings-main">
    <details class="rkx-staff-panel rkx-settings-panel rkx-settings-disclosure" id="rk-settings-portal">
      <summary class="rkx-settings-disclosure-summary">
        <span class="rkx-settings-disclosure-copy">
          <span class="rkx-kicker">Portal</span>
          <span class="rkx-settings-disclosure-title">Portal links</span>
        </span>
        <span class="rkx-settings-disclosure-arrow" aria-hidden="true"></span>
      </summary>
      <div class="rkx-settings-disclosure-body">
        <p class="rkx-page-copy">These pages are what staff use every day.</p>
        <div class="rkx-settings-list">
          <?php foreach ($portal_links as $link): ?>
          <a class="rkx-settings-link" href="<?php echo esc_url((string) $link['url']); ?>">
            <span>
              <strong><?php echo esc_html((string) $link['label']); ?></strong>
              <small>Open this workspace page</small>
            </span>
            <span aria-hidden="true">Open</span>
          </a>
          <?php endforeach; ?>
        </div>
        <div class="rkx-settings-inline-links">
          <a href="<?php echo esc_url($rk_link_about); ?>">About Page</a>
          <a href="<?php echo esc_url($rk_link_contact); ?>">Contact Page</a>
        </div>
      </div>
    </details>

    <details class="rkx-staff-panel rkx-settings-panel rkx-settings-disclosure" id="rk-settings-archive">
      <summary class="rkx-settings-disclosure-summary">
        <span class="rkx-settings-disclosure-copy">
          <span class="rkx-kicker">Archive</span>
          <span class="rkx-settings-disclosure-title">Archive links</span>
        </span>
        <span class="rkx-settings-disclosure-arrow" aria-hidden="true"></span>
      </summary>
      <div class="rkx-settings-disclosure-body">
        <p class="rkx-page-copy">Use these to verify archive-facing surfaces and review tools.</p>
        <div class="rkx-settings-list">
          <?php foreach ($archive_links as $link): ?>
          <a class="rkx-settings-link" href="<?php echo esc_url((string) $link['url']); ?>">
            <span>
              <strong><?php echo esc_html((string) $link['label']); ?></strong>
              <small>Open archive destination</small>
            </span>
            <span aria-hidden="true">Open</span>
          </a>
          <?php endforeach; ?>
        </div>
        <div class="rkx-settings-inline-links">
          <a href="<?php echo esc_url(home_url('/staff-archive-review/')); ?>">Archive Review Queue</a>
          <a href="<?php echo esc_url(home_url('/staff-admin/')); ?>">Back to Staff Admin</a>
        </div>
      </div>
    </details>

    <details class="rkx-staff-panel rkx-settings-panel rkx-settings-disclosure" id="rk-settings-templates">
      <summary class="rkx-settings-disclosure-summary">
        <span class="rkx-settings-disclosure-copy">
          <span class="rkx-kicker">Template Catalog</span>
          <span class="rkx-settings-disclosure-title">Village-pulled resource templates</span>
        </span>
        <span class="rkx-settings-disclosure-arrow" aria-hidden="true"></span>
      </summary>
      <div class="rkx-settings-disclosure-body">
        <p class="rkx-page-copy">Choose which archive templates appear in village item and collection intake. Staff can rename a label here without changing the source template in Omeka.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="contact-form" id="rk-template-catalog-form">
          <input type="hidden" name="action" value="rk_staff_template_catalog_save">
          <?php wp_nonce_field('rk_staff_template_catalog_save', 'rk_staff_template_catalog_nonce'); ?>
          <div class="rk-template-catalog-toolbar">
            <div class="small" id="rk-template-catalog-status">Loading archive templates…</div>
            <button type="button" class="btn btn-ghost" id="rk-template-catalog-reload">Reload archive templates</button>
          </div>
          <div class="rk-template-catalog-create">
            <div class="rk-template-catalog-create-head">
              <div>
                <p class="rkx-kicker">Add to catalog</p>
                <h4>Bring an archive template into intake</h4>
              </div>
              <p class="small">Select a source template from Omeka, stage it here, then save so it appears in village intake.</p>
            </div>
            <div class="form-grid">
              <div class="field">
                <label for="rk-template-catalog-source">Archive template</label>
                <select id="rk-template-catalog-source">
                  <option value="">Select a template</option>
                </select>
              </div>
              <div class="field">
                <label for="rk-template-catalog-new-label">Catalog label</label>
                <input id="rk-template-catalog-new-label" type="text" placeholder="Use archive label">
              </div>
              <div class="field">
                <label for="rk-template-catalog-new-notes">Notes</label>
                <input id="rk-template-catalog-new-notes" type="text" placeholder="Optional note for staff">
              </div>
            </div>
            <div class="rk-template-catalog-flags">
              <label><input id="rk-template-catalog-new-items" type="checkbox" checked> Items</label>
              <label><input id="rk-template-catalog-new-collections" type="checkbox" checked> Collections</label>
              <label><input id="rk-template-catalog-new-enabled" type="checkbox" checked> Enabled</label>
            </div>
            <div class="cta-row">
              <button type="button" class="btn btn-ghost" id="rk-template-catalog-add">Add to catalog</button>
            </div>
          </div>
          <div id="rk-template-catalog-root" data-endpoint="<?php echo esc_attr(rest_url('ravenkey/v1/staff/archive-resource-templates?context=management')); ?>" data-nonce="<?php echo esc_attr($rest_nonce); ?>"></div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Save Template Catalog</button>
          </div>
        </form>
      </div>
    </details>

    <details class="rkx-staff-panel rkx-settings-panel rkx-settings-disclosure" id="rk-settings-managed">
      <summary class="rkx-settings-disclosure-summary">
        <span class="rkx-settings-disclosure-copy">
          <span class="rkx-kicker">Managed Links</span>
          <span class="rkx-settings-disclosure-title">Public route destinations</span>
        </span>
        <span class="rkx-settings-disclosure-arrow" aria-hidden="true"></span>
      </summary>
      <div class="rkx-settings-disclosure-body">
        <p class="rkx-page-copy">Use internal paths only. Direct links to WordPress admin and external Omeka hosts are blocked for standard staff workflows.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="contact-form">
          <input type="hidden" name="action" value="rk_staff_managed_links_save">
          <?php wp_nonce_field('rk_staff_managed_links_save', 'rk_staff_managed_links_nonce'); ?>
          <datalist id="rk-managed-link-suggestions">
            <?php foreach ($managed_suggestions as $suggestion): ?>
            <option value="<?php echo esc_attr($suggestion); ?>"></option>
            <?php endforeach; ?>
          </datalist>
          <div class="form-grid">
            <?php foreach ($managed_catalog as $managed_key => $managed_config): ?>
            <div class="field">
              <label for="rk-managed-link-<?php echo esc_attr($managed_key); ?>"><?php echo esc_html((string) ($managed_config['label'] ?? $managed_key)); ?></label>
              <input id="rk-managed-link-<?php echo esc_attr($managed_key); ?>" name="managed_links[<?php echo esc_attr($managed_key); ?>]" type="text" list="rk-managed-link-suggestions" value="<?php echo esc_attr((string) ($managed_links[$managed_key] ?? $managed_config['path'] ?? '/')); ?>" pattern="^\/.*" required>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary">Save Managed Links</button>
          </div>
        </form>
      </div>
    </details>

    <article class="rkx-staff-panel rkx-settings-panel" id="rk-settings-public">
      <p class="rkx-kicker">Public Surface</p>
      <h2>External experience checks</h2>
      <p class="rkx-page-copy">These are the live pages staff should use to verify the public experience.</p>
      <div class="rkx-settings-list">
        <a class="rkx-settings-link" href="<?php echo esc_url(home_url('/')); ?>">
          <span><strong>Homepage</strong><small>Open the public entry page</small></span>
          <span aria-hidden="true">Open</span>
        </a>
        <a class="rkx-settings-link" href="<?php echo esc_url($rk_link_about); ?>">
          <span><strong>About</strong><small>Open the public about page</small></span>
          <span aria-hidden="true">Open</span>
        </a>
        <a class="rkx-settings-link" href="<?php echo esc_url($rk_link_contact); ?>">
          <span><strong>Contact</strong><small>Open the public contact page</small></span>
          <span aria-hidden="true">Open</span>
        </a>
        <a class="rkx-settings-link" href="<?php echo esc_url($rk_link_archive_gateway); ?>">
          <span><strong>Archive Gateway</strong><small>Open the archive entry page</small></span>
          <span aria-hidden="true">Open</span>
        </a>
      </div>
    </article>

    <?php if ($is_advanced_admin): ?>
    <article class="rkx-staff-panel rkx-settings-panel" id="rk-settings-advanced">
      <p class="rkx-kicker">Advanced Admin</p>
      <h2>Restricted destinations</h2>
      <p class="rkx-page-copy">These routes are hidden from standard staff and should only be used for platform maintenance.</p>
      <div class="rkx-settings-inline-links">
        <a href="<?php echo esc_url(admin_url()); ?>" target="_blank" rel="noopener noreferrer">WordPress Admin</a>
        <?php if ($omeka_base !== ''): ?>
        <a href="<?php echo esc_url($omeka_base); ?>" target="_blank" rel="noopener noreferrer">Omeka Admin/Base</a>
        <?php endif; ?>
      </div>
    </article>
    <?php endif; ?>
  </div>
</div>
<script>
(function(){
  var root = document.getElementById('rk-template-catalog-root');
  var status = document.getElementById('rk-template-catalog-status');
  var reloadBtn = document.getElementById('rk-template-catalog-reload');
  var sourceSelect = document.getElementById('rk-template-catalog-source');
  var addBtn = document.getElementById('rk-template-catalog-add');
  var newLabelInput = document.getElementById('rk-template-catalog-new-label');
  var newNotesInput = document.getElementById('rk-template-catalog-new-notes');
  var newItemsInput = document.getElementById('rk-template-catalog-new-items');
  var newCollectionsInput = document.getElementById('rk-template-catalog-new-collections');
  var newEnabledInput = document.getElementById('rk-template-catalog-new-enabled');
  if (!root || !status) return;
  var endpoint = String(root.getAttribute('data-endpoint') || '');
  var nonce = String(root.getAttribute('data-nonce') || '');
  var form = document.getElementById('rk-template-catalog-form');
  var catalogedBody = null;
  var allTemplates = [];
  var promotedTemplateIds = {};
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
  function setStatus(text, ok){ status.textContent = text; status.style.color = ok ? 'var(--rkx-success)' : 'var(--rkx-ink-soft)'; }
  function makeInput(name, value, placeholder){ var input = document.createElement('input'); input.type = 'text'; input.name = name; input.value = String(value || ''); input.placeholder = placeholder || ''; return input; }
  function makeCheckbox(name, checked, labelText){ var label = document.createElement('label'); label.className = 'rk-template-catalog-check'; var input = document.createElement('input'); input.type = 'checkbox'; input.name = name; input.value = '1'; input.checked = !!checked; label.appendChild(input); label.appendChild(document.createTextNode(' ' + labelText)); return label; }
  function makeCatalogRow(template, includeAction){
    var templateId = String(template.id || '');
    var archiveLabel = String(template.label || 'Template');
    var catalogLabel = String(template.catalog_label || '');
    var enabled = !!template.catalog_enabled;
    var items = template.catalog_items !== false;
    var collections = template.catalog_collections !== false;
    var exists = !!template.catalog_exists;
    var row = document.createElement('tr');
    row.setAttribute('data-template-id', templateId);
    row.innerHTML = ''
      + '<td><strong>' + esc(templateId) + '</strong><input type="hidden" name="template_catalog[' + esc(templateId) + '][id]" value="' + esc(templateId) + '"></td>'
      + '<td>' + esc(archiveLabel) + '</td>'
      + '<td></td>'
      + '<td></td>'
      + '<td></td>'
      + '<td></td>'
      + (includeAction ? '<td></td>' : '');
    var cells = row.querySelectorAll('td');
    cells[2].appendChild(makeInput('template_catalog[' + templateId + '][label]', catalogLabel || archiveLabel, archiveLabel));
    cells[3].appendChild(makeCheckbox('template_catalog[' + templateId + '][items]', items || !exists, 'Items'));
    cells[4].appendChild(makeCheckbox('template_catalog[' + templateId + '][collections]', collections || !exists, 'Collections'));
    cells[5].appendChild(makeCheckbox('template_catalog[' + templateId + '][enabled]', enabled || !exists, 'Enabled'));
    if (includeAction) {
      var actionCell = cells[6];
      if (exists) {
        actionCell.innerHTML = '<span class="small">In catalog</span>';
      } else {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-ghost';
        button.textContent = 'Add to catalog';
        button.addEventListener('click', function(){ promoteTemplate(template); });
        actionCell.appendChild(button);
      }
    }
    return row;
  }
  function syncSourceDefaults(){
    if (!sourceSelect) return;
    var templateId = String(sourceSelect.value || '');
    var selected = null;
    for (var i = 0; i < allTemplates.length; i += 1) {
      if (String(allTemplates[i].id || '') === templateId) {
        selected = allTemplates[i];
        break;
      }
    }
    if (selected && newLabelInput && !String(newLabelInput.value || '').trim()) {
      newLabelInput.value = String(selected.label || '');
    }
    if (selected) {
      setStatus('Ready to add "' + String(selected.label || 'Template') + '".', true);
    }
  }
  function promoteTemplate(template){
    if (!template || !template.id) return;
    var templateId = String(template.id);
    if (promotedTemplateIds[templateId]) {
      var existing = root.querySelector('tr[data-template-id="' + templateId.replace(/"/g, '\\"') + '"]');
      if (existing) {
        existing.scrollIntoView({ block: 'center', behavior: 'smooth' });
      }
      setStatus('That template is already staged in the catalog.', true);
      return;
    }
    if (!catalogedBody) return;
    var staged = {
      id: template.id,
      label: template.label,
      catalog_label: (newLabelInput && String(newLabelInput.value || '').trim()) || String(template.label || 'Template'),
      catalog_enabled: newEnabledInput ? !!newEnabledInput.checked : true,
      catalog_items: newItemsInput ? !!newItemsInput.checked : true,
      catalog_collections: newCollectionsInput ? !!newCollectionsInput.checked : true,
      catalog_notes: newNotesInput ? String(newNotesInput.value || '') : '',
      catalog_exists: true
    };
    catalogedBody.appendChild(makeCatalogRow(staged, false));
    promotedTemplateIds[templateId] = true;
    setStatus('Template staged in the catalog. Save Template Catalog to apply it.', true);
    var row = root.querySelector('tr[data-template-id="' + templateId.replace(/"/g, '\\"') + '"]');
    if (row) {
      row.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
  }
  function renderTable(templates){
    root.innerHTML = '';
    catalogedBody = null;
    promotedTemplateIds = {};
    allTemplates = Array.isArray(templates) ? templates.slice() : [];
    if (!allTemplates.length) {
      root.innerHTML = '<p class="small">No archive templates were returned. The villages will fall back to the live archive list until a catalog is saved.</p>';
      setStatus('No archive templates found.', false);
      return;
    }

    var cataloged = [];
    var available = [];
    allTemplates.forEach(function(template){
      if (template && template.catalog_exists) {
        cataloged.push(template);
      } else {
        available.push(template);
      }
    });

    if (sourceSelect) {
      sourceSelect.innerHTML = '<option value="">Select a template</option>';
      available.forEach(function(template){
        var option = document.createElement('option');
        option.value = String(template.id || '');
        option.textContent = String(template.label || 'Template');
        sourceSelect.appendChild(option);
      });
    }

    var catalogedWrap = document.createElement('section');
    catalogedWrap.className = 'rk-template-catalog-group';
    catalogedWrap.innerHTML = '<h4>Cataloged templates</h4><p class="small">These are already staged for village intake.</p>';
    var catalogedTable = document.createElement('table');
    catalogedTable.className = 'rkx-table rk-template-catalog-table';
    catalogedTable.innerHTML = '<thead><tr><th>ID</th><th>Archive label</th><th>Catalog label</th><th>Item</th><th>Collection</th><th>Enabled</th></tr></thead>';
    catalogedBody = document.createElement('tbody');
    cataloged.forEach(function(template){ catalogedBody.appendChild(makeCatalogRow(template, false)); });
    catalogedTable.appendChild(catalogedBody);
    catalogedWrap.appendChild(catalogedTable);
    root.appendChild(catalogedWrap);

    var availableWrap = document.createElement('section');
    availableWrap.className = 'rk-template-catalog-group';
    availableWrap.innerHTML = '<h4>Available archive templates</h4><p class="small">These exist in Omeka but are not yet added to the intake catalog.</p>';
    var availableTable = document.createElement('table');
    availableTable.className = 'rkx-table rk-template-catalog-table';
    availableTable.innerHTML = '<thead><tr><th>ID</th><th>Archive label</th><th>Preview</th><th>Action</th></tr></thead>';
    var availableBody = document.createElement('tbody');
    available.forEach(function(template){
      var templateId = String(template.id || '');
      var row = document.createElement('tr');
      row.innerHTML = ''
        + '<td><strong>' + esc(templateId) + '</strong></td>'
        + '<td>' + esc(String(template.label || 'Template')) + '</td>'
        + '<td><span class="small">Will be staged with default intake settings</span></td>'
        + '<td></td>';
      var actionCell = row.querySelectorAll('td')[3];
      var button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn btn-ghost';
      button.textContent = 'Add to catalog';
      button.addEventListener('click', function(){ promoteTemplate(template); });
      actionCell.appendChild(button);
      availableBody.appendChild(row);
    });
    availableTable.appendChild(availableBody);
    availableWrap.appendChild(availableTable);
    root.appendChild(availableWrap);

    setStatus('Archive templates loaded. Add any available template into the catalog below.', true);
  }
  function loadTemplates(){
    setStatus('Loading archive templates…', false);
    fetch(endpoint, { credentials:'same-origin', headers:{ 'X-WP-Nonce': nonce } }).then(function(r){ return r.json().then(function(data){ if(!r.ok) throw data || { message: 'Could not load templates.' }; return data; }); }).then(function(data){
      renderTable(Array.isArray(data && data.resource_templates) ? data.resource_templates : []);
    }).catch(function(error){
      root.innerHTML = '<p class="small">Could not load the archive template list right now.</p>';
      setStatus((error && error.message) ? String(error.message) : 'Template load failed.', false);
    });
  }
  if (reloadBtn) reloadBtn.addEventListener('click', loadTemplates);
  if (sourceSelect) sourceSelect.addEventListener('change', syncSourceDefaults);
  if (addBtn) addBtn.addEventListener('click', function(){
    var templateId = String(sourceSelect && sourceSelect.value ? sourceSelect.value : '');
    if (!templateId) {
      setStatus('Pick a template to add first.', false);
      return;
    }
    for (var i = 0; i < allTemplates.length; i += 1) {
      if (String(allTemplates[i].id || '') === templateId) {
        promoteTemplate(allTemplates[i]);
        return;
      }
    }
    setStatus('That template could not be found. Reload the list and try again.', false);
  });
  if (form) form.addEventListener('submit', function(){ setStatus('Saving template catalog…', false); });
  loadTemplates();
})();
</script>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
