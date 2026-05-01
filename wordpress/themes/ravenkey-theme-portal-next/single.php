<?php get_header(); ?>
<main class="site-shell rkx-public-main rkx-v3-shell single-shell rkx-app-page">
  <?php while (have_posts()): the_post(); ?>
  <section class="rkx-app-hero">
    <div class="rkx-app-hero-copy">
      <p class="rkx-page-kicker rkx-kicker"><?php echo esc_html(get_post_type_object(get_post_type())->labels->singular_name ?? 'Entry'); ?></p>
      <h1 class="rkx-page-title"><?php the_title(); ?></h1>
    </div>
  </section>
  <article class="rkx-prose entry-content rkx-app-workspace">
    <?php the_content(); ?>
  </article>
  <?php endwhile; ?>
</main>
<?php get_footer(); ?>
