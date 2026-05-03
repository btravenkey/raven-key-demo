<?php
/**
 * Template Name: Village Intelligence Harvester
 */
get_header();

$can_access = function_exists('ravenkey_current_user_can_manage_tools') && ravenkey_current_user_can_manage_tools();
if (!$can_access) {
    ravenkey_render_staff_access_gate('Tool management permission required', 'This workspace is available to staff with tool management privileges.');
    get_footer();
    return;
}

$keys = function_exists('ravenkey_harvester_meta_keys') ? ravenkey_harvester_meta_keys() : [];
$packet_id = (int) ($_GET['packet_id'] ?? 0);
$selected_packet = $packet_id > 0 ? get_post($packet_id) : null;
if (!$selected_packet instanceof WP_Post || $selected_packet->post_type !== ravenkey_research_packet_cpt()) {
    $selected_packet = null;
    $packet_id = 0;
}
$packets = function_exists('ravenkey_harvester_recent_packets') ? ravenkey_harvester_recent_packets(24) : [];
$flash = function_exists('ravenkey_staff_workflow_status_summary') ? ravenkey_staff_workflow_status_summary('tools') : ['status' => '', 'message' => ''];
$allowlist = function_exists('ravenkey_harvester_allowlist') ? ravenkey_harvester_allowlist() : [];
$denylist = function_exists('ravenkey_harvester_denylist') ? ravenkey_harvester_denylist() : [];
$source_options = function_exists('ravenkey_harvester_source_options') ? ravenkey_harvester_source_options() : [];
$harvester_settings = function_exists('ravenkey_harvester_settings') ? ravenkey_harvester_settings() : [
    'default_source_profile' => 'defaults',
    'default_run_sources' => ['loc', 'internet_archive'],
    'source_profiles' => [],
    'default_max_pages' => 20,
    'default_max_runtime' => 45,
    'default_pii_minimization' => '1',
];

$selected_meta = [];
$run_now_nonce = wp_create_nonce('rk_harvester_run_now');
if ($selected_packet instanceof WP_Post) {
    foreach ($keys as $name => $key) {
        $selected_meta[$name] = get_post_meta($packet_id, $key, true);
    }
}
$active_tab = sanitize_key((string) ($_GET['harvester_tab'] ?? 'run'));
if ($selected_packet instanceof WP_Post) {
    $active_tab = 'packets';
}
if (!in_array($active_tab, ['run', 'packets', 'settings'], true)) {
    $active_tab = 'run';
}

ravenkey_render_staff_workspace_start('staff-tools-harvester', 'Village Intelligence Harvester', 'Queue public-source research packets for staff review before archive use.', [
    ['label' => 'Tools', 'url' => home_url('/staff-tools/'), 'primary' => true],
    ['label' => 'Settings', 'url' => home_url('/staff-settings/')],
    ['label' => 'Console', 'url' => home_url('/staff-console/')],
]);
?>
<div class="rkx-staff-summary-grid">
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Packets</p>
    <h2><?php echo esc_html((string) count($packets)); ?></h2>
    <p class="rkx-page-copy">Recent staff research packets.</p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Allowed Sources</p>
    <h2><?php echo esc_html((string) count($allowlist)); ?></h2>
    <p class="rkx-page-copy">Domains available to the harvester.</p>
  </article>
  <article class="rkx-staff-summary-card">
    <p class="rkx-kicker">Denied Sources</p>
    <h2><?php echo esc_html((string) count($denylist)); ?></h2>
    <p class="rkx-page-copy">Personal profile and unsafe domains blocked.</p>
  </article>
</div>

<section class="rkx-harvester-command-bar">
  <div class="rkx-harvester-command-meta">
    <span class="rkx-chip">Workspace: Harvester</span>
    <span class="small">Build packet -> Review -> Generate metadata -> Launch into collection/item forms</span>
  </div>
  <div class="rkx-harvester-command-actions">
    <a class="btn btn-ghost" href="<?php echo esc_url(add_query_arg('harvester_tab', 'run', home_url('/staff-tools-harvester/'))); ?>">New Run</a>
    <a class="btn btn-ghost" href="<?php echo esc_url(add_query_arg('harvester_tab', 'packets', home_url('/staff-tools-harvester/'))); ?>">Open Queue</a>
    <a class="btn btn-ghost" href="<?php echo esc_url(add_query_arg('harvester_tab', 'settings', home_url('/staff-tools-harvester/'))); ?>">Edit Settings</a>
  </div>
</section>

