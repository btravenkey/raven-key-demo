<?php
get_header();
$rkx_gallery = [
  ['image' => get_template_directory_uri() . '/assets/marquee/alaska-canoe-race-1907.jpg', 'alt' => 'Alaska canoe race, 1907'],
  ['image' => get_template_directory_uri() . '/assets/marquee/alaska-native-canoe-race.jpg', 'alt' => 'Alaska Native canoe race in Juneau'],
  ['image' => get_template_directory_uri() . '/assets/marquee/tlingit-women-canoes.jpg', 'alt' => 'Tlingit women in canoes, coastal Alaska'],
  ['image' => get_template_directory_uri() . '/assets/marquee/innoko-canoes-1914.jpg', 'alt' => 'Canoes moored at Innoko River village, Alaska'],
];
?>
<main class="site-shell rkx-v3-home">
  <section class="rkx-v3-hero">
    <div class="rkx-v3-hero-copy">
      <p class="rkx-v3-kicker">RavenKey Archive Portal</p>
      <h1>Industrial-grade cultural archive design, built for living village memory.</h1>
      <p class="rkx-v3-lead">A modern public reading layer that keeps village context in view while linking directly to live records, collections, and contribution pathways.</p>
      <div class="rkx-v3-actions">
        <a class="rkx-v3-btn rkx-v3-btn-primary" href="<?php echo esc_url(home_url('/archive/')); ?>">Open Archive Gateway</a>
        <a class="rkx-v3-btn rkx-v3-btn-ghost" href="<?php echo esc_url(home_url('/villages/')); ?>">Explore Villages</a>
      </div>
    </div>
    <div class="rkx-v3-hero-panel">
      <h2>Operational Lanes</h2>
      <a href="<?php echo esc_url(home_url('/archive-items/')); ?>"><strong>Records</strong><span>Browse public records and metadata.</span></a>
      <a href="<?php echo esc_url(home_url('/archive-item-sets/')); ?>"><strong>Collections</strong><span>Navigate curated cultural groupings.</span></a>
      <a href="<?php echo esc_url(home_url('/submit/')); ?>"><strong>Submit Idea</strong><span>Contribute stories and material for review.</span></a>
      <a href="<?php echo esc_url(home_url('/request-access/')); ?>"><strong>Request Access</strong><span>Apply for contributor and staff workflows.</span></a>
    </div>
  </section>

  <section class="rkx-v3-gallery" aria-label="Community image stream">
    <?php foreach ($rkx_gallery as $item): ?>
    <figure class="rkx-v3-gallery-item">
      <img src="<?php echo esc_url((string) $item['image']); ?>" alt="<?php echo esc_attr((string) $item['alt']); ?>">
    </figure>
    <?php endforeach; ?>
  </section>

  <section class="rkx-v3-grid">
    <article class="rkx-v3-card">
      <p class="rkx-v3-kicker">Archive Flow</p>
      <h3>From place-based narrative to record-level evidence.</h3>
      <p>Portal routes are designed so community context appears first, and detailed metadata appears exactly when needed.</p>
      <a href="<?php echo esc_url(home_url('/about/')); ?>">Read platform direction</a>
    </article>
    <article class="rkx-v3-card">
      <p class="rkx-v3-kicker">Live Data</p>
      <h3>Powered by the active archive, not static copies.</h3>
      <p>Search, records, and collection detail pages pull current archive data through RavenKey portal services.</p>
      <a href="<?php echo esc_url(home_url('/archive/')); ?>">Enter live archive</a>
    </article>
    <article class="rkx-v3-card">
      <p class="rkx-v3-kicker">Stewardship</p>
      <h3>Public access and staff review, inside one connected system.</h3>
      <p>Submission and access workflows support long-term care, publication review, and accountable collaboration.</p>
      <a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact RavenKey</a>
    </article>
  </section>
</main>
<?php get_footer(); ?>
