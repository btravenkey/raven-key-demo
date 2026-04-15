<?php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
/* Template Name: Archive Gateway */
get_header();
$has_archive_sidebar = is_active_sidebar('archive-sidebar');
?>
<main>
  <section class="page-hero archive-gateway-hero">
    <div class="wrap archive-gateway-hero-inner">
      <span class="kicker">Archive gateway</span>
      <h1><?php the_title(); ?></h1>
      <p>This page connects the public Ravenkey portal to the archive, giving visitors a clear path from village context into searchable records and published collections.</p>
      <?php ravenkey_seed_notice(); ?>
    </div>
  </section>

  <section class="section archive-gateway-main">
    <div class="wrap archive-gateway-shell">
      <div class="card archive-search-card">
        <h2>Search the Archive</h2>
        <p>Search across the public archive or move directly into recent community collections and published records.</p>
        <?php echo do_shortcode('[ravenkey_omeka_search_form placeholder="Search the Ravenkey archive" button="Search Archive"]'); ?>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(ravenkey_get_archive_url() . '/item'); ?>">Browse all archive records</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(ravenkey_get_archive_url()); ?>">Open archive home</a>
        </div>
      </div>

      <div class="archive-gateway-grid">
        <?php ravenkey_render_archive_grid(); ?>
      </div>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap archive-gateway-shell">
      <div class="<?php echo $has_archive_sidebar ? 'split-layout archive-gateway-layout' : 'archive-gateway-layout archive-gateway-layout-single'; ?>">
      <div class="card archive-gateway-story">
        <h2>How the archive fits into Ravenkey</h2>
        <p>Ravenkey provides public-facing context and navigation, while the archive provides the structured layer for records, collections, metadata, and search.</p>
        <ul class="list">
          <li>Village pages can lead visitors into specific archive views.</li>
          <li>Published item sets can be surfaced as featured collections.</li>
          <li>New oral histories, images, and documents can be highlighted here.</li>
          <li>This page acts as the main handoff from public storytelling to archival discovery.</li>
        </ul>
        <?php echo do_shortcode('[ravenkey_omeka_item_sets limit="6" heading="Published Community Collections"]'); ?>
        <hr style="margin: 2rem 0; opacity: 0.1;">
        <?php echo do_shortcode('[ravenkey_omeka_items limit="4" heading="Recently Added to the Archive"]'); ?>
      </div>
      <?php if ($has_archive_sidebar) : ?>
      <aside class="sidebar-stack archive-gateway-side">
        <?php dynamic_sidebar( 'archive-sidebar' ); ?>
      </aside>
      <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
