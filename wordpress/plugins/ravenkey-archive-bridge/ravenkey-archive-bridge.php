<?php
/**
 * Plugin Name: Ravenkey Archive Bridge
 * Description: Read-only bridge between the Ravenkey WordPress portal and the Omeka S archive API.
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
                echo '<p>Configure the Omeka S archive connection used by the Ravenkey portal.</p>';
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
            'api_key_identity' => 'API Key Identity',
            'api_key_credential' => 'API Key Credential',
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
            $output[$key] = is_string($value) ? trim($value) : $default;
        }

        $output['api_base_url'] = untrailingslashit($output['api_base_url']);
        $output['search_path'] = '/' . ltrim($output['search_path'], '/');

        return $output;
    }

    public function render_text_field(array $args): void {
        $options = $this->get_options();
        $key = $args['key'];
        $type = $key === 'api_key_credential' ? 'password' : 'text';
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
            <p><code>[ravenkey_omeka_village_showcase village_key="unalakleet" limit="4"]</code></p>
            <p><code>[ravenkey_omeka_community_showcase community="Unalakleet" limit="4"]</code></p>
            <p><code>[ravenkey_omeka_search_form]</code></p>
        </div>
        <?php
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
            'limit' => max(1, (int) $atts['limit']),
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
            'limit' => max(1, (int) $atts['limit']),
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

        if ($options['api_key_identity'] !== '' && $options['api_key_credential'] !== '') {
            $params['key_identity'] = $options['api_key_identity'];
            $params['key_credential'] = $options['api_key_credential'];
        }

        $url = add_query_arg($params, $options['api_base_url'] . '/api/' . ltrim($resource, '/'));
        $cache_key = md5($url);
        $cached = get_transient(self::CACHE_GROUP . '_' . $cache_key);
        if (is_array($cached)) {
            return $cached;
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

        set_transient(self::CACHE_GROUP . '_' . $cache_key, $decoded, (int) $options['cache_ttl']);
        return $decoded;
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
        $fallback = isset($resource['@id']) && is_string($resource['@id']) ? $resource['@id'] : '#';
        $resourceType = $resource['@type'] ?? '';
        $resourceId = isset($resource['o:id']) ? (int) $resource['o:id'] : 0;
        $siteSlug = trim((string) $this->get_options()['site_slug'], '/');

        if ($resourceId < 1 || $siteSlug === '') {
            return $fallback;
        }

        if ($resourceType === 'o:Item') {
            return trailingslashit($this->get_options()['api_base_url']) . 's/' . rawurlencode($siteSlug) . '/item/' . $resourceId;
        }

        if ($resourceType === 'o:ItemSet') {
            return trailingslashit($this->get_options()['api_base_url']) . 's/' . rawurlencode($siteSlug) . '/item-set/' . $resourceId;
        }

        return $fallback;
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
        return wp_parse_args(is_array($options) ? $options : [], self::default_options());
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
        ];
    }
}

register_activation_hook(__FILE__, ['Ravenkey_Archive_Bridge', 'activate']);
new Ravenkey_Archive_Bridge();
