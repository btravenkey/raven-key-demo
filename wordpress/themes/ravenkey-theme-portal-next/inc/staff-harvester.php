<?php
/**
 * Staff-only village intelligence harvester.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ravenkey_harvester_capability(): string {
    return apply_filters('ravenkey_harvester_capability', 'manage_options');
}

function ravenkey_current_user_can_manage_tools(): bool {
    return is_user_logged_in() && (current_user_can(ravenkey_harvester_capability()) || current_user_can('ravenkey_manage_tools'));
}

function ravenkey_research_packet_cpt(): string {
    return 'rk_research_packet';
}

function ravenkey_register_research_packet_cpt(): void {
    register_post_type(ravenkey_research_packet_cpt(), [
        'labels' => [
            'name' => 'Research Packets',
            'singular_name' => 'Research Packet',
            'add_new_item' => 'Add Research Packet',
            'edit_item' => 'Edit Research Packet',
            'search_items' => 'Search Research Packets',
        ],
        'public' => false,
        'show_ui' => current_user_can('manage_options'),
        'show_in_menu' => false,
        'show_in_rest' => false,
        'exclude_from_search' => true,
        'supports' => ['title', 'editor', 'author'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
}
add_action('init', 'ravenkey_register_research_packet_cpt', 12);

function ravenkey_harvester_packet_statuses(): array {
    return [
        'queued' => 'Queued',
        'running' => 'Running',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'reviewed' => 'Reviewed',
    ];
}

function ravenkey_register_harvester_statuses(): void {
    foreach (ravenkey_harvester_packet_statuses() as $slug => $label) {
        register_post_status($slug, [
            'label' => $label,
            'public' => false,
            'internal' => false,
            'exclude_from_search' => true,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop($label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>'),
        ]);
    }
}
add_action('init', 'ravenkey_register_harvester_statuses', 13);

function ravenkey_harvester_page_map(): array {
    return [
        'staff-tools' => ['title' => 'Staff Tools', 'template' => 'page-staff-tools.php'],
        'staff-tools-harvester' => ['title' => 'Village Intelligence Harvester', 'template' => 'page-staff-tools-harvester.php'],
    ];
}

function ravenkey_ensure_harvester_pages(): void {
    if (!function_exists('ravenkey_ensure_submission_page')) {
        return;
    }
    if (is_admin() && !current_user_can('manage_options')) {
        return;
    }
    foreach (ravenkey_harvester_page_map() as $slug => $config) {
        ravenkey_ensure_submission_page($slug, (string) $config['title'], (string) $config['template']);
    }
}
add_action('after_switch_theme', 'ravenkey_ensure_harvester_pages');
add_action('admin_init', 'ravenkey_ensure_harvester_pages');

function ravenkey_harvester_meta_keys(): array {
    return [
        'village_name' => '_rk_harvester_village_name',
        'region_keywords' => '_rk_harvester_region_keywords',
        'run_id' => '_rk_harvester_run_id',
        'status' => '_rk_harvester_status',
        'sources' => '_rk_harvester_sources',
        'structured_findings' => '_rk_harvester_structured_findings',
        'risk_flags' => '_rk_harvester_risk_flags',
        'created_by' => '_rk_harvester_created_by',
        'reviewed_by' => '_rk_harvester_reviewed_by',
        'review_notes' => '_rk_harvester_review_notes',
        'audit_log' => '_rk_harvester_audit_log',
        'draft_metadata' => '_rk_harvester_draft_metadata',
        'attached_village_id' => '_rk_harvester_attached_village_id',
        'included_sections' => '_rk_harvester_included_sections',
        'run_sources' => '_rk_harvester_run_sources',
        'max_pages' => '_rk_harvester_max_pages',
        'max_runtime' => '_rk_harvester_max_runtime',
        'pii_minimization' => '_rk_harvester_pii_minimization',
        'included_fact_ids' => '_rk_harvester_included_fact_ids',
    ];
}

function ravenkey_harvester_source_options(): array {
    return [
        'loc' => 'Library of Congress',
        'internet_archive' => 'Internet Archive',
        'census' => 'Census verification note',
    ];
}

function ravenkey_harvester_settings_defaults(): array {
    return [
        'default_source_profile' => 'defaults',
        'default_run_sources' => ['loc', 'internet_archive'],
        'source_profiles' => [],
        'default_max_pages' => 20,
        'default_max_runtime' => 45,
        'default_pii_minimization' => '1',
    ];
}

function ravenkey_harvester_settings(): array {
    $stored = get_option('ravenkey_harvester_settings', []);
    $settings = wp_parse_args(is_array($stored) ? $stored : [], ravenkey_harvester_settings_defaults());
    $source_keys = array_keys(ravenkey_harvester_source_options());
    $settings['default_source_profile'] = (string) $settings['default_source_profile'];
    if (!in_array($settings['default_source_profile'], ['defaults', 'all'], true) && !str_starts_with($settings['default_source_profile'], 'profile__')) {
        $settings['default_source_profile'] = 'defaults';
    }
    $settings['default_run_sources'] = array_values(array_intersect($source_keys, array_map('sanitize_key', (array) $settings['default_run_sources'])));
    if (empty($settings['default_run_sources'])) {
        $settings['default_run_sources'] = ['loc', 'internet_archive'];
    }
    $profiles = [];
    foreach ((array) ($settings['source_profiles'] ?? []) as $slug => $profile) {
        if (!is_array($profile)) {
            continue;
        }
        $slug = sanitize_key((string) $slug);
        $name = ravenkey_harvester_clean_text($profile['name'] ?? '');
        $sources = array_values(array_intersect($source_keys, array_map('sanitize_key', (array) ($profile['sources'] ?? []))));
        if ($slug !== '' && $name !== '' && !empty($sources)) {
            $profiles[$slug] = ['name' => $name, 'sources' => $sources];
        }
    }
    $settings['source_profiles'] = $profiles;
    $settings['default_max_pages'] = max(1, min(50, (int) $settings['default_max_pages']));
    $settings['default_max_runtime'] = max(10, min(120, (int) $settings['default_max_runtime']));
    $settings['default_pii_minimization'] = !empty($settings['default_pii_minimization']) ? '1' : '0';
    return $settings;
}

function ravenkey_harvester_default_allowlist(): array {
    return [
        'www.loc.gov',
        'archive.org',
        'catalog.archives.gov',
        'api.si.edu',
        'vilda.alaska.edu',
        'alaska.gov',
        'www.bia.gov',
        'nces.ed.gov',
        'data.census.gov',
    ];
}

function ravenkey_harvester_denylist(): array {
    $default = [
        'facebook.com',
        'www.facebook.com',
        'instagram.com',
        'www.instagram.com',
        'linkedin.com',
        'www.linkedin.com',
        'x.com',
        'twitter.com',
        'peoplefinder.com',
        'whitepages.com',
    ];
    $stored = get_option('ravenkey_harvester_denied_domains', null);
    $domains = is_array($stored) ? $stored : $default;
    $domains = array_map(static fn($domain) => strtolower(trim((string) $domain)), $domains);
    return apply_filters('ravenkey_harvester_denylist', array_values(array_filter(array_unique($domains))));
}

function ravenkey_harvester_allowlist(): array {
    $stored = get_option('ravenkey_harvester_allowed_domains', []);
    $domains = is_array($stored) && !empty($stored) ? $stored : ravenkey_harvester_default_allowlist();
    $domains = array_map(static fn($domain) => strtolower(trim((string) $domain)), $domains);
    return apply_filters('ravenkey_harvester_allowlist', array_values(array_filter(array_unique($domains))));
}

function ravenkey_harvester_parse_domain_list(string $raw): array {
    $domains = preg_split('/[\r\n,]+/', $raw);
    $clean = [];
    foreach ((array) $domains as $domain) {
        $domain = strtolower(trim((string) $domain));
        if ($domain === '') {
            continue;
        }
        if (str_contains($domain, '://')) {
            $host = wp_parse_url($domain, PHP_URL_HOST);
            $domain = is_string($host) ? strtolower($host) : $domain;
        }
        $domain = preg_replace('/[^a-z0-9.-]/', '', $domain);
        $domain = trim((string) $domain, '.');
        if ($domain !== '' && str_contains($domain, '.')) {
            $clean[] = $domain;
        }
    }
    return array_values(array_unique($clean));
}

function ravenkey_harvester_domain_allowed(string $url): bool {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if ($host === '') {
        return false;
    }
    if (in_array($host, ravenkey_harvester_denylist(), true)) {
        return false;
    }
    return in_array($host, ravenkey_harvester_allowlist(), true);
}

function ravenkey_harvester_robots_policy(string $url): array {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    $scheme = (string) wp_parse_url($url, PHP_URL_SCHEME);
    if ($host === '' || $scheme === '') {
        return ['allowed' => false, 'crawl_delay' => 0, 'reason' => 'invalid_url'];
    }
    $cache_key = 'rk_harvester_robots_' . md5($scheme . '://' . $host);
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        return $cached;
    }

    $policy = ['allowed' => true, 'crawl_delay' => 0, 'reason' => 'robots_unavailable_allow_api_request'];
    $robots_url = $scheme . '://' . $host . '/robots.txt';
    $response = wp_remote_get($robots_url, [
        'timeout' => 6,
        'redirection' => 1,
        'user-agent' => 'RavenKey-Village-Harvester/0.1; staff-reviewed research',
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) >= 400) {
        set_transient($cache_key, $policy, DAY_IN_SECONDS);
        return $policy;
    }

    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $path = $path === '' ? '/' : $path;
    $body = (string) wp_remote_retrieve_body($response);
    $active = false;
    $disallows = [];
    foreach (preg_split('/\R/', $body) as $line) {
        $line = trim(preg_replace('/#.*/', '', (string) $line));
        if ($line === '' || strpos($line, ':') === false) {
            continue;
        }
        [$key, $value] = array_map('trim', explode(':', $line, 2));
        $key = strtolower($key);
        if ($key === 'user-agent') {
            $active = ($value === '*' || stripos($value, 'RavenKey') !== false);
            continue;
        }
        if (!$active) {
            continue;
        }
        if ($key === 'crawl-delay') {
            $policy['crawl_delay'] = max(0, min(3, (int) ceil((float) $value)));
        }
        if ($key === 'disallow' && $value !== '') {
            $disallows[] = $value;
        }
    }
    foreach ($disallows as $disallow) {
        if ($disallow !== '/' && strpos($path, $disallow) === 0) {
            $policy = ['allowed' => false, 'crawl_delay' => 0, 'reason' => 'robots_disallow'];
            break;
        }
        if ($disallow === '/') {
            $policy = ['allowed' => false, 'crawl_delay' => 0, 'reason' => 'robots_disallow_all'];
            break;
        }
    }
    set_transient($cache_key, $policy, DAY_IN_SECONDS);
    return $policy;
}

