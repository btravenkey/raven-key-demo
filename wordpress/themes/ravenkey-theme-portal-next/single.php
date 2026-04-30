<?php get_header(); ?>
<main class="site-shell rkx-public-main single-shell">
  <?php while (have_posts()): the_post(); ?>
  <section class="rkx-page-hero">
    <p class="rkx-page-kicker"><?php echo esc_html(get_post_type_object(get_post_type())->labels->singular_name ?? 'Entry'); ?></p>
    <h1 class="rkx-page-title"><?php the_title(); ?></h1>
  </section>
  <article class="rkx-prose entry-content">
    <?php the_content(); ?>
  </article>
  <?php endwhile; ?>
</main>
<?php get_footer(); ?>