<nav class="rkx-harvester-tabs" aria-label="Harvester sections">
  <a class="<?php echo $active_tab === 'run' ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('harvester_tab', 'run', home_url('/staff-tools-harvester/'))); ?>" data-rkx-tab-button="run"<?php echo $active_tab === 'run' ? ' aria-current="page"' : ''; ?>>Run</a>
  <a class="<?php echo $active_tab === 'packets' ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('harvester_tab', 'packets', home_url('/staff-tools-harvester/'))); ?>" data-rkx-tab-button="packets"<?php echo $active_tab === 'packets' ? ' aria-current="page"' : ''; ?>>Packets</a>
  <a class="<?php echo $active_tab === 'settings' ? 'is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('harvester_tab', 'settings', home_url('/staff-tools-harvester/'))); ?>" data-rkx-tab-button="settings"<?php echo $active_tab === 'settings' ? ' aria-current="page"' : ''; ?>>Settings</a>
</nav>

<section class="rkx-harvester-tab-panel <?php echo $active_tab === 'run' ? 'is-active' : ''; ?>" data-rkx-tab-panel="run"<?php echo $active_tab === 'run' ? '' : ' hidden'; ?>>
<div class="rkx-harvester-run-layout">
  <section class="rkx-staff-panel">
    <div class="rk-staff-shell-head">
      <div>
        <p class="rkx-kicker">New Run</p>
        <h2>Create draft research packet</h2>
      </div>
    </div>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card rkx-harvester-form" data-rk-confirm-form data-rk-confirm-title="Queue harvester run" data-rk-confirm-body="This will create a private staff packet and queue a public-source research job.">
      <input type="hidden" name="action" value="rk_harvester_create_packet">
      <?php wp_nonce_field('rk_harvester_create', 'rk_harvester_nonce'); ?>
      <div class="form-grid">
        <div class="field">
          <label class="rk-staff-label" for="rk-harvester-village">Village name</label>
          <input id="rk-harvester-village" type="text" name="village_name" value="Nulato" maxlength="120" required>
        </div>
        <div class="field">
          <label class="rk-staff-label" for="rk-harvester-region">Region keywords</label>
          <input id="rk-harvester-region" type="text" name="region_keywords" value="Alaska Yukon Koyukuk" maxlength="160">
        </div>
      </div>
      <div class="rkx-run-settings">
        <div class="form-grid">
          <div class="field">
            <label class="rk-staff-label" for="rk-harvester-source-profile">Source profile</label>
            <select id="rk-harvester-source-profile" name="source_profile">
              <option value="defaults" <?php selected((string) $harvester_settings['default_source_profile'], 'defaults'); ?>>Defaults (Recommended)</option>
              <option value="all" <?php selected((string) $harvester_settings['default_source_profile'], 'all'); ?>>All</option>
              <?php foreach ((array) $harvester_settings['source_profiles'] as $profile_slug => $profile): ?>
              <option value="<?php echo esc_attr('profile__' . (string) $profile_slug); ?>" <?php selected((string) $harvester_settings['default_source_profile'], 'profile__' . (string) $profile_slug); ?>><?php echo esc_html((string) ($profile['name'] ?? $profile_slug)); ?></option>
              <?php endforeach; ?>
            </select>
            <p class="small">Defaults uses the standard set. All selects every source. Named profiles are saved in Harvester Settings.</p>
          </div>
        </div>
        <p class="rkx-page-copy">Sources are selected by profile. Configure source membership in Harvester Settings.</p>
        <div class="form-grid">
          <div class="field">
            <label class="rk-staff-label" for="rk-harvester-max-pages">Max records per source</label>
            <input id="rk-harvester-max-pages" type="number" name="max_pages" min="1" max="50" value="<?php echo esc_attr((string) $harvester_settings['default_max_pages']); ?>">
          </div>
          <div class="field">
            <label class="rk-staff-label" for="rk-harvester-max-runtime">Max runtime seconds</label>
            <input id="rk-harvester-max-runtime" type="number" name="max_runtime" min="10" max="120" value="<?php echo esc_attr((string) $harvester_settings['default_max_runtime']); ?>">
          </div>
        </div>
        <label class="rkx-section-toggle">
          <input type="checkbox" name="pii_minimization" value="1" <?php checked((string) $harvester_settings['default_pii_minimization'], '1'); ?>>
          Flag emails/phones and avoid personal-profile sources
        </label>
        <div class="rkx-guardrail-grid">
          <span>Domain allowlist enforced from Source Policy</span>
          <span>Robots.txt and crawl-delay checked</span>
          <span>Runs in queue, not page load</span>
        </div>
      </div>
      <div class="cta-row">
        <button type="submit" class="btn btn-primary">Queue Research Packet</button>
      </div>
    </form>
  </section>
  <aside class="rkx-staff-panel rkx-harvester-guardrail-panel">
    <p class="rkx-kicker">Run Model</p>
    <h3>How This Run Behaves</h3>
    <div class="rkx-side-stack">
      <span>Source profile controls data origin scope.</span>
      <span>Max records caps per-source fetch volume.</span>
      <span>Max runtime limits run duration.</span>
      <span>PII minimization flags sensitive fields for review.</span>
      <span>Final publication still requires staff review.</span>
    </div>
  </aside>
