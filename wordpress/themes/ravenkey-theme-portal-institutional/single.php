<?php get_header(); ?>
<main class="section">
  <div class="wrap">
    <?php while (have_posts()) : the_post(); ?>
      <article class="card">
        <h1><?php the_title(); ?></h1>
        <div><?php the_content(); ?></div>
      </article>
    <?php endwhile; ?>
  </div>
</main>
<?php get_footer(); ?>
