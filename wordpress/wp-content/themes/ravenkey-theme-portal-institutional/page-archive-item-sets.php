<?php
/* Template Name: Archive Collections */
get_header();
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive gateway</span>
      <h1><?php the_title(); ?></h1>
      <p>Browse portal-rendered item sets and community collections sourced from the RavenKey LLC archive backend, while staying inside the RavenKey LLC institutional portal experience.</p>
      <?php ravenkey_seed_notice(); ?>
    </div>
  </section>

  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card archive-search-card">
        <h2>Search or browse collections</h2>
        <p>Move into archive discovery through collection-level context, or jump directly to individual records.</p>
        <div class="archive-live-search">
          <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search the RavenKey LLC archive" button="Search Archive"]'); ?>
        </div>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse all archive records</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive gateway</a>
        </div>
      </div>

      <div class="archive-gateway-layout archive-gateway-layout-single">
        <div class="card archive-gateway-story">
          <h2>Collection directory</h2>
          <p>Collections group related materials by village, family, project, or community initiative and provide a durable bridge between portal storytelling and archive records.</p>
          <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="24" heading="All Collections"]'); ?>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
