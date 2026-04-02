<?php
/* Template Name: Archive Gateway */
get_header(); ?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">Archive gateway</span>
      <h1><?php the_title(); ?></h1>
      <p>This page connects the public Ravenkey portal to the archive, giving visitors a clear path from village context into searchable records and published collections.</p>
      <?php ravenkey_seed_notice(); ?>
    </div>
  </section>

  <section class="section">
    <div class="wrap">
      <div class="card" style="margin-bottom: 1.5rem;">
        <h2>Search the Archive</h2>
        <p>Search across the public archive or move directly into recent community collections and published records.</p>
        <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search the Ravenkey archive" button="Search Archive"]'); ?>
        <div class="cta-row">
          <a class="btn btn-primary" href="https://archive.ravenkey.org/s/archive/item">Browse all archive records</a>
          <a class="btn btn-secondary" href="https://archive.ravenkey.org/">Open archive home</a>
        </div>
      </div>

      <div class="archive-grid">
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Oral Histories</a></h3><p>Interviews, stories, elder knowledge, and place-based memory.</p></article>
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/photographs/')); ?>">Photographs</a></h3><p>Family collections, historical images, gatherings, and village life.</p></article>
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/language/')); ?>">Language</a></h3><p>Words, pronunciation, place names, and recordings.</p></article>
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/documents/')); ?>">Documents</a></h3><p>Records, maps, newsletters, local reports, and historical documents.</p></article>
      </div>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap split-layout">
      <div class="card">
        <h2>How the archive fits into Ravenkey</h2>
        <p>Ravenkey provides public-facing context and navigation, while the archive provides the structured layer for records, collections, metadata, and search.</p>
        <ul class="list">
          <li>Village pages can lead visitors into specific archive views.</li>
          <li>Published item sets can be surfaced as featured collections.</li>
          <li>New oral histories, images, and documents can be highlighted here.</li>
          <li>This page acts as the main handoff from public storytelling to archival discovery.</li>
        </ul>
        <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="6" heading="Published Community Collections"]'); ?>
      </div>
      <div class="sidebar-stack">
        <div class="card">
          <h3>Suggested links</h3>
          <ul class="list">
            <li><a href="https://archive.ravenkey.org/">Main archive</a></li>
            <li><a href="<?php echo esc_url(home_url('/nulato/')); ?>">Nulato portal page</a></li>
            <li><a href="<?php echo esc_url(home_url('/unalakleet/')); ?>">Unalakleet portal page</a></li>
            <li><a href="https://archive.ravenkey.org/s/archive/item">Archive search</a></li>
          </ul>
        </div>
        <div class="card">
          <h3>Recent archive items</h3>
          <?php echo do_shortcode('[ravenkey_omeka_items limit="6" heading="Recently Added to the Archive"]'); ?>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
