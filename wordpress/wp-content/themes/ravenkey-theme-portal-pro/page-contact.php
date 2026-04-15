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
      <span class="kicker">Contact Ravenkey</span>
      <h1><?php the_title(); ?></h1>
      <p>Reach out about village partnerships, archival collaboration, grants, public history planning, or questions about the Ravenkey platform.</p>
    </div>
  </section>

  <section class="section">
    <div class="wrap split-layout">
      <article class="card content-prose">
        <?php while (have_posts()) : the_post(); ?>
          <?php the_content(); ?>
        <?php endwhile; ?>
      </article>

      <aside class="sidebar-stack">
        <div class="card">
          <h3>Good reasons to reach out</h3>
          <ul class="list">
            <li>Village onboarding and partnership planning.</li>
            <li>Foundations, grant programs, and public-sector collaboration.</li>
            <li>Collections, oral histories, permissions, and metadata questions.</li>
            <li>Requests for demonstrations or follow-up conversations.</li>
          </ul>
        </div>
        <div class="card">
          <h3>Primary contact</h3>
          <p><a href="mailto:info@ravenkey.org">info@ravenkey.org</a></p>
          <p class="small">Email is the simplest and most reliable way to reach Ravenkey right now.</p>
        </div>
      </aside>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap">
      <div class="cta-banner">
        <h2>How to get in touch</h2>
        <p class="lead">Send a note to <a href="mailto:info@ravenkey.org">info@ravenkey.org</a> with a short description of who you are, what community or organization you represent, and what kind of conversation you would like to have.</p>
        <ul class="list">
          <li>Include your organization or community name.</li>
          <li>Describe the village, project, or collection you are asking about.</li>
          <li>Note whether the request relates to partnership, funding, stewardship, or archival access.</li>
        </ul>
        <div class="cta-row">
          <a class="btn btn-primary" href="mailto:info@ravenkey.org">Email Ravenkey</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/about/')); ?>">Learn More About Ravenkey</a>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