function ravenkey_harvester_http_json(string $url, array $args = []) {
    if (!ravenkey_harvester_domain_allowed($url)) {
        return new WP_Error('rk_harvester_domain_blocked', 'Source domain is not allowed.');
    }
    $robots = ravenkey_harvester_robots_policy($url);
    if (empty($robots['allowed'])) {
        return new WP_Error('rk_harvester_robots_blocked', 'Source path is blocked by robots.txt.');
    }
    if (!empty($robots['crawl_delay'])) {
        sleep((int) $robots['crawl_delay']);
    }
    $response = wp_remote_get($url, array_merge([
        'timeout' => 14,
        'redirection' => 2,
        'user-agent' => 'RavenKey-Village-Harvester/0.1; staff-reviewed research',
        'headers' => ['Accept' => 'application/json'],
    ], $args));
    if (is_wp_error($response)) {
        return $response;
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code < 200 || $code >= 300) {
        return new WP_Error('rk_harvester_http_error', 'Source returned HTTP ' . $code);
    }
    $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
    if (!is_array($decoded)) {
        return new WP_Error('rk_harvester_bad_json', 'Source returned invalid JSON.');
    }
    return $decoded;
}

function ravenkey_harvester_clean_text($value): string {
    if (is_array($value)) {
        $value = implode('; ', array_filter(array_map('ravenkey_harvester_clean_text', $value)));
    }
    return trim((string) preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $value)));
}

function ravenkey_harvester_normalize_terms(string $value): array {
    $terms = preg_split('/[^a-z0-9]+/i', strtolower($value));
    $terms = array_values(array_filter(array_map('trim', (array) $terms), static fn($term) => $term !== '' && strlen($term) > 2));
    return array_values(array_unique($terms));
}

function ravenkey_harvester_context_terms(string $village, string $region): array {
    $base = ravenkey_harvester_normalize_terms($village);
    $region_terms = ravenkey_harvester_normalize_terms($region);
    $alaska_terms = ['alaska', 'alaskan', 'yukon', 'koyukuk', 'arctic', 'bush', 'northwest', 'arctic', 'bering', 'aleutian', 'ak'];
    return array_values(array_unique(array_merge($base, $region_terms, $alaska_terms)));
}

function ravenkey_harvester_has_any_term(string $text, array $terms): bool {
    $haystack = strtolower($text);
    foreach ($terms as $term) {
        $term = strtolower(trim((string) $term));
        if ($term !== '' && str_contains($haystack, $term)) {
            return true;
        }
    }
    return false;
}

function ravenkey_harvester_result_is_relevant(string $text, string $village, string $region): bool {
    $text = strtolower($text);
    $village_terms = ravenkey_harvester_normalize_terms($village);
    $region_terms = ravenkey_harvester_normalize_terms($region);
    $alaska_terms = ['alaska', 'alaskan', 'yukon', 'koyukuk', 'arctic', 'bush', 'northwest', 'bering', 'aleutian', 'ak'];
    $has_village = ravenkey_harvester_has_any_term($text, $village_terms);
    $has_region = ravenkey_harvester_has_any_term($text, $region_terms);
    $has_alaska = ravenkey_harvester_has_any_term($text, $alaska_terms);
    if (!$has_village) {
        return false;
    }
    return $has_alaska || $has_region;
}