</div>
</section>

<section class="rkx-harvester-tab-panel <?php echo $active_tab === 'settings' ? 'is-active' : ''; ?>" data-rkx-tab-panel="settings"<?php echo $active_tab === 'settings' ? '' : ' hidden'; ?>>
  <aside class="rkx-staff-panel rkx-harvester-settings-panel">
    <p class="rkx-kicker">Sources</p>
    <h2>Harvester Settings</h2>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-rk-confirm-form data-rk-confirm-title="Save harvester settings" data-rk-confirm-body="This updates source policy and run defaults for future packet runs.">
      <input type="hidden" name="action" value="rk_harvester_settings_update">
      <?php wp_nonce_field('rk_harvester_settings', 'rk_harvester_settings_nonce'); ?>
      <label class="rk-staff-label" for="rk-default-source-profile">Default source profile</label>
      <select id="rk-default-source-profile" name="default_source_profile">
        <option value="defaults" <?php selected((string) $harvester_settings['default_source_profile'], 'defaults'); ?>>Defaults</option>
        <option value="all" <?php selected((string) $harvester_settings['default_source_profile'], 'all'); ?>>All</option>
        <?php foreach ((array) $harvester_settings['source_profiles'] as $profile_slug => $profile): ?>
        <option value="<?php echo esc_attr('profile__' . (string) $profile_slug); ?>" <?php selected((string) $harvester_settings['default_source_profile'], 'profile__' . (string) $profile_slug); ?>><?php echo esc_html((string) ($profile['name'] ?? $profile_slug)); ?></option>
        <?php endforeach; ?>
      </select>
      <label class="rk-staff-label">Default sources for "Defaults" profile</label>
      <div class="rkx-check-grid">
        <?php foreach ($source_options as $source_key => $source_label): ?>
        <label>
          <input type="checkbox" name="default_run_sources[]" value="<?php echo esc_attr((string) $source_key); ?>" <?php checked(in_array((string) $source_key, (array) $harvester_settings['default_run_sources'], true)); ?>>
          <?php echo esc_html((string) $source_label); ?>
        </label>
        <?php endforeach; ?>
      </div>
      <details class="rkx-settings-details">
        <summary class="rk-status-pill">Named source profiles</summary>
        <?php if (!empty($harvester_settings['source_profiles'])): ?>
        <div class="rkx-profile-list">
          <?php foreach ((array) $harvester_settings['source_profiles'] as $profile_slug => $profile): ?>
          <label>
            <input type="checkbox" name="delete_profiles[]" value="<?php echo esc_attr((string) $profile_slug); ?>">
            Delete <?php echo esc_html((string) ($profile['name'] ?? $profile_slug)); ?>
            <span class="small"><?php echo esc_html(implode(', ', array_map(static fn($source) => (string) ($source_options[$source] ?? $source), (array) ($profile['sources'] ?? [])))); ?></span>
          </label>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <label class="rk-staff-label" for="rk-profile-name">Save named profile</label>
        <input id="rk-profile-name" type="text" name="profile_name" maxlength="80" placeholder="Example: Nulato quick test">
        <div class="rkx-check-grid">
          <?php foreach ($source_options as $source_key => $source_label): ?>
          <label>
            <input type="checkbox" name="profile_sources[]" value="<?php echo esc_attr((string) $source_key); ?>">
            <?php echo esc_html((string) $source_label); ?>
          </label>
          <?php endforeach; ?>
        </div>
      </details>
      <label class="rk-staff-label" for="rk-default-max-pages">Default max records per source</label>
      <input id="rk-default-max-pages" type="number" name="default_max_pages" min="1" max="50" value="<?php echo esc_attr((string) $harvester_settings['default_max_pages']); ?>">
      <label class="rk-staff-label" for="rk-default-max-runtime">Default max runtime seconds</label>
      <input id="rk-default-max-runtime" type="number" name="default_max_runtime" min="10" max="120" value="<?php echo esc_attr((string) $harvester_settings['default_max_runtime']); ?>">
      <label class="rkx-section-toggle">
        <input type="checkbox" name="default_pii_minimization" value="1" <?php checked((string) $harvester_settings['default_pii_minimization'], '1'); ?>>
        Default PII minimization enabled
      </label>
      <label class="rk-staff-label" for="rk-allowed-domains">Allowed domains</label>
      <textarea id="rk-allowed-domains" name="allowed_domains" rows="6"><?php echo esc_textarea(implode("\n", $allowlist)); ?></textarea>
      <label class="rk-staff-label" for="rk-denied-domains">Denied domains</label>
      <textarea id="rk-denied-domains" name="denied_domains" rows="5"><?php echo esc_textarea(implode("\n", $denylist)); ?></textarea>
      <div class="cta-row">
        <button type="submit" class="btn btn-primary">Save Harvester Settings</button>
      </div>
    </form>
  </aside>
