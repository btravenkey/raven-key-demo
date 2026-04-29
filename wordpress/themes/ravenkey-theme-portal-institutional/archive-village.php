<?php get_header(); ?>
<main>
  <section class="page-hero village-index-hero">
    <div class="wrap">
      <span class="kicker">Village archive</span>
      <h1>Villages</h1>
      <p>Browse all village pages inside the RavenKey LLC portal.</p>
    </div>
  </section>
  <section class="section">
    <div class="wrap village-index-wrap">
      <div class="village-index-grid village-index-grid--institutional">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
          <?php $portal_url = ravenkey_normalize_portal_url(ravenkey_get_meta(get_the_ID(), 'ravenkey_portal_url', get_permalink())); ?>
          <article class="village-card village-index-card">
            <span class="badge live">Village</span>
            <h3><a href="<?php echo esc_url($portal_url); ?>"><?php the_title(); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Village history and collection pathways.'); ?></p>
            <a class="rk-view-archive-link" href="<?php echo esc_url($portal_url); ?>">Open Village Page →</a>
          </article>
        <?php endwhile; else: ?>
          <article class="village-card village-index-card"><h3>No villages yet</h3><p>Create your first village entry under the Villages post type.</p></article>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
