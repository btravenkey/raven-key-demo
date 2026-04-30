<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
<main class="site-shell rkx-public-main rkx-v3-shell">
  <section class="rkx-about-flow-hero">
    <article class="rkx-about-flow-lead">
      <p class="rkx-kicker">About RavenKey</p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html(get_the_excerpt() ?: 'RavenKey is a community-first digital archive platform designed to preserve village memory through respectful public access, archival stewardship, and long-term continuity.'); ?></p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive</a>
        <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact Team</a>
      </div>
    </article>
    <aside class="rkx-about-flow-metrics">
      <div class="rkx-about-metric"><span>Mission</span><strong>Community-first archival infrastructure</strong></div>
      <div class="rkx-about-metric"><span>Approach</span><strong>Story context before search interfaces</strong></div>
      <div class="rkx-about-metric"><span>Focus</span><strong>Living memory with long-term stewardship</strong></div>
    </aside>
  </section>

  <section class="rkx-about-flow-body">
    <article class="rkx-panel-card rkx-about-flow-main entry-content">
      <?php the_content(); ?>
    </article>
    <aside class="rkx-about-flow-side">
      <article class="rkx-panel-card rkx-about-flow-card rkx-about-flow-card-accent">
        <p class="rkx-kicker">Platform Direction</p>
        <h2>Built for libraries, archives, and village knowledge holders.</h2>
        <ul class="rkx-bullet-list">
          <li>Context-rich village pages that reduce archival friction.</li>
          <li>Archive pathways that stay usable as collections grow.</li>
          <li>Clear contributor workflows for review and publication.</li>
        </ul>
      </article>

      <article class="rkx-panel-card rkx-about-flow-card">
        <p class="rkx-kicker">Go Next</p>
        <div class="rkx-link-column">
          <a href="<?php echo esc_url(home_url('/archive/')); ?>">Explore archive records</a>
          <a href="<?php echo esc_url(home_url('/submit/')); ?>">Submit an idea or record</a>
          <a href="<?php echo esc_url(home_url('/request-access/')); ?>">Request account access</a>
        </div>
      </article>
    </aside>
  </section>
</main>
<?php endwhile; ?>
<?php get_footer(); ?>
