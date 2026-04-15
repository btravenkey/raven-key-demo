<?php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
/* Template Name: Village Directory */
get_header(); ?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Village directory</span>
      <h1><?php the_title(); ?></h1>
      <p>Browse the village pages that make up the Ravenkey platform. Each page can carry its own local context while connecting visitors to related archival materials.</p>
      <?php ravenkey_seed_notice(); ?>
    </div>
  </section>
  <section class="section">
    <div class="wrap">
      <div class="portal-grid">
        <?php
          $villages = new WP_Query(array('post_type' => 'village', 'posts_per_page' => -1));
          if ($villages->have_posts()) :
            while ($villages->have_posts()) : $villages->the_post();
              $status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Village');
              $region = ravenkey_get_meta(get_the_ID(), 'ravenkey_region', 'Alaska');
              $portal_url = ravenkey_get_meta(get_the_ID(), 'ravenkey_portal_url', get_permalink());
        ?>
          <article class="village-card">
            <span class="badge <?php echo strtolower($status) === 'live' ? 'live' : ''; ?>"><?php echo esc_html($status); ?></span>
            <h3><a href="<?php echo esc_url($portal_url); ?>"><?php the_title(); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Village history, photographs, oral histories, and community memory.'); ?></p>
            <div class="meta-row"><span><?php echo esc_html($region); ?></span></div>
          </article>
        <?php endwhile; wp_reset_postdata(); else: ?>
          <article class="village-card">
            <span class="badge live">Live / Initial Focus</span>
            <h3>Nulato</h3>
            <p>Create village pages under the <strong>Villages</strong> post type to begin expanding the platform community by community.</p>
          </article>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
