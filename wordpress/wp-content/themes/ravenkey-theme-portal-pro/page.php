<?php get_header(); ?>
<main>
  <?php while (have_posts()) : the_post(); ?>
    <section class="page-hero">
      <div class="wrap">
        <h1><?php the_title(); ?></h1>
        <?php if (has_excerpt()) : ?>
          <p><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>
      </div>
    </section>

    <section class="section page-content-section">
      <div class="wrap">
        <article class="page-content-shell content-prose">
          <?php the_content(); ?>
        </article>
      </div>
    </section>
  <?php endwhile; ?>
</main>
<?php get_footer(); ?>
