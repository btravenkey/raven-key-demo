<?php get_header(); ?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <?php
        $region = ravenkey_get_meta(get_the_ID(), 'ravenkey_region', 'Alaska');
        $status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Featured Village');
        $omeka = ravenkey_get_meta(get_the_ID(), 'ravenkey_omeka_url', '');
        $village_key = ravenkey_get_village_key(get_the_ID());
        $record_type_sections = [
            'nulato' => [
                ['type' => 'Oral History', 'heading' => 'Oral Histories'],
                ['type' => 'Document', 'heading' => 'Documents'],
            ],
            'unalakleet' => [
                ['type' => 'Audio', 'heading' => 'Language and Audio'],
                ['type' => 'Newsletter', 'heading' => 'Newsletters and School Records'],
            ],
        ];
        $active_sections = $record_type_sections[$village_key] ?? [];
      ?>
      <span class="kicker"><?php echo esc_html($status); ?></span>
      <h1><?php the_title(); ?></h1>
      <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'A village page within Ravenkey focused on local history, community memory, and archival pathways.'); ?></p>
      <div class="meta-row"><span><?php echo esc_html($region); ?></span></div>
      <div class="cta-row" style="margin-top:20px;">
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Archive Gateway</a>
        <?php if ($omeka) : ?>
          <a class="btn btn-secondary" href="<?php echo esc_url($omeka); ?>">View Archive Collections</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="wrap split-layout">
      <div class="card">
        <h2>Village overview</h2>
        <?php the_content(); ?>
      </div>
      <aside class="sidebar-stack">
        <div class="card">
          <h3>Explore related materials</h3>
          <ul class="list">
            <li><a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Oral Histories</a></li>
            <li><a href="<?php echo esc_url(home_url('/photographs/')); ?>">Photographs</a></li>
            <li><a href="<?php echo esc_url(home_url('/language/')); ?>">Language</a></li>
            <li><a href="<?php echo esc_url(home_url('/documents/')); ?>">Documents</a></li>
          </ul>
        </div>
        <div class="card">
          <h3>Village details</h3>
          <p class="small">Region: <?php echo esc_html($region); ?></p>
          <p class="small">Status: <?php echo esc_html($status); ?></p>
        </div>
      </aside>
    </div>
  </section>

  <section class="section">
    <div class="wrap">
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

  <?php if (!empty($active_sections)) : ?>
  <section class="section">
    <div class="wrap archive-grid">
      <?php foreach ($active_sections as $section) : ?>
        <div class="card">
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
      <p class="lead">These are the types of materials Ravenkey can surface for a village page as collections and records grow over time.</p>
      <div class="archive-grid">
        <article class="archive-card"><h3>Oral Histories</h3><p>Interviews, storytelling, elder memory, and local perspectives.</p></article>
        <article class="archive-card"><h3>Photographs</h3><p>Historic images, family photos, village events, and visual memory.</p></article>
        <article class="archive-card"><h3>Language</h3><p>Place names, words, recordings, and language preservation materials.</p></article>
        <article class="archive-card"><h3>Documents</h3><p>Records, maps, newsletters, reports, and community documentation.</p></article>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