</section>

<section class="rkx-harvester-tab-panel <?php echo $active_tab === 'packets' ? 'is-active' : ''; ?>" data-rkx-tab-panel="packets"<?php echo $active_tab === 'packets' ? '' : ' hidden'; ?>>
<section class="rkx-staff-panel">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Review Queue</p>
      <h2>Research packets</h2>
    </div>
  </div>
  <div class="rkx-users-grid-wrap">
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="rk-harvester-run-now-form" hidden data-rk-confirm-form data-rk-confirm-title="Run packet now" data-rk-confirm-body="This runs the selected packet immediately.">
      <input type="hidden" name="action" value="rk_harvester_run_now">
      <input type="hidden" name="packet_id" value="">
      <?php wp_nonce_field('rk_harvester_run_now', 'rk_harvester_run_now_nonce'); ?>
      <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Run now</button>
    </form>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-rk-confirm-form data-rk-bulk-delete-form data-rk-confirm-title="Delete selected packets" data-rk-confirm-body="This permanently deletes selected research packets.">
      <input type="hidden" name="action" value="rk_harvester_bulk_delete">
      <?php wp_nonce_field('rk_harvester_bulk_delete', 'rk_harvester_bulk_delete_nonce'); ?>
  <div class="rkx-link-row" style="margin-bottom:10px;">
      <label>
        <span class="rk-staff-label">Confirm bulk delete</span>
        <input type="text" name="bulk_delete_confirm" placeholder="Type DELETE" autocomplete="off">
      </label>
      <button type="submit" class="btn btn-ghost" data-rk-bulk-delete-submit disabled>Delete Selected</button>
      <span class="small" data-rk-bulk-delete-count>0 selected</span>
    </div>
      <table class="rkx-users-grid-table" aria-label="Research packet table">
        <thead>
          <tr>
            <th><input type="checkbox" data-rk-select-all-packets aria-label="Select all research packets"></th>
            <th>Packet</th>
            <th>Village</th>
            <th>Status</th>
            <th>Sources</th>
            <th>Created</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($packets as $packet): ?>
          <?php
            $pid = (int) $packet->ID;
            $status = (string) get_post_meta($pid, $keys['status'], true);
            $sources = get_post_meta($pid, $keys['sources'], true);
            $sources = is_array($sources) ? $sources : [];
          ?>
          <tr>
            <td><input type="checkbox" class="rk-packet-check" name="packet_ids[]" value="<?php echo esc_attr((string) $pid); ?>" aria-label="Select packet <?php echo esc_attr((string) $pid); ?>"></td>
            <td><strong><?php echo esc_html((string) get_the_title($packet)); ?></strong><br><span class="small">ID <?php echo esc_html((string) $pid); ?></span></td>
            <td><?php echo esc_html((string) get_post_meta($pid, $keys['village_name'], true)); ?></td>
            <td><span class="rk-status-pill"><?php echo esc_html($status ?: (string) $packet->post_status); ?></span></td>
            <td><?php echo esc_html((string) count($sources)); ?></td>
            <td><?php echo esc_html(get_date_from_gmt((string) $packet->post_date_gmt, 'Y-m-d H:i')); ?></td>
            <td>
              <div class="rkx-row-actions">
                <a class="btn btn-ghost" href="<?php echo esc_url(add_query_arg('packet_id', $pid, home_url('/staff-tools-harvester/'))); ?>">Review</a>
                <?php if (in_array($status ?: (string) $packet->post_status, ['queued', 'failed'], true)): ?>
                <button type="button" class="btn btn-ghost" data-rk-harvester-run-now="<?php echo esc_attr((string) $pid); ?>">Run Now</button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($packets)): ?>
          <tr><td colspan="7">No research packets yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </form>
  </div>
</section>

