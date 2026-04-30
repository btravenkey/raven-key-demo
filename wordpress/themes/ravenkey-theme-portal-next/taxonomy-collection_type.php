<?php get_header(); ?>
<main class="site-shell rkx-public-main">
  <section class="page-hero rkx-page-hero rkx-page-hero-public">
    <div class="wrap">
      <span class="kicker rkx-kicker">Collection type</span>
      <h1 class="rkx-page-title"><?php single_term_title(); ?></h1>
      <p class="rkx-page-copy">Collection discovery across villages and materials associated with this category.</p>
    </div>
  </section>
  <section class="section page-content-section">
    <div class="wrap">
      <div class="tax-grid">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
          <article class="card">
            <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Collection entry in this category.'); ?></p>
          </article>
        <?php endwhile; else: ?>
          <article class="card"><h3>No entries yet</h3><p>Add terms to villages or posts to begin building collection discovery across the site.</p></article>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
