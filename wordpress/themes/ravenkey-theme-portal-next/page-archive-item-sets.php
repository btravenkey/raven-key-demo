<?php
/* Template Name: Archive Collections */
get_header();
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route">
  <section class="rkx-portal-hero rkx-portal-hero-record-list">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Archive Collections</p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy">Browse item sets and community collections sourced live from the RavenKey archive backend.</p>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Search</p>
      <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search the RavenKey archive" button="Search Archive"]'); ?>
    </aside>
  </section>
  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="24" heading="All Collections"]'); ?>
  </section>
</main>
<?php get_footer(); ?>