function ravenkey_harvester_append_audit(int $packet_id, string $action, array $meta = []): void {
    $keys = ravenkey_harvester_meta_keys();
    $entries = get_post_meta($packet_id, $keys['audit_log'], true);
    $entries = is_array($entries) ? $entries : [];
    $actor = get_user_by('id', (int) get_current_user_id());
    array_unshift($entries, [
        'time_gmt' => gmdate('c'),
        'actor_id' => (int) get_current_user_id(),
        'actor_name' => $actor instanceof WP_User ? (string) ($actor->display_name ?: $actor->user_login) : 'System',
        'action' => sanitize_key($action),
        'ip' => sanitize_text_field((string) ($_SERVER['REMOTE_ADDR'] ?? '')),
        'user_agent' => substr(sanitize_text_field((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255),
        'meta' => $meta,
    ]);
    update_post_meta($packet_id, $keys['audit_log'], array_slice($entries, 0, 80));
}

function ravenkey_harvester_source_record(string $section, string $fact, string $source_url, string $publisher, string $retrieved_at): array {
    $fact_id = substr(hash('sha1', $section . '|' . $fact . '|' . $source_url . '|' . $retrieved_at), 0, 16);
    return [
        'fact_id' => $fact_id,
        'section' => $section,
        'fact' => ravenkey_harvester_clean_text($fact),
        'source_url' => esc_url_raw($source_url),
        'publisher' => ravenkey_harvester_clean_text($publisher),
        'retrieved_at' => $retrieved_at,
    ];
}

function ravenkey_harvester_empty_findings(): array {
    return [
        'Overview' => [],
        'Governance/Tribal entities' => [],
        'History' => [],
        'Language/Culture' => [],
        'Education/Health/Infrastructure' => [],
        'Citations' => [],
    ];
}

function ravenkey_harvester_add_fact(array &$findings, string $section, string $fact, string $source_url, string $publisher, string $retrieved_at): void {
    $fact = ravenkey_harvester_clean_text($fact);
    if ($fact === '') {
        return;
    }
    if (!isset($findings[$section])) {
        $findings[$section] = [];
    }
    $findings[$section][] = ravenkey_harvester_source_record($section, $fact, $source_url, $publisher, $retrieved_at);
    $findings['Citations'][] = [
        'source_url' => esc_url_raw($source_url),
        'publisher' => ravenkey_harvester_clean_text($publisher),
        'retrieved_at' => $retrieved_at,
    ];
}

function ravenkey_harvester_detect_risks(string $text): array {
    $risks = [];
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text)) {
        $risks[] = 'email_detected_review_institutional_context';
    }
    if (preg_match('/(?:\+?1[\s.-]?)?\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}/', $text)) {
        $risks[] = 'phone_detected_review_institutional_context';
    }
    if (preg_match('/\b(?:facebook|instagram|linkedin|personal profile)\b/i', $text)) {
        $risks[] = 'possible_personal_profile_source_skipped';
    }
    return array_values(array_unique($risks));
}

function ravenkey_harvester_discover_loc(string $village, string $region, int $limit, array &$findings, array &$sources, array &$risk_flags): void {
    $query = trim('"' . $village . '" ' . $region);
    $url = add_query_arg([
        'fo' => 'json',
        'c' => min(25, max(1, $limit)),
        'at' => 'results',
        'query' => $query,
        'fa' => 'location:alaska',
    ], 'https://www.loc.gov/search/');
    $retrieved = gmdate('c');
    $data = ravenkey_harvester_http_json($url);
    if (is_wp_error($data)) {
        $risk_flags[] = 'loc_error:' . $data->get_error_message();
        return;
    }
    foreach ((array) ($data['results'] ?? []) as $row) {
        $title = ravenkey_harvester_clean_text($row['title'] ?? '');
        $description = ravenkey_harvester_clean_text($row['description'] ?? '');
        $combined = trim($title . ' ' . $description . ' ' . ravenkey_harvester_clean_text($row['subject'] ?? ''));
        if (!ravenkey_harvester_result_is_relevant($combined, $village, $region)) {
            continue;
        }
        $source_url = esc_url_raw((string) ($row['url'] ?? $row['id'] ?? 'https://www.loc.gov/'));
        $sources[] = ['publisher' => 'Library of Congress', 'url' => $source_url, 'retrieved_at' => $retrieved];
        ravenkey_harvester_add_fact($findings, 'History', $title ?: 'Library of Congress Nulato record', $source_url, 'Library of Congress', $retrieved);
        ravenkey_harvester_add_fact($findings, 'Overview', $description, $source_url, 'Library of Congress', $retrieved);
        $risk_flags = array_merge($risk_flags, ravenkey_harvester_detect_risks($combined));
    }
}

function ravenkey_harvester_discover_internet_archive(string $village, string $region, int $limit, array &$findings, array &$sources, array &$risk_flags): void {
    $query_args = [
        'q' => '(title:"' . $village . '" OR description:"' . $village . '" OR subject:"' . $village . '" OR text:"' . $village . '")',
        'rows' => (string) min(25, max(1, $limit)),
        'page' => '1',
        'output' => 'json',
    ];
    $fields = ['identifier', 'title', 'description', 'creator', 'date', 'subject', 'rights'];
    $field_query = implode('&', array_map(static fn($field) => 'fl[]=' . rawurlencode($field), $fields));
    $url = 'https://archive.org/advancedsearch.php?' . http_build_query($query_args) . '&' . $field_query;
    $retrieved = gmdate('c');
    $data = ravenkey_harvester_http_json($url);
    if (is_wp_error($data)) {
        $risk_flags[] = 'internet_archive_error:' . $data->get_error_message();
        return;
    }
    foreach ((array) ($data['response']['docs'] ?? []) as $row) {
        $identifier = ravenkey_harvester_clean_text($row['identifier'] ?? '');
        if ($identifier === '') {
            continue;
        }
        $source_url = 'https://archive.org/details/' . rawurlencode($identifier);
        $title = ravenkey_harvester_clean_text($row['title'] ?? $identifier);
        $description = ravenkey_harvester_clean_text($row['description'] ?? '');
        $subject = ravenkey_harvester_clean_text($row['subject'] ?? '');
        $combined = trim($title . ' ' . $description . ' ' . $subject);
        if (!ravenkey_harvester_result_is_relevant($combined, $village, trim($region . ' Alaska'))) {
            continue;
        }
        $sources[] = ['publisher' => 'Internet Archive', 'url' => $source_url, 'retrieved_at' => $retrieved];
        ravenkey_harvester_add_fact($findings, 'History', $title, $source_url, 'Internet Archive', $retrieved);
        ravenkey_harvester_add_fact($findings, 'Overview', $description, $source_url, 'Internet Archive', $retrieved);
        $risk_flags = array_merge($risk_flags, ravenkey_harvester_detect_risks($combined));
    }
}

