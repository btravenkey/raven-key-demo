<?php get_header(); ?>
<main>
  <section class="section content-prose">
    <div class="wrap">
      <?php rewind_posts(); while (have_posts()) : the_post(); ?>
        <div class="about-content"><?php the_content(); ?></div>
      <?php endwhile; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
