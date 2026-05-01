<?php
/* Template Name: Archive Collections */
get_header();
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route rkx-collections-route">
  <section class="rkx-collections-hero">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Archive Collections</p>
      <h1>Collections</h1>
      <p class="rkx-page-copy">Browse curated groups of records by community, material type, and archive context.</p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Records</a>
        <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>
      </div>
    </div>
    <aside class="rkx-collections-lanes">
      <p class="rkx-kicker">Collection Lanes</p>
      <a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Oral Histories</a>
      <a href="<?php echo esc_url(home_url('/photographs/')); ?>">Photographs</a>
      <a href="<?php echo esc_url(home_url('/documents/')); ?>">Documents</a>
      <a href="<?php echo esc_url(home_url('/villages/')); ?>">Villages</a>
    </aside>
  </section>
  <section class="rkx-signal-stage rkx-record-items-band">
    <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="24" heading="All Collections"]'); ?>
  </section>
</main>
<?php get_footer(); ?>