function ravenkey_harvester_discover_census(string $village, array &$findings, array &$sources, array &$risk_flags): void {
    $source_url = 'https://data.census.gov/';
    $retrieved = gmdate('c');
    $sources[] = ['publisher' => 'U.S. Census Bureau', 'url' => $source_url, 'retrieved_at' => $retrieved];
    ravenkey_harvester_add_fact(
        $findings,
        'Overview',
        $village . ' should be verified against current Census Bureau community/profile tables before publication.',
        $source_url,
        'U.S. Census Bureau',
        $retrieved
    );
    $risk_flags[] = 'census_manual_verification_required';
}

function ravenkey_harvester_run_packet(int $packet_id): void {
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        return;
    }
    $keys = ravenkey_harvester_meta_keys();
    $status = (string) get_post_meta($packet_id, $keys['status'], true);
    if (!in_array($status, ['queued', 'failed'], true)) {
        return;
    }

    update_post_meta($packet_id, $keys['status'], 'running');
    wp_update_post(['ID' => $packet_id, 'post_status' => 'running']);
    ravenkey_harvester_append_audit($packet_id, 'run_started');

    $started = time();
    $stored_runtime = (int) get_post_meta($packet_id, $keys['max_runtime'], true);
    $stored_pages = (int) get_post_meta($packet_id, $keys['max_pages'], true);
    $max_runtime = $stored_runtime > 0 ? $stored_runtime : (int) apply_filters('ravenkey_harvester_max_runtime_seconds', 45);
    $max_pages = $stored_pages > 0 ? $stored_pages : (int) apply_filters('ravenkey_harvester_max_pages_per_run', 20);
    $max_runtime = max(10, min(120, $max_runtime));
    $max_pages = max(1, min(50, $max_pages));
    $run_sources = get_post_meta($packet_id, $keys['run_sources'], true);
    $run_sources = is_array($run_sources) && !empty($run_sources) ? array_values(array_intersect(array_keys(ravenkey_harvester_source_options()), array_map('strval', $run_sources))) : ['loc', 'internet_archive', 'census'];
    $village = ravenkey_harvester_clean_text(get_post_meta($packet_id, $keys['village_name'], true));
    $region = ravenkey_harvester_clean_text(get_post_meta($packet_id, $keys['region_keywords'], true));
    $findings = ravenkey_harvester_empty_findings();
    $sources = [];
    $risk_flags = [];

    try {
        if (in_array('loc', $run_sources, true)) {
            ravenkey_harvester_discover_loc($village, $region, $max_pages, $findings, $sources, $risk_flags);
        }
        if (in_array('internet_archive', $run_sources, true) && (time() - $started) < $max_runtime) {
            ravenkey_harvester_discover_internet_archive($village, $region, $max_pages, $findings, $sources, $risk_flags);
        }
        if (in_array('census', $run_sources, true) && (time() - $started) < $max_runtime) {
            ravenkey_harvester_discover_census($village, $findings, $sources, $risk_flags);
        }
        $sources = array_values(array_unique($sources, SORT_REGULAR));
        $risk_flags = array_values(array_unique(array_filter($risk_flags)));
        update_post_meta($packet_id, $keys['sources'], $sources);
        update_post_meta($packet_id, $keys['structured_findings'], $findings);
        update_post_meta($packet_id, $keys['risk_flags'], $risk_flags);
        update_post_meta($packet_id, $keys['status'], 'completed');
        wp_update_post([
            'ID' => $packet_id,
            'post_status' => 'completed',
            'post_content' => wp_json_encode($findings, JSON_PRETTY_PRINT),
        ]);
        ravenkey_harvester_append_audit($packet_id, 'run_completed', [
            'sources_count' => count($sources),
            'risk_count' => count($risk_flags),
            'runtime_seconds' => time() - $started,
        ]);
    } catch (Throwable $err) {
        $risk_flags[] = 'run_failed:' . $err->getMessage();
        update_post_meta($packet_id, $keys['risk_flags'], $risk_flags);
        update_post_meta($packet_id, $keys['status'], 'failed');
        wp_update_post(['ID' => $packet_id, 'post_status' => 'failed']);
        ravenkey_harvester_append_audit($packet_id, 'run_failed', ['error' => $err->getMessage()]);
    }
}
add_action('ravenkey_harvester_run_packet', 'ravenkey_harvester_run_packet');

function ravenkey_harvester_redirect(string $status, string $message, array $extra = []): void {
    wp_safe_redirect(add_query_arg(array_merge([
        'staff_status' => $status,
        'staff_message' => $message,
    ], $extra), home_url('/staff-tools-harvester/')));
    exit;
}

