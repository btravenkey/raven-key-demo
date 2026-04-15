<?php get_header(); ?>
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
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
      <div class="wrap page-layout">
        <article id="page-content" class="page-content-shell content-prose">
          <?php the_content(); ?>
        </article>
        <aside class="card on-this-page" aria-label="On this page">
          <p class="on-this-page-title">On this page</p>
          <nav>
            <ol class="on-this-page-list" data-toc></ol>
          </nav>
        </aside>
      </div>
    </section>
  <?php endwhile; ?>
</main>
<?php get_footer(); ?>