<?php if ($selected_packet instanceof WP_Post): ?>
<?php
  $findings = is_array($selected_meta['structured_findings'] ?? null) ? $selected_meta['structured_findings'] : [];
  $risk_flags = is_array($selected_meta['risk_flags'] ?? null) ? $selected_meta['risk_flags'] : [];
  $audit_log = is_array($selected_meta['audit_log'] ?? null) ? $selected_meta['audit_log'] : [];
  $draft_metadata = is_array($selected_meta['draft_metadata'] ?? null) ? $selected_meta['draft_metadata'] : [];
  $included_sections = is_array($selected_meta['included_sections'] ?? null) ? array_map('strval', $selected_meta['included_sections']) : [];
  $has_included_fact_ids_meta = array_key_exists('included_fact_ids', $selected_meta);
  $included_fact_ids = is_array($selected_meta['included_fact_ids'] ?? null) ? array_values(array_filter(array_map('strval', $selected_meta['included_fact_ids']))) : [];
  if (empty($included_sections)) {
      $included_sections = array_values(array_filter(array_keys($findings), static fn($section) => $section !== 'Citations'));
  }
  $risk_labels = [
      'loc_error:Source path is blocked by robots.txt.' => 'Library of Congress declined this automated request through robots.txt. This is a source access notice, not a content risk.',
      'census_manual_verification_required' => 'Census details should be manually verified before publication.',
      'email_detected_review_institutional_context' => 'An email address was detected. Keep only institutional public-contact details.',
      'phone_detected_review_institutional_context' => 'A phone number was detected. Keep only institutional public-contact details.',
      'possible_personal_profile_source_skipped' => 'A possible personal profile source was skipped.',
  ];
  $source_notices = [];
  $content_risks = [];
  foreach ($risk_flags as $risk_flag) {
      $risk_flag = (string) $risk_flag;
      $readable = $risk_labels[$risk_flag] ?? $risk_flag;
      if (str_starts_with($risk_flag, 'loc_error:') || str_contains($risk_flag, 'robots.txt') || $risk_flag === 'census_manual_verification_required') {
          $source_notices[] = $readable;
      } else {
          $content_risks[] = $readable;
      }
  }
