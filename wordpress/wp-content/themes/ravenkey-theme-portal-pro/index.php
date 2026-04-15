<?php get_header(); ?>
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<main class="section">
  <div class="wrap">
    <div class="post-grid">
      <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
        <article class="card">
          <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
          <div><?php the_excerpt(); ?></div>
        </article>
      <?php endwhile; else : ?>
        <article class="card"><h2>No content found</h2><p>Start by creating pages, posts, or village entries.</p></article>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php get_footer(); ?>
