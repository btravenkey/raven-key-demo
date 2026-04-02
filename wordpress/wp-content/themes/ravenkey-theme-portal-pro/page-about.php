<?php get_header(); ?>
<main>
  <section class="page-hero">
    <div class="wrap">
      <span class="kicker">About Ravenkey</span>
      <h1><?php the_title(); ?></h1>
      <p>Ravenkey is building a village-centered platform for public history, archival access, and long-term stewardship, starting with strong community-facing pages and connected archive pathways.</p>
    </div>
  </section>

  <section class="section">
    <div class="wrap grid-2">
      <article class="card">
        <h2>What Ravenkey is</h2>
        <p>Ravenkey combines a public portal with a structured archive backend so village history, oral histories, photographs, language materials, and records can be presented in one coherent experience.</p>
      </article>
      <article class="card">
        <h2>Why it exists</h2>
        <p>Too many community records are hard to discover, separated from local interpretation, or published without a village-specific public context. Ravenkey is designed to close that gap.</p>
      </article>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap">
        <h2>How the model works</h2>
      <p class="lead">The platform separates public interpretation from archival structure while keeping both connected.</p>
      <div class="grid-3">
        <article class="card">
          <h3>Public portal</h3>
          <p>Ravenkey provides village pages, institutional messaging, public storytelling, and guided pathways into collections.</p>
        </article>
        <article class="card">
          <h3>Structured archive</h3>
          <p>The archive layer provides item records, metadata, collections, search, and durable organization for long-term stewardship.</p>
        </article>
        <article class="card">
          <h3>Village rollout</h3>
          <p>Each village can gain its own entry point, archive views, and featured materials without rebuilding the whole platform.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="wrap split-layout">
      <article class="card content-prose">
        <?php while (have_posts()) : the_post(); ?>
          <div class="about-content"><?php the_content(); ?></div>
        <?php endwhile; ?>
      </article>
      <aside class="sidebar-stack">
        <div class="card">
          <h3>Current demonstration</h3>
          <p>The current public demonstration begins with Nulato and related archive pathways to show how a village-first model can expand to additional communities over time.</p>
        </div>
        <div class="card">
          <h3>What support enables</h3>
          <ul class="list">
            <li>Village-by-village onboarding and content preparation.</li>
            <li>Metadata, permissions review, and stewardship workflows.</li>
            <li>Public access improvements for archives and collections.</li>
            <li>Long-term technical and operational sustainability.</li>
          </ul>
        </div>
      </aside>
    </div>
  </section>

  <section class="section">
    <div class="wrap">
      <div class="cta-banner">
        <h2>For foundations, agencies, and partners</h2>
        <p class="lead">Ravenkey can be understood as reusable cultural infrastructure: a model for preservation, access, community storytelling, and responsible long-term growth.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact Ravenkey</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/villages/')); ?>">View Village Pages</a>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
