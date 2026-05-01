<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
$rk_login_status = sanitize_key((string) ($_GET['rk_login'] ?? ''));
$rk_show_login_modal = $rk_login_status !== '' && in_array($rk_login_status, ['failed', 'missing', 'nonce_failed'], true);
$rk_current_path = (string) wp_unslash((string) ($_SERVER['REQUEST_URI'] ?? '/'));
$rk_current_url = home_url($rk_current_path);
$rk_login_error = '';
if ($rk_login_status === 'failed') {
    $rk_login_error = 'Login failed. Check your username/email and password.';
} elseif ($rk_login_status === 'missing') {
    $rk_login_error = 'Please enter your username/email and password.';
} elseif ($rk_login_status === 'nonce_failed') {
    $rk_login_error = 'Security check failed. Please try again.';
}
$rk_is_staff_user = is_user_logged_in() && function_exists('ravenkey_current_user_can_staff_console') && ravenkey_current_user_can_staff_console();
$rk_dashboard_url = function_exists('ravenkey_portal_dashboard_url') ? ravenkey_portal_dashboard_url() : home_url('/my-submissions/');
$rk_guest_links = function_exists('ravenkey_get_menu_links_by_location') ? ravenkey_get_menu_links_by_location('access_guest') : [];
$rk_member_links = function_exists('ravenkey_get_menu_links_by_location') ? ravenkey_get_menu_links_by_location('access_member') : [];
$rk_staff_links = function_exists('ravenkey_get_menu_links_by_location') ? ravenkey_get_menu_links_by_location('access_staff') : [];
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$rk_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
$rk_link_about = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('about') : home_url('/about/');
$rk_link_contact = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
$rkx_explore_links = [
    ['title' => 'Archive Home', 'url' => $rk_link_archive_gateway, 'meta' => 'Live archive gateway'],
    ['title' => 'Archive Records', 'url' => $rk_link_archive_records, 'meta' => 'Browse published archive records'],
    ['title' => 'Archive Collections', 'url' => $rk_link_archive_collections, 'meta' => 'View curated archive collections'],
    ['title' => 'Archive Search', 'url' => add_query_arg('search', '', $rk_link_archive_gateway), 'meta' => 'Search records, collections, and metadata'],
];
?>
<div class="rkx-site-chrome">
  <header class="site-header">
    <div class="site-shell header-inner">
      <div class="rkx-brandmark-rail">
        <a class="rkx-brandmark" href="<?php echo esc_url(home_url('/')); ?>" aria-label="RavenKey home">
          <img src="<?php echo esc_url(ravenkey_logo_url()); ?>" alt="RavenKey logo">
        </a>
      </div>
      <div class="rkx-header-center">
      <div class="rkx-header-bar">
        <div class="rkx-bar-intro">
        <button
          class="nav-toggle"
          type="button"
          aria-expanded="false"
          aria-controls="primary-navigation"
          aria-label="Toggle navigation"
          data-nav-toggle
        >
          <span></span>
          <span></span>
          <span></span>
        </button>
        </div>
        <div class="site-nav-shell" id="primary-navigation" data-nav-panel>
          <div class="rkx-nav-lanes">
            <div class="rkx-nav-groups" aria-label="Primary navigation groups">
              <?php if (!is_front_page()): ?>
              <a class="rkx-mega-nav-summary" href="<?php echo esc_url(home_url('/')); ?>">Home</a>
              <?php endif; ?>
              <details class="rkx-mega-nav">
                <summary class="rkx-mega-nav-summary">Explore</summary>
                <div class="rkx-mega-nav-panel">
                  <p class="rkx-mega-nav-kicker">Archive</p>
                  <div class="rkx-mega-nav-grid">
                    <?php foreach ($rkx_explore_links as $rkx_link): ?>
                    <a class="rkx-mega-nav-card" href="<?php echo esc_url($rkx_link['url']); ?>">
                      <strong><?php echo esc_html($rkx_link['title']); ?></strong>
                      <span><?php echo esc_html($rkx_link['meta']); ?></span>
                    </a>
                    <?php endforeach; ?>
                  </div>
                </div>
              </details>
              <a class="rkx-mega-nav-summary" href="<?php echo esc_url($rk_link_about); ?>">About</a>
              <a class="rkx-mega-nav-summary" href="<?php echo esc_url($rk_link_contact); ?>">Contact</a>
              <a class="rkx-mega-nav-summary" href="<?php echo esc_url($rk_link_submit); ?>">Submit Idea</a>
            </div>
            <nav class="site-nav" aria-label="Primary navigation">
              <?php
              wp_nav_menu([
                'theme_location' => 'primary',
                'container' => false,
                'fallback_cb' => 'ravenkey_fallback_menu',
                'menu_class' => 'site-menu',
              ]);
              ?>
            </nav>
          </div>
        </div>
      </div>
      </div>
      <div class="rkx-header-account">
          <div class="rkx-command-cluster">
            <details class="nav-login-dropdown">
              <summary class="rkx-header-action rkx-header-action-primary rkx-header-login">
                <?php echo is_user_logged_in() ? 'Account' : 'Login'; ?>
              </summary>
              <div class="nav-login-menu" role="menu" aria-label="Portal links">
                <?php if (is_user_logged_in()): ?>
                <?php if ($rk_is_staff_user): ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-console/')); ?>">Staff Portal</a>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-manage-users/')); ?>">Manage Users</a>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/staff-settings/')); ?>">Settings</a>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>
                <?php endif; ?>
                <?php if (function_exists('ravenkey_is_village_editor_user') && ravenkey_is_village_editor_user()): ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(function_exists('ravenkey_village_workspace_url') ? ravenkey_village_workspace_url() : home_url('/village-workspace/')); ?>">Village Workspace</a>
                <?php endif; ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(home_url('/my-submissions/')); ?>">My Submissions</a>
                  <?php foreach ($rk_member_links as $rk_link): ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link['url']); ?>"<?php echo $rk_link['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($rk_link['title']); ?></a>
                  <?php endforeach; ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Logout</a>
                <?php else: ?>
                <button class="nav-utility-login nav-login-open" type="button" role="menuitem" data-login-modal-open>Portal Login</button>
                  <?php foreach ($rk_guest_links as $rk_link): ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link['url']); ?>"<?php echo $rk_link['target'] === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($rk_link['title']); ?></a>
                  <?php endforeach; ?>
                  <?php if (empty($rk_guest_links)): ?>
                <a class="nav-utility-login" role="menuitem" href="<?php echo esc_url($rk_link_request_access); ?>">Request Access</a>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </details>
          </div>
      </div>
    </div>
  </header>
  <div class="rkx-site-main">
