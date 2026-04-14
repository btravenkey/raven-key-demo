<?php
/* Template Name: Archive Collections */
get_header();
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive</span>
      <h1>Archive collections</h1>
      <p>Browse portal-rendered item sets and community collections sourced from the Ravenkey archive backend.</p>
    </div>
  </section>
  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="24" heading="All Collections"]'); ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
