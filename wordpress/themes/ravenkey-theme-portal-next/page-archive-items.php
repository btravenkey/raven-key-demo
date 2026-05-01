<?php
/* Template Name: Archive Items */
get_header();
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route">
  <section class="rkx-portal-hero rkx-portal-hero-record-list">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Archive Items</p>
      <h1>Browse live archive records.</h1>
      <p class="rkx-page-copy">This view is fed directly by the archive backend and rendered inside the RavenKey portal.</p>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Jump</p>
      <div class="rkx-link-column">
        <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive gateway</a>
        <a href="<?php echo esc_url($rk_link_archive_collections); ?>">Browse collections</a>
        <a href="<?php echo esc_url($rk_link_submit); ?>">Submit idea</a>
      </div>
    </aside>
  </section>
  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_items limit="24" heading="All Archive Items"]'); ?>
  </section>
</main>
<?php get_footer(); ?>