<?php if (!is_user_logged_in()): ?>
<div class="rk-login-modal<?php echo $rk_show_login_modal ? ' is-open' : ''; ?>" id="rk-login-modal" data-login-modal<?php echo $rk_show_login_modal ? '' : ' hidden'; ?><?php echo $rk_login_error !== '' ? ' data-rk-login-error="' . esc_attr($rk_login_error) . '"' : ''; ?>>
  <div class="rk-login-backdrop" data-login-modal-close></div>
  <div class="rk-login-dialog" role="dialog" aria-modal="true" aria-labelledby="rk-login-title">
    <button class="rk-login-close" type="button" aria-label="Close login" data-login-modal-close>&times;</button>
    <p class="rkx-kicker">Welcome Back</p>
    <h2 id="rk-login-title">Portal Login</h2>
    <p class="rkx-page-copy">Sign in to manage submissions and open the RavenKey portal workspace.</p>
    <form method="post" class="rk-login-form" action="<?php echo esc_url($rk_current_url); ?>">
      <input type="hidden" name="ravenkey_portal_login_action" value="1">
      <?php wp_nonce_field('ravenkey_portal_login', 'ravenkey_portal_login_nonce'); ?>
      <input type="hidden" name="redirect_to" value="<?php echo esc_url($rk_current_url); ?>">
      <label for="rk-login-identifier">Username or Email</label>
      <input id="rk-login-identifier" name="ravenkey_login_identifier" type="text" required autocomplete="username">
      <label for="rk-login-password">Password</label>
      <input id="rk-login-password" name="ravenkey_login_password" type="password" required autocomplete="current-password">
      <label class="rk-login-remember">
        <input type="checkbox" name="ravenkey_login_remember" value="1">
        Keep me signed in
      </label>
      <button class="btn btn-primary" type="submit">Login</button>
    </form>
    <div class="rkx-link-row" style="margin-top:16px;">
      <a href="<?php echo esc_url($rk_link_request_access); ?>">Request Account Access</a>
      <?php if (get_option('users_can_register')): ?>
      <a href="<?php echo esc_url(wp_registration_url()); ?>">Create a Portal Account</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>
