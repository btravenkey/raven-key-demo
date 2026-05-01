<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
<?php
$slug = get_post_field('post_name', get_the_ID());
$rk_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$rk_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
$rk_link_villages = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/');
$rk_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
$collection_map = [
    'oral-histories' => [
        'title' => 'Oral Histories',
        'kicker' => 'Community Voices',
        'description' => 'Recordings, transcripts, and remembered stories shared by elders, families, and community members.',
        'record_type' => 'Oral History',
    ],
    'photographs' => [
        'title' => 'Photographs',
        'kicker' => 'Visual History',
        'description' => 'Family photographs, village life, gatherings, and visual records of place and community over time.',
        'record_type' => 'Photograph',
    ],
    'language' => [
        'title' => 'Language Materials',
        'kicker' => 'Language & Place',
        'description' => 'Vocabulary, recordings, place names, and language documentation connected to community memory.',
        'record_type' => 'Language',
    ],
    'documents' => [
        'title' => 'Documents',
        'kicker' => 'Records & Papers',
        'description' => 'Letters, newsletters, maps, reports, and historical documents that help fill in the civic record.',
        'record_type' => 'Document',
    ],
];
$legal_map = [
    'privacy' => ['kicker' => 'Legal', 'title' => 'Privacy Notice', 'summary' => 'How RavenKey handles account, submission, and portal activity data.'],
    'privacy-notice' => ['kicker' => 'Legal', 'title' => 'Privacy Notice', 'summary' => 'How RavenKey handles account, submission, and portal activity data.'],
    'terms' => ['kicker' => 'Legal', 'title' => 'Terms of Use', 'summary' => 'Guidelines for using RavenKey pages, records, and services responsibly.'],
    'terms-of-use' => ['kicker' => 'Legal', 'title' => 'Terms of Use', 'summary' => 'Guidelines for using RavenKey pages, records, and services responsibly.'],
    'accessibility' => ['kicker' => 'Legal', 'title' => 'Accessibility', 'summary' => 'Commitments and support pathways for inclusive access across RavenKey surfaces.'],
    'cultural-use-policy' => ['kicker' => 'Legal', 'title' => 'Cultural Use Policy', 'summary' => 'Community-centered expectations for respectful archival and cultural use.'],
];
$raw_content = (string) get_post_field('post_content', get_the_ID());
$has_manual_archive_blocks = has_shortcode($raw_content, 'ravenkey_omeka_village_showcase')
    || has_shortcode($raw_content, 'ravenkey_omeka_community_showcase')
    || has_shortcode($raw_content, 'ravenkey_omeka_item_sets')
    || has_shortcode($raw_content, 'ravenkey_omeka_items');
?>
<?php if (isset($collection_map[$slug])) : ?>
<?php $col = $collection_map[$slug]; ?>
<main class="site-shell rkx-public-main">
  <section class="rkx-portal-hero rkx-portal-hero-collection">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker"><?php echo esc_html($col['kicker']); ?></p>
      <h1><?php echo esc_html($col['title']); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html($col['description']); ?></p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url(add_query_arg('fulltext_search', (string) $col['record_type'], $rk_link_archive_records)); ?>">Browse matching archive records</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Open archive gateway</a>
      </div>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Search This Lane</p>
      <h2>Search <?php echo esc_html(strtolower($col['title'])); ?></h2>
      <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search ' . esc_attr(strtolower($col['title'])) . '" button="Search Archive"]'); ?>
    </aside>
  </section>

  <section class="rkx-dual-stage">
    <article class="rkx-panel-card rkx-panel-card-story">
      <p class="rkx-kicker">About This Collection Lane</p>
      <h2><?php echo esc_html($col['title']); ?> are part of the live archive, not static page content.</h2>
      <p><?php echo esc_html(get_the_excerpt() ?: 'This route gives visitors a focused way to enter a specific type of community material while keeping a direct line back to village context and the broader archive.'); ?></p>
    </article>
    <article class="rkx-panel-card rkx-panel-card-collection">
      <div class="archive-grid collection-grid" id="rk-collection-items"></div>
    </article>
  </section>

  <section class="rkx-showcase-stage">
    <div class="rkx-section-heading rkx-section-heading-wide">
      <div>
        <p class="rkx-kicker">Other Lanes</p>
        <h2>Archive discovery can move sideways as well as deeper.</h2>
      </div>
    </div>
    <?php ravenkey_render_archive_grid(); ?>
  </section>