function ravenkey_staff_handle_harvester_create(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_nonce'] ?? ''), 'rk_harvester_create')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $rate_key = 'rk_harvester_rate_' . get_current_user_id();
    if (get_transient($rate_key)) {
        ravenkey_harvester_redirect('error', 'Please wait before starting another harvester run.');
    }
    set_transient($rate_key, '1', 60);

    $village = ravenkey_harvester_clean_text($_POST['village_name'] ?? '');
    $region = ravenkey_harvester_clean_text($_POST['region_keywords'] ?? '');
    $source_options = ravenkey_harvester_source_options();
    $settings = ravenkey_harvester_settings();
    $source_profile = sanitize_key((string) ($_POST['source_profile'] ?? $settings['default_source_profile']));
    if (!in_array($source_profile, ['defaults', 'all'], true) && !str_starts_with($source_profile, 'profile__')) {
        $source_profile = 'defaults';
    }
    $raw_sources = isset($_POST['run_sources']) && is_array($_POST['run_sources']) ? $_POST['run_sources'] : [];
    $run_sources = array_values(array_intersect(array_keys($source_options), array_map('sanitize_key', $raw_sources)));
    if ($source_profile === 'all') {
        $run_sources = array_keys($source_options);
    } elseif ($source_profile === 'defaults') {
        $run_sources = array_values(array_intersect(array_keys($source_options), (array) $settings['default_run_sources']));
    } elseif (str_starts_with($source_profile, 'profile__')) {
        $profile_slug = sanitize_key(substr($source_profile, strlen('profile__')));
        $profile = is_array($settings['source_profiles'][$profile_slug] ?? null) ? $settings['source_profiles'][$profile_slug] : [];
        $run_sources = array_values(array_intersect(array_keys($source_options), (array) ($profile['sources'] ?? [])));
    }
    if (empty($run_sources)) {
        ravenkey_harvester_redirect('error', 'Choose at least one source to search.');
    }
    $max_pages = max(1, min(50, (int) ($_POST['max_pages'] ?? $settings['default_max_pages'])));
    $max_runtime = max(10, min(120, (int) ($_POST['max_runtime'] ?? $settings['default_max_runtime'])));
    $pii_minimization = isset($_POST['pii_minimization']) ? (!empty($_POST['pii_minimization']) ? '1' : '0') : (string) $settings['default_pii_minimization'];
    if ($village === '' || strlen($village) > 120) {
        ravenkey_harvester_redirect('error', 'Village name is required.');
    }
    $run_id = 'rk-harvest-' . gmdate('Ymd-His') . '-' . wp_generate_password(6, false, false);
    $packet_id = wp_insert_post([
        'post_type' => ravenkey_research_packet_cpt(),
        'post_title' => $village . ' Research Packet',
        'post_status' => 'queued',
        'post_author' => get_current_user_id(),
        'post_content' => '',
    ], true);
    if (is_wp_error($packet_id)) {
        ravenkey_harvester_redirect('error', 'Could not create research packet.');
    }

    $keys = ravenkey_harvester_meta_keys();
    update_post_meta((int) $packet_id, $keys['village_name'], $village);
    update_post_meta((int) $packet_id, $keys['region_keywords'], $region);
    update_post_meta((int) $packet_id, $keys['run_id'], $run_id);
    update_post_meta((int) $packet_id, $keys['status'], 'queued');
    update_post_meta((int) $packet_id, $keys['created_by'], (int) get_current_user_id());
    update_post_meta((int) $packet_id, $keys['sources'], []);
    update_post_meta((int) $packet_id, $keys['structured_findings'], ravenkey_harvester_empty_findings());
    update_post_meta((int) $packet_id, $keys['risk_flags'], []);
    update_post_meta((int) $packet_id, $keys['run_sources'], $run_sources);
    update_post_meta((int) $packet_id, $keys['max_pages'], $max_pages);
    update_post_meta((int) $packet_id, $keys['max_runtime'], $max_runtime);
    update_post_meta((int) $packet_id, $keys['pii_minimization'], $pii_minimization);
    ravenkey_harvester_append_audit((int) $packet_id, 'packet_created', [
        'query' => $village,
        'region_keywords' => $region,
        'allowed_domains' => ravenkey_harvester_allowlist(),
        'run_sources' => $run_sources,
        'max_pages' => $max_pages,
        'max_runtime' => $max_runtime,
        'pii_minimization' => $pii_minimization,
        'max_depth' => 0,
    ]);
    wp_schedule_single_event(time() + 5, 'ravenkey_harvester_run_packet', [(int) $packet_id]);
    ravenkey_harvester_redirect('success', 'Research packet queued.', ['packet_id' => (int) $packet_id]);
}
add_action('admin_post_rk_harvester_create_packet', 'ravenkey_staff_handle_harvester_create');

function ravenkey_staff_handle_harvester_run_now(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_run_now_nonce'] ?? ''), 'rk_harvester_run_now')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }

    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }

    $keys = ravenkey_harvester_meta_keys();
    $status = (string) get_post_meta($packet_id, $keys['status'], true);
    if (!in_array($status, ['queued', 'failed'], true)) {
        ravenkey_harvester_redirect('error', 'Only queued or failed packets can be run now.', ['packet_id' => $packet_id]);
    }

    ravenkey_harvester_append_audit($packet_id, 'run_now_requested');
    ravenkey_harvester_run_packet($packet_id);
    $new_status = (string) get_post_meta($packet_id, $keys['status'], true);
    ravenkey_harvester_redirect(
        $new_status === 'completed' ? 'success' : 'error',
        'Run now finished with status: ' . ($new_status !== '' ? $new_status : 'unknown') . '.',
        ['packet_id' => $packet_id]
    );
}
add_action('admin_post_rk_harvester_run_now', 'ravenkey_staff_handle_harvester_run_now');

function ravenkey_staff_handle_harvester_settings_update(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_settings_nonce'] ?? ''), 'rk_harvester_settings')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }

    $source_options = ravenkey_harvester_source_options();
    $default_profile = sanitize_key((string) ($_POST['default_source_profile'] ?? 'defaults'));
    if (!in_array($default_profile, ['defaults', 'all'], true) && !str_starts_with($default_profile, 'profile__')) {
        $default_profile = 'defaults';
    }
    $raw_default_sources = isset($_POST['default_run_sources']) && is_array($_POST['default_run_sources']) ? $_POST['default_run_sources'] : [];
    $default_sources = array_values(array_intersect(array_keys($source_options), array_map('sanitize_key', $raw_default_sources)));
    if (empty($default_sources)) {
        $default_sources = ['loc', 'internet_archive'];
    }
    $existing_settings = ravenkey_harvester_settings();
    $profiles = is_array($existing_settings['source_profiles'] ?? null) ? $existing_settings['source_profiles'] : [];
    $profile_name = ravenkey_harvester_clean_text($_POST['profile_name'] ?? '');
    $raw_profile_sources = isset($_POST['profile_sources']) && is_array($_POST['profile_sources']) ? $_POST['profile_sources'] : [];
    $profile_sources = array_values(array_intersect(array_keys($source_options), array_map('sanitize_key', $raw_profile_sources)));
    if ($profile_name !== '' && !empty($profile_sources)) {
        $profile_slug = sanitize_key($profile_name);
        if ($profile_slug !== '') {
            $profiles[$profile_slug] = [
                'name' => $profile_name,
                'sources' => $profile_sources,
            ];
        }
    }
    $raw_delete_profiles = isset($_POST['delete_profiles']) && is_array($_POST['delete_profiles']) ? $_POST['delete_profiles'] : [];
    foreach (array_map('sanitize_key', $raw_delete_profiles) as $delete_slug) {
        unset($profiles[$delete_slug]);
        if ($default_profile === 'profile__' . $delete_slug) {
            $default_profile = 'defaults';
        }
    }

    $settings = [
        'default_source_profile' => $default_profile,
        'default_run_sources' => $default_sources,
        'source_profiles' => $profiles,
        'default_max_pages' => max(1, min(50, (int) ($_POST['default_max_pages'] ?? 20))),
        'default_max_runtime' => max(10, min(120, (int) ($_POST['default_max_runtime'] ?? 45))),
        'default_pii_minimization' => !empty($_POST['default_pii_minimization']) ? '1' : '0',
    ];
    update_option('ravenkey_harvester_settings', $settings, false);

    $allowed = ravenkey_harvester_parse_domain_list(wp_unslash((string) ($_POST['allowed_domains'] ?? '')));
    $denied = ravenkey_harvester_parse_domain_list(wp_unslash((string) ($_POST['denied_domains'] ?? '')));
    if (empty($allowed)) {
        $allowed = ravenkey_harvester_default_allowlist();
    }
    update_option('ravenkey_harvester_allowed_domains', $allowed, false);
    update_option('ravenkey_harvester_denied_domains', $denied, false);

    ravenkey_harvester_redirect('success', 'Harvester settings updated.');
}
add_action('admin_post_rk_harvester_settings_update', 'ravenkey_staff_handle_harvester_settings_update');

