<?php
/* Template Name: Archive Items */
get_header();
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive</span>
      <h1>Archive items</h1>
      <p>Browse portal-rendered archive items sourced from the RavenKey LLC archive backend.</p>
    </div>
  </section>
  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <?php echo do_shortcode('[ravenkey_omeka_items limit="24" heading="All Archive Items"]'); ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
