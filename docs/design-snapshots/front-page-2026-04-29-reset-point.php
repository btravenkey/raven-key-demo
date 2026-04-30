<?php get_header(); ?>
<main class="site-shell rkx-public-main rkx-public-main-home">
  <section class="rkx-portal-hero rkx-portal-hero-home">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Village History Portal</p>
      <h1>RavenKey turns community history into a clear, public path through stories, places, and archive records.</h1>
      <p class="rkx-page-copy">Built around villages instead of institutional menus, the portal gives visitors a way to understand where they are, what they are looking at, and why it matters before they enter the archive.</p>
      <div class="rkx-home-actions">
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/villages/')); ?>">Explore Villages</a>
        <a class="btn btn-ghost" href="<?php echo esc_url(ravenkey_get_archive_url()); ?>">Enter the Archive</a>
      </div>
    </div>
  </section>

  <section class="rkx-portal-positioning" aria-label="Portal positioning">
    <p class="rkx-branding-kicker">RavenKey Portal</p>
    <p class="rkx-page-copy">Village history, archival access, and living community memory.</p>
  </section>

  <section class="rkx-route-board">
    <a class="rkx-route-card rkx-route-card-feature" href="<?php echo esc_url(home_url('/villages/')); ?>">
      <h2>Start with villages</h2>
      <p>Move through community pages that frame the people, place, and material before you search records.</p>
    </a>
    <a class="rkx-route-card" href="<?php echo esc_url(home_url('/archive/')); ?>">
      <h2>Move into the archive</h2>
      <p>Browse live records, published collections, and public-facing archival pathways inside the portal.</p>
    </a>
    <a class="rkx-route-card" href="<?php echo esc_url(home_url('/request-access/')); ?>">
      <h2>Request deeper access</h2>
      <p>Portal accounts and staff workflows support contribution, review, and archival stewardship behind the public layer.</p>
    </a>
  </section>

  <section class="rkx-showcase-stage">
    <div class="rkx-section-heading rkx-section-heading-wide">
      <div>
        <p class="rkx-kicker">Collection Lanes</p>
        <h2>Visitors can enter RavenKey through the materials they already understand.</h2>
      </div>
    </div>
    <?php ravenkey_render_archive_grid(); ?>
  </section>

  <section class="rkx-dual-stage">
    <article class="rkx-panel-card rkx-panel-card-story">
      <p class="rkx-kicker">Starting With Nulato</p>
      <h2>One community done well, then expanded with care.</h2>
      <p>Nulato is the first village represented in the RavenKey portal. It anchors the design approach, the public history language, and the archive pathways that will eventually support additional communities.</p>
      <ul class="rkx-bullet-list">
        <li>Village-centered storytelling instead of generic archive navigation.</li>
        <li>Public interpretation connected directly to archival records.</li>
        <li>Collections that can grow without collapsing into clutter.</li>
        <li>Staff workflows that support publishing, review, and stewardship.</li>
      </ul>
    </article>
    <div class="rkx-panel-stack">
      <article class="rkx-panel-card rkx-panel-card-collection">
        <?php echo do_shortcode('[ravenkey_omeka_item_sets village_key="nulato" community="Nulato" limit="2" heading="Featured Nulato Collections"]'); ?>
      </article>
      <article class="rkx-panel-card rkx-panel-card-collab">
        <p class="rkx-kicker">Build With RavenKey</p>
        <h2>Collaboration belongs inside the platform story.</h2>
        <p>RavenKey is designed for tribal organizations, families, elders, archivists, and public partners working together to preserve village history over time.</p>
        <div class="rkx-home-actions">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact RavenKey</a>
          <a class="btn btn-ghost" href="mailto:info@ravenkey.org">Email info@ravenkey.org</a>
        </div>
      </article>
    </div>
  </section>

  <section class="rkx-signal-stage" id="recently-added">
    <div class="rkx-section-heading rkx-section-heading-wide">
      <div>
        <p class="rkx-kicker">Archive Pulse</p>
        <h2>Recently added to the archive</h2>
        <p class="rkx-page-copy">Fresh records coming through the live archive, surfaced directly inside the portal.</p>
      </div>
      <a class="btn btn-ghost" href="<?php echo esc_url(home_url('/archive-items/')); ?>">Browse all archive records</a>
    </div>
    <div class="archive-grid recently-added-grid" id="rk-recent-items">
      <div class="archive-card">Loading archive items...</div>
      <div class="archive-card">Loading archive items...</div>
      <div class="archive-card">Loading archive items...</div>
      <div class="archive-card">Loading archive items...</div>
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
        if (items.length === 0) { grid.parentElement.style.display = 'none'; return; }
        grid.innerHTML = items.map(function(item){
          return '<article class="archive-card rkx-archive-promo-card">' +
            '<div class="rkx-archive-promo-head"><span class="rkx-chip">Archive</span></div>' +
            '<h3><a href="' + escHtml(item.url) + '" rel="noopener noreferrer">' + escHtml(item.title) + '</a></h3>' +
            '<p>' + escHtml(item.excerpt || item.type || 'Archive record') + '</p>' +
            '<a href="' + escHtml(item.url) + '" rel="noopener noreferrer">View in Archive</a>' +
            '</article>';
        }).join('');
      })
      .catch(function(){ grid.parentElement.style.display = 'none'; });
    function escHtml(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s))); return d.innerHTML; }
  })();
  </script>
</main>
<?php get_footer(); ?>