function ravenkey_staff_handle_harvester_source_policy(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_source_policy_nonce'] ?? ''), 'rk_harvester_source_policy')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $allowed = ravenkey_harvester_parse_domain_list(wp_unslash((string) ($_POST['allowed_domains'] ?? '')));
    $denied = ravenkey_harvester_parse_domain_list(wp_unslash((string) ($_POST['denied_domains'] ?? '')));
    if (empty($allowed)) {
        ravenkey_harvester_redirect('error', 'At least one allowed domain is required.');
    }
    update_option('ravenkey_harvester_allowed_domains', $allowed, false);
    update_option('ravenkey_harvester_denied_domains', $denied, false);
    delete_transient('rk_harvester_source_policy_saved');
    set_transient('rk_harvester_source_policy_saved', [
        'actor_id' => (int) get_current_user_id(),
        'time_gmt' => gmdate('c'),
        'allowed_count' => count($allowed),
        'denied_count' => count($denied),
    ], DAY_IN_SECONDS);
    ravenkey_harvester_redirect('success', 'Harvester source policy updated.');
}
add_action('admin_post_rk_harvester_source_policy', 'ravenkey_staff_handle_harvester_source_policy');

function ravenkey_staff_handle_harvester_review(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_review_nonce'] ?? ''), 'rk_harvester_review')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    $keys = ravenkey_harvester_meta_keys();
    update_post_meta($packet_id, $keys['review_notes'], sanitize_textarea_field((string) ($_POST['review_notes'] ?? '')));
    update_post_meta($packet_id, $keys['reviewed_by'], (int) get_current_user_id());
    update_post_meta($packet_id, $keys['status'], 'reviewed');
    wp_update_post(['ID' => $packet_id, 'post_status' => 'reviewed']);
    ravenkey_harvester_append_audit($packet_id, 'packet_reviewed');
    ravenkey_harvester_redirect('success', 'Research packet marked reviewed.', ['packet_id' => $packet_id]);
}
add_action('admin_post_rk_harvester_review_packet', 'ravenkey_staff_handle_harvester_review');

function ravenkey_staff_handle_harvester_update_findings(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_findings_nonce'] ?? ''), 'rk_harvester_findings')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    $raw_json = wp_unslash((string) ($_POST['structured_findings_json'] ?? ''));
    $decoded = json_decode($raw_json, true);
    if (!is_array($decoded)) {
        ravenkey_harvester_redirect('error', 'Structured findings JSON is invalid.', ['packet_id' => $packet_id]);
    }
    $keys = ravenkey_harvester_meta_keys();
    update_post_meta($packet_id, $keys['structured_findings'], $decoded);
    wp_update_post([
        'ID' => $packet_id,
        'post_content' => wp_json_encode($decoded, JSON_PRETTY_PRINT),
    ]);
    ravenkey_harvester_append_audit($packet_id, 'findings_updated');
    ravenkey_harvester_redirect('success', 'Structured findings updated.', ['packet_id' => $packet_id]);
}
add_action('admin_post_rk_harvester_update_findings', 'ravenkey_staff_handle_harvester_update_findings');

function ravenkey_staff_handle_harvester_sections(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_sections_nonce'] ?? ''), 'rk_harvester_sections')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    $keys = ravenkey_harvester_meta_keys();
    $findings = get_post_meta($packet_id, $keys['structured_findings'], true);
    $findings = is_array($findings) ? $findings : ravenkey_harvester_empty_findings();
    $allowed = array_keys($findings);
    $selected = isset($_POST['included_sections']) && is_array($_POST['included_sections']) ? $_POST['included_sections'] : [];
    $selected = array_values(array_intersect($allowed, array_map('sanitize_text_field', $selected)));
    update_post_meta($packet_id, $keys['included_sections'], $selected);
    $selected_fact_ids = isset($_POST['included_fact_ids']) && is_array($_POST['included_fact_ids']) ? $_POST['included_fact_ids'] : [];
    $selected_fact_ids = array_values(array_unique(array_filter(array_map('sanitize_text_field', $selected_fact_ids))));
    update_post_meta($packet_id, $keys['included_fact_ids'], $selected_fact_ids);
    ravenkey_harvester_append_audit($packet_id, 'included_sections_updated', ['included_sections' => $selected]);
    ravenkey_harvester_redirect('success', 'Metadata sections updated.', ['packet_id' => $packet_id]);
}
add_action('admin_post_rk_harvester_update_sections', 'ravenkey_staff_handle_harvester_sections');

function ravenkey_staff_handle_harvester_delete_section(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_delete_section_nonce'] ?? ''), 'rk_harvester_delete_section')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $section = sanitize_text_field((string) ($_POST['section'] ?? ''));
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    if ($section === '' || $section === 'Citations') {
        ravenkey_harvester_redirect('error', 'That section cannot be deleted.', ['packet_id' => $packet_id]);
    }

    $keys = ravenkey_harvester_meta_keys();
    $findings = get_post_meta($packet_id, $keys['structured_findings'], true);
    $findings = is_array($findings) ? $findings : ravenkey_harvester_empty_findings();
    if (!array_key_exists($section, $findings)) {
        ravenkey_harvester_redirect('error', 'Section not found.', ['packet_id' => $packet_id]);
    }
    unset($findings[$section]);
    update_post_meta($packet_id, $keys['structured_findings'], $findings);
    wp_update_post([
        'ID' => $packet_id,
        'post_content' => wp_json_encode($findings, JSON_PRETTY_PRINT),
    ]);

    $included_sections = get_post_meta($packet_id, $keys['included_sections'], true);
    if (is_array($included_sections)) {
        $included_sections = array_values(array_diff(array_map('strval', $included_sections), [$section]));
        update_post_meta($packet_id, $keys['included_sections'], $included_sections);
    }

    ravenkey_harvester_append_audit($packet_id, 'section_deleted', ['section' => $section]);
    ravenkey_harvester_redirect('success', 'Review section deleted.', ['packet_id' => $packet_id]);
}
add_action('admin_post_rk_harvester_delete_section', 'ravenkey_staff_handle_harvester_delete_section');

function ravenkey_staff_handle_harvester_delete_packet(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_delete_nonce'] ?? ''), 'rk_harvester_delete')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    ravenkey_harvester_append_audit($packet_id, 'packet_deleted', [
        'deleted_by' => (int) get_current_user_id(),
        'title' => get_the_title($packet_id),
    ]);
    $deleted = wp_delete_post($packet_id, true);
    if (!$deleted instanceof WP_Post) {
        ravenkey_harvester_redirect('error', 'Could not delete research packet.', ['packet_id' => $packet_id]);
    }
    ravenkey_harvester_redirect('success', 'Research packet deleted.');
}
add_action('admin_post_rk_harvester_delete_packet', 'ravenkey_staff_handle_harvester_delete_packet');

