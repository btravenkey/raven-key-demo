<?php get_header(); ?>
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">About Ravenkey</span>
      <h1><?php the_title(); ?></h1>
      <?php while (have_posts()) : the_post(); ?>
        <div class="lead"><?php the_excerpt(); ?></div>
      <?php endwhile; ?>
    </div>
  </section>

  <section class="section content-prose">
    <div class="wrap">
      <?php rewind_posts(); while (have_posts()) : the_post(); ?>
        <div class="about-content"><?php the_content(); ?></div>
      <?php endwhile; ?>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap">
      <div class="cta-banner">
        <h2>For foundations, agencies, and partners</h2>
        <p class="lead">Ravenkey can be understood as reusable cultural infrastructure: a model for preservation, access, community storytelling, and responsible long-term growth.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact Ravenkey</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/villages/')); ?>">View Village Pages</a>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
