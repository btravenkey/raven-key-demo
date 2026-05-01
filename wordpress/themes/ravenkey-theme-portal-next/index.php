<?php get_header(); ?>
<main class="site-shell single-shell rkx-v3-shell rkx-public-main rkx-app-page">
  <section class="rkx-app-hero">
    <div class="rkx-app-hero-copy">
      <p class="rkx-page-kicker rkx-kicker">Updates</p>
      <h1 class="rkx-page-title"><?php bloginfo('name'); ?></h1>
      <p class="rkx-page-copy"><?php bloginfo('description'); ?></p>
    </div>
  </section>
  <section class="rkx-home-grid rkx-app-workspace">
    <?php if (have_posts()): ?>
      <?php while (have_posts()): the_post(); ?>
      <article class="rkx-home-card">
        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
        <p><?php echo esc_html(wp_trim_words(get_the_excerpt() ?: wp_strip_all_tags(get_the_content()), 26)); ?></p>
      </article>
      <?php endwhile; ?>
    <?php else: ?>
    <article class="rkx-home-card">
      <h3>No posts yet</h3>
      <p>Content published here will appear in this index.</p>
    </article>
    <?php endif; ?>
  </section>
</main>
<?php get_footer(); ?>