function ravenkey_staff_handle_harvester_bulk_delete(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_bulk_delete_nonce'] ?? ''), 'rk_harvester_bulk_delete')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $raw_ids = isset($_POST['packet_ids']) && is_array($_POST['packet_ids']) ? $_POST['packet_ids'] : [];
    $packet_ids = array_values(array_unique(array_filter(array_map('intval', $raw_ids), static fn($id) => $id > 0)));
    if (empty($packet_ids)) {
        ravenkey_harvester_redirect('error', 'Select at least one research packet.');
    }
    if (count($packet_ids) > 50) {
        ravenkey_harvester_redirect('error', 'Bulk delete is limited to 50 packets at a time.');
    }
    $confirm = strtoupper(trim((string) ($_POST['bulk_delete_confirm'] ?? '')));
    if ($confirm !== 'DELETE') {
        ravenkey_harvester_redirect('error', 'Bulk delete confirmation text did not match.');
    }

    $deleted = 0;
    $skipped = 0;
    foreach ($packet_ids as $packet_id) {
        $post = get_post($packet_id);
        if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
            $skipped++;
            continue;
        }
        ravenkey_harvester_append_audit($packet_id, 'packet_bulk_deleted', [
            'deleted_by' => (int) get_current_user_id(),
            'title' => get_the_title($packet_id),
        ]);
        if (wp_delete_post($packet_id, true) instanceof WP_Post) {
            $deleted++;
            continue;
        }
        $skipped++;
    }

    if ($deleted < 1) {
        ravenkey_harvester_redirect('error', sprintf('No research packets were deleted. Skipped %d.', $skipped));
    }
    ravenkey_harvester_redirect('success', sprintf('Deleted %d research packet%s. Skipped %d.', $deleted, $deleted === 1 ? '' : 's', $skipped));
}
add_action('admin_post_rk_harvester_bulk_delete', 'ravenkey_staff_handle_harvester_bulk_delete');

function ravenkey_harvester_build_draft_metadata(int $packet_id): array {
    $keys = ravenkey_harvester_meta_keys();
    $village = ravenkey_harvester_clean_text(get_post_meta($packet_id, $keys['village_name'], true));
    $findings = get_post_meta($packet_id, $keys['structured_findings'], true);
    $findings = is_array($findings) ? $findings : ravenkey_harvester_empty_findings();
    $included_sections = get_post_meta($packet_id, $keys['included_sections'], true);
    $included_sections = is_array($included_sections) ? array_values(array_filter(array_map('strval', $included_sections))) : [];
    $has_included_fact_ids_meta = metadata_exists('post', $packet_id, $keys['included_fact_ids']);
    $included_fact_ids = get_post_meta($packet_id, $keys['included_fact_ids'], true);
    $included_fact_ids = is_array($included_fact_ids) ? array_values(array_map('strval', $included_fact_ids)) : [];
    if (empty($included_sections)) {
        $included_sections = ['Overview', 'Governance/Tribal entities', 'History', 'Language/Culture', 'Education/Health/Infrastructure'];
    }
    $summary_bits = [];
    foreach ($included_sections as $section) {
        if ($section === 'Citations') {
            continue;
        }
        foreach ((array) ($findings[$section] ?? []) as $fact) {
            $fact_id = (string) ($fact['fact_id'] ?? '');
            if ($has_included_fact_ids_meta && $fact_id !== '' && !in_array($fact_id, $included_fact_ids, true)) {
                continue;
            }
            if (!empty($fact['fact'])) {
                $summary_bits[] = (string) $fact['fact'];
            }
            if (count($summary_bits) >= 5) {
                break 2;
            }
        }
    }
    return [
        'collection' => [
            'title' => $village . ' Research Collection',
            'description' => implode(' ', $summary_bits),
            'spatial' => $village,
            'identifier' => sanitize_title($village),
            'subject' => 'Village research packet',
            'selected_fact_ids' => $included_fact_ids,
        ],
        'items' => [
            [
                'title' => $village . ' Village Intelligence Research Packet',
                'description' => implode(' ', $summary_bits),
                'type' => 'Research Packet',
                'rights' => 'Staff draft. Requires editorial review before public reuse.',
                'source_packet_id' => $packet_id,
                'included_sections' => $included_sections,
                'selected_fact_ids' => $included_fact_ids,
            ],
        ],
    ];
}

function ravenkey_harvester_get_draft_metadata(int $packet_id): array {
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        return [];
    }
    $keys = ravenkey_harvester_meta_keys();
    $draft = get_post_meta($packet_id, $keys['draft_metadata'], true);
    if (!is_array($draft) || empty($draft)) {
        $draft = ravenkey_harvester_build_draft_metadata($packet_id);
    }
    $sources = get_post_meta($packet_id, $keys['sources'], true);
    $sources = is_array($sources) ? $sources : [];
    $run_id = ravenkey_harvester_clean_text(get_post_meta($packet_id, $keys['run_id'], true));
    $draft['packet'] = [
        'id' => $packet_id,
        'title' => get_the_title($packet_id),
        'run_id' => $run_id,
        'sources' => $sources,
    ];
    return $draft;
}

function ravenkey_harvester_prefill_for_collection(int $packet_id): array {
    $draft = ravenkey_harvester_get_draft_metadata($packet_id);
    if (empty($draft['collection']) || !is_array($draft['collection'])) {
        return [];
    }
    $collection = $draft['collection'];
    $source_count = is_array($draft['packet']['sources'] ?? null) ? count($draft['packet']['sources']) : 0;
    return [
        'packet_id' => $packet_id,
        'title' => (string) ($collection['title'] ?? ''),
        'community' => (string) ($collection['spatial'] ?? ''),
        'description' => trim((string) ($collection['description'] ?? '') . "\n\nResearch packet: " . (string) ($draft['packet']['run_id'] ?? '') . '. Sources reviewed: ' . $source_count . '.'),
    ];
}

function ravenkey_harvester_prefill_for_item(int $packet_id): array {
    $draft = ravenkey_harvester_get_draft_metadata($packet_id);
    $item = is_array($draft['items'][0] ?? null) ? $draft['items'][0] : [];
    if (empty($item)) {
        return [];
    }
    $packet_sources = is_array($draft['packet']['sources'] ?? null) ? $draft['packet']['sources'] : [];
    $first_source = $packet_sources[0]['url'] ?? '';
    return [
        'packet_id' => $packet_id,
        'title' => (string) ($item['title'] ?? ''),
        'type' => (string) ($item['type'] ?? 'Research Packet'),
        'community' => (string) ($draft['collection']['spatial'] ?? ''),
        'rights' => (string) ($item['rights'] ?? 'Staff draft. Requires editorial review before public reuse.'),
        'source' => (string) $first_source,
        'description' => trim((string) ($item['description'] ?? '') . "\n\nResearch packet ID: " . $packet_id . '. Included sections: ' . implode(', ', (array) ($item['included_sections'] ?? [])) . '.'),
    ];
}

function ravenkey_staff_handle_harvester_create_metadata(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_metadata_nonce'] ?? ''), 'rk_harvester_metadata')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    $keys = ravenkey_harvester_meta_keys();
    update_post_meta($packet_id, $keys['draft_metadata'], ravenkey_harvester_build_draft_metadata($packet_id));
    ravenkey_harvester_append_audit($packet_id, 'draft_metadata_created');
    ravenkey_harvester_redirect('success', 'Draft collection and item metadata created.', ['packet_id' => $packet_id]);
}
add_action('admin_post_rk_harvester_create_metadata', 'ravenkey_staff_handle_harvester_create_metadata');

