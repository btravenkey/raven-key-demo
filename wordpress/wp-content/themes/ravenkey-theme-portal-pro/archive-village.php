<?php get_header(); ?>
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<main>
  <section class="page-hero village-index-hero">
    <div class="wrap">
      <span class="kicker">Village archive</span>
      <h1>Villages</h1>
      <p>Browse all village pages inside the Ravenkey portal.</p>
    </div>
  </section>
  <section class="section">
    <div class="wrap village-index-wrap">
      <div class="portal-grid village-index-grid">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
          <?php $portal_url = ravenkey_get_meta(get_the_ID(), 'ravenkey_portal_url', get_permalink()); ?>
          <article class="village-card">
            <h3><a href="<?php echo esc_url($portal_url); ?>"><?php the_title(); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Village history and collection pathways.'); ?></p>
          </article>
        <?php endwhile; else: ?>
          <article class="village-card"><h3>No villages yet</h3><p>Create your first village entry under the Villages post type.</p></article>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
