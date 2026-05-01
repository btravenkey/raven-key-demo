<?php get_header(); ?>
<?php
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$region = ravenkey_get_meta(get_the_ID(), 'ravenkey_region', 'Alaska');
$status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Featured Village');
$omeka = ravenkey_normalize_archive_url(ravenkey_get_meta(get_the_ID(), 'ravenkey_omeka_url', ''));
$village_key = ravenkey_get_village_key(get_the_ID());
$raw_content = (string) get_post_field('post_content', get_the_ID());
$has_manual_archive_blocks = has_shortcode($raw_content, 'ravenkey_omeka_village_showcase')
    || has_shortcode($raw_content, 'ravenkey_omeka_community_showcase')
    || has_shortcode($raw_content, 'ravenkey_omeka_item_sets')
    || has_shortcode($raw_content, 'ravenkey_omeka_items');
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-village-detail-route">
  <section class="rkx-village-detail-hero">
    <div class="rkx-village-detail-copy">
      <p class="rkx-kicker"><?php echo esc_html($status); ?></p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'A village page within RavenKey focused on local history, community memory, and archival pathways.'); ?></p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive Gateway</a>
        <?php if ($omeka) : ?>
        <a class="btn btn-ghost" href="<?php echo esc_url($omeka); ?>">View Archive Collections</a>
        <?php endif; ?>
      </div>
    </div>
    <aside class="rkx-village-detail-meta">
      <div class="rkx-record-meta-pill"><span>Region</span><strong><?php echo esc_html($region); ?></strong></div>
      <div class="rkx-record-meta-pill"><span>Status</span><strong><?php echo esc_html($status); ?></strong></div>
      <div class="rkx-record-meta-pill"><span>Archive Lane</span><strong>Live records</strong></div>
    </aside>
  </section>
  <section class="rkx-signal-stage rkx-village-collections-stage" id="village-collections">
    <?php echo do_shortcode(sprintf('[ravenkey_omeka_item_sets village_key="%s" community="%s" limit="4" heading="%s Collections"]', esc_attr($village_key), esc_attr(get_the_title()), esc_attr(get_the_title()))); ?>
  </section>
  <?php if (!$has_manual_archive_blocks) : ?>
  <section class="rkx-signal-stage" id="village-highlights">
    <?php echo do_shortcode(sprintf('[ravenkey_omeka_items village_key="%s" community="%s" limit="4" heading="%s Archive Highlights"]', esc_attr($village_key), esc_attr(get_the_title()), esc_attr(get_the_title()))); ?>
  </section>
  <?php endif; ?>
  <section class="rkx-village-overview-compact" id="village-overview">
    <article class="rkx-panel-card rkx-panel-card-story entry-content">
      <p class="rkx-kicker">Village Overview</p>
      <?php the_content(); ?>
    </article>
  </section>
  <section class="rkx-showcase-stage">
    <div class="rkx-section-heading rkx-section-heading-wide">
      <div>
        <p class="rkx-kicker">Material Lanes</p>
        <h2>Village pages can branch into photographs, oral histories, documents, and other living record types.</h2>
      </div>
    </div>
    <?php ravenkey_render_archive_grid(); ?>
  </section>
</main>
<?php get_footer(); ?>
