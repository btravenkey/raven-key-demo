<?php
/* Template Name: Archive Items */
get_header();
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
        <a href="<?php echo esc_url(home_url('/archive/')); ?>">Archive gateway</a>
        <a href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>">Browse collections</a>
        <a href="<?php echo esc_url(home_url('/submit/')); ?>">Submit idea</a>
      </div>
    </aside>
  </section>
  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_items limit="24" heading="All Archive Items"]'); ?>
  </section>
</main>
<?php get_footer(); ?>
