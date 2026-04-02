<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header">
  <div class="wrap header-inner">
    <div class="branding">
      <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Ravenkey home">
        <img src="<?php echo esc_url(ravenkey_logo_url()); ?>" alt="Ravenkey logo">
      </a>
    </div>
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
    <div class="site-nav-shell" id="primary-navigation" data-nav-panel>
      <nav class="site-nav" aria-label="Primary Navigation">
        <?php
        wp_nav_menu(array(
          'theme_location' => 'primary',
          'container'      => false,
          'fallback_cb'    => 'ravenkey_fallback_menu',
          'menu_class'     => 'site-menu',
        ));
        ?>
      </nav>
      <a class="nav-cta" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a>
    </div>
  </div>
</header>
