<?php get_header(); ?>
<?php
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
<main class="site-shell rkx-public-main rkx-v3-shell">
  <section class="rkx-portal-hero rkx-portal-hero-village-detail">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker"><?php echo esc_html($status); ?></p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'A village page within RavenKey focused on local history, community memory, and archival pathways.'); ?></p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>
        <?php if ($omeka) : ?>
        <a class="btn btn-ghost" href="<?php echo esc_url($omeka); ?>">View Archive Collections</a>
        <?php endif; ?>
      </div>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Village Details</p>
      <div class="rkx-link-column">
        <a href="#village-overview">Village overview</a>
        <a href="#village-collections">Collections</a>
        <a href="#village-highlights">Archive highlights</a>
      </div>
      <div class="rkx-record-meta-grid">
        <div class="rkx-record-meta-pill"><span>Region</span><strong><?php echo esc_html($region); ?></strong></div>
        <div class="rkx-record-meta-pill"><span>Status</span><strong><?php echo esc_html($status); ?></strong></div>
      </div>
    </aside>
  </section>
  <section class="rkx-dual-stage rkx-dual-stage-village" id="village-overview">
    <article class="rkx-panel-card rkx-panel-card-story entry-content">
      <?php the_content(); ?>
    </article>
    <?php if ($has_manual_archive_blocks) : ?>
    <article class="rkx-panel-card rkx-panel-card-collection">
      <p class="rkx-kicker">Portal Paths</p>
      <h2><?php the_title(); ?> stays readable while archive content stays live.</h2>
      <ul class="rkx-bullet-list">
        <li>Village narrative remains visible alongside embedded archive sections.</li>
        <li>Collections and highlights still pull from live archive data.</li>
        <li>Visitors can move between place, story, and record without losing context.</li>
      </ul>
    </article>
    <?php else : ?>
    <article class="rkx-panel-card rkx-panel-card-story" id="village-collections">
      <?php echo do_shortcode(sprintf('[ravenkey_omeka_item_sets village_key="%s" community="%s" limit="2" heading="Featured %s Collections"]', esc_attr($village_key), esc_attr(get_the_title()), esc_attr(get_the_title()))); ?>
    </article>
    <?php endif; ?>
  </section>
  <?php if (!$has_manual_archive_blocks) : ?>
  <section class="rkx-signal-stage" id="village-highlights">
    <?php echo do_shortcode(sprintf('[ravenkey_omeka_items village_key="%s" community="%s" limit="4" heading="%s Archive Highlights"]', esc_attr($village_key), esc_attr(get_the_title()), esc_attr(get_the_title()))); ?>
  </section>
  <?php endif; ?>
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
