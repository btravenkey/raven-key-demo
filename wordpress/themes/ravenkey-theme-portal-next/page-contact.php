<?php
get_header();
$rk_link_about = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('about') : home_url('/about/');
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
?>
<?php while (have_posts()) : the_post(); ?>
<main class="site-shell rkx-public-main rkx-v3-shell">
  <section class="rkx-page-stack-hero rkx-page-stack-hero-contact">
    <article class="rkx-page-stack-lead">
      <p class="rkx-kicker">Contact RavenKey</p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy">Reach out about partnerships, archival stewardship, public history planning, and collaboration with communities preserving local memory.</p>
    </article>
    <aside class="rkx-page-stack-rail">
      <article class="rkx-page-stack-stat">
        <span>Primary Email</span>
        <strong><a href="mailto:info@ravenkey.org">info@ravenkey.org</a></strong>
      </article>
      <article class="rkx-page-stack-stat">
        <span>Response Flow</span>
        <strong>Reviewed and routed by the RavenKey team</strong>
      </article>
    </aside>
  </section>

  <section class="rkx-page-stack-grid">
    <article class="rkx-panel-card rkx-page-stack-card entry-content">
      <?php the_content(); ?>
    </article>

    <article class="rkx-panel-card rkx-page-stack-card rkx-page-stack-card-accent rkx-shape-host rkx-shape-fish">
      <p class="rkx-kicker">Good Reasons To Reach Out</p>
      <ul class="rkx-bullet-list">
        <li>Village onboarding and partnership planning.</li>
        <li>Foundations, grant programs, and public-sector collaboration.</li>
        <li>Collections, oral histories, permissions, and metadata questions.</li>
        <li>Requests for demonstrations or follow-up conversations.</li>
      </ul>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="mailto:info@ravenkey.org">Email RavenKey</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_about); ?>">Learn About RavenKey</a>
      </div>
    </article>

    <article class="rkx-panel-card rkx-page-stack-card">
      <p class="rkx-kicker">Related Pages</p>
      <div class="rkx-link-column">
        <a href="<?php echo esc_url($rk_link_request_access); ?>">Request account access</a>
        <a href="<?php echo esc_url($rk_link_submit); ?>">Submit an idea or record</a>
        <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Browse archive</a>
      </div>
    </article>
  </section>
</main>
<?php endwhile; ?>
<?php get_footer(); ?>