?>
<section class="rkx-staff-panel" id="packet-<?php echo esc_attr((string) $packet_id); ?>">
  <div class="rk-staff-shell-head">
    <div>
      <p class="rkx-kicker">Selected Packet</p>
      <h2><?php echo esc_html(get_the_title($selected_packet)); ?></h2>
      <p class="rkx-page-copy">Run ID: <?php echo esc_html((string) ($selected_meta['run_id'] ?? '')); ?></p>
    </div>
  </div>

  <div class="rkx-harvester-action-rail">
    <div class="rkx-harvester-action-rail-main">
      <button type="submit" form="rk-harvester-selections-form" class="btn btn-primary">Save Selection</button>
      <button type="submit" form="rk-harvester-refresh-form" class="btn btn-ghost">Refresh Draft Metadata</button>
      <a class="btn btn-primary" href="<?php echo esc_url(add_query_arg('research_packet', $packet_id, home_url('/staff-create-item-set/'))); ?>">Use In Collection Form</a>
      <a class="btn btn-primary" href="<?php echo esc_url(add_query_arg('research_packet', $packet_id, home_url('/staff-create-item/'))); ?>">Use In Item Form</a>
      <button type="submit" form="rk-harvester-attach-form" class="btn btn-ghost">Attach To Village</button>
      <button type="submit" form="rk-harvester-review-form" class="btn btn-ghost">Mark Reviewed</button>
      <button type="submit" form="rk-harvester-delete-form" class="btn btn-ghost">Delete Packet</button>
      <a class="btn btn-ghost" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'rk_harvester_export_packet', 'packet_id' => $packet_id], admin_url('admin-post.php')), 'rk_harvester_export_' . $packet_id)); ?>">Export Summary</a>
    </div>
    <p class="small">Select the findings you trust, then save the selection before refreshing draft metadata.</p>
  </div>

  <div class="rkx-review-overview">
    <article class="rk-staff-card">
      <p class="rkx-kicker">Packet Status</p>
      <h3><?php echo esc_html((string) ($selected_meta['status'] ?? $selected_packet->post_status)); ?></h3>
      <p class="rkx-page-copy">Review the findings, choose sections for metadata, then send the curated draft into collection or item creation.</p>
    </article>
    <article class="rk-staff-card">
      <p class="rkx-kicker">Source Notices</p>
      <?php if (empty($source_notices)): ?>
      <p class="rkx-page-copy">No source access notices.</p>
      <?php else: ?>
      <ul class="rkx-compact-list">
        <?php foreach ($source_notices as $notice): ?>
        <li><?php echo esc_html($notice); ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </article>
    <article class="rk-staff-card">
      <p class="rkx-kicker">Content Risks</p>
      <?php if (empty($content_risks)): ?>
      <p class="rkx-page-copy">No content risk flags found.</p>
      <?php else: ?>
      <ul class="rkx-compact-list">
        <?php foreach ($content_risks as $risk): ?>
        <li><?php echo esc_html($risk); ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </article>
  </div>

  <section class="rkx-workflow-panel">
    <div>
      <p class="rkx-kicker">Actions</p>
      <h3>Use this packet</h3>
    </div>
    <div class="rkx-link-row">
      <form id="rk-harvester-refresh-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-rk-confirm-form data-rk-confirm-title="Create draft metadata" data-rk-confirm-body="This creates private draft collection and item metadata from the selected sections and findings.">
        <input type="hidden" name="action" value="rk_harvester_create_metadata">
        <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
        <?php wp_nonce_field('rk_harvester_metadata', 'rk_harvester_metadata_nonce'); ?>
        <button type="submit" class="btn btn-ghost">Refresh Draft Metadata</button>
      </form>
      <form id="rk-harvester-attach-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-rk-confirm-form data-rk-confirm-title="Attach to village" data-rk-confirm-body="This attaches the packet to the matching village page review queue.">
        <input type="hidden" name="action" value="rk_harvester_attach_village">
        <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
        <?php wp_nonce_field('rk_harvester_attach', 'rk_harvester_attach_nonce'); ?>
        <button type="submit" class="btn btn-ghost">Attach To Village</button>
      </form>
      <form id="rk-harvester-delete-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-rk-confirm-form data-rk-confirm-title="Delete research packet" data-rk-confirm-body="This permanently deletes this research packet.">
        <input type="hidden" name="action" value="rk_harvester_delete_packet">
        <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
        <?php wp_nonce_field('rk_harvester_delete', 'rk_harvester_delete_nonce'); ?>
        <button type="submit" class="btn btn-ghost">Delete Packet</button>
      </form>
    </div>
  </section>

  <section class="rkx-workflow-panel">
    <div>
      <p class="rkx-kicker">Review Sections</p>
      <h3>Choose what feeds metadata</h3>
    </div>
  <div class="rkx-harvester-findings">
    <?php foreach ($findings as $section => $items): ?>
    <article class="rk-staff-card">
      <div class="rkx-section-head">
        <h3><?php echo esc_html((string) $section); ?></h3>
        <?php if ($section !== 'Citations'): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-rk-confirm-form data-rk-confirm-title="Delete review section" data-rk-confirm-body="This permanently removes this section from the packet findings.">
          <input type="hidden" name="action" value="rk_harvester_delete_section">
          <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
          <input type="hidden" name="section" value="<?php echo esc_attr((string) $section); ?>">
          <?php wp_nonce_field('rk_harvester_delete_section', 'rk_harvester_delete_section_nonce'); ?>
          <button type="submit" class="btn btn-ghost">Delete Section</button>
        </form>
        <?php endif; ?>
      </div>
      <?php if ($section !== 'Citations'): ?>
      <label class="rkx-section-toggle">
        <input form="rk-harvester-selections-form" type="checkbox" name="included_sections[]" value="<?php echo esc_attr((string) $section); ?>" <?php checked(in_array((string) $section, $included_sections, true)); ?>>
        Include in draft metadata
      </label>
      <?php endif; ?>
      <?php if (empty($items)): ?>
      <p class="rkx-page-copy">No findings yet.</p>
      <?php else: ?>
      <ul class="rkx-finding-list">
        <?php foreach ((array) $items as $item): ?>
        <?php $fact_id = (string) ($item['fact_id'] ?? ''); ?>
        <li class="rkx-finding-row">
          <label class="rkx-finding-toggle">
            <input form="rk-harvester-selections-form" type="checkbox" name="included_fact_ids[]" value="<?php echo esc_attr($fact_id); ?>" <?php checked($fact_id === '' || !$has_included_fact_ids_meta || in_array($fact_id, $included_fact_ids, true)); ?>>
            <span class="rkx-finding-copy">
              <strong><?php echo esc_html((string) ($item['fact'] ?? $item['source_url'] ?? 'Source')); ?></strong>
              <?php if (!empty($item['source_url'])): ?>
              <span class="small"><?php echo esc_html((string) ($item['publisher'] ?? 'Source')); ?> · Retrieved <?php echo esc_html((string) ($item['retrieved_at'] ?? '')); ?></span>
              <span class="small"><a href="<?php echo esc_url((string) $item['source_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html((string) $item['source_url']); ?></a></span>
              <?php endif; ?>
            </span>
          </label>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>

  <form id="rk-harvester-selections-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card" data-rk-confirm-form data-rk-confirm-title="Save selection choices" data-rk-confirm-body="Draft metadata will use only the selected review sections and findings.">
    <input type="hidden" name="action" value="rk_harvester_update_sections">
    <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
    <?php wp_nonce_field('rk_harvester_sections', 'rk_harvester_sections_nonce'); ?>
    <div class="cta-row">
      <button type="submit" class="btn btn-primary">Save Selection</button>
    </div>
  </form>
  </section>

  <details class="rkx-workflow-panel">
    <summary class="rk-status-pill">Advanced JSON editor</summary>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card" data-rk-confirm-form data-rk-confirm-title="Save edited findings" data-rk-confirm-body="This updates the private packet findings used for export and draft metadata.">
      <input type="hidden" name="action" value="rk_harvester_update_findings">
      <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
      <?php wp_nonce_field('rk_harvester_findings', 'rk_harvester_findings_nonce'); ?>
      <label class="rk-staff-label" for="rk-structured-findings-json">Structured findings JSON</label>
      <textarea id="rk-structured-findings-json" name="structured_findings_json" rows="10"><?php echo esc_textarea(wp_json_encode($findings, JSON_PRETTY_PRINT)); ?></textarea>
      <div class="cta-row">
        <button type="submit" class="btn btn-primary">Save Edited Findings</button>
      </div>
    </form>
  </details>

  <?php if (!empty($draft_metadata)): ?>
  <article class="rk-staff-card">
    <h3>Draft collection/item metadata</h3>
    <pre class="rkx-harvester-pre"><?php echo esc_html(wp_json_encode($draft_metadata, JSON_PRETTY_PRINT)); ?></pre>
  </article>
  <?php endif; ?>

  <form id="rk-harvester-review-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="rk-staff-card" data-rk-confirm-form data-rk-confirm-title="Mark packet reviewed" data-rk-confirm-body="This marks the packet reviewed for staff workflow tracking.">
    <input type="hidden" name="action" value="rk_harvester_review_packet">
    <input type="hidden" name="packet_id" value="<?php echo esc_attr((string) $packet_id); ?>">
    <?php wp_nonce_field('rk_harvester_review', 'rk_harvester_review_nonce'); ?>
    <label class="rk-staff-label" for="rk-review-notes">Review notes</label>
    <textarea id="rk-review-notes" name="review_notes" rows="4"><?php echo esc_textarea((string) ($selected_meta['review_notes'] ?? '')); ?></textarea>
    <div class="cta-row">
      <button type="submit" class="btn btn-primary">Mark Reviewed</button>
    </div>
  </form>

  <article class="rk-staff-card">
    <h3>Audit log</h3>
    <ul class="rkx-citation-list">
      <?php foreach (array_slice($audit_log, 0, 12) as $entry): ?>
      <li><strong><?php echo esc_html((string) ($entry['action'] ?? 'event')); ?></strong> <span class="small"><?php echo esc_html((string) ($entry['time_gmt'] ?? '')); ?> by <?php echo esc_html((string) ($entry['actor_name'] ?? 'System')); ?></span></li>
      <?php endforeach; ?>
    </ul>
  </article>
