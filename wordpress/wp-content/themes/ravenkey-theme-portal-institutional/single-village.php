<?php get_header(); ?>
<main>
  <section class="page-hero village-page-hero">
    <div class="wrap village-page-hero-shell">
      <?php
        $region = ravenkey_get_meta(get_the_ID(), 'ravenkey_region', 'Alaska');
        $status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Featured Village');
        $omeka = ravenkey_normalize_archive_url(
          ravenkey_get_meta(get_the_ID(), 'ravenkey_omeka_url', '')
        );
        $village_key = ravenkey_get_village_key(get_the_ID());
        $record_type_sections = [
            'nulato' => [
                ['type' => 'Oral History', 'heading' => 'Oral Histories'],
                ['type' => 'Document', 'heading' => 'Documents'],
            ],
        ];
        $active_sections = $record_type_sections[$village_key] ?? [];
        $raw_content = (string) get_post_field('post_content', get_the_ID());
        $has_manual_showcase = has_shortcode($raw_content, 'ravenkey_omeka_village_showcase')
            || has_shortcode($raw_content, 'ravenkey_omeka_community_showcase');
      ?>
      <div class="village-page-hero-grid">
        <div class="village-page-hero-main">
          <span class="kicker"><?php echo esc_html($status); ?></span>
          <h1><?php the_title(); ?></h1>
          <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'A village page within RavenKey LLC focused on local history, community memory, and archival pathways.'); ?></p>
          <div class="meta-row"><span><?php echo esc_html($region); ?></span></div>
          <div class="cta-row village-page-hero-actions">
            <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>
            <?php if ($omeka) : ?>
              <a class="btn btn-secondary" href="<?php echo esc_url($omeka); ?>">View Archive Collections</a>
            <?php endif; ?>
          </div>
        </div>
        <aside class="card village-page-hero-aside">
          <h3>Village Snapshot</h3>
          <p class="small">This page presents local context first, then pathways into archival records and collections.</p>
          <div class="village-page-pills">
            <span class="village-page-pill"><strong>Region</strong><?php echo esc_html($region); ?></span>
            <span class="village-page-pill"><strong>Status</strong><?php echo esc_html($status); ?></span>
            <span class="village-page-pill"><strong>Community</strong><?php echo esc_html(get_the_title()); ?></span>
          </div>
        </aside>
      </div>
    </div>
  </section>

  <section class="section village-page-overview">
    <div class="wrap village-page-overview-grid">
      <div class="card village-page-story">
        <h2>Village overview</h2>
        <?php the_content(); ?>
      </div>
      <aside class="village-page-side">
        <div class="card village-page-links">
          <h3>Explore related materials</h3>
          <ul class="list">
            <?php foreach (ravenkey_get_archive_categories() as $cat) : ?>
              <li><a href="<?php echo esc_url($cat['url']); ?>"><?php echo esc_html($cat['title']); ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </aside>
    </div>
  </section>

  <?php if (!$has_manual_showcase) : ?>
    <section class="section village-page-showcase">
      <div class="wrap village-page-showcase-shell card">
        <?php
          echo do_shortcode(
              sprintf(
                  '[ravenkey_omeka_village_showcase village_key="%s" community="%s" limit="4" heading="%s"]',
                  esc_attr($village_key),
                  esc_attr(get_the_title()),
                  esc_attr(get_the_title())
              )
          );
        ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (!empty($active_sections)) : ?>
  <section class="section village-page-record-types">
    <div class="wrap village-page-record-grid">
      <?php foreach ($active_sections as $section) : ?>
        <div class="card village-page-record-card">
          <?php
            echo do_shortcode(
                sprintf(
                    '[ravenkey_omeka_items village_key="%s" record_type="%s" limit="3" heading="%s"]',
                    esc_attr($village_key),
                    esc_attr($section['type']),
                    esc_attr($section['heading'])
                )
            );
          ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="section feature-band">
    <div class="wrap">
      <h2>Collection highlights</h2>
      <p class="lead">These are the types of materials RavenKey LLC can surface for a village page as collections and records grow over time.</p>
      <?php ravenkey_render_archive_grid(); ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