function ravenkey_staff_handle_harvester_attach_village(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        ravenkey_harvester_redirect('error', 'Tool management permission required.');
    }
    if (!wp_verify_nonce((string) ($_POST['rk_harvester_attach_nonce'] ?? ''), 'rk_harvester_attach')) {
        ravenkey_harvester_redirect('error', 'Security check failed.');
    }
    $packet_id = (int) ($_POST['packet_id'] ?? 0);
    $keys = ravenkey_harvester_meta_keys();
    $village = ravenkey_harvester_clean_text(get_post_meta($packet_id, $keys['village_name'], true));
    if ($packet_id < 1 || $village === '') {
        ravenkey_harvester_redirect('error', 'Research packet not found.');
    }
    $village_post = get_page_by_path(sanitize_title($village), OBJECT, 'village');
    if (!$village_post instanceof WP_Post) {
        ravenkey_harvester_redirect('error', 'Matching village page not found.');
    }
    $attached = get_post_meta((int) $village_post->ID, '_rk_research_packet_ids', true);
    $attached = is_array($attached) ? array_map('intval', $attached) : [];
    $attached[] = $packet_id;
    update_post_meta((int) $village_post->ID, '_rk_research_packet_ids', array_values(array_unique(array_filter($attached))));
    update_post_meta($packet_id, $keys['attached_village_id'], (int) $village_post->ID);
    ravenkey_harvester_append_audit($packet_id, 'attached_to_village', ['village_id' => (int) $village_post->ID]);
    ravenkey_harvester_redirect('success', 'Research packet attached to the village review queue.', ['packet_id' => $packet_id]);
}
add_action('admin_post_rk_harvester_attach_village', 'ravenkey_staff_handle_harvester_attach_village');

function ravenkey_staff_handle_harvester_export(): void {
    if (!ravenkey_current_user_can_manage_tools()) {
        wp_die('Tool management permission required.', 403);
    }
    $packet_id = (int) ($_GET['packet_id'] ?? 0);
    if (!wp_verify_nonce((string) ($_GET['_wpnonce'] ?? ''), 'rk_harvester_export_' . $packet_id)) {
        wp_die('Security check failed.', 403);
    }
    $post = get_post($packet_id);
    if (!$post instanceof WP_Post || $post->post_type !== ravenkey_research_packet_cpt()) {
        wp_die('Research packet not found.', 404);
    }
    $keys = ravenkey_harvester_meta_keys();
    $findings = get_post_meta($packet_id, $keys['structured_findings'], true);
    $findings = is_array($findings) ? $findings : [];
    $village = ravenkey_harvester_clean_text(get_post_meta($packet_id, $keys['village_name'], true));
    $lines = ['# ' . $village . ' Research Packet', ''];
    foreach ($findings as $section => $items) {
        $lines[] = '## ' . $section;
        foreach ((array) $items as $item) {
            $fact = ravenkey_harvester_clean_text($item['fact'] ?? $item['source_url'] ?? '');
            if ($fact === '') {
                continue;
            }
            $source = esc_url_raw((string) ($item['source_url'] ?? ''));
            $publisher = ravenkey_harvester_clean_text($item['publisher'] ?? '');
            $retrieved = ravenkey_harvester_clean_text($item['retrieved_at'] ?? '');
            $lines[] = '- ' . $fact . ($source ? ' [' . $publisher . ', retrieved ' . $retrieved . '](' . $source . ')' : '');
        }
        $lines[] = '';
    }
    ravenkey_harvester_append_audit($packet_id, 'packet_exported');
    nocache_headers();
    header('Content-Type: text/markdown; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . sanitize_file_name($village . '-research-packet.md') . '"');
    echo implode("\n", $lines);
    exit;
}
add_action('admin_post_rk_harvester_export_packet', 'ravenkey_staff_handle_harvester_export');

function ravenkey_harvester_recent_packets(int $limit = 20): array {
    return get_posts([
        'post_type' => ravenkey_research_packet_cpt(),
        'post_status' => array_keys(ravenkey_harvester_packet_statuses()),
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'DESC',
        'suppress_filters' => true,
    ]);
}

function ravenkey_harvester_claim_stale_running_packets(int $stale_minutes = 30): int {
    $keys = ravenkey_harvester_meta_keys();
    $query = new WP_Query([
        'post_type' => ravenkey_research_packet_cpt(),
        'post_status' => 'running',
        'posts_per_page' => 25,
        'date_query' => [
            [
                'column' => 'post_modified_gmt',
                'before' => $stale_minutes . ' minutes ago',
            ],
        ],
        'fields' => 'ids',
        'suppress_filters' => true,
        'no_found_rows' => true,
    ]);
    $reset = 0;
    foreach ((array) $query->posts as $packet_id) {
        $packet_id = (int) $packet_id;
        update_post_meta($packet_id, $keys['status'], 'queued');
        wp_update_post(['ID' => $packet_id, 'post_status' => 'queued']);
        ravenkey_harvester_append_audit($packet_id, 'stale_running_reset', ['stale_minutes' => $stale_minutes]);
        $reset++;
    }
    return $reset;
}

function ravenkey_harvester_run_due_queue(int $limit = 3): array {
    $keys = ravenkey_harvester_meta_keys();
    $limit = max(1, min(10, $limit));
    $reset = ravenkey_harvester_claim_stale_running_packets();
    $query = new WP_Query([
        'post_type' => ravenkey_research_packet_cpt(),
        'post_status' => 'queued',
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'ASC',
        'fields' => 'ids',
        'suppress_filters' => true,
        'no_found_rows' => true,
    ]);
    $processed = 0;
    foreach ((array) $query->posts as $packet_id) {
        ravenkey_harvester_run_packet((int) $packet_id);
        $processed++;
    }
    return [
        'processed' => $processed,
        'reset_stale' => $reset,
        'remaining_queued' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'queued'),
        'running' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'running'),
        'completed' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'completed'),
        'failed' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'failed'),
        'reviewed' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'reviewed'),
        'meta_key_status' => $keys['status'],
    ];
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('ravenkey harvester run-queue', static function (array $args, array $assoc_args): void {
        $limit = isset($assoc_args['limit']) ? (int) $assoc_args['limit'] : 3;
        $summary = ravenkey_harvester_run_due_queue($limit);
        WP_CLI::line(wp_json_encode($summary));
    });

    WP_CLI::add_command('ravenkey harvester status', static function (): void {
        WP_CLI::line(wp_json_encode([
            'queued' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'queued'),
            'running' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'running'),
            'completed' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'completed'),
            'failed' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'failed'),
            'reviewed' => ravenkey_count_posts_with_status(ravenkey_research_packet_cpt(), 'reviewed'),
        ]));
    });
}
