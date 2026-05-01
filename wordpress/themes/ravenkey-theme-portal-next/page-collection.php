<?php
/**
 * Template Name: Curated Collection — Oral Histories
 */
get_header();
$rk_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rk_link_villages = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/');
$rk_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
$rk_link_contact = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
$collection_key = basename(parse_url(get_permalink(), PHP_URL_PATH), '/');
$collection_map = [
    'oral-histories' => [
        'title'       => 'Oral Histories',
        'kicker'      => 'Community Voices',
        'description' => 'Recordings, transcripts, and stories shared by elders, community members, and families across the villages.',
        'record_type' => 'Oral History',
        'icon'        => 'Oral Histories',
    ],
    'photographs'    => [
        'title'       => 'Photographs',
        'kicker'      => 'Visual History',
        'description' => 'Family photographs, village life, gatherings, and visual records of place and community.',
        'record_type' => 'Photograph',
        'icon'        => 'Photographs',
    ],
    'language'       => [
        'title'       => 'Language Materials',
        'kicker'      => 'Language & Place',
        'description' => 'Vocabulary lists, place names, recordings, and language documentation from the community.',
        'record_type' => 'Language',
        'icon'        => 'Language',
    ],
    'documents'      => [
        'title'       => 'Documents',
        'kicker'      => 'Records & Papers',
        'description' => 'Newsletters, maps, council records, letters, and historical documents from the villages.',
        'record_type' => 'Document',
        'icon'        => 'Documents',
    ],
];
$col = $collection_map[$collection_key] ?? [
    'title'       => get_the_title(),
    'kicker'      => 'Archive Collection',
    'description' => get_the_excerpt() ?: 'Browse archival records in this collection.',
    'record_type' => '',
    'icon'        => get_the_title(),
];
$archive_search = $rk_link_archive_records;
if ($col['record_type'] !== '') {
    $archive_search .= '?fulltext_search=' . urlencode($col['record_type']);
}
?>
<main class="site-shell rkx-public-main rkx-v3-shell">
  <section class="rkx-public-hero rkx-public-hero-collection">
    <div class="rkx-public-hero-copy">
      <p class="rkx-kicker"><?php echo esc_html($col['kicker']); ?></p>
      <h1><?php echo esc_html($col['icon']); ?></h1>
      <p class="rkx-page-copy"><?php echo esc_html($col['description']); ?></p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url($archive_search); ?>" rel="noopener noreferrer">Browse in Archive</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_villages); ?>">Explore Villages</a>
      </div>
    </div>
  </section>

  <section class="rkx-public-band">
    <div class="rkx-section-heading">
      <div>
        <p class="rkx-kicker">Community Collection</p>
        <h2>Archive records from the Nulato community collection.</h2>
      </div>
    </div>
    <div class="archive-grid collection-grid" id="rk-collection-items">
      <div class="archive-card">Loading collection items...</div>
      <div class="archive-card">Loading collection items...</div>
      <div class="archive-card">Loading collection items...</div>
      <div class="archive-card">Loading collection items...</div>
    </div>
  </section>

  <section class="rkx-public-band">
    <article class="rkx-collab-panel">
      <div>
        <p class="rkx-kicker">Contribute</p>
        <h2>Submit a <?php echo esc_html(rtrim($col['title'], 's')); ?></h2>
        <p class="rkx-page-copy">Do you have <?php echo esc_html(strtolower($col['title'])); ?> to contribute to the community archive? We welcome submissions from community members, families, and partners.</p>
      </div>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url($rk_link_submit); ?>">Submit a Record</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_contact); ?>">Contact Us First</a>
      </div>
    </article>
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
        return '<article class="archive-card rkx-archive-promo-card">' +
          '<h3><a href="' + esc(item.url) + '" rel="noopener noreferrer">' + esc(item.title) + '</a></h3>' +
          '<p>' + esc(item.excerpt || item.type || '') + '</p>' +
          '<a href="' + esc(item.url) + '" rel="noopener noreferrer">View in Archive</a>' +
          '</article>';
      }).join('');
    })
    .catch(function(){ grid.innerHTML = ''; });
  function esc(s){ var d=document.createElement('div'); d.appendChild(document.createTextNode(String(s))); return d.innerHTML; }
})();
</script>
<?php get_footer(); ?>
