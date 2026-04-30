<?php
/* Template Name: Village Directory */
get_header();
$villages = new WP_Query(['post_type' => 'village', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC']);
?>
<main class="site-shell rkx-public-main rkx-v3-shell">
  <section class="rkx-public-hero rkx-public-hero-villages">
    <div class="rkx-public-hero-copy">
      <p class="rkx-kicker">Village Directory</p>
      <h1><?php the_title(); ?></h1>
      <p class="rkx-page-copy">Each village page carries its own local context while connecting visitors to related archival materials and community collections.</p>
    </div>
    <aside class="rkx-public-hero-side rkx-stat-band">
      <article><strong><?php echo esc_html((string) $villages->found_posts); ?></strong><span>Village pages</span></article>
      <article><strong>Context</strong><span>History first, archive second.</span></article>
      <article><strong>Pathways</strong><span>Stories, collections, and records.</span></article>
    </aside>
  </section>

  <section class="rkx-public-band">
    <div class="rkx-village-directory-grid">
      <?php if ($villages->have_posts()) : while ($villages->have_posts()) : $villages->the_post();
        $status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Village');
        $region = ravenkey_get_meta(get_the_ID(), 'ravenkey_region', 'Alaska');
        $portal_url = ravenkey_normalize_portal_url(ravenkey_get_meta(get_the_ID(), 'ravenkey_portal_url', get_permalink()));
      ?>
      <article class="village-card rkx-village-directory-card">
        <div class="rkx-village-directory-meta">
          <span class="rkx-chip"><?php echo esc_html($status); ?></span>
          <span class="rkx-meta-line"><?php echo esc_html($region); ?></span>
        </div>
        <h3><a href="<?php echo esc_url($portal_url); ?>"><?php the_title(); ?></a></h3>
        <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Village history, photographs, oral histories, and community memory.'); ?></p>
        <a href="<?php echo esc_url($portal_url); ?>">Open village page</a>
      </article>
      <?php endwhile; wp_reset_postdata(); else: ?>
      <article class="village-card rkx-village-directory-card">
        <span class="rkx-chip">Live / Initial Focus</span>
        <h3>Nulato</h3>
        <p>Create village pages under the <strong>Villages</strong> post type to begin expanding the platform community by community.</p>
      </article>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php get_footer(); ?>
