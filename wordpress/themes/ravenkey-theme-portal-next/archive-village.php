<?php
get_header();
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
?>
<?php global $wp_query; ?>
<main class="site-shell rkx-public-main rkx-v3-shell">
  <section class="rkx-portal-hero rkx-portal-hero-villages">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Village Directory</p>
      <h1>Start with place, not with menus.</h1>
      <p class="rkx-page-copy">Each village page is meant to act like a public front door into local history, collections, and related archive material. The portal grows community by community instead of flattening everything into one search page.</p>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Directory Status</p>
      <h2><?php echo esc_html((string) ($wp_query->found_posts ?? 0)); ?> live village entries</h2>
      <p class="rkx-page-copy">RavenKey begins with one community done well, then scales with the same structure and respect.</p>
      <div class="rkx-link-column">
        <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Open archive gateway</a>
        <a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Browse oral histories</a>
        <a href="<?php echo esc_url($rk_link_request_access); ?>">Request portal access</a>
      </div>
    </aside>
  </section>

  <section class="rkx-village-runway">
    <?php if (have_posts()) : $rkx_index = 0; while (have_posts()) : the_post(); ?>
      <?php
      $portal_url = ravenkey_normalize_portal_url(ravenkey_get_meta(get_the_ID(), 'ravenkey_portal_url', get_permalink()));
      $status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Featured Village');
      $region = ravenkey_get_meta(get_the_ID(), 'ravenkey_region', 'Alaska');
      $card_class = $rkx_index === 0 ? ' rkx-village-runway-card-feature' : '';
      ?>
      <article class="rkx-village-runway-card<?php echo esc_attr($card_class); ?>">
        <div class="rkx-village-runway-top">
          <span class="rkx-chip"><?php echo esc_html($status); ?></span>
          <span class="rkx-meta-line"><?php echo esc_html($region); ?></span>
        </div>
        <h2><a href="<?php echo esc_url($portal_url); ?>"><?php the_title(); ?></a></h2>
        <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Village history, community memory, and archival pathways.'); ?></p>
        <div class="rkx-home-actions">
          <a class="btn btn-primary" href="<?php echo esc_url($portal_url); ?>">Open village page</a>
          <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive gateway</a>
        </div>
      </article>
    <?php $rkx_index++; endwhile; else: ?>
      <article class="rkx-village-runway-card rkx-village-runway-card-feature">
        <span class="rkx-chip">No villages yet</span>
        <h2>Create the first village entry</h2>
        <p>Create a village post to begin expanding the directory and its archive connections.</p>
      </article>
    <?php endif; ?>
  </section>

  <section class="rkx-showcase-stage">
    <div class="rkx-section-heading rkx-section-heading-wide">
      <div>
        <p class="rkx-kicker">What Village Pages Can Surface</p>
        <h2>Village pages can branch into the same collection lanes used across the archive.</h2>
      </div>
    </div>
    <?php ravenkey_render_archive_grid(); ?>
  </section>
</main>
<?php get_footer(); ?>
