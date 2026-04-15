<?php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
/**
 * Template Name: Curated Collection — Oral Histories
 * Enhancement #14 — Visual browsing page for Oral Histories collection type.
 * Works for Oral Histories slug. Clone for each collection type (page-photographs.php, etc.)
 */
get_header();
$collection_key = basename(parse_url(get_permalink(), PHP_URL_PATH), '/'); // e.g. 'oral-histories'
$collection_map = [
    'oral-histories' => [
        'title'       => 'Oral Histories',
        'kicker'      => 'Community Voices',
        'description' => 'Recordings, transcripts, and stories shared by elders, community members, and families across the villages.',
        'record_type' => 'Oral History',
        'icon'        => '🎙️',
    ],
    'photographs'    => [
        'title'       => 'Photographs',
        'kicker'      => 'Visual History',
        'description' => 'Family photographs, village life, gatherings, seasons, and visual records of place and community.',
        'record_type' => 'Photograph',
        'icon'        => '📷',
    ],
    'language'       => [
        'title'       => 'Language Materials',
        'kicker'      => 'Language & Place',
        'description' => 'Vocabulary lists, place names, recordings, and language documentation from the community.',
        'record_type' => 'Language',
        'icon'        => '🗣️',
    ],
    'documents'      => [
        'title'       => 'Documents',
        'kicker'      => 'Records & Papers',
        'description' => 'Newsletters, maps, council records, letters, and historical documents from the villages.',
        'record_type' => 'Document',
        'icon'        => '📄',
    ],
];
$col = $collection_map[$collection_key] ?? [
    'title'       => get_the_title(),
    'kicker'      => 'Archive Collection',
    'description' => get_the_excerpt() ?: 'Browse archival records in this collection.',
    'record_type' => '',
    'icon'        => '📁',
];

$archive_url   = ravenkey_get_archive_url();
$archive_search = $archive_url . '/item';
if ($col['record_type'] !== '') {
    $archive_search .= '?fulltext_search=' . urlencode($col['record_type']);
}
?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker"><?php echo esc_html($col['kicker']); ?></span>
      <h1><?php echo esc_html($col['icon'] . ' ' . $col['title']); ?></h1>
      <p><?php echo esc_html($col['description']); ?></p>
      <div class="cta-row">
        <a class="btn btn-primary" href="<?php echo esc_url($archive_search); ?>" rel="noopener noreferrer">Browse <?php echo esc_html($col['title']); ?> in Archive</a>
        <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/villages/')); ?>">Explore Villages</a>
      </div>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap">
      <h2>Community <?php echo esc_html($col['title']); ?></h2>
      <p class="lead">Archive records from the Nulato community collection. Browse by type, date, or keyword.</p>
      <!-- #14 Dynamic collection items fetched from archive API -->
      <div class="archive-grid collection-grid" id="rk-collection-items">
        <div class="rk-skeleton-card"></div>
        <div class="rk-skeleton-card"></div>
        <div class="rk-skeleton-card"></div>
        <div class="rk-skeleton-card"></div>
      </div>
      <div style="margin-top:28px">
        <a class="btn btn-secondary" href="<?php echo esc_url($archive_search); ?>" rel="noopener noreferrer">View all <?php echo esc_html($col['title']); ?> records →</a>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="wrap">
      <div class="card">
        <h3>Submit a <?php echo esc_html(rtrim($col['title'], 's')); ?></h3>
        <p>Do you have <?php echo esc_html(strtolower($col['title'])); ?> to contribute to the community archive? We welcome submissions from community members, families, and partners.</p>
        <div class="cta-row" style="margin-top:18px">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/submit/')); ?>">Submit a Record</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact Us First</a>
        </div>
      </div>
    </div>
  </section>
</main>

<script>
(function(){
  var grid = document.getElementById('rk-collection-items');
  if (!grid) return;
  var q = <?php echo json_encode($col['record_type'] ?: 'nulato'); ?>;
  var searchUrl = <?php echo json_encode(rest_url('ravenkey/v1/search') . '?limit=8&q='); ?>;
  fetch(searchUrl + encodeURIComponent(q))
    .then(function(r){ return r.json(); })
    .then(function(data){
      var items = (data.results || []).filter(function(r){ return r.source === 'archive'; }).slice(0, 8);
      if (!items.length){ grid.parentElement.style.display = 'none'; return; }
      grid.innerHTML = items.map(function(item){
        return '<article class="archive-card">' +
          '<h3><a href="' + esc(item.url) + '" rel="noopener noreferrer">' + esc(item.title) + '</a></h3>' +
          '<p>' + esc(item.excerpt || item.type || '') + '</p>' +
          '<a class="rk-view-archive-link" href="' + esc(item.url) + '" rel="noopener noreferrer">View in Archive →</a>' +
          '</article>';
      }).join('');
    })
    .catch(function(){ grid.innerHTML = ''; });
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s))); return d.innerHTML; }
})();
</script>
<?php get_footer(); ?>
