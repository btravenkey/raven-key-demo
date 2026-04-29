<?php get_header(); ?>
<main>
  <section class="hero">
    <div class="wrap hero-grid">
      <div>
        <span class="kicker">Portal for tribal village history • Oral histories • Community memory</span>
        <h1>Village history, archival access, and community memory in one public portal.</h1>
        <p>RavenKey LLC is building a village-centered platform that connects public storytelling with searchable archival materials, beginning with Nulato and designed to expand community by community over time.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/villages/')); ?>">Explore Villages</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(ravenkey_get_archive_url()); ?>">Enter the Archive</a>
        </div>
      </div>
      <aside class="hero-card">
        <h3 class="rk-u-mt-0">How RavenKey LLC works</h3>
        <p class="small">A single public front door, village-specific pathways, and a structured archive working together behind the scenes.</p>
        <div class="metric-grid">
          <div class="metric"><strong>Portal</strong>A public site for context, discovery, and partnership.</div>
          <div class="metric"><strong>Villages</strong>Community pages with their own voice and priorities.</div>
          <div class="metric"><strong>Collections</strong>Photographs, oral histories, language, and documents.</div>
          <div class="metric"><strong>Growth</strong>Built to launch well and scale responsibly.</div>
        </div>
      </aside>
    </div>
  </section>

  <section class="section feature-band home-explore-section">
    <div class="wrap">
      <h2>What visitors can explore</h2>
      <p class="lead">RavenKey LLC is organized around the materials that most often carry community memory forward.</p>
      <?php ravenkey_render_archive_grid(); ?>
    </div>
  </section>

  <section class="section home-foundation-section">
    <div class="wrap">
      <div class="grid-2 home-foundation-grid">
        <div class="quote home-foundation-quote">“RavenKey LLC begins with one community done well, then grows into a wider platform where each village can be represented clearly, respectfully, and on its own terms.”</div>
        <div class="card home-foundation-card">
          <h3>Starting with Nulato</h3>
          <p>Nulato is the first village represented in the portal and serves as the initial model for a public history presence that is discoverable, useful, and grounded in community context.</p>
          <ul class="list">
            <li>Village history and public interpretation.</li>
            <li>Featured oral histories and photographs.</li>
            <li>Pathways into records and collections.</li>
            <li>Links to archival materials and published collections.</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="wrap">
      <div class="cta-banner">
        <h2>Help shape the RavenKey LLC platform</h2>
        <p class="lead">RavenKey LLC welcomes collaboration from tribal organizations, elders, families, funders, archivists, and public partners working to preserve village history over time.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact RavenKey LLC</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/villages/')); ?>">View Villages</a>
        </div>
      </div>
    </div>
  </section>

  <!-- #6 Dynamic "Recently Added" section — fetches live from archive API -->
  <section class="section" id="recently-added">
    <div class="wrap">
      <h2>Recently added to the archive</h2>
      <p class="lead">The latest records, photographs, oral histories, and documents added to the Nulato Archive.</p>
      <div class="archive-grid recently-added-grid" id="rk-recent-items">
        <div class="rk-skeleton-card"></div>
        <div class="rk-skeleton-card"></div>
        <div class="rk-skeleton-card"></div>
        <div class="rk-skeleton-card"></div>
      </div>
      <div class="rk-u-mt-24">
        <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse all archive records</a>
      </div>
    </div>
  </section>
  <script>
  (function(){
    var grid = document.getElementById('rk-recent-items');
    if (!grid) return;
    fetch(<?php echo json_encode(rest_url('ravenkey/v1/search') . '?q=nulato&limit=4'); ?>)
      .then(function(r){ return r.json(); })
      .then(function(data){
        var items = (data.results || []).filter(function(r){ return r.source === 'archive'; }).slice(0, 4);
        if (items.length === 0) { grid.parentElement.parentElement.style.display = 'none'; return; }
        grid.innerHTML = items.map(function(item){
          return '<article class="archive-card">' +
            '<h3><a href="' + escHtml(item.url) + '" rel="noopener noreferrer">' + escHtml(item.title) + '</a></h3>' +
            '<p>' + escHtml(item.excerpt || item.type || 'Archive record') + '</p>' +
            '<a class="rk-view-archive-link" href="' + escHtml(item.url) + '" rel="noopener noreferrer">View in Archive →</a>' +
            '</article>';
        }).join('');
      })
      .catch(function(){ grid.parentElement.parentElement.style.display = 'none'; });
    function escHtml(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s))); return d.innerHTML; }
  })();
  </script>
</main>
<?php get_footer(); ?>