</section>
<?php endif; ?>
</section>

<div class="rk-feedback-modal" id="rk-harvester-confirm-modal" data-rk-harvester-confirm-modal hidden>
  <div class="rk-feedback-backdrop" data-rk-harvester-confirm-close></div>
  <div class="rk-feedback-dialog rk-feedback-success" role="dialog" aria-modal="true" aria-labelledby="rk-harvester-confirm-title">
    <button class="rk-feedback-close" type="button" aria-label="Close message" data-rk-harvester-confirm-close>&times;</button>
    <h2 id="rk-harvester-confirm-title">Confirm action</h2>
    <p id="rk-harvester-confirm-body"></p>
    <div class="cta-row">
      <button type="button" class="btn btn-primary" id="rk-harvester-confirm-submit">Continue</button>
      <button type="button" class="btn btn-ghost" data-rk-harvester-confirm-close>Cancel</button>
    </div>
  </div>
</div>

<script>
(function(){
  document.querySelectorAll('[data-rkx-tab-button]').forEach(function(button){
    button.addEventListener('click', function(event){
      var tab = button.getAttribute('data-rkx-tab-button');
      if (!tab) return;
      event.preventDefault();
      document.querySelectorAll('[data-rkx-tab-button]').forEach(function(item){
        var active = item.getAttribute('data-rkx-tab-button') === tab;
        item.classList.toggle('is-active', active);
        if (active) item.setAttribute('aria-current', 'page');
        else item.removeAttribute('aria-current');
      });
      document.querySelectorAll('[data-rkx-tab-panel]').forEach(function(panel){
        var active = panel.getAttribute('data-rkx-tab-panel') === tab;
        panel.classList.toggle('is-active', active);
        if (active) panel.removeAttribute('hidden');
        else panel.setAttribute('hidden', '');
      });
      var url = new URL(window.location.href);
      url.searchParams.set('harvester_tab', tab);
      url.searchParams.delete('packet_id');
      window.history.replaceState({}, '', url.toString());
    });
  });

  var modal = document.querySelector('[data-rk-harvester-confirm-modal]');
  var runNowForm = document.getElementById('rk-harvester-run-now-form');
  if (!modal) return;
  var title = document.getElementById('rk-harvester-confirm-title');
  var body = document.getElementById('rk-harvester-confirm-body');
  var submit = document.getElementById('rk-harvester-confirm-submit');
  var pendingForm = null;
  function openModal(form){
    pendingForm = form;
    title.textContent = form.getAttribute('data-rk-confirm-title') || 'Confirm action';
    body.textContent = form.getAttribute('data-rk-confirm-body') || 'Continue with this staff action.';
    modal.removeAttribute('hidden');
    modal.classList.add('is-open');
    document.body.classList.add('feedback-modal-open');
  }
  function closeModal(){
    modal.classList.remove('is-open');
    modal.setAttribute('hidden', '');
    document.body.classList.remove('feedback-modal-open');
    pendingForm = null;
  }
  document.querySelectorAll('[data-rk-confirm-form]').forEach(function(form){
    form.addEventListener('submit', function(event){
      if (form.getAttribute('data-rk-confirmed') === '1') return;
      event.preventDefault();
      if (form.hasAttribute('data-rk-bulk-delete-form')) {
        var selected = form.querySelectorAll('.rk-packet-check:checked').length;
        var confirmInput = form.querySelector('input[name="bulk_delete_confirm"]');
        var confirmValue = confirmInput ? String(confirmInput.value || '').trim().toUpperCase() : '';
        if (selected < 1) {
          openModalMessage('error', 'Select packets first', 'Check at least one research packet before deleting.');
          return;
        }
        if (confirmValue !== 'DELETE') {
          openModalMessage('error', 'Confirmation required', 'Type DELETE in the confirmation field before deleting selected packets.');
          if (confirmInput) confirmInput.focus();
          return;
        }
        form.setAttribute('data-rk-confirm-body', 'This will permanently delete ' + selected + ' selected research packet' + (selected === 1 ? '' : 's') + '.');
      }
      openModal(form);
    });
  });
  document.querySelectorAll('[data-rk-harvester-run-now]').forEach(function(button){
    button.addEventListener('click', function(){
      var packetId = String(button.getAttribute('data-rk-harvester-run-now') || '').trim();
      if (!packetId || !runNowForm) return;
      var packetInput = runNowForm.querySelector('input[name="packet_id"]');
      if (packetInput) packetInput.value = packetId;
      runNowForm.requestSubmit();
    });
  });
  submit.addEventListener('click', function(){
    if (!pendingForm) return;
    pendingForm.setAttribute('data-rk-confirmed', '1');
    pendingForm.submit();
  });
  modal.querySelectorAll('[data-rk-harvester-confirm-close]').forEach(function(el){
    el.addEventListener('click', closeModal);
  });
  function openModalMessage(kind, messageTitle, messageBody){
    pendingForm = null;
    title.textContent = messageTitle;
    body.textContent = messageBody;
    submit.hidden = true;
    modal.removeAttribute('hidden');
    modal.classList.add('is-open');
    document.body.classList.add('feedback-modal-open');
  }
  var originalOpenModal = openModal;
  openModal = function(form){
    submit.hidden = false;
    originalOpenModal(form);
  };
  function updateBulkDeleteState(){
    var form = document.querySelector('[data-rk-bulk-delete-form]');
    if (!form) return;
    var selected = form.querySelectorAll('.rk-packet-check:checked').length;
    var confirmInput = form.querySelector('input[name="bulk_delete_confirm"]');
    var confirmOk = confirmInput && String(confirmInput.value || '').trim().toUpperCase() === 'DELETE';
    var button = form.querySelector('[data-rk-bulk-delete-submit]');
    var count = form.querySelector('[data-rk-bulk-delete-count]');
    if (button) button.disabled = selected < 1 || !confirmOk;
    if (count) count.textContent = selected + ' selected';
  }
  var selectAll = document.querySelector('[data-rk-select-all-packets]');
  if (selectAll) {
    selectAll.addEventListener('change', function(){
      document.querySelectorAll('.rk-packet-check').forEach(function(check){
        check.checked = selectAll.checked;
      });
      updateBulkDeleteState();
    });
  }
  document.querySelectorAll('.rk-packet-check').forEach(function(check){
    check.addEventListener('change', updateBulkDeleteState);
  });
  var bulkConfirmInput = document.querySelector('[data-rk-bulk-delete-form] input[name="bulk_delete_confirm"]');
  if (bulkConfirmInput) bulkConfirmInput.addEventListener('input', updateBulkDeleteState);
  updateBulkDeleteState();
})();
</script>
<?php
ravenkey_render_staff_workspace_end();
get_footer();
