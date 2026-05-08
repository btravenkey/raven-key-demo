<?php
/**
 * Plugin Name: RavenKey LLC Archive Bridge
 * Description: Bridge between the RavenKey LLC WordPress portal, mobile clients, and the Archive archive API.
 * Version: 0.1.0
 * Author: RavenKey LLC
 */

if (!defined('ABSPATH')) {
    exit;
}

$omekaApiClientClass = __DIR__ . '/includes/class-ravenkey-omeka-api-client.php';
if (file_exists($omekaApiClientClass)) {
    require_once $omekaApiClientClass;
}

final class Ravenkey_Archive_Bridge {
    private const OPTION_NAME = 'ravenkey_archive_bridge_options';
    private const CACHE_GROUP = 'ravenkey_archive_bridge_v2';
    private const BETA_LOGIN_PATH = 'beta-login';
    private const METADATA_GATE_OVERRIDE_OPTION = 'ravenkey_archive_bridge_metadata_gate_overrides';

    public function __construct() {
        add_action('init', [$this, 'handle_beta_login_submission']);
        add_action('admin_menu', [$this, 'register_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('template_redirect', [$this, 'handle_beta_login_route'], 0);
        add_action('template_redirect', [$this, 'enforce_beta_access_gate'], 1);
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

    public function handle_beta_login_submission(): void {
        if (!$this->is_beta_lock_enabled()) {
            return;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            return;
        }
        if (!$this->is_beta_login_request()) {
            return;
        }
        if (($_POST['ravenkey_beta_login_action'] ?? '') !== '1') {
            return;
        }
        if (!isset($_POST['ravenkey_beta_login_nonce']) || !wp_verify_nonce((string) $_POST['ravenkey_beta_login_nonce'], 'ravenkey_beta_login')) {
            wp_safe_redirect($this->build_beta_login_url($this->get_login_redirect_target(), 'nonce_failed'));
            exit;
        }

        $loginIdentifier = trim((string) ($_POST['ravenkey_login_identifier'] ?? ''));
        $password = (string) ($_POST['ravenkey_login_password'] ?? '');
        $remember = !empty($_POST['ravenkey_login_remember']);
        $redirectTo = $this->get_login_redirect_target();

        if ($loginIdentifier === '' || $password === '') {
            wp_safe_redirect($this->build_beta_login_url($redirectTo, 'missing'));
            exit;
        }

        $resolvedLogin = $loginIdentifier;
        if (is_email($loginIdentifier)) {
            $user = get_user_by('email', $loginIdentifier);
            if ($user instanceof WP_User) {
                $resolvedLogin = $user->user_login;
            }
        }

        $result = wp_signon(
            [
                'user_login' => $resolvedLogin,
                'user_password' => $password,
                'remember' => $remember,
            ],
            is_ssl()
        );

        if (is_wp_error($result)) {
            wp_safe_redirect($this->build_beta_login_url($redirectTo, 'failed'));
            exit;
        }

        wp_safe_redirect($redirectTo);
        exit;
    }

    public function handle_beta_login_route(): void {
        if (!$this->is_beta_login_request()) {
            return;
        }
        if (!$this->is_beta_lock_enabled()) {
            wp_safe_redirect($this->get_login_redirect_target());
            exit;
        }
        if (is_user_logged_in()) {
            wp_safe_redirect($this->get_login_redirect_target());
            exit;
        }

        $loginStatus = sanitize_key((string) ($_GET['rk_beta_login'] ?? ''));
        $loginError = '';
        if ($loginStatus === 'failed') {
            $loginError = 'Login failed. Check your username/email and password.';
        } elseif ($loginStatus === 'missing') {
            $loginError = 'Please enter your username/email and password.';
        } elseif ($loginStatus === 'nonce_failed') {
            $loginError = 'Security check failed. Please try again.';
        }

        $logoUrl = get_template_directory_uri() . '/assets/ravenkey-logo-header.svg';
        $redirectTo = $this->get_login_redirect_target();
        $homeUrl = home_url('/');
        $forgotPasswordUrl = wp_lostpassword_url($this->build_beta_login_url($redirectTo));
        status_header(200);
        nocache_headers();
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'));
        ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo esc_html(get_bloginfo('name') . ' | BETA Access'); ?></title>
  <style>
    :root{--rk-bg:#071019;--rk-bg-soft:#10202f;--rk-card:rgba(11,21,32,.92);--rk-text:#ecf2f9;--rk-muted:#b2c2d6;--rk-accent:#4edcf3;--rk-accent-strong:#81e9ff;--rk-line:rgba(255,255,255,.12);--rk-danger:#ffb3b3;}
    *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#f8fcff;font-family:"Instrument Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:var(--rk-text)}
    .rk-card{width:min(100%,470px);border:1px solid var(--rk-line);background:var(--rk-card);backdrop-filter:blur(12px);border-radius:18px;padding:28px;box-shadow:0 22px 48px rgba(0,0,0,.35)}
    .rk-logo{display:block;width:min(100%,260px);margin:0 0 22px}
    .rk-kicker{margin:0 0 8px;color:var(--rk-accent);font-size:.8rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase}
    h1{margin:0 0 10px;font-size:1.5rem;line-height:1.2}
    .rk-copy{margin:0 0 18px;color:var(--rk-muted)}
    .rk-note{margin:0 0 20px;color:var(--rk-muted);font-size:.94rem}
    .rk-error{margin:0 0 14px;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,179,179,.5);background:rgba(129,16,16,.22);color:var(--rk-danger);font-size:.92rem}
    .rk-field{margin:0 0 12px}
    label{display:block;margin:0 0 6px;font-size:.92rem;color:var(--rk-muted)}
    input[type=text],input[type=password]{width:100%;padding:12px;border-radius:10px;border:1px solid rgba(255,255,255,.22);background:rgba(0,0,0,.28);color:var(--rk-text);font:inherit}
    input[type=text]:focus,input[type=password]:focus{outline:none;border-color:var(--rk-accent)}
    .rk-remember{display:flex;align-items:center;gap:8px;margin:8px 0 18px;color:var(--rk-muted);font-size:.9rem}
    .rk-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
    .rk-submit{appearance:none;border:none;border-radius:10px;padding:12px 16px;background:var(--rk-accent);color:#041016;font-weight:700;cursor:pointer}
    .rk-submit:hover{background:var(--rk-accent-strong)}
    .rk-link{color:var(--rk-accent)}
    .rk-link:hover{color:var(--rk-accent-strong)}
  </style>
</head>
<body>
  <main class="rk-card" role="main">
    <img class="rk-logo" src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
    <p class="rk-kicker">BETA Access Required</p>
    <h1>This site is not yet available during development without a login.</h1>
    <p class="rk-copy">Sign in with your RavenKey LLC account to continue.</p>
    <p class="rk-note">Authorized users only during development.</p>
    <?php if ($loginError !== '') : ?>
      <p class="rk-error"><?php echo esc_html($loginError); ?></p>
    <?php endif; ?>
    <form method="post" action="<?php echo esc_url($this->build_beta_login_url($redirectTo)); ?>">
      <input type="hidden" name="ravenkey_beta_login_action" value="1">
      <?php wp_nonce_field('ravenkey_beta_login', 'ravenkey_beta_login_nonce'); ?>
      <input type="hidden" name="redirect_to" value="<?php echo esc_url($redirectTo); ?>">
      <p class="rk-field">
        <label for="rk-login-identifier">Username or Email</label>
        <input id="rk-login-identifier" name="ravenkey_login_identifier" type="text" required autocomplete="username">
      </p>
      <p class="rk-field">
        <label for="rk-login-password">Password</label>
        <input id="rk-login-password" name="ravenkey_login_password" type="password" required autocomplete="current-password">
      </p>
      <label class="rk-remember">
        <input type="checkbox" name="ravenkey_login_remember" value="1">
        Keep me signed in
      </label>
      <div class="rk-actions">
        <button class="rk-submit" type="submit">Login</button>
        <a class="rk-link" href="<?php echo esc_url($forgotPasswordUrl); ?>">Forgot password?</a>
        <a class="rk-link" href="<?php echo esc_url($homeUrl); ?>">Back to home</a>
      </div>
    </form>
  </main>
</body>
</html>
        <?php
        exit;
    }

    public function enforce_beta_access_gate(): void {
        if (!$this->is_beta_lock_enabled()) {
            return;
        }
        if (is_user_logged_in()) {
            return;
        }
        if ($this->is_exempt_beta_gate_request()) {
            return;
        }

        wp_safe_redirect($this->build_beta_login_url($this->get_current_request_url()));
        exit;
    }

    public function register_settings_page(): void {
        add_options_page(
            'RavenKey LLC Archive Bridge',
            'RavenKey LLC Archive Bridge',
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
            'Archive API Settings',
            function (): void {
                echo '<p>Configure the Archive archive connection and mobile API behavior used by the RavenKey LLC portal.</p>';
            },
            'ravenkey-archive-bridge'
        );

        $fields = [
            'api_base_url' => 'API Base URL',
            'api_internal_base_url' => 'API Internal Base URL',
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
        $output['api_internal_base_url'] = untrailingslashit($output['api_internal_base_url']);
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
        if ($key === 'api_internal_base_url') {
            echo '<p class="description">Optional internal URL for server-side API requests (for Docker dev use <code>http://omeka</code>).</p>';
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
            <h1>RavenKey LLC Archive Bridge</h1>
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

        // #1 Unified Search: query both WordPress pages/villages AND Archive items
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

        register_rest_route('ravenkey/v1', '/archive-item/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_archive_item_detail'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/archive-item-set/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_archive_item_set_detail'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-review-items', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_staff_archive_review_items'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-review-items/(?P<id>\d+)/approve', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_staff_archive_review_approve'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-review-item-sets', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_staff_archive_review_item_sets'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-review-item-sets/(?P<id>\d+)/approve', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_staff_archive_review_item_set_approve'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-item-sets', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_staff_archive_item_sets_list'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-item-sets', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_staff_archive_item_sets_create'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-items', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_staff_archive_items_create'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-item-identifier-preview', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_staff_archive_item_identifier_preview'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-resource-templates', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_staff_archive_resource_templates'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/staff/archive-resource-classes', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_staff_archive_resource_classes'],
            'permission_callback' => [$this, 'verify_staff_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-item-sets', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_village_archive_item_sets_list'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-item-sets', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_village_archive_item_sets_create'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-items', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_village_archive_items_list'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-items', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_village_archive_items_create'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-item-identifier-preview', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_village_archive_item_identifier_preview'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-resource-templates', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_village_archive_resource_templates'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        register_rest_route('ravenkey/v1', '/village/archive-resource-classes', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_village_archive_resource_classes'],
            'permission_callback' => [$this, 'verify_village_archive_permission'],
        ]);

        // #4 Cache Invalidation: Archive webhook or admin can call this to purge transient cache
        register_rest_route('ravenkey/v1', '/purge-cache', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_purge_cache'],
            'permission_callback' => [$this, 'verify_purge_cache_request'],
        ]);
    }

    /**
     * #1 Unified Search handler — queries WordPress (pages, villages) and Archive resources.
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

        // Search Archive item sets (collections)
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

        // Search Archive items via the archive API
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

    public function handle_archive_item_detail(WP_REST_Request $request) {
        $id = (int) $request->get_param('id');
        if ($id < 1) {
            return new WP_Error('rab_invalid_id', 'Item id is required.', ['status' => 400]);
        }

        $resource = $this->request('items/' . $id, []);
        if (is_wp_error($resource) || !is_array($resource)) {
            return new WP_Error('rab_item_not_found', 'Archive item not found.', ['status' => 404]);
        }

        return rest_ensure_response($this->normalize_archive_resource_detail($resource, 'item'));
    }

    public function handle_archive_item_set_detail(WP_REST_Request $request) {
        $id = (int) $request->get_param('id');
        if ($id < 1) {
            return new WP_Error('rab_invalid_id', 'Item set id is required.', ['status' => 400]);
        }

        $resource = $this->request('item_sets/' . $id, []);
        if (is_wp_error($resource) || !is_array($resource)) {
            return new WP_Error('rab_item_set_not_found', 'Archive collection not found.', ['status' => 404]);
        }

        return rest_ensure_response($this->normalize_archive_resource_detail($resource, 'item_set'));
    }

    public function verify_staff_archive_permission(WP_REST_Request $request): bool {
        if (!is_user_logged_in()) {
            return false;
        }
        if (function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console()) {
            return true;
        }
        return current_user_can('manage_options') || current_user_can('edit_others_posts') || current_user_can('edit_pages');
    }

    public function verify_village_archive_permission(WP_REST_Request $request): bool {
        if (!is_user_logged_in()) {
            return false;
        }
        if (current_user_can('manage_options') || current_user_can('edit_others_posts') || current_user_can('edit_pages')) {
            return true;
        }
        if (function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console()) {
            return true;
        }
        if (function_exists('ravenkey_current_user_can_village_workspace') && ravenkey_current_user_can_village_workspace()) {
            return true;
        }
        return false;
    }

    public function handle_staff_archive_review_items(WP_REST_Request $request) {
        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }
        $items = $this->request_with_credentials(
            'items',
            [
                'limit' => 25,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            false
        );
        if (is_wp_error($items)) {
            return $items;
        }

        $pending = array_values(array_filter($items, static function ($item): bool {
            return is_array($item) && array_key_exists('o:is_public', $item) && empty($item['o:is_public']);
        }));
        $communityFilter = trim((string) $request->get_param('community'));
        $villageKeyFilter = trim((string) $request->get_param('village_key'));
        if ($communityFilter !== '' || $villageKeyFilter !== '') {
            $pending = array_values(array_filter($pending, function (array $item) use ($communityFilter, $villageKeyFilter): bool {
                if ($communityFilter !== '') {
                    $itemCommunity = $this->extract_value($item, $this->get_options()['community_property_term']);
                    if ($itemCommunity !== $communityFilter) {
                        return false;
                    }
                }
                if ($villageKeyFilter !== '') {
                    $itemVillageKey = $this->extract_value($item, $this->get_options()['village_key_property_term']);
                    if ($itemVillageKey !== $villageKeyFilter) {
                        return false;
                    }
                }
                return true;
            }));
        }

        $normalized = array_map(function (array $item): array {
            return [
                'id' => (int) ($item['o:id'] ?? 0),
                'title' => (string) ($item['o:title'] ?? 'Untitled'),
                'community' => $this->extract_value($item, $this->get_options()['community_property_term']),
                'type' => $this->extract_value($item, 'dcterms:type'),
                'date' => $this->extract_value($item, 'dcterms:date'),
                'portal_url' => $this->get_resource_url($item),
            ];
        }, $pending);

        return rest_ensure_response(['items' => $normalized]);
    }

    public function handle_village_archive_item_sets_list(WP_REST_Request $request) {
        $context = $this->get_village_workspace_context();
        if ($context === []) {
            return new WP_Error('rab_village_workspace_unassigned', 'No village is assigned to this account.', ['status' => 403]);
        }

        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }

        $itemSets = $this->request_with_credentials(
            'item_sets',
            [
                'per_page' => 200,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            false
        );
        if (is_wp_error($itemSets)) {
            return $itemSets;
        }

        $communityTerm = (string) $options['community_property_term'];
        $normalizedCommunity = (string) ($context['community'] ?? '');
        $filtered = array_values(array_filter($itemSets, function (array $itemSet) use ($communityTerm, $normalizedCommunity): bool {
            if ($normalizedCommunity === '') {
                return true;
            }
            $itemSetCommunity = $this->extract_value($itemSet, $communityTerm);
            return $itemSetCommunity === $normalizedCommunity;
        }));

        $normalized = array_map(function (array $itemSet): array {
            return [
                'id' => (int) ($itemSet['o:id'] ?? 0),
                'title' => (string) ($itemSet['o:title'] ?? 'Untitled Collection'),
                'community' => $this->extract_value($itemSet, $this->get_options()['community_property_term']),
                'portal_url' => $this->get_resource_url($itemSet),
            ];
        }, $filtered);

        return rest_ensure_response(['item_sets' => $normalized]);
    }

    public function handle_village_archive_items_list(WP_REST_Request $request) {
        $context = $this->get_village_workspace_context();
        if ($context === []) {
            return new WP_Error('rab_village_workspace_unassigned', 'No village is assigned to this account.', ['status' => 403]);
        }

        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }

        $items = $this->request_with_credentials(
            'items',
            [
                'per_page' => 200,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            false
        );
        if (is_wp_error($items)) {
            return $items;
        }

        $communityTerm = (string) $options['community_property_term'];
        $villageKeyTerm = (string) $options['village_key_property_term'];
        $normalizedCommunity = (string) ($context['community'] ?? '');
        $normalizedVillageKey = (string) ($context['key'] ?? '');
        $filtered = array_values(array_filter($items, function (array $item) use ($communityTerm, $villageKeyTerm, $normalizedCommunity, $normalizedVillageKey): bool {
            if ($normalizedCommunity !== '') {
                $itemCommunity = $this->extract_value($item, $communityTerm);
                if ($itemCommunity !== $normalizedCommunity) {
                    return false;
                }
            }
            if ($normalizedVillageKey !== '') {
                $itemVillageKey = $this->extract_value($item, $villageKeyTerm);
                if ($itemVillageKey !== '' && $itemVillageKey !== $normalizedVillageKey) {
                    return false;
                }
            }
            return true;
        }));

        $normalized = array_map(function (array $item): array {
            return [
                'id' => (int) ($item['o:id'] ?? 0),
                'title' => (string) ($item['o:title'] ?? 'Untitled'),
                'community' => $this->extract_value($item, $this->get_options()['community_property_term']),
                'type' => $this->extract_value($item, 'dcterms:type'),
                'date' => $this->extract_value($item, 'dcterms:date'),
                'is_public' => !empty($item['o:is_public']),
                'portal_url' => $this->get_resource_url($item),
            ];
        }, $filtered);

        return rest_ensure_response(['items' => $normalized]);
    }

    public function handle_village_archive_item_sets_create(WP_REST_Request $request) {
        $context = $this->get_village_workspace_context();
        if ($context === []) {
            return new WP_Error('rab_village_workspace_unassigned', 'No village is assigned to this account.', ['status' => 403]);
        }

        $title = trim((string) $request->get_param('title'));
        if ($title === '') {
            return new WP_Error('rab_staff_item_set_title_required', 'Title is required.', ['status' => 400]);
        }

        $description = trim((string) $request->get_param('description'));
        $resourceTemplateId = (int) $request->get_param('resource_template_id');
        $propertyIds = $this->get_archive_property_ids();
        if (is_wp_error($propertyIds)) {
            return $propertyIds;
        }

        $community = (string) ($context['community'] ?? '');
        $payload = [
            'o:title' => $title,
            'o:is_public' => false,
        ];
        if ($resourceTemplateId > 0) {
            $payload['o:resource_template'] = ['o:id' => $resourceTemplateId];
        }
        if ($description !== '') {
            $payload['dcterms:description'] = [$this->literal_value($propertyIds['description'], $description)];
        }
        if ($community !== '') {
            $payload['dcterms:spatial'] = [$this->literal_value($propertyIds['spatial'], $community)];
        }
        $this->apply_template_values_to_payload($request, $payload);

        $created = $this->archive_json_request('item_sets', 'POST', $payload);
        if (is_wp_error($created)) {
            return $created;
        }
        $this->clear_archive_cache();

        return rest_ensure_response([
            'ok' => true,
            'item_set' => $this->normalize_archive_resource_detail($created, 'item_set'),
        ]);
    }

    public function handle_village_archive_items_create(WP_REST_Request $request) {
        $context = $this->get_village_workspace_context();
        if ($context === []) {
            return new WP_Error('rab_village_workspace_unassigned', 'No village is assigned to this account.', ['status' => 403]);
        }

        $title = trim((string) $request->get_param('title'));
        if ($title === '') {
            return new WP_Error('rab_staff_item_title_required', 'Title is required.', ['status' => 400]);
        }

        $identifier = trim((string) $request->get_param('identifier'));
        $description = trim((string) $request->get_param('description'));
        $type = trim((string) $request->get_param('type'));
        $date = trim((string) $request->get_param('date'));
        $creator = trim((string) $request->get_param('creator'));
        $contributor = trim((string) $request->get_param('contributor'));
        $rights = trim((string) $request->get_param('rights'));
        $source = trim((string) $request->get_param('source'));
        $itemSetId = (int) $request->get_param('item_set_id');
        $resourceTemplateId = (int) $request->get_param('resource_template_id');
        $resourceClassId = (int) $request->get_param('resource_class_id');

        $community = (string) ($context['community'] ?? '');
        $villageKey = (string) ($context['village_key'] ?? '');
        if ($itemSetId > 0) {
            $existingItemSet = $this->request('item_sets/' . $itemSetId, []);
            if (is_wp_error($existingItemSet) || !is_array($existingItemSet)) {
                return new WP_Error('rab_village_item_set_not_found', 'The selected collection was not found.', ['status' => 404]);
            }
            $existingCommunity = $this->extract_value($existingItemSet, (string) $this->get_options()['community_property_term']);
            if ($community !== '' && $existingCommunity !== '' && $existingCommunity !== $community) {
                return new WP_Error('rab_village_item_set_forbidden', 'That collection is not assigned to your village.', ['status' => 403]);
            }
        }
        $payload = [
            'o:title' => $title,
            'o:is_public' => false,
        ];
        if ($resourceTemplateId > 0) {
            $payload['o:resource_template'] = ['o:id' => $resourceTemplateId];
        }
        if ($resourceClassId > 0) {
            $payload['o:resource_class'] = ['o:id' => $resourceClassId];
        }
        if ($itemSetId > 0) {
            $payload['o:item_set'] = [['o:id' => $itemSetId]];
        }

        $propertyIds = $this->get_archive_property_ids();
        if (is_wp_error($propertyIds)) {
            return $propertyIds;
        }
        if ($identifier === '') {
            $identifier = $this->generate_village_submission_identifier($villageKey, $title, $date);
        }
        if ($identifier !== '') {
            $payload['dcterms:identifier'] = [$this->literal_value($propertyIds['identifier'], $identifier)];
        }
        if ($description !== '') {
            $payload['dcterms:description'] = [$this->literal_value($propertyIds['description'], $description)];
        }
        if ($community !== '') {
            $payload['dcterms:spatial'] = [$this->literal_value($propertyIds['spatial'], $community)];
        }
        if ($type !== '') {
            $payload['dcterms:type'] = [$this->literal_value($propertyIds['type'], $type)];
        }
        if ($date !== '') {
            $payload['dcterms:date'] = [$this->literal_value($propertyIds['date'], $date)];
        }
        if ($creator !== '') {
            $payload['dcterms:creator'] = [$this->literal_value($propertyIds['creator'], $creator)];
        }
        if ($contributor !== '') {
            $payload['dcterms:contributor'] = [$this->literal_value($propertyIds['contributor'], $contributor)];
        }
        if ($rights !== '') {
            $rightsPropertyId = $this->get_optional_archive_property_id('dcterms:rights');
            if ($rightsPropertyId > 0) {
                $payload['dcterms:rights'] = [$this->literal_value($rightsPropertyId, $rights)];
            }
        }
        $this->apply_template_values_to_payload($request, $payload);

        $created = $this->archive_json_request('items', 'POST', $payload);
        if (is_wp_error($created)) {
            return $created;
        }
        $this->clear_archive_cache();

        return rest_ensure_response([
            'ok' => true,
            'item' => $this->normalize_archive_resource_detail($created, 'item'),
        ]);
    }

    public function handle_village_archive_item_identifier_preview(WP_REST_Request $request) {
        $context = $this->get_village_workspace_context();
        if ($context === []) {
            return new WP_Error('rab_village_workspace_unassigned', 'No village is assigned to this account.', ['status' => 403]);
        }

        $type = trim((string) $request->get_param('type'));
        $date = trim((string) $request->get_param('date'));
        $villageKey = (string) ($context['village_key'] ?? '');

        return rest_ensure_response([
            'ok' => true,
            'prefix' => 'VLG',
            'identifier' => $this->generate_village_submission_identifier($villageKey, $type ?: 'Item', $date),
        ]);
    }

    public function handle_village_archive_resource_templates(WP_REST_Request $request) {
        return $this->handle_staff_archive_resource_templates($request);
    }

    public function handle_village_archive_resource_classes(WP_REST_Request $request) {
        return $this->handle_staff_archive_resource_classes($request);
    }

    public function handle_staff_archive_review_approve(WP_REST_Request $request) {
        $itemId = (int) $request->get_param('id');
        if ($itemId < 1) {
            return new WP_Error('rab_staff_review_invalid_item', 'A valid item id is required.', ['status' => 400]);
        }

        $existing = $this->request('items/' . $itemId, []);
        if (is_wp_error($existing) || !is_array($existing)) {
            return new WP_Error('rab_staff_review_item_not_found', 'Archive item not found.', ['status' => 404]);
        }
        $gateProfile = $this->get_metadata_gate_profile_for_item($itemId);
        $gateError = $this->validate_archive_item_metadata_gate($existing, $gateProfile);
        if (is_wp_error($gateError)) {
            return $gateError;
        }

        $updated = $this->archive_json_request('items/' . $itemId, 'PATCH', ['o:is_public' => true]);
        if (is_wp_error($updated)) {
            return $updated;
        }
        $this->clear_archive_cache();
        return rest_ensure_response(['ok' => true, 'item' => $updated]);
    }

    public function handle_staff_archive_review_item_sets(WP_REST_Request $request) {
        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }
        $itemSets = $this->request_with_credentials(
            'item_sets',
            [
                'limit' => 25,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            false
        );
        if (is_wp_error($itemSets)) {
            return $itemSets;
        }

        $pending = array_values(array_filter($itemSets, static function ($itemSet): bool {
            return is_array($itemSet) && array_key_exists('o:is_public', $itemSet) && empty($itemSet['o:is_public']);
        }));
        $communityFilter = trim((string) $request->get_param('community'));
        $villageKeyFilter = trim((string) $request->get_param('village_key'));
        if ($communityFilter !== '' || $villageKeyFilter !== '') {
            $pending = array_values(array_filter($pending, function (array $itemSet) use ($communityFilter, $villageKeyFilter): bool {
                if ($communityFilter !== '') {
                    $itemSetCommunity = $this->extract_value($itemSet, $this->get_options()['community_property_term']);
                    if ($itemSetCommunity !== $communityFilter) {
                        return false;
                    }
                }
                if ($villageKeyFilter !== '') {
                    $itemSetVillageKey = $this->extract_value($itemSet, $this->get_options()['village_key_property_term']);
                    if ($itemSetVillageKey !== $villageKeyFilter) {
                        return false;
                    }
                }
                return true;
            }));
        }

        $normalized = array_map(function (array $itemSet): array {
            return [
                'id' => (int) ($itemSet['o:id'] ?? 0),
                'title' => (string) ($itemSet['o:title'] ?? 'Untitled Collection'),
                'community' => $this->extract_value($itemSet, $this->get_options()['community_property_term']),
                'portal_url' => $this->get_resource_url($itemSet),
            ];
        }, $pending);

        return rest_ensure_response(['item_sets' => $normalized]);
    }

    public function handle_staff_archive_review_item_set_approve(WP_REST_Request $request) {
        $itemSetId = (int) $request->get_param('id');
        if ($itemSetId < 1) {
            return new WP_Error('rab_staff_review_invalid_item_set', 'A valid collection id is required.', ['status' => 400]);
        }

        $existing = $this->request('item_sets/' . $itemSetId, []);
        if (is_wp_error($existing) || !is_array($existing)) {
            return new WP_Error('rab_staff_review_item_set_not_found', 'Archive collection not found.', ['status' => 404]);
        }

        $updated = $this->archive_json_request('item_sets/' . $itemSetId, 'PATCH', ['o:is_public' => true]);
        if (is_wp_error($updated)) {
            return $updated;
        }
        $this->clear_archive_cache();
        return rest_ensure_response(['ok' => true, 'item_set' => $updated]);
    }

    public function handle_staff_archive_item_sets_list(WP_REST_Request $request) {
        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }
        $itemSets = $this->request_with_credentials(
            'item_sets',
            [
                'per_page' => 200,
                'sort_by' => 'created',
                'sort_order' => 'desc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            false
        );
        if (is_wp_error($itemSets)) {
            return $itemSets;
        }

        $normalized = array_map(function (array $itemSet): array {
            return [
                'id' => (int) ($itemSet['o:id'] ?? 0),
                'title' => (string) ($itemSet['o:title'] ?? 'Untitled Collection'),
                'community' => $this->extract_value($itemSet, $this->get_options()['community_property_term']),
                'portal_url' => $this->get_resource_url($itemSet),
            ];
        }, $itemSets);

        return rest_ensure_response(['item_sets' => $normalized]);
    }

    public function handle_staff_archive_item_sets_create(WP_REST_Request $request) {
        $title = trim((string) $request->get_param('title'));
        if ($title === '') {
            return new WP_Error('rab_staff_item_set_title_required', 'Title is required.', ['status' => 400]);
        }

        $description = trim((string) $request->get_param('description'));
        $community = trim((string) $request->get_param('community'));
        $isPublic = !empty($request->get_param('is_public'));
        $resourceTemplateId = (int) $request->get_param('resource_template_id');

        $propertyIds = $this->get_archive_property_ids();
        if (is_wp_error($propertyIds)) {
            return $propertyIds;
        }

        $payload = [
            'o:title' => $title,
            'o:is_public' => $isPublic,
        ];
        if ($resourceTemplateId > 0) {
            $payload['o:resource_template'] = ['o:id' => $resourceTemplateId];
        }
        if ($description !== '') {
            $payload['dcterms:description'] = [$this->literal_value($propertyIds['description'], $description)];
        }
        if ($community !== '') {
            $payload['dcterms:spatial'] = [$this->literal_value($propertyIds['spatial'], $community)];
        }
        $this->apply_template_values_to_payload($request, $payload);

        $created = $this->archive_json_request('item_sets', 'POST', $payload);
        if (is_wp_error($created)) {
            return $created;
        }
        $this->clear_archive_cache();

        return rest_ensure_response([
            'ok' => true,
            'item_set' => $this->normalize_archive_resource_detail($created, 'item_set'),
        ]);
    }

    public function handle_staff_archive_items_create(WP_REST_Request $request) {
        $title = trim((string) $request->get_param('title'));
        if ($title === '') {
            return new WP_Error('rab_staff_item_title_required', 'Title is required.', ['status' => 400]);
        }

        $identifier = trim((string) $request->get_param('identifier'));
        $description = trim((string) $request->get_param('description'));
        $community = trim((string) $request->get_param('community'));
        $type = trim((string) $request->get_param('type'));
        $date = trim((string) $request->get_param('date'));
        $creator = trim((string) $request->get_param('creator'));
        $contributor = trim((string) $request->get_param('contributor'));
        $rights = trim((string) $request->get_param('rights'));
        $source = trim((string) $request->get_param('source'));
        $itemSetId = (int) $request->get_param('item_set_id');
        $isPublic = !empty($request->get_param('is_public'));
        $resourceTemplateId = (int) $request->get_param('resource_template_id');
        $resourceClassId = (int) $request->get_param('resource_class_id');

        $gateInputError = $this->validate_archive_item_publish_input_gate([
            'title' => $title,
            'date' => $date,
            'community' => $community,
            'rights' => $rights,
            'source' => $source,
            'is_public' => $isPublic,
            'metadata_gate_required' => $request->get_param('metadata_gate_required'),
        ]);
        if (is_wp_error($gateInputError)) {
            return $gateInputError;
        }

        $classContext = $this->resolve_resource_class_context($resourceClassId);
        $identifierPrefix = $this->resolve_identifier_prefix(
            $classContext['term'],
            $classContext['label'],
            $type
        );
        if ($identifier === '') {
            $identifier = $this->generate_archive_identifier($identifierPrefix, $community, $date);
        }

        $propertyIds = $this->get_archive_property_ids();
        if (is_wp_error($propertyIds)) {
            return $propertyIds;
        }

        $payload = [
            'o:title' => $title,
            'o:is_public' => $isPublic,
        ];
        if ($resourceTemplateId > 0) {
            $payload['o:resource_template'] = ['o:id' => $resourceTemplateId];
        }
        if ($resourceClassId > 0) {
            $payload['o:resource_class'] = ['o:id' => $resourceClassId];
        }
        if ($itemSetId > 0) {
            $payload['o:item_set'] = [['o:id' => $itemSetId]];
        }
        if ($identifier !== '') {
            $payload['dcterms:identifier'] = [$this->literal_value($propertyIds['identifier'], $identifier)];
        }
        $autoTags = $this->build_auto_metadata_tags(
            $identifierPrefix,
            $isPublic,
            $type,
            $community
        );
        $subjectPropertyId = $this->get_optional_archive_property_id('dcterms:subject');
        if ($subjectPropertyId > 0 && !empty($autoTags)) {
            $payload['dcterms:subject'] = array_map(
                fn (string $tag): array => $this->literal_value($subjectPropertyId, $tag),
                $autoTags
            );
        }
        if ($description !== '') {
            $payload['dcterms:description'] = [$this->literal_value($propertyIds['description'], $description)];
        }
        if ($community !== '') {
            $payload['dcterms:spatial'] = [$this->literal_value($propertyIds['spatial'], $community)];
        }
        if ($type !== '') {
            $payload['dcterms:type'] = [$this->literal_value($propertyIds['type'], $type)];
        }
        if ($date !== '') {
            $payload['dcterms:date'] = [$this->literal_value($propertyIds['date'], $date)];
        }
        if ($creator !== '') {
            $payload['dcterms:creator'] = [$this->literal_value($propertyIds['creator'], $creator)];
        }
        if ($contributor !== '') {
            $payload['dcterms:contributor'] = [$this->literal_value($propertyIds['contributor'], $contributor)];
        }
        if ($rights !== '') {
            $rightsPropertyId = $this->get_optional_archive_property_id('dcterms:rights');
            if ($rightsPropertyId > 0) {
                $payload['dcterms:rights'] = [$this->literal_value($rightsPropertyId, $rights)];
            }
        }
        if ($source !== '') {
            $sourcePropertyId = $this->get_optional_archive_property_id('dcterms:source');
            if ($sourcePropertyId > 0) {
                $payload['dcterms:source'] = [$this->literal_value($sourcePropertyId, $source)];
            }
        }
        $this->apply_template_values_to_payload($request, $payload);

        $created = $this->archive_json_request('items', 'POST', $payload);
        if (is_wp_error($created)) {
            return $created;
        }
        $createdId = (int) ($created['o:id'] ?? 0);
        if ($createdId > 0) {
            $this->save_metadata_gate_profile_for_item(
                $createdId,
                $request->get_param('metadata_gate_required'),
                trim((string) $request->get_param('metadata_gate_note'))
            );
        }
        $this->clear_archive_cache();

        return rest_ensure_response([
            'ok' => true,
            'item' => $this->normalize_archive_resource_detail($created, 'item'),
        ]);
    }

    private function validate_archive_item_publish_input_gate(array $input) {
        $isPublic = !empty($input['is_public']);
        if (!$isPublic) {
            return true;
        }

        $profile = $this->normalize_metadata_gate_profile($input['metadata_gate_required'] ?? null);
        $missing = [];
        $title = trim((string) ($input['title'] ?? ''));
        if (!empty($profile['title']) && ($title === '' || strtolower($title) === 'untitled')) {
            $missing[] = 'title';
        }
        if (!empty($profile['date']) && trim((string) ($input['date'] ?? '')) === '') {
            $missing[] = 'date';
        }
        if (!empty($profile['community']) && trim((string) ($input['community'] ?? '')) === '') {
            $missing[] = 'community';
        }
        if (!empty($profile['rights']) && trim((string) ($input['rights'] ?? '')) === '') {
            $missing[] = 'rights';
        }
        if (!empty($profile['source']) && trim((string) ($input['source'] ?? '')) === '') {
            $missing[] = 'source';
        }

        if (!empty($missing)) {
            return new WP_Error(
                'rab_staff_metadata_gate_failed',
                'Metadata quality gate blocked publishing. Missing required metadata: ' . implode(', ', $missing) . '.',
                [
                    'status' => 422,
                    'missing' => $missing,
                    'hint' => 'For immediate publish, include title, date, community, rights, and source. Media is validated at approval.',
                ]
            );
        }

        return true;
    }

    private function validate_archive_item_metadata_gate(array $item, ?array $profile = null) {
        $profile = $this->normalize_metadata_gate_profile($profile);
        $missing = [];

        $title = trim((string) ($item['o:title'] ?? ''));
        if (!empty($profile['title']) && ($title === '' || strtolower($title) === 'untitled')) {
            $missing[] = 'title';
        }
        if (!empty($profile['date']) && $this->extract_value($item, 'dcterms:date') === '') {
            $missing[] = 'date';
        }

        $communityTerm = (string) ($this->get_options()['community_property_term'] ?? 'dcterms:spatial');
        if ($communityTerm === '') {
            $communityTerm = 'dcterms:spatial';
        }
        if (!empty($profile['community']) && $this->extract_value($item, $communityTerm) === '') {
            $missing[] = 'community';
        }
        if (!empty($profile['rights']) && $this->extract_value($item, 'dcterms:rights') === '') {
            $missing[] = 'rights';
        }
        if (!empty($profile['source']) && $this->extract_value($item, 'dcterms:source') === '') {
            $missing[] = 'source';
        }
        if (!empty($profile['creator']) && $this->extract_value($item, 'dcterms:creator') === '') {
            $missing[] = 'creator';
        }
        if (!empty($profile['contributor']) && $this->extract_value($item, 'dcterms:contributor') === '') {
            $missing[] = 'contributor';
        }
        if (!empty($profile['description']) && $this->extract_value($item, 'dcterms:description') === '') {
            $missing[] = 'description';
        }
        if (!empty($profile['type']) && $this->extract_value($item, 'dcterms:type') === '') {
            $missing[] = 'type';
        }

        $mediaList = $item['o:media'] ?? null;
        if (!empty($profile['media']) && (!is_array($mediaList) || count($mediaList) < 1)) {
            $missing[] = 'media';
        }

        if (!empty($missing)) {
            return new WP_Error(
                'rab_staff_metadata_gate_failed',
                'Metadata quality gate blocked publishing. Missing required metadata: ' . implode(', ', $missing) . '.',
                [
                    'status' => 422,
                    'missing' => $missing,
                ]
            );
        }

        return true;
    }

    private function metadata_gate_defaults(): array {
        return [
            'title' => true,
            'community' => true,
            'rights' => true,
            'date' => true,
            'source' => true,
            'media' => true,
            'creator' => false,
            'contributor' => false,
            'description' => false,
            'type' => false,
        ];
    }

    private function metadata_gate_locked_fields(): array {
        return ['title', 'community', 'rights'];
    }

    private function normalize_metadata_gate_profile($raw): array {
        $profile = $this->metadata_gate_defaults();
        $locked = $this->metadata_gate_locked_fields();
        if (is_array($raw)) {
            foreach ($profile as $field => $defaultValue) {
                if (array_key_exists($field, $raw)) {
                    $profile[$field] = !empty($raw[$field]);
                }
            }
        }
        foreach ($locked as $field) {
            $profile[$field] = true;
        }
        return $profile;
    }

    private function get_metadata_gate_profile_for_item(int $itemId): array {
        if ($itemId < 1) {
            return $this->metadata_gate_defaults();
        }
        $all = get_option(self::METADATA_GATE_OVERRIDE_OPTION, []);
        if (!is_array($all)) {
            return $this->metadata_gate_defaults();
        }
        $entry = $all[(string) $itemId] ?? null;
        if (!is_array($entry)) {
            return $this->metadata_gate_defaults();
        }
        return $this->normalize_metadata_gate_profile($entry['required'] ?? null);
    }

    private function save_metadata_gate_profile_for_item(int $itemId, $required, string $note = ''): void {
        if ($itemId < 1) {
            return;
        }
        $all = get_option(self::METADATA_GATE_OVERRIDE_OPTION, []);
        if (!is_array($all)) {
            $all = [];
        }
        $all[(string) $itemId] = [
            'required' => $this->normalize_metadata_gate_profile($required),
            'note' => sanitize_textarea_field($note),
            'updated_gmt' => gmdate('c'),
            'updated_by' => (int) get_current_user_id(),
        ];
        if (count($all) > 2000) {
            $all = array_slice($all, -2000, null, true);
        }
        update_option(self::METADATA_GATE_OVERRIDE_OPTION, $all, false);
    }

    public function handle_staff_archive_item_identifier_preview(WP_REST_Request $request) {
        $community = trim((string) $request->get_param('community'));
        $type = trim((string) $request->get_param('type'));
        $date = trim((string) $request->get_param('date'));
        $resourceClassId = (int) $request->get_param('resource_class_id');

        $classContext = $this->resolve_resource_class_context($resourceClassId);
        $identifierPrefix = $this->resolve_identifier_prefix(
            $classContext['term'],
            $classContext['label'],
            $type
        );

        return rest_ensure_response([
            'ok' => true,
            'prefix' => $identifierPrefix,
            'identifier' => $this->generate_archive_identifier($identifierPrefix, $community, $date),
        ]);
    }

    public function handle_staff_archive_resource_templates(WP_REST_Request $request) {
        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }
        $context = sanitize_key((string) $request->get_param('context'));
        if (!in_array($context, ['all', 'management', 'item', 'collection'], true)) {
            $context = 'all';
        }
        $templates = $this->request_with_credentials(
            'resource_templates',
            [
                'per_page' => 200,
                'sort_by' => 'label',
                'sort_order' => 'asc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            true
        );
        if (is_wp_error($templates)) {
            return $templates;
        }

        $allTemplateProperties = $this->request_with_credentials(
            'resource_template_properties',
            [
                'per_page' => 1000,
                'sort_by' => 'position',
                'sort_order' => 'asc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            true
        );
        if (is_wp_error($allTemplateProperties)) {
            $allTemplateProperties = [];
        }

        $templatePropertiesByTemplateId = [];
        if (is_array($allTemplateProperties)) {
            foreach ($allTemplateProperties as $templateProperty) {
                if (!is_array($templateProperty)) {
                    continue;
                }

                $templateRef = $templateProperty['o:resource_template'] ?? null;
                if (!is_array($templateRef)) {
                    continue;
                }

                $templateId = (int) ($templateRef['o:id'] ?? 0);
                if ($templateId < 1) {
                    continue;
                }

                if (!isset($templatePropertiesByTemplateId[$templateId])) {
                    $templatePropertiesByTemplateId[$templateId] = [];
                }
                $templatePropertiesByTemplateId[$templateId][] = $templateProperty;
            }
        }

        $propertyCache = [];
        $resolveProperty = function (int $propertyId) use (&$propertyCache, $lookupCredentials): array {
            if ($propertyId < 1) {
                return ['id' => 0, 'term' => '', 'label' => ''];
            }
            if (isset($propertyCache[$propertyId])) {
                return $propertyCache[$propertyId];
            }

            $resolved = $this->request_with_credentials(
                'properties/' . $propertyId,
                [],
                $lookupCredentials['identity'],
                $lookupCredentials['credential'],
                true
            );

            if (!is_array($resolved)) {
                $propertyCache[$propertyId] = ['id' => $propertyId, 'term' => '', 'label' => ''];
                return $propertyCache[$propertyId];
            }

            $propertyCache[$propertyId] = [
                'id' => (int) ($resolved['o:id'] ?? $propertyId),
                'term' => (string) ($resolved['o:term'] ?? ''),
                'label' => (string) ($resolved['o:label'] ?? ''),
            ];

            return $propertyCache[$propertyId];
        };

        $normalized = array_map(function (array $template) use ($lookupCredentials, $templatePropertiesByTemplateId, $resolveProperty): array {
            $templateId = (int) ($template['o:id'] ?? 0);
            $templateDetail = $template;
            if ($templateId > 0) {
                $resolved = $this->request_with_credentials(
                    'resource_templates/' . $templateId,
                    [],
                    $lookupCredentials['identity'],
                    $lookupCredentials['credential'],
                    true
                );
                if (is_array($resolved)) {
                    $templateDetail = $resolved;
                }
            }

            $properties = [];
            $templateProperties = [];
            if (!empty($templateDetail['o:resource_template_property']) && is_array($templateDetail['o:resource_template_property'])) {
                $templateProperties = $templateDetail['o:resource_template_property'];
            } elseif ($templateId > 0 && isset($templatePropertiesByTemplateId[$templateId])) {
                $templateProperties = $templatePropertiesByTemplateId[$templateId];
            }

            if (is_array($templateProperties)) {
                foreach ($templateProperties as $templateProperty) {
                    if (!is_array($templateProperty)) {
                        continue;
                    }

                    if (!empty($templateProperty['@id']) && is_string($templateProperty['@id'])) {
                        $templatePropertyId = (int) preg_replace('/\D+/', '', (string) $templateProperty['@id']);
                        if ($templatePropertyId > 0) {
                            $resolvedTemplateProperty = $this->request_with_credentials(
                                'resource_template_properties/' . $templatePropertyId,
                                [],
                                $lookupCredentials['identity'],
                                $lookupCredentials['credential'],
                                true
                            );
                            if (is_array($resolvedTemplateProperty)) {
                                $templateProperty = $resolvedTemplateProperty;
                            }
                        }
                    }

                    $property = $templateProperty['o:property'] ?? null;
                    $propertyId = is_array($property) ? (int) ($property['o:id'] ?? 0) : 0;
                    if ($propertyId < 1 && isset($templateProperty['o:property']['@id']) && is_string($templateProperty['o:property']['@id'])) {
                        $propertyId = (int) preg_replace('/\D+/', '', (string) $templateProperty['o:property']['@id']);
                    }
                    if ($propertyId < 1) {
                        continue;
                    }

                    $propertyTerm = is_array($property) ? (string) ($property['o:term'] ?? '') : '';
                    $propertyLabel = is_array($property) ? (string) ($property['o:label'] ?? '') : '';
                    if ($propertyTerm === '' || $propertyLabel === '') {
                        $resolvedProperty = $resolveProperty($propertyId);
                        if ($propertyTerm === '') {
                            $propertyTerm = $resolvedProperty['term'];
                        }
                        if ($propertyLabel === '') {
                            $propertyLabel = $resolvedProperty['label'];
                        }
                    }
                    if ($propertyTerm === '') {
                        continue;
                    }

                    $dataTypes = [];
                    if (!empty($templateProperty['o:data_type']) && is_array($templateProperty['o:data_type'])) {
                        $dataTypes = array_values(array_filter(array_map(
                            static fn ($type): string => is_string($type) ? trim($type) : '',
                            $templateProperty['o:data_type']
                        ), static fn (string $type): bool => $type !== ''));
                    }

                    $properties[] = [
                        'id' => $propertyId,
                        'term' => $propertyTerm,
                        'label' => (string) (
                            $templateProperty['o:alternate_label']
                            ?? $propertyLabel
                            ?? $propertyTerm
                        ),
                        'required' => !empty($templateProperty['o:is_required']),
                        'data_types' => $dataTypes,
                    ];
                }
            }

            return [
                'id' => $templateId,
                'label' => (string) ($templateDetail['o:label'] ?? ($template['o:label'] ?? 'Template')),
                'resource_class_id' => (int) (
                    (is_array($templateDetail['o:resource_class'] ?? null) ? ($templateDetail['o:resource_class']['o:id'] ?? 0) : 0)
                ),
                'properties' => $properties,
            ];
        }, $templates);
        if (function_exists('ravenkey_template_catalog_management_view') && $context === 'management') {
            $normalized = ravenkey_template_catalog_management_view($normalized);
        } elseif (function_exists('ravenkey_template_catalog_filter') && in_array($context, ['item', 'collection'], true)) {
            $normalized = ravenkey_template_catalog_filter($normalized, $context);
        } elseif (function_exists('ravenkey_template_catalog_filter')) {
            $normalized = ravenkey_template_catalog_filter($normalized, 'all');
        }

        return rest_ensure_response([
            'resource_templates' => $normalized,
            'context' => $context,
        ]);
    }

    public function handle_staff_archive_resource_classes(WP_REST_Request $request) {
        $options = $this->get_options();
        $lookupCredentials = $this->require_staff_lookup_credentials($options);
        if (is_wp_error($lookupCredentials)) {
            return $lookupCredentials;
        }
        $classes = $this->request_with_credentials(
            'resource_classes',
            [
                'per_page' => 300,
                'sort_by' => 'label',
                'sort_order' => 'asc',
            ],
            $lookupCredentials['identity'],
            $lookupCredentials['credential'],
            true
        );
        if (is_wp_error($classes)) {
            return $classes;
        }

        $normalized = array_map(static function (array $class): array {
            return [
                'id' => (int) ($class['o:id'] ?? 0),
                'label' => (string) ($class['o:label'] ?? 'Class'),
                'term' => (string) ($class['o:term'] ?? ''),
            ];
        }, $classes);

        return rest_ensure_response(['resource_classes' => $normalized]);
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
     * #4 Cache Invalidation handler — clears all RavenKey LLC archive transients.
     */
    public function handle_purge_cache(WP_REST_Request $request) {
        $this->clear_archive_cache();
        return rest_ensure_response([
            'purged' => true,
            'message' => 'RavenKey LLC archive cache cleared.',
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
        $subject = sprintf('RavenKey LLC Mobile Account Request: %s', $name);
        $body = implode("\n", [
            'A new RavenKey LLC Mobile account request was submitted.',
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
            return new WP_Error('rab_missing_api_base', 'Archive API base URL is not configured.');
        }

        return $this->request_with_credentials(
            $resource,
            $params,
            (string) $options['api_key_identity'],
            (string) $options['api_key_credential'],
            $this->should_cache_resource_request($resource, $params)
        );
    }

    private function request_with_credentials(string $resource, array $params, string $keyIdentity, string $keyCredential, bool $useCache = true) {
        return $this->get_omeka_api_client()->get($resource, $params, $keyIdentity, $keyCredential, $useCache);
    }

    /**
     * Keep portal-facing archive cards and searches live to avoid stale links.
     * We still allow caching for low-churn endpoints such as properties.
     */
    private function should_cache_resource_request(string $resource, array $params): bool {
        $resource = strtolower(trim($resource, '/'));
        if ($resource === '') {
            return true;
        }

        if (preg_match('#^items(?:/|$)#', $resource) === 1 || preg_match('#^item_sets(?:/|$)#', $resource) === 1) {
            return false;
        }

        if (array_key_exists('fulltext_search', $params)) {
            return false;
        }

        return true;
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
        $publishCredentials = $this->require_publish_credentials($options);
        if (is_wp_error($publishCredentials)) {
            return $publishCredentials;
        }
        return $this->get_omeka_api_client()->request_json(
            $resource,
            $method,
            $payload,
            $publishCredentials['identity'],
            $publishCredentials['credential']
        );
    }

    private function archive_multipart_request(string $resource, array $payload, array $uploadFiles) {
        $options = $this->get_options();
        $publishCredentials = $this->require_publish_credentials($options);
        if (is_wp_error($publishCredentials)) {
            return $publishCredentials;
        }
        return $this->get_omeka_api_client()->request_multipart(
            $resource,
            $payload,
            $uploadFiles,
            $publishCredentials['identity'],
            $publishCredentials['credential']
        );
    }

    private function get_omeka_api_client(): Ravenkey_Omeka_Api_Client {
        return new Ravenkey_Omeka_Api_Client($this->get_options(), self::CACHE_GROUP);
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

    private function get_village_workspace_context(): array {
        if (!function_exists('ravenkey_get_village_editor_assigned_post_id')) {
            return [];
        }
        if (!function_exists('ravenkey_is_village_editor_user') || !ravenkey_is_village_editor_user()) {
            return [];
        }

        $villageId = (int) ravenkey_get_village_editor_assigned_post_id((int) get_current_user_id());
        if ($villageId < 1) {
            return [];
        }

        $village = get_post($villageId);
        if (!$village instanceof WP_Post || $village->post_type !== 'village') {
            return [];
        }

        $villageKey = function_exists('ravenkey_get_village_key')
            ? ravenkey_get_village_key($villageId)
            : sanitize_title((string) $village->post_name);
        if ($villageKey === '') {
            $villageKey = sanitize_title((string) $village->post_name);
        }

        return [
            'id' => $villageId,
            'title' => (string) $village->post_title,
            'key' => $villageKey,
            'community' => (string) $village->post_title,
        ];
    }

    private function generate_village_submission_identifier(string $villageKey, string $title, string $date = ''): string {
        $prefix = $villageKey !== '' ? strtoupper(preg_replace('/[^A-Z0-9]+/', '-', strtoupper($villageKey))) : 'VLG';
        $prefix = trim(preg_replace('/-+/', '-', $prefix), '-');
        if ($prefix === '') {
            $prefix = 'VLG';
        }
        $seed = trim($title . ' ' . $date);
        $slug = strtoupper(substr(preg_replace('/[^A-Z0-9]+/', '', sanitize_title($seed)), 0, 8));
        if ($slug === '') {
            $slug = strtoupper(substr(wp_hash($seed), 0, 8));
        }
        return sprintf('VLG-%s-%s-%s', $prefix, $slug, gmdate('YmdHis'));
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
            $title = $this->resolve_resource_title($resource);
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
        if ($resourceId < 1) {
            return '#';
        }

        $isItemSet = is_array($resourceType) ? in_array('o:ItemSet', $resourceType, true) : $resourceType === 'o:ItemSet';
        if ($isItemSet) {
            return home_url('/archive-item-set/?id=' . $resourceId);
        }

        return home_url('/archive-item/?id=' . $resourceId);
    }

    private function get_native_archive_resource_url(array $resource): string {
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

    private function normalize_archive_resource_detail(array $resource, string $resourceKind): array {
        $title = $this->resolve_resource_title($resource);
        $identifier = trim($this->extract_value($resource, 'dcterms:identifier'));
        if ($identifier === '') {
            $identifier = (string) ((int) ($resource['o:id'] ?? 0));
        }
        $subjects = $this->extract_values($resource, 'dcterms:subject');
        $description = $this->extract_value($resource, 'dcterms:description');
        $type = $this->extract_value($resource, 'dcterms:type');
        $date = $this->extract_value($resource, 'dcterms:date');
        $community = $this->extract_value($resource, $this->get_options()['community_property_term']);
        $thumbnail = $this->normalize_public_archive_url((string) ($resource['thumbnail_display_urls']['large'] ?? $resource['thumbnail_display_urls']['medium'] ?? ''));
        $itemCount = isset($resource['o:item_count']) ? (int) $resource['o:item_count'] : null;
        $media = [];

        if ($resourceKind === 'item' && !empty($resource['o:media']) && is_array($resource['o:media'])) {
            foreach ($resource['o:media'] as $mediaRef) {
                if (!is_array($mediaRef)) {
                    continue;
                }
                $mediaId = isset($mediaRef['o:id']) ? (int) $mediaRef['o:id'] : 0;
                if ($mediaId < 1) {
                    continue;
                }
                $mediaResource = $this->request('media/' . $mediaId, []);
                if (is_wp_error($mediaResource) || !is_array($mediaResource)) {
                    continue;
                }
                $media[] = $this->normalize_archive_media_detail($mediaResource);
            }
        }

        return [
            'id' => (int) ($resource['o:id'] ?? 0),
            'resource' => $resourceKind,
            'title' => $title,
            'identifier' => $identifier,
            'tags' => $subjects,
            'description' => $description,
            'type' => $type,
            'date' => $date,
            'community' => $community,
            'thumbnail' => $thumbnail,
            'item_count' => $itemCount,
            'portal_url' => $this->get_resource_url($resource),
            'archive_url' => $this->get_native_archive_resource_url($resource),
            'media' => $media,
        ];
    }

    private function normalize_archive_media_detail(array $media): array {
        $mediaType = strtolower((string) ($media['o:media_type'] ?? ''));
        $originalUrl = $this->normalize_public_archive_url((string) ($media['o:original_url'] ?? ''));
        $thumbLarge = $this->normalize_public_archive_url((string) ($media['thumbnail_display_urls']['large'] ?? ''));
        $thumbMedium = $this->normalize_public_archive_url((string) ($media['thumbnail_display_urls']['medium'] ?? ''));
        $title = trim((string) ($media['o:title'] ?? ''));
        $data = is_array($media['data'] ?? null) ? $media['data'] : [];
        $normalizedFilename = strtolower((string) ($data['normalized_filename'] ?? ''));
        $originalFilename = strtolower((string) ($data['original_filename'] ?? ''));
        $isAudio = $this->archive_media_matches_kind($mediaType, $originalUrl, $normalizedFilename, $originalFilename, 'audio');
        $isImage = $this->archive_media_matches_kind($mediaType, $originalUrl, $normalizedFilename, $originalFilename, 'image');
        $isVideo = !$isAudio && $this->archive_media_matches_kind($mediaType, $originalUrl, $normalizedFilename, $originalFilename, 'video');
        $normalizedMediaType = $this->normalize_archive_media_type($mediaType, $originalUrl, $normalizedFilename, $originalFilename, $isAudio, $isImage, $isVideo);

        return [
            'id' => (int) ($media['o:id'] ?? 0),
            'title' => $title !== '' ? $title : 'Media',
            'media_type' => $normalizedMediaType,
            'original_url' => $originalUrl,
            'thumbnail' => $thumbLarge !== '' ? $thumbLarge : $thumbMedium,
            'is_audio' => $isAudio,
            'is_image' => $isImage,
            'is_video' => $isVideo,
            'normalized_filename' => (string) ($data['normalized_filename'] ?? ''),
            'original_filename' => (string) ($data['original_filename'] ?? ''),
            'sha256' => (string) ($data['sha256'] ?? ($media['o:sha256'] ?? '')),
            'category' => (string) ($data['media_category'] ?? ''),
        ];
    }

    private function archive_media_matches_kind(string $mediaType, string $originalUrl, string $normalizedFilename, string $originalFilename, string $kind): bool {
        if (str_starts_with($mediaType, $kind . '/')) {
            return true;
        }

        $extension = $this->archive_media_extension($originalUrl, $normalizedFilename, $originalFilename);
        if ($extension === '') {
            return false;
        }

        return match ($kind) {
            'audio' => in_array($extension, ['aac', 'flac', 'm4a', 'm4b', 'mp3', 'oga', 'ogg', 'opus', 'wav', 'weba'], true),
            'image' => in_array($extension, ['avif', 'gif', 'heic', 'jpeg', 'jpg', 'png', 'svg', 'webp'], true),
            'video' => in_array($extension, ['avi', 'm4v', 'mov', 'mp4', 'mpeg', 'mpg', 'ogv', 'webm'], true),
            default => false,
        };
    }

    private function archive_media_extension(string $originalUrl, string $normalizedFilename, string $originalFilename): string {
        $candidates = [$normalizedFilename, $originalFilename];
        $path = (string) parse_url($originalUrl, PHP_URL_PATH);
        if ($path !== '') {
            $candidates[] = $path;
        }

        foreach ($candidates as $candidate) {
            $extension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
            if ($extension !== '') {
                return $extension;
            }
        }

        return '';
    }

    private function normalize_archive_media_type(
        string $mediaType,
        string $originalUrl,
        string $normalizedFilename,
        string $originalFilename,
        bool $isAudio,
        bool $isImage,
        bool $isVideo
    ): string {
        if (($isAudio || $isImage || $isVideo) && $mediaType !== '' && !str_starts_with($mediaType, 'application/')) {
            if (($isAudio && str_starts_with($mediaType, 'audio/'))
                || ($isImage && str_starts_with($mediaType, 'image/'))
                || ($isVideo && str_starts_with($mediaType, 'video/'))) {
                return $mediaType;
            }
        }

        $extension = $this->archive_media_extension($originalUrl, $normalizedFilename, $originalFilename);
        if ($extension === '') {
            return $mediaType;
        }

        return match ($extension) {
            'm4a', 'm4b' => 'audio/mp4',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg', 'oga' => 'audio/ogg',
            'opus' => 'audio/opus',
            'flac' => 'audio/flac',
            'aac' => 'audio/aac',
            'weba' => 'audio/webm',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'heic' => 'image/heic',
            'mp4', 'm4v' => 'video/mp4',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
            'ogv' => 'video/ogg',
            'avi' => 'video/x-msvideo',
            'mpeg', 'mpg' => 'video/mpeg',
            default => $mediaType,
        };
    }

    private function normalize_public_archive_url(string $url): string {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $options = $this->get_options();
        $internalBase = rtrim((string) ($options['api_internal_base_url'] ?? ''), '/');
        $publicBase = rtrim((string) ($options['api_base_url'] ?? ''), '/');
        if ($internalBase === '' || $publicBase === '') {
            return $url;
        }

        if ($url === $internalBase || str_starts_with($url, $internalBase . '/')) {
            return $publicBase . substr($url, strlen($internalBase));
        }

        $urlParts = wp_parse_url($url);
        $internalParts = wp_parse_url($internalBase);
        $publicParts = wp_parse_url($publicBase);
        if (!is_array($urlParts) || !is_array($internalParts) || !is_array($publicParts)) {
            return $url;
        }

        $urlHost = strtolower((string) ($urlParts['host'] ?? ''));
        $internalHost = strtolower((string) ($internalParts['host'] ?? ''));
        if ($urlHost === '' || $internalHost === '' || $urlHost !== $internalHost) {
            return $url;
        }

        $path = (string) ($urlParts['path'] ?? '');
        $query = isset($urlParts['query']) ? '?' . (string) $urlParts['query'] : '';
        $fragment = isset($urlParts['fragment']) ? '#' . (string) $urlParts['fragment'] : '';
        return $publicBase . $path . $query . $fragment;
    }

    private function resolve_resource_title(array $resource): string {
        $title = trim((string) ($resource['o:title'] ?? ''));
        if ($title !== '') {
            return $title;
        }

        $literalTitle = trim((string) $this->extract_value($resource, 'dcterms:title'));
        return $literalTitle !== '' ? $literalTitle : 'Untitled';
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

    private function extract_values(array $resource, string $term): array {
        if (!isset($resource[$term]) || !is_array($resource[$term])) {
            return [];
        }

        $values = [];
        foreach ($resource[$term] as $value) {
            if (isset($value['@value']) && is_string($value['@value'])) {
                $trimmed = trim($value['@value']);
                if ($trimmed !== '') {
                    $values[] = $trimmed;
                }
            }
        }

        return array_values(array_unique($values));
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
        $publicBase = trim((string) (getenv('OMEKA_PUBLIC_URL') ?: getenv('OMEKA_URL')));
        if ($publicBase !== '') {
            $parsed['api_base_url'] = rtrim($publicBase, '/');
        }
        $internalBase = trim((string) getenv('OMEKA_INTERNAL_URL'));
        if ($internalBase !== '') {
            $parsed['api_internal_base_url'] = rtrim($internalBase, '/');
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
            \WP_CLI::success('RavenKey LLC archive cache cleared.');
        });
    }

    private function require_publish_credentials(array $options) {
        $identity = trim((string) ($options['publish_api_key_identity'] ?? ''));
        $credential = trim((string) ($options['publish_api_key_credential'] ?? ''));
        if ($identity === '' || $credential === '') {
            return new WP_Error(
                'rab_publish_api_not_configured',
                'Archive publish API credentials are not configured. Set Mobile Publish API Key Identity/Credential in RavenKey LLC Archive Bridge settings.',
                ['status' => 500]
            );
        }

        return [
            'identity' => $identity,
            'credential' => $credential,
        ];
    }

    private function require_staff_lookup_credentials(array $options) {
        $publishIdentity = trim((string) ($options['publish_api_key_identity'] ?? ''));
        $publishCredential = trim((string) ($options['publish_api_key_credential'] ?? ''));
        if ($publishIdentity !== '' && $publishCredential !== '') {
            return [
                'identity' => $publishIdentity,
                'credential' => $publishCredential,
            ];
        }

        $readIdentity = trim((string) ($options['api_key_identity'] ?? ''));
        $readCredential = trim((string) ($options['api_key_credential'] ?? ''));
        if ($readIdentity !== '' && $readCredential !== '') {
            return [
                'identity' => $readIdentity,
                'credential' => $readCredential,
            ];
        }

        return new WP_Error(
            'rab_staff_lookup_api_not_configured',
            'Archive lookup API credentials are not configured. Set the RavenKey LLC Archive Bridge read or publish API credentials.',
            ['status' => 500]
        );
    }

    private function get_publish_api_key_identity(array $options): string {
        return trim((string) ($options['publish_api_key_identity'] ?? ''));
    }

    private function get_publish_api_key_credential(array $options): string {
        return trim((string) ($options['publish_api_key_credential'] ?? ''));
    }

    private function get_purge_api_key(array $options): string {
        $envValue = trim((string) getenv('RAVENKEY_PURGE_API_KEY'));
        if ($envValue !== '') {
            return $envValue;
        }

        return trim((string) ($options['purge_api_key'] ?? ''));
    }

    private function is_beta_lock_enabled(): bool {
        return $this->env_flag_enabled('RAVENKEY_BETA_LOCK_ENABLED', false);
    }

    private function env_flag_enabled(string $name, bool $default = false): bool {
        $raw = getenv($name);
        if ($raw === false) {
            return $default;
        }
        $value = strtolower(trim((string) $raw));
        if ($value === '') {
            return $default;
        }
        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    private function get_current_request_path(): string {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) wp_parse_url($uri, PHP_URL_PATH);
        return '/' . ltrim($path, '/');
    }

    private function get_current_request_url(): string {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $normalized = $requestUri === '' ? '/' : $requestUri;
        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return $normalized;
        }
        return home_url($normalized);
    }

    private function is_beta_login_request(): bool {
        return untrailingslashit($this->get_current_request_path()) === '/' . self::BETA_LOGIN_PATH;
    }

    private function build_beta_login_url(string $redirectTo = '', string $status = ''): string {
        $args = [];
        if ($redirectTo !== '') {
            $args['redirect_to'] = $this->validate_redirect_target($redirectTo);
        }
        if ($status !== '') {
            $args['rk_beta_login'] = sanitize_key($status);
        }
        return add_query_arg($args, home_url('/' . self::BETA_LOGIN_PATH . '/'));
    }

    private function get_login_redirect_target(): string {
        $raw = (string) ($_REQUEST['redirect_to'] ?? home_url('/'));
        return $this->validate_redirect_target($raw);
    }

    private function validate_redirect_target(string $candidate): string {
        $fallback = home_url('/');
        $candidate = trim($candidate);
        if ($candidate === '') {
            return $fallback;
        }
        if (str_starts_with($candidate, '/')) {
            $candidate = home_url($candidate);
        }
        return wp_validate_redirect($candidate, $fallback);
    }

    private function is_exempt_beta_gate_request(): bool {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
            return true;
        }
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return true;
        }
        if (defined('WP_CLI') && WP_CLI) {
            return true;
        }
        if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
            return true;
        }
        if ($this->is_beta_login_request()) {
            return true;
        }

        $path = $this->get_current_request_path();
        if (str_starts_with($path, '/wp-json/')) {
            return true;
        }
        if (in_array($path, ['/wp-login.php', '/wp-register.php', '/wp-cron.php'], true)) {
            return true;
        }
        if (str_starts_with($path, '/wp-admin/')) {
            return true;
        }
        return false;
    }

    private function apply_template_values_to_payload(WP_REST_Request $request, array &$payload): void {
        $templateValues = $request->get_param('template_values');
        if (!is_array($templateValues)) {
            return;
        }

        foreach ($templateValues as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $propertyId = (int) ($entry['property_id'] ?? 0);
            $propertyTerm = trim((string) ($entry['term'] ?? ''));
            $value = trim((string) ($entry['value'] ?? ''));

            if ($propertyId < 1 || $propertyTerm === '' || $value === '') {
                continue;
            }
            if (isset($payload[$propertyTerm]) && is_array($payload[$propertyTerm]) && $payload[$propertyTerm] !== []) {
                // Preserve core mapped fields when both static and template values target same term.
                continue;
            }

            $payload[$propertyTerm] = [$this->literal_value($propertyId, $value)];
        }
    }

    private function generate_archive_identifier(string $prefix = 'GEN', string $community = '', string $date = ''): string {
        $normalizedPrefix = strtoupper(preg_replace('/[^A-Za-z]/', '', $prefix) ?: 'GEN');
        $normalizedPrefix = substr($normalizedPrefix, 0, 3);
        if (strlen($normalizedPrefix) < 3) {
            $normalizedPrefix = str_pad($normalizedPrefix, 3, 'X');
        }

        $communityCode = $this->normalize_identifier_segment($community, 3, 'COM');
        $dateToken = preg_replace('/[^0-9]/', '', $date);
        if (strlen($dateToken) === 4) {
            $dateToken .= '0101000000';
        } elseif (strlen($dateToken) === 8) {
            $dateToken .= '000000';
        } elseif (strlen($dateToken) === 10) {
            $dateToken .= '0000';
        } elseif (strlen($dateToken) === 12) {
            $dateToken .= '00';
        }
        if (strlen($dateToken) < 14) {
            $dateToken = gmdate('YmdHis');
        } else {
            $dateToken = substr($dateToken, 0, 14);
        }

        return sprintf(
            'RKI-%s-%s-%s-%04d',
            $normalizedPrefix,
            $communityCode,
            $dateToken,
            wp_rand(0, 9999)
        );
    }

    private function normalize_identifier_segment(string $value, int $length, string $fallback): string {
        $segment = strtoupper(trim(preg_replace('/[^A-Za-z0-9]+/', '', $value)));
        if ($segment === '') {
            $segment = strtoupper($fallback);
        }
        if (strlen($segment) > $length) {
            $segment = substr($segment, 0, $length);
        }
        if (strlen($segment) < $length) {
            $segment = str_pad($segment, $length, 'X');
        }
        return $segment;
    }

    private function resolve_resource_class_context(int $resourceClassId): array {
        $fallback = [
            'term' => '',
            'label' => '',
        ];
        if ($resourceClassId < 1) {
            return $fallback;
        }

        $resourceClass = $this->request('resource_classes/' . $resourceClassId, []);
        if (is_wp_error($resourceClass) || !is_array($resourceClass)) {
            return $fallback;
        }

        return [
            'term' => trim((string) ($resourceClass['o:term'] ?? '')),
            'label' => trim((string) ($resourceClass['o:label'] ?? '')),
        ];
    }

    private function resolve_identifier_prefix(string $resourceClassTerm, string $resourceClassLabel, string $type): string {
        $haystack = strtolower(trim($resourceClassTerm . ' ' . $resourceClassLabel . ' ' . $type));
        if ($haystack === '') {
            return 'GEN';
        }

        $map = [
            'IMG' => ['image', 'photo', 'photograph', 'stillimage', 'picture'],
            'AUD' => ['audio', 'sound', 'oral', 'interview', 'speech'],
            'VID' => ['video', 'film', 'movingimage', 'movie'],
            'DOC' => ['document', 'text', 'report', 'letter', 'manuscript', 'record'],
            'MAP' => ['map', 'cartograph', 'geospatial'],
            'OBJ' => ['artifact', 'object', 'physical'],
        ];

        foreach ($map as $prefix => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $prefix;
                }
            }
        }

        return 'GEN';
    }

    private function build_auto_metadata_tags(string $identifierPrefix, bool $isPublic, string $type, string $community): array {
        $tags = [
            'RK-AUTO',
            'RK-SRC-PORTAL',
            'RK-CLASS-' . strtoupper($identifierPrefix),
            'CISA-BASIC',
            'NARA-DIGITAL',
            'CISA-CONTROL-GOVERNANCE',
            'NARA-METADATA-CORE',
            'RK-HANDLING-' . ($isPublic ? 'PUBLIC' : 'RESTRICTED'),
            'RK-YEAR-' . gmdate('Y'),
        ];

        $normalizedType = strtoupper(trim($type));
        if ($normalizedType !== '') {
            $tags[] = 'RK-TYPE-' . preg_replace('/[^A-Z0-9]+/', '-', $normalizedType);
        }

        $normalizedCommunity = strtoupper(trim($community));
        if ($normalizedCommunity !== '') {
            $tags[] = 'RK-COMMUNITY-' . preg_replace('/[^A-Z0-9]+/', '-', $normalizedCommunity);
        }

        return array_values(array_unique(array_filter($tags, static fn (string $tag): bool => $tag !== '')));
    }

    private function get_optional_archive_property_id(string $term): int {
        $result = $this->request('properties', ['term' => $term]);
        if (is_wp_error($result) || !is_array($result) || !isset($result[0]['o:id'])) {
            return 0;
        }

        return (int) $result[0]['o:id'];
    }

    private static function default_options(): array {
        return [
            'api_base_url' => '',
            'api_internal_base_url' => '',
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