</main>
<script>
(function(){
  var grid = document.getElementById('rk-collection-items');
  if (!grid) return;
  var q = <?php echo json_encode($col['record_type']); ?>;
  var searchUrl = <?php echo json_encode(rest_url('ravenkey/v1/search') . '?limit=8&q='); ?>;
  grid.innerHTML = '<div class="archive-card">Loading collection items...</div>';
  fetch(searchUrl + encodeURIComponent(q))
    .then(function(r){ return r.json(); })
    .then(function(data){
      var items = (data.results || []).filter(function(r){ return r.source === 'archive'; }).slice(0, 8);
      if (!items.length){ grid.innerHTML = '<div class="archive-card">No matching items are available yet.</div>'; return; }
      grid.innerHTML = items.map(function(item){
        return '<article class="archive-card rkx-archive-promo-card">' +
          '<span class="rkx-chip">Archive</span>' +
          '<h3><a href="' + esc(item.url) + '">' + esc(item.title) + '</a></h3>' +
          '<p>' + esc(item.excerpt || item.type || '') + '</p>' +
          '<a href="' + esc(item.url) + '">View archive record</a>' +
          '</article>';
      }).join('');
    })
    .catch(function(){ grid.innerHTML = '<div class="archive-card">Archive data is unavailable right now.</div>'; });
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s||''))); return d.innerHTML; }
})();
</script>
<?php elseif (isset($legal_map[$slug])) : ?>
<?php $legal = $legal_map[$slug]; ?>
<main class="site-shell rkx-public-main">
  <section class="rkx-page-stack-hero rkx-page-stack-hero-legal">
    <article class="rkx-page-stack-lead">
      <p class="rkx-kicker"><?php echo esc_html($legal['kicker']); ?></p>
      <h1><?php echo esc_html($legal['title']); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html($legal['summary']); ?></p>
    </article>
    <aside class="rkx-page-stack-rail">
      <article class="rkx-page-stack-stat">
        <span>Policy Context</span>
        <strong>Applies across public, account, and archive pathways</strong>
      </article>
      <article class="rkx-page-stack-stat">
        <span>Need Help?</span>
        <strong><a href="mailto:info@ravenkey.org">info@ravenkey.org</a></strong>
      </article>
    </aside>
  </section>

  <section class="rkx-page-stack-grid rkx-page-stack-grid-legal">
    <article class="rkx-panel-card rkx-page-stack-card entry-content">
      <?php the_content(); ?>
    </article>
    <article class="rkx-panel-card rkx-page-stack-card rkx-page-stack-card-accent">
      <p class="rkx-kicker">Related Legal Pages</p>
      <div class="rkx-link-column">
        <a href="<?php echo esc_url(home_url('/privacy/')); ?>">Privacy Notice</a>
        <a href="<?php echo esc_url(home_url('/terms/')); ?>">Terms of Use</a>
        <a href="<?php echo esc_url(home_url('/accessibility/')); ?>">Accessibility</a>
        <a href="<?php echo esc_url(home_url('/cultural-use-policy/')); ?>">Cultural Use Policy</a>
      </div>
    </article>
  </section>
</main>
<?php elseif ($slug === 'nulato') : ?>
<main class="site-shell rkx-public-main">
  <section class="rkx-portal-hero rkx-portal-hero-village-detail">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Village Spotlight</p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html(get_the_excerpt() ?: 'Portal page for Nulato history, collections, and archive materials.'); ?></p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url($rk_link_archive_gateway); ?>">Open Archive Gateway</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_villages); ?>">Back to Villages</a>
      </div>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Village Routes</p>
      <h2>Move from village history into living archive material.</h2>
      <div class="rkx-link-column">
        <a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Oral Histories</a>
        <a href="<?php echo esc_url(home_url('/photographs/')); ?>">Photographs</a>
        <a href="<?php echo esc_url(home_url('/documents/')); ?>">Documents</a>
        <a href="<?php echo esc_url($rk_link_request_access); ?>">Request Access</a>
      </div>
    </aside>
  </section>

  <?php if ($has_manual_archive_blocks) : ?>
  <section class="rkx-dual-stage rkx-dual-stage-page">
    <article class="rkx-panel-card rkx-panel-card-story entry-content">
      <p class="rkx-kicker">Village Overview</p>
      <?php the_content(); ?>
    </article>
  </section>
  <?php else : ?>
  <section class="rkx-dual-stage rkx-dual-stage-village">
    <article class="rkx-panel-card rkx-panel-card-story entry-content">
      <p class="rkx-kicker">Village Overview</p>
      <?php the_content(); ?>
    </article>
    <article class="rkx-panel-card rkx-panel-card-story">
      <?php echo do_shortcode('[ravenkey_omeka_item_sets village_key="nulato" community="Nulato" limit="2" heading="Featured Nulato Collections"]'); ?>
    </article>
  </section>

  <section class="rkx-signal-stage">
    <?php echo do_shortcode('[ravenkey_omeka_items village_key="nulato" community="Nulato" limit="4" heading="Nulato Archive Highlights"]'); ?>
  </section>
  <?php endif; ?>

  <section class="rkx-showcase-stage">
    <div class="rkx-section-heading rkx-section-heading-wide">
      <div>
        <p class="rkx-kicker">Material Lanes</p>
        <h2>Village history can open into multiple kinds of records and collections.</h2>
      </div>
    </div>
    <?php ravenkey_render_archive_grid(); ?>
  </section>
</main>
<?php else : ?>
<main class="site-shell rkx-public-main">
  <section class="rkx-portal-hero rkx-portal-hero-generic">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">RavenKey</p>
      <h1><?php the_title(); ?></h1>
      <?php if (has_excerpt()) : ?>
      <p class="rkx-page-copy"><?php echo esc_html(get_the_excerpt()); ?></p>
      <?php endif; ?>
    </div>
    <aside class="rkx-command-panel rkx-command-panel-compact">
      <p class="rkx-kicker">Quick Routes</p>
      <h2>Use the portal by pathway, not guesswork.</h2>
      <div class="rkx-link-column">
        <a href="<?php echo esc_url($rk_link_villages); ?>">Villages</a>
        <a href="<?php echo esc_url($rk_link_archive_gateway); ?>">Archive</a>
        <a href="<?php echo esc_url($rk_link_request_access); ?>">Request Access</a>
      </div>
    </aside>
  </section>
  <section class="rkx-dual-stage rkx-dual-stage-page">
    <article class="rkx-panel-card rkx-panel-card-story entry-content">
      <?php the_content(); ?>
    </article>
  </section>
</main>
<?php endif; ?>
<?php endwhile; ?>
<?php get_footer(); ?>
