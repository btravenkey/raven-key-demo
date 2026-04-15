<?php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
/**
 * Plugin Name: Ravenkey Archive Bridge
 * Description: Bridge between the Ravenkey WordPress portal, mobile clients, and the Omeka S archive API.
 * Version: 0.1.0
 * Author: Ravenkey
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Ravenkey_Archive_Bridge {
    private const OPTION_NAME = 'ravenkey_archive_bridge_options';
    private const CACHE_GROUP = 'ravenkey_archive_bridge_v2';

    public function __construct() {
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_shortcode('ravenkey_omeka_items', [$this, 'render_items_shortcode']);
        add_shortcode('ravenkey_omeka_item_sets', [$this, 'render_item_sets_shortcode']);
        add_shortcode('ravenkey_omeka_search_form', [$this, 'render_search_form_shortcode']);
        add_shortcode('ravenkey_omeka_community_showcase', [$this, 'render_community_showcase_shortcode']);
        add_shortcode('ravenkey_omeka_village_showcase', [$this, 'render_village_showcase_shortcode']);
    }

    public static function activate(): void {
        if (!get_option(self::OPTION_NAME)) {
            add_option(self::OPTION_NAME, self::default_options());
        }
    }

    public function register_settings_page(): void {
        add_options_page(
            'Ravenkey Archive Bridge',
            'Ravenkey Archive Bridge',
            'manage_options',
            'ravenkey-archive-bridge',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings(): void {
        register_setting(
            'ravenkey_archive_bridge',
            self::OPTION_NAME,
            [
                'sanitize_callback' => [$this, 'sanitize_options'],
                'default' => self::default_options(),
            ]
        );

        add_settings_section(
            'ravenkey_archive_bridge_main',
            'Omeka API Settings',
            function (): void {
                echo '<p>Configure the Omeka S archive connection and mobile API behavior used by the Ravenkey portal.</p>';
            },
            'ravenkey-archive-bridge'
        );

        $fields = [
            'api_base_url' => 'API Base URL',
            'site_slug' => 'Site Slug',
            'community_property_term' => 'Community Property Term',
            'village_key_property_term' => 'Village Key Property Term',
            'record_type_property_term' => 'Record Type Property Term',
            'search_path' => 'Search Path',
            'cache_ttl' => 'Cache TTL (seconds)',
            'api_key_identity' => 'Bridge Read API Key Identity',
            'api_key_credential' => 'Bridge Read API Key Credential',
            'publish_api_key_identity' => 'Mobile Publish API Key Identity',
            'publish_api_key_credential' => 'Mobile Publish API Key Credential',
            'purge_api_key' => 'Cache Purge API Key',
            'mobile_request_email' => 'Mobile Request Email',
            'mobile_token_ttl' => 'Mobile Token TTL (seconds)',
        ];

        foreach ($fields as $key => $label) {
            add_settings_field(
                $key,
                $label,
                [$this, 'render_text_field'],
                'ravenkey-archive-bridge',
                'ravenkey_archive_bridge_main',
                ['key' => $key, 'label' => $label]
            );
        }
    }

    public function sanitize_options(array $input): array {
        $defaults = self::default_options();
        $output = [];

        foreach ($defaults as $key => $default) {
            $value = $input[$key] ?? $default;
            if ($key === 'cache_ttl') {
                $output[$key] = max(60, (int) $value);
                continue;
            }
            if ($key === 'mobile_token_ttl') {
                $output[$key] = max(300, min(604800, (int) $value));
                continue;
            }
            $output[$key] = is_string($value) ? trim($value) : $default;
        }

        $output['api_base_url'] = untrailingslashit($output['api_base_url']);
        $output['search_path'] = '/' . ltrim($output['search_path'], '/');

        return $output;
    }

    public function render_text_field(array $args): void {
        $options = $this->get_options();
        $key = $args['key'];
        $type = in_array($key, ['api_key_credential', 'publish_api_key_credential', 'purge_api_key'], true) ? 'password' : 'text';
        printf(
            '<input type="%s" class="regular-text" name="%s[%s]" value="%s" autocomplete="off" />',
            esc_attr($type),
            esc_attr(self::OPTION_NAME),
            esc_attr($key),
            esc_attr((string) $options[$key])
        );

        if ($key === 'community_property_term') {
            echo '<p class="description">Default is <code>dcterms:spatial</code>.</p>';
        }
        if ($key === 'village_key_property_term') {
            echo '<p class="description">Default is <code>dcterms:identifier</code>.</p>';
        }
        if ($key === 'record_type_property_term') {
            echo '<p class="description">Default is <code>dcterms:type</code>.</p>';
        }
        if ($key === 'mobile_request_email') {
            echo '<p class="description">Account requests from the mobile app are sent here.</p>';
        }
        if ($key === 'mobile_token_ttl') {
            echo '<p class="description">How long mobile bearer tokens remain valid.</p>';
        }
        if ($key === 'api_key_identity' || $key === 'api_key_credential') {
            echo '<p class="description">Used for bridge and archive read operations.</p>';
        }
        if ($key === 'publish_api_key_identity' || $key === 'publish_api_key_credential') {
            echo '<p class="description">Used only by the mobile publish endpoint for archive writes.</p>';
        }
        if ($key === 'purge_api_key') {
            echo '<p class="description">Used only by the cache purge endpoint. Can also be set with <code>RAVENKEY_PURGE_API_KEY</code>.</p>';
        }
    }

    public function render_settings_page(): void {
        ?>
        <div class="wrap">
            <h1>Ravenkey Archive Bridge</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('ravenkey_archive_bridge');
                do_settings_sections('ravenkey-archive-bridge');
                submit_button();
                ?>
            </form>
            <h2>Shortcodes</h2>
            <p><code>[ravenkey_omeka_items village_key="nulato" limit="6"]</code></p>
            <p><code>[ravenkey_omeka_item_sets limit="6"]</code></p>
            <p><code>[ravenkey_omeka_village_showcase village_key="nulato" limit="4"]</code></p>
            <p><code>[ravenkey_omeka_community_showcase community="Nulato" limit="4"]</code></p>
            <p><code>[ravenkey_omeka_search_form]</code></p>
            <h2>Mobile API</h2>
            <p><code>POST /wp-json/ravenkey/v1/mobile-login</code></p>
            <p><code>GET /wp-json/ravenkey/v1/mobile-session</code></p>
            <p><code>POST /wp-json/ravenkey/v1/mobile-request-access</code></p>
        </div>
        <?php
    }

    public function register_rest_routes(): void {
        register_rest_route('ravenkey/v1', '/mobile-login', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_mobile_login'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/mobile-session', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_mobile_session'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/mobile-request-access', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_mobile_request_access'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/mobile-publish', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_mobile_publish'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/mobile-review-items', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_mobile_review_items'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/mobile-review-items/(?P<id>\d+)/approve', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_mobile_review_approve'],
            'permission_callback' => '__return_true',
        ]);

        // #1 Unified Search: query both WordPress pages/villages AND Omeka items
        register_rest_route('ravenkey/v1', '/search', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_unified_search'],
            'permission_callback' => '__return_true',
            'args' => [
                'q' => [
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'limit' => [
                    'default' => 8,
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);

        // #4 Cache Invalidation: Omeka webhook or admin can call this to purge transient cache
        register_rest_route('ravenkey/v1', '/purge-cache', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_purge_cache'],
            'permission_callback' => [$this, 'verify_purge_cache_request'],
        ]);
    }

    /**
     * #1 Unified Search handler — queries WordPress (pages, villages) and Omeka resources.
     * Supports scope=archive for archive-only results.
     */
    public function handle_unified_search(WP_REST_Request $request) {
        $q     = trim((string) $request->get_param('q'));
        $limit = min(20, max(1, (int) $request->get_param('limit')));
        $scope = strtolower(trim((string) $request->get_param('scope')));
        $archiveOnly = ($scope === 'archive');

        if ($q === '') {
            return rest_ensure_response(['results' => [], 'total' => 0]);
        }

        $results = [];
        $seenUrls = [];
        $append_result = function (array $result) use (&$results, &$seenUrls): void {
            $url = trim((string) ($result['url'] ?? ''));
            if ($url === '' || isset($seenUrls[$url])) {
                return;
            }
            $seenUrls[$url] = true;
            $results[] = $result;
        };

        if (!$archiveOnly) {
            // Search WordPress posts (pages, villages)
            $wp_query = new WP_Query([
                's'              => $q,
                'post_type'      => ['page', 'village'],
                'posts_per_page' => $limit,
                'post_status'    => 'publish',
            ]);
            foreach ($wp_query->posts as $post) {
                $append_result([
                    'type'     => $post->post_type,
                    'title'    => $post->post_title,
                    'excerpt'  => wp_trim_words($post->post_excerpt ?: $post->post_content, 20),
                    'url'      => get_permalink($post),
                    'source'   => 'portal',
                    'resource' => 'post',
                ]);
            }
            wp_reset_postdata();
        }

        // Search Omeka item sets (collections)
        $omeka_item_sets = $this->request('item_sets', [
            'fulltext_search' => $q,
            'per_page'        => $limit,
            'sort_by'         => 'created',
            'sort_order'      => 'desc',
        ]);
        if (!is_wp_error($omeka_item_sets)) {
            foreach ($omeka_item_sets as $itemSet) {
                $title   = $this->extract_value($itemSet, 'dcterms:title');
                $summary = $this->extract_value($itemSet, 'dcterms:description');
                $url     = $this->get_resource_url($itemSet);
                if ($title === '' || $url === '#') {
                    continue;
                }
                $append_result([
                    'type'     => 'Collection',
                    'title'    => $title,
                    'excerpt'  => wp_trim_words($summary, 20),
                    'url'      => $url,
                    'source'   => 'archive',
                    'resource' => 'item_set',
                ]);
            }
        }

        // Search Omeka items via the archive API
        $omeka_items = $this->request('items', [
            'fulltext_search' => $q,
            'per_page'        => $limit,
            'sort_by'         => 'created',
            'sort_order'      => 'desc',
        ]);

        if (!is_wp_error($omeka_items)) {
            foreach ($omeka_items as $item) {
                $title   = $this->extract_value($item, 'dcterms:title');
                $summary = $this->extract_value($item, 'dcterms:description');
                $type    = $this->extract_value($item, 'dcterms:type');
                $url     = $this->get_resource_url($item);
                if ($title === '' || $url === '#') {
                    continue;
                }
                $append_result([
                    'type'     => $type ?: 'Archive Item',
                    'title'    => $title,
                    'excerpt'  => wp_trim_words($summary, 20),
                    'url'      => $url,
                    'source'   => 'archive',
                    'resource' => 'item',
                ]);
            }
        }

        return rest_ensure_response([
            'results' => $results,
            'total'   => count($results),
            'query'   => $q,
            'scope'   => $archiveOnly ? 'archive' : 'all',
        ]);
    }

    /**
     * #4 Cache Invalidation: verify the purge request before clearing.
     */
    public function verify_purge_cache_request(WP_REST_Request $request): bool {
        // Allow admins
        if (current_user_can('manage_options')) {
            return true;
        }

        // Non-admin purge requests must use a dedicated purge key.
        $provided = trim((string) $request->get_header('x_ravenkey_purge_key'));
        $expected = $this->get_purge_api_key($this->get_options());
        return $expected !== '' && hash_equals($expected, $provided);
    }

    /**
     * #4 Cache Invalidation handler — clears all Ravenkey archive transients.
     */
    public function handle_purge_cache(WP_REST_Request $request) {
        $this->clear_archive_cache();
        return rest_ensure_response([
            'purged' => true,
            'message' => 'Ravenkey archive cache cleared.',
            'timestamp' => gmdate('c'),
        ]);
    }


    public function enqueue_assets(): void {
        wp_register_style(
            'ravenkey-archive-bridge',
            plugins_url('styles.css', __FILE__),
            [],
            '0.1.0'
        );
        wp_enqueue_style('ravenkey-archive-bridge');
    }

    public function render_items_shortcode(array $atts): string {
        $atts = shortcode_atts(
            [
                'community' => '',
                'village_key' => '',
                'item_set_id' => '',
                'limit' => 6,
                'heading' => '',
                'search' => '',
                'record_type' => '',
            ],
            $atts,
            'ravenkey_omeka_items'
        );

        $items = $this->query_items($atts);
        if (is_wp_error($items)) {
            return $this->render_error($items);
        }

        return $this->render_cards($items, [
            'heading' => $atts['heading'],
            'empty_message' => 'No archive items are available yet for this view.',
            'class_name' => 'rab-items',
        ]);
    }

    public function render_item_sets_shortcode(array $atts): string {
        $atts = shortcode_atts(
            [
                'community' => '',
                'village_key' => '',
                'limit' => 6,
                'heading' => '',
            ],
            $atts,
            'ravenkey_omeka_item_sets'
        );

        $item_sets = $this->query_item_sets($atts);
        if (is_wp_error($item_sets)) {
            return $this->render_error($item_sets);
        }

        return $this->render_cards($item_sets, [
            'heading' => $atts['heading'],
            'empty_message' => 'No community collections are available yet.',
            'class_name' => 'rab-item-sets',
        ]);
    }

    private function query_items(array $atts) {
        $params = [
            'per_page' => max(1, (int) $atts['limit']),
            'sort_by' => 'created',
            'sort_order' => 'desc',
        ];

        if ($atts['item_set_id'] !== '') {
            $params['item_set_id'] = (int) $atts['item_set_id'];
        }
        if ($atts['search'] !== '') {
            $params['fulltext_search'] = $atts['search'];
        }
        if ($atts['village_key'] !== '') {
            $this->append_property_filter($params, $this->get_options()['village_key_property_term'], $atts['village_key']);
        }
        if ($atts['record_type'] !== '') {
            $this->append_property_filter($params, $this->get_options()['record_type_property_term'], $atts['record_type']);
        }

        $items = $this->request('items', $params);
        if (is_wp_error($items)) {
            return $items;
        }

        if ($atts['village_key'] !== '') {
            $items = $this->filter_resources_by_term_value($items, $this->get_options()['village_key_property_term'], $atts['village_key']);
        }
        if ($atts['record_type'] !== '') {
            $items = $this->filter_resources_by_term_value($items, $this->get_options()['record_type_property_term'], $atts['record_type']);
        }

        if ($items !== [] || $atts['community'] === '' || $atts['village_key'] === '') {
            return $items;
        }

        $fallbackParams = $params;
        foreach (array_keys($fallbackParams) as $key) {
            if (str_starts_with($key, 'property[')) {
                unset($fallbackParams[$key]);
            }
        }
        $this->append_property_filter($fallbackParams, $this->get_options()['community_property_term'], $atts['community']);
        $fallbackItems = $this->request('items', $fallbackParams);
        if (is_wp_error($fallbackItems)) {
            return $fallbackItems;
        }
        return $this->filter_resources_by_term_value($fallbackItems, $this->get_options()['community_property_term'], $atts['community']);
    }

    private function query_item_sets(array $atts) {
        $params = [
            'per_page' => max(1, (int) $atts['limit']),
            'sort_by' => 'created',
            'sort_order' => 'desc',
        ];

        if ($atts['village_key'] !== '') {
            $this->append_property_filter($params, $this->get_options()['village_key_property_term'], $atts['village_key']);
        }

        $item_sets = $this->request('item_sets', $params);
        if (is_wp_error($item_sets)) {
            return $item_sets;
        }

        if ($atts['village_key'] !== '') {
            $item_sets = $this->filter_resources_by_term_value($item_sets, $this->get_options()['village_key_property_term'], $atts['village_key']);
        }

        if ($item_sets !== [] || $atts['community'] === '' || $atts['village_key'] === '') {
            return $item_sets;
        }

        $fallbackParams = $params;
        foreach (array_keys($fallbackParams) as $key) {
            if (str_starts_with($key, 'property[')) {
                unset($fallbackParams[$key]);
            }
        }
        $this->append_property_filter($fallbackParams, $this->get_options()['community_property_term'], $atts['community']);
        $fallbackItemSets = $this->request('item_sets', $fallbackParams);
        if (is_wp_error($fallbackItemSets)) {
            return $fallbackItemSets;
        }
        return $this->filter_resources_by_term_value($fallbackItemSets, $this->get_options()['community_property_term'], $atts['community']);
    }

    public function render_search_form_shortcode(array $atts): string {
        $atts = shortcode_atts(
            [
                'placeholder' => 'Search the digital archive',
                'button' => 'Search Archive',
            ],
            $atts,
            'ravenkey_omeka_search_form'
        );

        $options = $this->get_options();
        $action = esc_url($options['api_base_url'] . $options['search_path']);
        $query = isset($_GET['fulltext_search']) ? sanitize_text_field(wp_unslash($_GET['fulltext_search'])) : '';

        ob_start();
        ?>
        <form class="rab-search-form" method="get" action="<?php echo $action; ?>">
            <label class="screen-reader-text" for="rab-fulltext-search">Search the archive</label>
            <input
                id="rab-fulltext-search"
                type="search"
                name="fulltext_search"
                value="<?php echo esc_attr($query); ?>"
                placeholder="<?php echo esc_attr($atts['placeholder']); ?>"
            />
            <button type="submit"><?php echo esc_html($atts['button']); ?></button>
        </form>
        <?php
        return (string) ob_get_clean();
    }

    public function handle_mobile_login(WP_REST_Request $request) {
        $login = trim((string) $request->get_param('login'));
        if ($login === '') {
            $login = trim((string) $request->get_param('email'));
        }
        if ($login === '') {
            $login = trim((string) $request->get_param('username'));
        }
        $password = (string) $request->get_param('password');

        if ($login === '' || $password === '') {
            return new WP_Error(
                'rab_mobile_missing_credentials',
                'Provide a username or email plus password.',
                ['status' => 400]
            );
        }

        if (is_email($login)) {
            $user = get_user_by('email', $login);
            if ($user instanceof WP_User) {
                $login = $user->user_login;
            }
        }

        $user = wp_authenticate($login, $password);
        if (is_wp_error($user)) {
            return new WP_Error(
                'rab_mobile_invalid_credentials',
                'Invalid login credentials.',
                ['status' => 401]
            );
        }

        $token = $this->create_mobile_token($user);
        $claims = $this->decode_mobile_token($token);
        if (is_wp_error($claims)) {
            return $claims;
        }

        return rest_ensure_response([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'expires_at' => gmdate('c', (int) $claims['exp']),
            'user' => $this->format_mobile_user($user),
            'permissions' => [
                'can_publish_archive' => $this->user_can_publish_archive($user),
                'can_review_archive' => $this->user_can_review_archive($user),
            ],
        ]);
    }

    public function handle_mobile_session(WP_REST_Request $request) {
        $user = $this->authenticate_mobile_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        return rest_ensure_response([
            'authenticated' => true,
            'user' => $this->format_mobile_user($user),
            'permissions' => [
                'can_publish_archive' => $this->user_can_publish_archive($user),
                'can_review_archive' => $this->user_can_review_archive($user),
            ],
        ]);
    }

    public function handle_mobile_request_access(WP_REST_Request $request) {
        $name = sanitize_text_field((string) $request->get_param('name'));
        $email = sanitize_email((string) $request->get_param('email'));
        $organization = sanitize_text_field((string) $request->get_param('organization'));
        $note = sanitize_textarea_field((string) $request->get_param('note'));

        if ($name === '' || $email === '') {
            return new WP_Error(
                'rab_mobile_missing_request_fields',
                'Name and email are required for account requests.',
                ['status' => 400]
            );
        }

        $recipient = (string) $this->get_options()['mobile_request_email'];
        $subject = sprintf('RavenKey Mobile Account Request: %s', $name);
        $body = implode("\n", [
            'A new RavenKey Mobile account request was submitted.',
            '',
            'Name: ' . $name,
            'Email: ' . $email,
            'Organization: ' . ($organization !== '' ? $organization : 'Not provided'),
            '',
            'Request details:',
            $note !== '' ? $note : 'No additional notes provided.',
            '',
            'Submitted from: ' . home_url('/'),
            'Submitted at: ' . gmdate('c'),
        ]);

        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: ' . $name . ' <' . $email . '>',
        ];

        $sent = wp_mail($recipient, $subject, $body, $headers);
        if (!$sent) {
            return new WP_Error(
                'rab_mobile_request_send_failed',
                'The account request could not be sent right now.',
                ['status' => 500]
            );
        }

        return rest_ensure_response([
            'sent' => true,
            'message' => 'Your account request was sent successfully.',
        ]);
    }

    public function handle_mobile_publish(WP_REST_Request $request) {
        $user = $this->authenticate_mobile_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        if (!$this->user_can_publish_archive($user)) {
            return new WP_Error(
                'rab_mobile_publish_forbidden',
                'This account is not allowed to publish archive records yet.',
                ['status' => 403]
            );
        }

        $options = $this->get_options();
        if ($this->get_publish_api_key_identity($options) === '' || $this->get_publish_api_key_credential($options) === '') {
            return new WP_Error(
                'rab_mobile_publish_not_configured',
                'Archive publishing is not configured on the portal yet.',
                ['status' => 500]
            );
        }

        $draftJson = (string) $request->get_param('draft');
        $draft = json_decode($draftJson, true);
        if (!is_array($draft) || empty(trim((string) ($draft['title'] ?? '')))) {
            return new WP_Error(
                'rab_mobile_publish_invalid_draft',
                'A valid publish draft with a title is required.',
                ['status' => 400]
            );
        }

        $files = $request->get_file_params();
        $uploadFiles = isset($files['file']) && is_array($files['file']) ? $files['file'] : null;
        $successfulUploadIndices = $this->get_successful_upload_indices($uploadFiles);
        if (empty($successfulUploadIndices)) {
            $uploadMessage = $this->describe_upload_errors($uploadFiles);
            return new WP_Error(
                'rab_mobile_publish_missing_files',
                $uploadMessage !== ''
                    ? 'At least one uploaded file is required. ' . $uploadMessage
                    : 'At least one uploaded file is required.',
                [
                    'status' => 400,
                    'upload_errors' => $this->collect_upload_errors($uploadFiles),
                ]
            );
        }

        $propertyIds = $this->get_archive_property_ids();
        if (is_wp_error($propertyIds)) {
            return $propertyIds;
        }

        $collection = null;
        $selectedCollectionId = isset($draft['selectedCollectionId']) ? (int) $draft['selectedCollectionId'] : 0;
        $newCollectionTitle = trim((string) ($draft['newCollectionTitle'] ?? ''));
        $newCollectionDescription = trim((string) ($draft['newCollectionDescription'] ?? ''));

        if ($newCollectionTitle !== '') {
            $collectionPayload = [
                'o:is_public' => !empty($draft['publishPublic']),
                'dcterms:title' => [$this->literal_value($propertyIds['title'], $newCollectionTitle)],
            ];
            if ($newCollectionDescription !== '') {
                $collectionPayload['dcterms:description'] = [$this->literal_value($propertyIds['description'], $newCollectionDescription)];
            }
            $community = trim((string) ($draft['community'] ?? ''));
            if ($community !== '') {
                $collectionPayload['dcterms:spatial'] = [$this->literal_value($propertyIds['spatial'], $community)];
            }
            $villageKey = trim((string) ($draft['villageKey'] ?? ''));
            if ($villageKey !== '') {
                $collectionPayload['dcterms:identifier'] = [$this->literal_value($propertyIds['identifier'], $villageKey)];
            }

            $collection = $this->archive_json_request('item_sets', 'POST', $collectionPayload);
            if (is_wp_error($collection)) {
                return $collection;
            }
            $selectedCollectionId = isset($collection['o:id']) ? (int) $collection['o:id'] : 0;
        }

        $itemPayload = [
            'o:is_public' => !empty($draft['publishPublic']),
            'dcterms:title' => [$this->literal_value($propertyIds['title'], trim((string) $draft['title']))],
            'o:media' => [],
        ];

        if ($selectedCollectionId > 0) {
            $itemPayload['o:item_set'] = [['o:id' => $selectedCollectionId]];
        }

        $fieldMap = [
            'description' => 'dcterms:description',
            'community' => 'dcterms:spatial',
            'villageKey' => 'dcterms:identifier',
            'recordType' => 'dcterms:type',
            'rights' => 'dcterms:rights',
            'date' => 'dcterms:date',
            'creator' => 'dcterms:creator',
            'contributor' => 'dcterms:contributor',
        ];
        foreach ($fieldMap as $draftKey => $term) {
            $value = trim((string) ($draft[$draftKey] ?? ''));
            if ($value === '') {
                continue;
            }
            $propertyKey = substr($term, strlen('dcterms:'));
            $itemPayload[$term] = [$this->literal_value($propertyIds[$propertyKey], $value)];
        }

        foreach ($successfulUploadIndices as $index) {
            $itemPayload['o:media'][] = [
                'o:ingester' => 'upload',
                'file_index' => $index,
            ];
        }

        $createdItem = $this->archive_multipart_request('items', $itemPayload, $uploadFiles);
        if (is_wp_error($createdItem)) {
            return $createdItem;
        }

        $this->clear_archive_cache();

        return rest_ensure_response([
            'item' => $createdItem,
            'collection' => $collection,
        ]);
    }

    public function handle_mobile_review_items(WP_REST_Request $request) {
        $user = $this->authenticate_mobile_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        if (!$this->user_can_review_archive($user)) {
            return new WP_Error(
                'rab_mobile_review_forbidden',
                'This account is not allowed to review archive items.',
                ['status' => 403]
            );
        }

        $options = $this->get_options();
        $items = $this->request_with_credentials(
            'items',
            [
                'limit' => 25,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ],
            $this->get_publish_api_key_identity($options),
            $this->get_publish_api_key_credential($options),
            false
        );

        if (is_wp_error($items)) {
            return $items;
        }

        $pending = array_values(array_filter($items, static function ($item): bool {
            return is_array($item) && array_key_exists('o:is_public', $item) && empty($item['o:is_public']);
        }));

        return rest_ensure_response([
            'items' => $pending,
        ]);
    }

    public function handle_mobile_review_approve(WP_REST_Request $request) {
        $user = $this->authenticate_mobile_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        if (!$this->user_can_review_archive($user)) {
            return new WP_Error(
                'rab_mobile_review_forbidden',
                'This account is not allowed to review archive items.',
                ['status' => 403]
            );
        }

        $itemId = (int) $request->get_param('id');
        if ($itemId < 1) {
            return new WP_Error(
                'rab_mobile_review_invalid_item',
                'A valid item id is required.',
                ['status' => 400]
            );
        }

        $updated = $this->archive_json_request(
            'items/' . $itemId,
            'PATCH',
            [
                'o:is_public' => true,
            ]
        );

        if (is_wp_error($updated)) {
            return $updated;
        }

        $this->clear_archive_cache();

        return rest_ensure_response([
            'item' => $updated,
        ]);
    }

    public function render_community_showcase_shortcode(array $atts): string {
        $atts = shortcode_atts(
            [
                'community' => '',
                'limit' => 4,
                'heading' => '',
            ],
            $atts,
            'ravenkey_omeka_community_showcase'
        );

        if ($atts['community'] === '') {
            return '<div class="rab-error">Community showcase requires a <code>community</code> attribute.</div>';
        }

        $heading = $atts['heading'] !== '' ? $atts['heading'] : $atts['community'] . ' Archive';
        $item_sets = $this->render_item_sets_shortcode([
            'community' => $atts['community'],
            'limit' => 1,
            'heading' => $heading . ' Collection',
        ]);
        $items = $this->render_items_shortcode([
            'community' => $atts['community'],
            'limit' => $atts['limit'],
            'heading' => $heading . ' Highlights',
        ]);

        return '<div class="rab-community-showcase">' . $item_sets . $items . '</div>';
    }

    public function render_village_showcase_shortcode(array $atts): string {
        $atts = shortcode_atts(
            [
                'village_key' => '',
                'community' => '',
                'limit' => 4,
                'heading' => '',
            ],
            $atts,
            'ravenkey_omeka_village_showcase'
        );

        if ($atts['village_key'] === '') {
            return '<div class="rab-error">Village showcase requires a <code>village_key</code> attribute.</div>';
        }

        $heading = $atts['heading'] !== '' ? $atts['heading'] : ucfirst(str_replace('-', ' ', $atts['village_key'])) . ' Archive';
        $item_sets = $this->render_item_sets_shortcode([
            'village_key' => $atts['village_key'],
            'community' => $atts['community'],
            'limit' => 1,
            'heading' => $heading . ' Collection',
        ]);
        $items = $this->render_items_shortcode([
            'village_key' => $atts['village_key'],
            'community' => $atts['community'],
            'limit' => $atts['limit'],
            'heading' => $heading . ' Highlights',
        ]);

        return '<div class="rab-community-showcase">' . $item_sets . $items . '</div>';
    }

    private function append_property_filter(array &$params, string $term, string $value): void {
        $index = 0;
        while (isset($params["property[{$index}][property]"])) {
            $index++;
        }
        $params["property[{$index}][joiner]"] = 'and';
        $params["property[{$index}][property]"] = $term;
        $params["property[{$index}][type]"] = 'eq';
        $params["property[{$index}][text]"] = $value;
    }

    private function request(string $resource, array $params = []) {
        $options = $this->get_options();
        if ($options['api_base_url'] === '') {
            return new WP_Error('rab_missing_api_base', 'Omeka API Base URL is not configured.');
        }

        return $this->request_with_credentials(
            $resource,
            $params,
            (string) $options['api_key_identity'],
            (string) $options['api_key_credential'],
            true
        );
    }

    private function request_with_credentials(string $resource, array $params, string $keyIdentity, string $keyCredential, bool $useCache = true) {
        $options = $this->get_options();
        if ($options['api_base_url'] === '') {
            return new WP_Error('rab_missing_api_base', 'Omeka API Base URL is not configured.');
        }

        if ($keyIdentity !== '' && $keyCredential !== '') {
            $params['key_identity'] = $keyIdentity;
            $params['key_credential'] = $keyCredential;
        }

        $url = add_query_arg($params, $options['api_base_url'] . '/api/' . ltrim($resource, '/'));
        $cache_key = md5($url);
        if ($useCache) {
            $cached = get_transient(self::CACHE_GROUP . '_' . $cache_key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $response = wp_remote_get(
            $url,
            [
                'timeout' => 15,
                'headers' => [
                    'Accept' => 'application/json',
                ],
            ]
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            return new WP_Error('rab_api_error', 'Omeka API request failed.', ['status' => $status, 'body' => $body]);
        }

        if ($useCache) {
            set_transient(self::CACHE_GROUP . '_' . $cache_key, $decoded, (int) $options['cache_ttl']);
        }
        return $decoded;
    }

    private function clear_archive_cache(): void {
        global $wpdb;

        $transientPrefix = '_transient_' . self::CACHE_GROUP . '_';
        $timeoutPrefix = '_transient_timeout_' . self::CACHE_GROUP . '_';

        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $wpdb->esc_like($transientPrefix) . '%',
                $wpdb->esc_like($timeoutPrefix) . '%'
            )
        );
    }

    private function has_uploaded_files($uploadFiles): bool {
        return is_array($uploadFiles)
            && isset($uploadFiles['name'])
            && is_array($uploadFiles['name'])
            && count(array_filter($uploadFiles['name'], static fn ($name): bool => trim((string) $name) !== '')) > 0;
    }

    private function get_successful_upload_indices($uploadFiles): array {
        if (!is_array($uploadFiles) || !isset($uploadFiles['name']) || !is_array($uploadFiles['name'])) {
            return [];
        }

        $indices = [];
        foreach (array_keys($uploadFiles['name']) as $index) {
            $name = trim((string) ($uploadFiles['name'][$index] ?? ''));
            $error = (int) ($uploadFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($name !== '' && $error === UPLOAD_ERR_OK) {
                $indices[] = (int) $index;
            }
        }

        return $indices;
    }

    private function collect_upload_errors($uploadFiles): array {
        if (!is_array($uploadFiles) || !isset($uploadFiles['name']) || !is_array($uploadFiles['name'])) {
            return [];
        }

        $errors = [];
        foreach (array_keys($uploadFiles['name']) as $index) {
            $name = trim((string) ($uploadFiles['name'][$index] ?? ''));
            if ($name === '') {
                continue;
            }

            $errorCode = (int) ($uploadFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($errorCode === UPLOAD_ERR_OK) {
                continue;
            }

            $errors[] = [
                'index' => (int) $index,
                'name' => $name,
                'code' => $errorCode,
                'message' => $this->upload_error_message($errorCode),
                'size' => (int) ($uploadFiles['size'][$index] ?? 0),
            ];
        }

        return $errors;
    }

    private function describe_upload_errors($uploadFiles): string {
        $errors = $this->collect_upload_errors($uploadFiles);
        if (empty($errors)) {
            return '';
        }

        $parts = [];
        foreach ($errors as $error) {
            $parts[] = sprintf(
                '%s (code %d: %s)',
                $error['name'],
                $error['code'],
                $error['message']
            );
        }

        return implode(' | ', $parts);
    }

    private function upload_error_message(int $errorCode): string {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds the server upload_max_filesize limit.';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds the form MAX_FILE_SIZE limit.';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded.';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Server is missing a temporary upload directory.';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Server could not write the uploaded file to disk.';
            case UPLOAD_ERR_EXTENSION:
                return 'A PHP extension stopped the file upload.';
            default:
                return 'Unknown upload error.';
        }
    }

    private function get_archive_property_ids() {
        $terms = [
            'title' => 'dcterms:title',
            'description' => 'dcterms:description',
            'spatial' => 'dcterms:spatial',
            'identifier' => 'dcterms:identifier',
            'type' => 'dcterms:type',
            'date' => 'dcterms:date',
            'rights' => 'dcterms:rights',
            'creator' => 'dcterms:creator',
            'contributor' => 'dcterms:contributor',
        ];

        $ids = [];
        foreach ($terms as $key => $term) {
            $result = $this->request('properties', ['term' => $term]);
            if (is_wp_error($result)) {
                return $result;
            }
            if (!isset($result[0]['o:id'])) {
                return new WP_Error(
                    'rab_mobile_missing_property',
                    sprintf('Could not resolve archive property %s.', $term),
                    ['status' => 500]
                );
            }
            $ids[$key] = (int) $result[0]['o:id'];
        }

        return $ids;
    }

    private function literal_value(int $propertyId, string $value): array {
        return [
            'type' => 'literal',
            'property_id' => $propertyId,
            '@value' => $value,
        ];
    }

    private function archive_json_request(string $resource, string $method, array $payload) {
        $options = $this->get_options();
        $url = add_query_arg(
            [
                'key_identity' => $this->get_publish_api_key_identity($options),
                'key_credential' => $this->get_publish_api_key_credential($options),
            ],
            $options['api_base_url'] . '/api/' . ltrim($resource, '/')
        );

        $response = wp_remote_request($url, [
            'method' => $method,
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($payload),
        ]);

        return $this->decode_archive_response($response, $resource);
    }

    private function archive_multipart_request(string $resource, array $payload, array $uploadFiles) {
        $options = $this->get_options();
        $url = add_query_arg(
            [
                'key_identity' => $this->get_publish_api_key_identity($options),
                'key_credential' => $this->get_publish_api_key_credential($options),
            ],
            $options['api_base_url'] . '/api/' . ltrim($resource, '/')
        );

        $boundary = 'RavenKeyBoundary' . wp_generate_password(16, false, false);
        $body = '';
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"data\"\r\n";
        $body .= "Content-Type: application/json; charset=UTF-8\r\n\r\n";
        $body .= wp_json_encode($payload) . "\r\n";

        $count = count($uploadFiles['name']);
        for ($index = 0; $index < $count; $index++) {
            if ((int) ($uploadFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $tmpName = (string) ($uploadFiles['tmp_name'][$index] ?? '');
            $fileName = sanitize_file_name((string) ($uploadFiles['name'][$index] ?? ('upload_' . $index)));
            $mimeType = (string) ($uploadFiles['type'][$index] ?? 'application/octet-stream');
            $contents = file_get_contents($tmpName);
            if ($contents === false) {
                return new WP_Error(
                    'rab_mobile_publish_file_read_failed',
                    sprintf('Could not read uploaded file %s.', $fileName),
                    ['status' => 500]
                );
            }

            $body .= "--{$boundary}\r\n";
            $body .= sprintf(
                "Content-Disposition: form-data; name=\"file[%d]\"; filename=\"%s\"\r\n",
                $index,
                $fileName
            );
            $body .= "Content-Type: {$mimeType}\r\n\r\n";
            $body .= $contents . "\r\n";
        }
        $body .= "--{$boundary}--\r\n";

        $response = wp_remote_request($url, [
            'method' => 'POST',
            'timeout' => 60,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'multipart/form-data; boundary=' . $boundary,
            ],
            'body' => $body,
        ]);

        return $this->decode_archive_response($response, $resource);
    }

    private function decode_archive_response($response, string $resource) {
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            $message = $this->extract_archive_error_message($body);
            return new WP_Error(
                'rab_mobile_archive_error',
                $message !== ''
                    ? sprintf('Archive %s request failed: %s', $resource, $message)
                    : sprintf('Archive %s request failed.', $resource),
                ['status' => $status, 'body' => $body]
            );
        }

        return $decoded;
    }

    private function extract_archive_error_message(string $body): string {
        if ($body === '') {
            return '';
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return trim(wp_strip_all_tags($body));
        }

        $parts = [];

        foreach (['message', 'detail', 'title'] as $key) {
            if (!empty($decoded[$key]) && is_string($decoded[$key])) {
                $parts[] = trim($decoded[$key]);
            }
        }

        if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
            foreach ($decoded['errors'] as $field => $messages) {
                foreach ($this->flatten_archive_error_values($messages) as $message) {
                    if (trim($message) !== '') {
                        $parts[] = trim($field . ': ' . $message);
                    }
                }
            }
        }

        $parts = array_values(array_unique(array_filter($parts, static fn ($part): bool => $part !== '')));
        return implode(' | ', $parts);
    }

    private function flatten_archive_error_values($value): array {
        if (is_string($value)) {
            return [trim($value)];
        }

        if (!is_array($value)) {
            return [];
        }

        $messages = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $messages[] = trim($item);
                continue;
            }

            if (is_array($item)) {
                foreach (['error', 'message', 'detail', 'title'] as $key) {
                    if (array_key_exists($key, $item)) {
                        $messages = array_merge($messages, $this->flatten_archive_error_values($item[$key]));
                    }
                }

                foreach ($item as $nestedKey => $nestedValue) {
                    if (in_array($nestedKey, ['error', 'message', 'detail', 'title'], true)) {
                        continue;
                    }
                    $messages = array_merge($messages, $this->flatten_archive_error_values($nestedValue));
                }
            }
        }

        return array_values(array_filter(array_unique($messages), static fn ($message): bool => $message !== ''));
    }

    private function authenticate_mobile_request(WP_REST_Request $request) {
        $header = trim((string) $request->get_header('authorization'));
        if ($header === '') {
            foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'Authorization'] as $serverKey) {
                if (!empty($_SERVER[$serverKey]) && is_string($_SERVER[$serverKey])) {
                    $header = trim($_SERVER[$serverKey]);
                    if ($header !== '') {
                        break;
                    }
                }
            }
        }
        if ($header === '' || stripos($header, 'Bearer ') !== 0) {
            return new WP_Error(
                'rab_mobile_missing_token',
                'A valid bearer token is required.',
                ['status' => 401]
            );
        }

        $token = trim(substr($header, 7));
        $claims = $this->decode_mobile_token($token);
        if (is_wp_error($claims)) {
            return $claims;
        }

        $user = get_user_by('id', (int) $claims['sub']);
        if (!$user instanceof WP_User) {
            return new WP_Error(
                'rab_mobile_unknown_user',
                'The mobile session is no longer valid.',
                ['status' => 401]
            );
        }

        return $user;
    }

    private function create_mobile_token(WP_User $user): string {
        $issuedAt = time();
        $expiresAt = $issuedAt + (int) $this->get_options()['mobile_token_ttl'];
        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];
        $payload = [
            'iss' => home_url('/'),
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $expiresAt,
            'sub' => (int) $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'roles' => array_values((array) $user->roles),
        ];

        $headerSegment = $this->base64url_encode(wp_json_encode($header));
        $payloadSegment = $this->base64url_encode(wp_json_encode($payload));
        $signature = hash_hmac(
            'sha256',
            $headerSegment . '.' . $payloadSegment,
            $this->get_mobile_token_secret(),
            true
        );

        return $headerSegment . '.' . $payloadSegment . '.' . $this->base64url_encode($signature);
    }

    private function decode_mobile_token(string $token) {
        $segments = explode('.', $token);
        if (count($segments) !== 3) {
            return new WP_Error(
                'rab_mobile_invalid_token',
                'Malformed mobile token.',
                ['status' => 401]
            );
        }

        [$headerSegment, $payloadSegment, $signatureSegment] = $segments;
        $expected = $this->base64url_encode(
            hash_hmac(
                'sha256',
                $headerSegment . '.' . $payloadSegment,
                $this->get_mobile_token_secret(),
                true
            )
        );

        if (!hash_equals($expected, $signatureSegment)) {
            return new WP_Error(
                'rab_mobile_invalid_signature',
                'Invalid mobile token signature.',
                ['status' => 401]
            );
        }

        $payloadJson = $this->base64url_decode($payloadSegment);
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            return new WP_Error(
                'rab_mobile_invalid_payload',
                'Invalid mobile token payload.',
                ['status' => 401]
            );
        }

        $now = time();
        if (!isset($payload['exp']) || (int) $payload['exp'] < $now) {
            return new WP_Error(
                'rab_mobile_token_expired',
                'The mobile token has expired.',
                ['status' => 401]
            );
        }

        if (!isset($payload['sub'])) {
            return new WP_Error(
                'rab_mobile_token_missing_subject',
                'The mobile token is missing its subject.',
                ['status' => 401]
            );
        }

        return $payload;
    }

    private function get_mobile_token_secret(): string {
        if (defined('RAVENKEY_MOBILE_TOKEN_SECRET') && is_string(RAVENKEY_MOBILE_TOKEN_SECRET) && RAVENKEY_MOBILE_TOKEN_SECRET !== '') {
            return RAVENKEY_MOBILE_TOKEN_SECRET;
        }

        return wp_salt('auth');
    }

    private function base64url_encode(string $value): string {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64url_decode(string $value): string {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        return is_string($decoded) ? $decoded : '';
    }

    private function format_mobile_user(WP_User $user): array {
        return [
            'id' => (int) $user->ID,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'display_name' => $user->display_name,
            'roles' => array_values((array) $user->roles),
        ];
    }

    private function user_can_publish_archive(WP_User $user): bool {
        return user_can($user, 'upload_files') || user_can($user, 'edit_posts') || user_can($user, 'manage_options');
    }

    private function user_can_review_archive(WP_User $user): bool {
        return user_can($user, 'manage_options') || user_can($user, 'edit_others_posts') || user_can($user, 'edit_pages');
    }

    private function render_cards(array $resources, array $args): string {
        $heading = $args['heading'] ?? '';
        $empty_message = $args['empty_message'] ?? 'No content available.';
        $class_name = $args['class_name'] ?? 'rab-cards';

        ob_start();
        echo '<section class="rab-section ' . esc_attr($class_name) . '">';
        if ($heading !== '') {
            echo '<h2 class="rab-section-title">' . esc_html($heading) . '</h2>';
        }
        if ($resources === []) {
            echo '<p class="rab-empty">' . esc_html($empty_message) . '</p>';
            echo '</section>';
            return (string) ob_get_clean();
        }

        echo '<div class="rab-card-grid">';
        foreach ($resources as $resource) {
            $title = $resource['o:title'] ?? 'Untitled';
            $url = $this->get_resource_url($resource);
            $summary = $this->extract_value($resource, 'dcterms:description');
            $community = $this->extract_value($resource, $this->get_options()['community_property_term']);
            $record_type = $this->extract_value($resource, $this->get_options()['record_type_property_term']);
            $date = $this->extract_value($resource, 'dcterms:date');
            $thumbnail = $resource['thumbnail_display_urls']['medium'] ?? $resource['thumbnail_display_urls']['large'] ?? '';

            echo '<article class="rab-card">';
            if ($thumbnail !== '') {
                echo '<a class="rab-card-image-link" href="' . esc_url($url) . '">';
                echo '<img class="rab-card-image" src="' . esc_url($thumbnail) . '" alt="' . esc_attr($title) . '" loading="lazy" />';
                echo '</a>';
            }
            echo '<div class="rab-card-body">';
            if ($community !== '' || $record_type !== '' || $date !== '') {
                echo '<div class="rab-card-meta">';
            }
            if ($community !== '') {
                echo '<p class="rab-card-community">' . esc_html($community) . '</p>';
            }
            if ($record_type !== '') {
                echo '<p class="rab-card-record-type">' . esc_html($record_type) . '</p>';
            }
            if ($date !== '') {
                echo '<p class="rab-card-date">' . esc_html($date) . '</p>';
            }
            if ($community !== '' || $record_type !== '' || $date !== '') {
                echo '</div>';
            }
            echo '<h3 class="rab-card-title"><a href="' . esc_url($url) . '">' . esc_html($title) . '</a></h3>';
            if ($summary !== '') {
                echo '<p class="rab-card-summary">' . esc_html(wp_trim_words($summary, 28)) . '</p>';
            }
            echo '<a class="rab-card-link" href="' . esc_url($url) . '">View archive record</a>';
            echo '</div>';
            echo '</article>';
        }
        echo '</div></section>';

        return (string) ob_get_clean();
    }

    private function render_error(WP_Error $error): string {
        return '<div class="rab-error">' . esc_html($error->get_error_message()) . '</div>';
    }

    private function get_resource_url(array $resource): string {
        $resourceType = $resource['@type'] ?? '';
        $resourceId = isset($resource['o:id']) ? (int) $resource['o:id'] : 0;
        $siteSlug = trim((string) $this->get_options()['site_slug'], '/');
        $apiBaseUrl = trim((string) $this->get_options()['api_base_url']);

        if ($resourceId < 1 || $siteSlug === '' || $apiBaseUrl === '') {
            return '#';
        }

        $base = trailingslashit($apiBaseUrl) . 's/' . rawurlencode($siteSlug);

        $isItemSet = is_array($resourceType) ? in_array('o:ItemSet', $resourceType, true) : $resourceType === 'o:ItemSet';

        if ($isItemSet) {
            return $base . '/item-set/' . $resourceId;
        }

        return $base . '/item/' . $resourceId;
    }

    private function extract_value(array $resource, string $term): string {
        if (!isset($resource[$term]) || !is_array($resource[$term])) {
            return '';
        }

        foreach ($resource[$term] as $value) {
            if (isset($value['@value']) && is_string($value['@value'])) {
                return $value['@value'];
            }
        }

        return '';
    }

    private function filter_resources_by_term_value(array $resources, string $term, string $expected): array {
        $expected = trim((string) $expected);
        if ($expected === '') {
            return $resources;
        }

        return array_values(array_filter($resources, function (array $resource) use ($term, $expected): bool {
            return trim((string) $this->extract_value($resource, $term)) === $expected;
        }));
    }

    private function get_options(): array {
        $options = get_option(self::OPTION_NAME, []);
        $parsed = wp_parse_args(is_array($options) ? $options : [], self::default_options());
        if (getenv('OMEKA_URL')) {
            $parsed['api_base_url'] = rtrim(getenv('OMEKA_URL'), '/');
        }
        return $parsed;
    }

    public static function register_wp_cli_commands(): void {
        if (!defined('WP_CLI') || !WP_CLI) {
            return;
        }

        \WP_CLI::add_command('ravenkey archive-cache-clear', function (): void {
            $bridge = new self();
            $bridge->clear_archive_cache();
            \WP_CLI::success('Ravenkey archive cache cleared.');
        });
    }

    private function get_publish_api_key_identity(array $options): string {
        $publishKey = trim((string) ($options['publish_api_key_identity'] ?? ''));
        return $publishKey !== '' ? $publishKey : trim((string) ($options['api_key_identity'] ?? ''));
    }

    private function get_publish_api_key_credential(array $options): string {
        $publishCredential = trim((string) ($options['publish_api_key_credential'] ?? ''));
        return $publishCredential !== '' ? $publishCredential : trim((string) ($options['api_key_credential'] ?? ''));
    }

    private function get_purge_api_key(array $options): string {
        $envValue = trim((string) getenv('RAVENKEY_PURGE_API_KEY'));
        if ($envValue !== '') {
            return $envValue;
        }

        return trim((string) ($options['purge_api_key'] ?? ''));
    }

    private static function default_options(): array {
        return [
            'api_base_url' => '',
            'site_slug' => 'archive',
            'community_property_term' => 'dcterms:spatial',
            'village_key_property_term' => 'dcterms:identifier',
            'record_type_property_term' => 'dcterms:type',
            'search_path' => '/s/archive/item',
            'cache_ttl' => 300,
            'api_key_identity' => '',
            'api_key_credential' => '',
            'publish_api_key_identity' => '',
            'publish_api_key_credential' => '',
            'purge_api_key' => '',
            'mobile_request_email' => 'info@ravenkey.org',
            'mobile_token_ttl' => 43200,
        ];
    }
}

register_activation_hook(__FILE__, ['Ravenkey_Archive_Bridge', 'activate']);
Ravenkey_Archive_Bridge::register_wp_cli_commands();
new Ravenkey_Archive_Bridge();
