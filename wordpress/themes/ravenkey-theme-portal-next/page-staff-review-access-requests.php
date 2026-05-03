<?php
/* Template Name: Staff Review Access Requests */
get_header();

$can_access = function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$request_type = function_exists('ravenkey_account_request_cpt') ? ravenkey_account_request_cpt() : 'rk_account_request';
$meta = function_exists('ravenkey_account_request_meta_map') ? ravenkey_account_request_meta_map() : [];
$statuses = function_exists('ravenkey_account_request_statuses') ? ravenkey_account_request_statuses() : [];
$roles = function_exists('ravenkey_account_request_roles') ? ravenkey_account_request_roles() : [];
$login_methods = function_exists('ravenkey_account_request_login_methods') ? ravenkey_account_request_login_methods() : [];
$include_resolved = !empty($_GET['include_resolved']);
$queue_statuses = $include_resolved ? array_keys($statuses) : ['pending_review', 'needs_followup'];

$rows = [];
if ($can_access) {
    $q = new WP_Query([
        'post_type' => $request_type,
        'post_status' => $queue_statuses,
        'posts_per_page' => 100,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    $rows = $q->posts;
}

if (!$can_access) {
    ravenkey_render_staff_access_gate();
    get_footer();
    return;
}

$status_counts = array_fill_keys(array_keys($statuses), 0);
foreach ($rows as $row) {
    if (isset($status_counts[(string) $row->post_status])) {
        $status_counts[(string) $row->post_status]++;
    }
}
$pending_count = (int) ($status_counts['pending_review'] ?? 0);
$followup_count = (int) ($status_counts['needs_followup'] ?? 0);

ravenkey_render_staff_workspace_start('staff-review-access-requests', 'Review Access Requests', 'Provisioning and membership review in a tighter queue surface.', [
    ['label' => $include_resolved ? 'Show Active Queue' : 'Show Resolved', 'url' => $include_resolved ? home_url('/staff-review-access-requests/') : add_query_arg('include_resolved', '1', home_url('/staff-review-access-requests/')), 'primary' => true],
    ['label' => 'Manage Users', 'url' => home_url('/staff-manage-users/')],
    ['label' => 'Settings', 'url' => home_url('/staff-settings/')],
]);
?>
<div class="rkx-staff-summary-grid">
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Current View</p>
    <h2><?php echo esc_html((string) count($rows)); ?></h2>
    <p class="rkx-page-copy"><?php echo $include_resolved ? 'Resolved and historical requests.' : 'Pending and follow-up requests.'; ?></p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Pending</p>
    <h2><?php echo esc_html((string) $pending_count); ?></h2>
    <p class="rkx-page-copy">New requests ready for review.</p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Follow-Up</p>
    <h2><?php echo esc_html((string) $followup_count); ?></h2>
    <p class="rkx-page-copy">Requests waiting on clarification.</p>
  </article>
</div>
<section class="rkx-staff-panel" id="rk-access-queue">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Membership Queue</p>
      <h2>Access request directory</h2>
    </div>
  </div>
  <?php if (empty($rows)): ?>
  <p class="rkx-page-copy"><?php echo $include_resolved ? 'No access requests found for this view.' : 'Queue is clear. No pending or follow-up access requests.'; ?></p>
<?php else: ?>
  <div class="rkx-access-workspace">
    <div class="rkx-access-queue-column">
      <div class="rkx-user-bulk-toolbar">
      <div class="rkx-user-grid-controls" aria-label="Access request table controls">
        <label class="rkx-user-grid-search">
          <span class="rk-staff-label">Search requests</span>
          <input type="search" id="rk-access-search" autocomplete="off" placeholder="Name, email, organization, reason">
        </label>
        <label>
          <span class="rk-staff-label">Status</span>
          <select id="rk-access-status-filter" class="rk-select">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $slug => $label): ?>
            <option value="<?php echo esc_attr((string) $slug); ?>"><?php echo esc_html((string) $label); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          <span class="rk-staff-label">Rows</span>
          <select id="rk-access-page-size" class="rk-select">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
          </select>
        </label>
      </div>
      <table class="rkx-users-grid-table rkx-access-grid-table" aria-label="Access request directory table">
        <thead>
          <tr>
            <th><button type="button" class="rkx-sort-btn is-active" data-rk-access-sort="created" aria-sort="descending">Submitted</button></th>
            <th><button type="button" class="rkx-sort-btn" data-rk-access-sort="name">Requester</button></th>
            <th><button type="button" class="rkx-sort-btn" data-rk-access-sort="role">Access</button></th>
            <th><button type="button" class="rkx-sort-btn" data-rk-access-sort="status">Status</button></th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
          <?php
            $request_id = (int) $row->ID;
            $name = (string) get_post_meta($request_id, $meta['name'] ?? '', true);
            $email = (string) get_post_meta($request_id, $meta['email'] ?? '', true);
            $phone = (string) get_post_meta($request_id, $meta['phone'] ?? '', true);
            $organization = (string) get_post_meta($request_id, $meta['organization'] ?? '', true);
            $village_name = (string) get_post_meta($request_id, $meta['village_name'] ?? '', true);
            $requested_role = (string) get_post_meta($request_id, $meta['requested_role'] ?? '', true);
            $login_method = (string) get_post_meta($request_id, $meta['login_method'] ?? '', true);
            $reason = (string) get_post_meta($request_id, $meta['reason'] ?? '', true);
            $review_notes = (string) get_post_meta($request_id, $meta['review_notes'] ?? '', true);
            $provision_status = (string) get_post_meta($request_id, $meta['provision_status'] ?? '', true);
            $display_name = $name !== '' ? $name : ($row->post_title ?: 'Unnamed request');
            $status_slug = (string) $row->post_status;
            $status_label = (string) ($statuses[$status_slug] ?? $status_slug);
            $role_label = (string) ($roles[$requested_role] ?? $requested_role);
            $login_label = (string) ($login_methods[$login_method] ?? $login_method);
            $created = get_the_date('Y-m-d', $request_id);
            $search_index = strtolower(trim(implode(' ', [$display_name, $email, $phone, $organization, $village_name, $role_label, $login_label, $reason, $status_label])));
          ?>
          <tr class="rkx-access-row" data-request-id="<?php echo esc_attr((string) $request_id); ?>" data-name="<?php echo esc_attr($display_name); ?>" data-email="<?php echo esc_attr($email); ?>" data-phone="<?php echo esc_attr($phone); ?>" data-organization="<?php echo esc_attr($organization); ?>" data-village-name="<?php echo esc_attr($village_name); ?>" data-role="<?php echo esc_attr($requested_role); ?>" data-role-label="<?php echo esc_attr($role_label); ?>" data-login-method="<?php echo esc_attr($login_method); ?>" data-login-label="<?php echo esc_attr($login_label); ?>" data-status="<?php echo esc_attr($status_slug); ?>" data-status-label="<?php echo esc_attr($status_label); ?>" data-created="<?php echo esc_attr($created); ?>" data-reason="<?php echo esc_attr($reason); ?>" data-review-notes="<?php echo esc_attr($review_notes); ?>" data-provision-status="<?php echo esc_attr($provision_status); ?>" data-search="<?php echo esc_attr($search_index); ?>">
            <td><strong><?php echo esc_html($created); ?></strong><br><span class="small">ID <?php echo esc_html((string) $request_id); ?></span></td>
            <td>
              <strong><?php echo esc_html($display_name); ?></strong><br>
              <span class="small"><?php echo esc_html($email); ?><?php echo $organization !== '' ? ' · ' . esc_html($organization) : ''; ?></span>
            </td>
            <td><span class="rk-status-pill"><?php echo esc_html($role_label !== '' ? $role_label : 'Portal access'); ?></span></td>
            <td><span class="rk-status-pill rk-status-<?php echo esc_attr(str_replace('_', '-', $status_slug)); ?>"><?php echo esc_html($status_label); ?></span></td>
            <td>
              <div class="rkx-row-actions">
                <button type="button" class="btn btn-ghost rkx-access-select-btn">Review</button>
                <details class="rkx-quick-menu">
                  <summary aria-label="Open quick actions">⋯</summary>
                  <div class="rkx-quick-menu-panel">
                    <button type="button" data-rk-access-action="open">Open review</button>
                    <button type="button" data-rk-access-action="pending_review">Mark pending</button>
                    <button type="button" data-rk-access-action="needs_followup">Needs follow-up</button>
                    <button type="button" data-rk-access-action="approved">Approve</button>
                    <button type="button" data-rk-access-action="rejected">Reject</button>
                  </div>
                </details>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="rkx-user-grid-footer">
        <span class="small" id="rk-access-grid-status"></span>
        <div class="rkx-pagination-controls">
          <button type="button" class="btn btn-ghost" id="rk-access-prev-page">Previous</button>
          <button type="button" class="btn btn-ghost" id="rk-access-next-page">Next</button>
        </div>
      </div>
      </div>
    </div>
    <aside class="rkx-access-editor-column">
      <section class="rkx-access-editor-shell is-collapsed" id="rk-access-editor" aria-expanded="false">
        <div class="rk-staff-shell-head">
          <div>
            <p class="rkx-kicker">Selected Request</p>
            <h2>Review access request</h2>
            <p class="rkx-page-copy" id="rk-access-editor-hint">Select a request from the table above to review.</p>
          </div>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card rkx-access-editor-form">
          <input type="hidden" name="action" value="rk_staff_access_update">
          <input type="hidden" name="request_id" id="rk-access-request-id" value="">
          <input type="hidden" name="redirect_to" value="<?php echo esc_url($include_resolved ? add_query_arg('include_resolved', '1', home_url('/staff-review-access-requests/')) : home_url('/staff-review-access-requests/')); ?>">
          <?php wp_nonce_field('rk_staff_access_update', 'rk_staff_access_nonce'); ?>
          <div class="rkx-access-review-grid">
            <article class="rkx-access-review-summary">
              <p class="rkx-kicker">Requester</p>
              <h3 id="rk-access-review-name">No request selected</h3>
              <p class="rkx-page-copy" id="rk-access-review-email"></p>
              <div class="rkx-record-meta-grid">
                <div class="rkx-record-meta-pill"><span>Organization</span><strong id="rk-access-review-org">-</strong></div>
                <div class="rkx-record-meta-pill"><span>Village</span><strong id="rk-access-review-village">-</strong></div>
                <div class="rkx-record-meta-pill"><span>Phone</span><strong id="rk-access-review-phone">-</strong></div>
                <div class="rkx-record-meta-pill"><span>Requested Access</span><strong id="rk-access-review-role">-</strong></div>
                <div class="rkx-record-meta-pill"><span>Login</span><strong id="rk-access-review-login">-</strong></div>
                <div class="rkx-record-meta-pill"><span>Provisioning</span><strong id="rk-access-review-provision">-</strong></div>
              </div>
            </article>
            <article class="rkx-access-review-reason">
              <p class="rkx-kicker">Reason</p>
              <p id="rk-access-review-reason">Select a request to view the applicant context.</p>
            </article>
          </div>
          <div class="form-grid">
            <div class="field">
              <label class="rk-staff-label" for="rk-access-status">Status</label>
              <select class="rk-select" name="request_status" id="rk-access-status">
                <?php foreach ($statuses as $slug => $label): ?>
                <option value="<?php echo esc_attr((string) $slug); ?>"><?php echo esc_html((string) $label); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field field-full">
              <label class="rk-staff-label" for="rk-access-review-notes">Review notes</label>
              <textarea id="rk-access-review-notes" name="review_notes" rows="5" placeholder="Internal notes for this access request"></textarea>
            </div>
          </div>
          <div class="cta-row">
            <button type="submit" class="btn btn-primary" id="rk-access-submit" disabled>Save Request</button>
            <button type="button" class="btn btn-ghost" data-rk-access-status="approved">Approve</button>
            <button type="button" class="btn btn-ghost" data-rk-access-status="needs_followup">Needs Follow-Up</button>
            <button type="button" class="btn btn-ghost" data-rk-access-status="rejected">Reject</button>
          </div>
        </form>
      </section>
    </aside>
  </div>
  <?php endif; ?>
</section>
<script>
(function(){
  var rows = Array.prototype.slice.call(document.querySelectorAll('.rkx-access-row'));
  var editor = document.getElementById('rk-access-editor');
  var hint = document.getElementById('rk-access-editor-hint');
  var submit = document.getElementById('rk-access-submit');
  var requestId = document.getElementById('rk-access-request-id');
  var statusControl = document.getElementById('rk-access-status');
  var notesControl = document.getElementById('rk-access-review-notes');
  var search = document.getElementById('rk-access-search');
  var statusFilter = document.getElementById('rk-access-status-filter');
  var pageSizeControl = document.getElementById('rk-access-page-size');
  var gridStatus = document.getElementById('rk-access-grid-status');
  var prevPage = document.getElementById('rk-access-prev-page');
  var nextPage = document.getElementById('rk-access-next-page');
  var sortButtons = Array.prototype.slice.call(document.querySelectorAll('[data-rk-access-sort]'));
  var selectedRow = null;
  var page = 1;
  var sortKey = 'created';
  var sortDir = 'desc';

  var fields = {
    name: document.getElementById('rk-access-review-name'),
    email: document.getElementById('rk-access-review-email'),
    org: document.getElementById('rk-access-review-org'),
    village: document.getElementById('rk-access-review-village'),
    phone: document.getElementById('rk-access-review-phone'),
    role: document.getElementById('rk-access-review-role'),
    login: document.getElementById('rk-access-review-login'),
    provision: document.getElementById('rk-access-review-provision'),
    reason: document.getElementById('rk-access-review-reason')
  };

  function getPageSize(){
    return parseInt(pageSizeControl && pageSizeControl.value ? pageSizeControl.value : '25', 10) || 25;
  }
  function rowValue(row, key){
    if (key === 'name') return (row.getAttribute('data-name') || '').toLowerCase();
    if (key === 'role') return (row.getAttribute('data-role-label') || '').toLowerCase();
    if (key === 'status') return (row.getAttribute('data-status-label') || '').toLowerCase();
    return row.getAttribute('data-created') || '';
  }
  function filteredRows(){
    var q = (search && search.value ? search.value : '').trim().toLowerCase();
    var status = statusFilter && statusFilter.value ? statusFilter.value : '';
    return rows.filter(function(row){
      var matchesSearch = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
      var matchesStatus = !status || row.getAttribute('data-status') === status;
      return matchesSearch && matchesStatus;
    }).sort(function(a, b){
      var av = rowValue(a, sortKey);
      var bv = rowValue(b, sortKey);
      if (av === bv) return 0;
      return (av > bv ? 1 : -1) * (sortDir === 'asc' ? 1 : -1);
    });
  }
  function updateSortButtons(){
    sortButtons.forEach(function(button){
      var active = button.getAttribute('data-rk-access-sort') === sortKey;
      button.classList.toggle('is-active', active);
      if (active) button.setAttribute('aria-sort', sortDir === 'asc' ? 'ascending' : 'descending');
      else button.removeAttribute('aria-sort');
    });
  }
  function renderGrid(){
    var visible = filteredRows();
    var pageSize = getPageSize();
    var maxPage = Math.max(1, Math.ceil(visible.length / pageSize));
    if (page > maxPage) page = maxPage;
    var start = (page - 1) * pageSize;
    var end = start + pageSize;
    rows.forEach(function(row){ row.hidden = true; });
    visible.slice(start, end).forEach(function(row){ row.hidden = false; });
    if (gridStatus) gridStatus.textContent = visible.length ? ('Showing ' + (start + 1) + '-' + Math.min(end, visible.length) + ' of ' + visible.length + ' requests') : 'No matching requests';
    if (prevPage) prevPage.disabled = page <= 1;
    if (nextPage) nextPage.disabled = page >= maxPage;
    updateSortButtons();
  }
  function text(value, fallback){
    value = String(value || '').trim();
    return value || fallback || '-';
  }
  function selectRow(row){
    selectedRow = row;
    rows.forEach(function(r){ r.classList.toggle('is-selected', r === row); });
    if (editor) {
      editor.classList.remove('is-collapsed');
      editor.setAttribute('aria-expanded', 'true');
    }
    if (hint) hint.textContent = 'Editing request ID ' + row.getAttribute('data-request-id') + '. Press Escape to collapse this panel.';
    if (submit) submit.disabled = false;
    if (requestId) requestId.value = row.getAttribute('data-request-id') || '';
    if (statusControl) statusControl.value = row.getAttribute('data-status') || 'pending_review';
    if (notesControl) notesControl.value = row.getAttribute('data-review-notes') || '';
    if (fields.name) fields.name.textContent = text(row.getAttribute('data-name'), 'Unnamed request');
    if (fields.email) fields.email.textContent = text(row.getAttribute('data-email'), '');
    if (fields.org) fields.org.textContent = text(row.getAttribute('data-organization'), 'Not provided');
    if (fields.village) fields.village.textContent = text(row.getAttribute('data-village-name'), 'Not provided');
    if (fields.phone) fields.phone.textContent = text(row.getAttribute('data-phone'), 'Not provided');
    if (fields.role) fields.role.textContent = text(row.getAttribute('data-role-label'), 'Portal access');
    if (fields.login) fields.login.textContent = text(row.getAttribute('data-login-label'), 'Portal');
    if (fields.provision) fields.provision.textContent = text(row.getAttribute('data-provision-status'), 'Not synced');
    if (fields.reason) fields.reason.textContent = text(row.getAttribute('data-reason'), 'No reason provided.');
  }
  function collapseEditor(){
    if (editor) {
      editor.classList.add('is-collapsed');
      editor.setAttribute('aria-expanded', 'false');
    }
    selectedRow = null;
    rows.forEach(function(r){ r.classList.remove('is-selected'); });
    if (hint) hint.textContent = 'Select a request from the table above to review.';
    if (submit) submit.disabled = true;
    if (requestId) requestId.value = '';
  }

  rows.forEach(function(row){
    var openButton = row.querySelector('.rkx-access-select-btn');
    if (openButton) openButton.addEventListener('click', function(){ selectRow(row); });
    row.addEventListener('dblclick', function(){ selectRow(row); });
    row.querySelectorAll('[data-rk-access-action]').forEach(function(button){
      button.addEventListener('click', function(){
        var action = button.getAttribute('data-rk-access-action') || 'open';
        selectRow(row);
        if (action !== 'open' && statusControl) statusControl.value = action;
        var details = button.closest('details');
        if (details) details.removeAttribute('open');
      });
    });
  });
  Array.prototype.slice.call(document.querySelectorAll('[data-rk-access-status]')).forEach(function(button){
    button.addEventListener('click', function(){
      if (!selectedRow || !statusControl) return;
      statusControl.value = button.getAttribute('data-rk-access-status') || statusControl.value;
    });
  });
  if (search) search.addEventListener('input', function(){ page = 1; renderGrid(); });
  if (statusFilter) statusFilter.addEventListener('change', function(){ page = 1; renderGrid(); });
  if (pageSizeControl) pageSizeControl.addEventListener('change', function(){ page = 1; renderGrid(); });
  if (prevPage) prevPage.addEventListener('click', function(){ page = Math.max(1, page - 1); renderGrid(); });
  if (nextPage) nextPage.addEventListener('click', function(){ page += 1; renderGrid(); });
  sortButtons.forEach(function(button){
    button.addEventListener('click', function(){
      var key = button.getAttribute('data-rk-access-sort') || 'created';
      if (sortKey === key) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
      else { sortKey = key; sortDir = key === 'created' ? 'desc' : 'asc'; }
      renderGrid();
    });
  });
  document.addEventListener('keydown', function(event){
    if (event.key === 'Escape' && editor && !editor.classList.contains('is-collapsed')) collapseEditor();
  });
  renderGrid();
})();
</script>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
