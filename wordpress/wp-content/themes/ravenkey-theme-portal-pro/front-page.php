<?php get_header(); ?>
<main>
  <section class="hero">
    <div class="wrap hero-grid">
      <div>
        <span class="kicker">Portal for tribal village history • Oral histories • Community memory</span>
        <h1>Village history, archival access, and community memory in one public portal.</h1>
        <p>Ravenkey is building a village-centered platform that connects public storytelling with searchable archival materials, beginning with Nulato and designed to expand community by community over time.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/villages/')); ?>">Explore Villages</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/archive/')); ?>">Enter the Archive</a>
        </div>
      </div>
      <aside class="hero-card">
        <h3 style="margin-top:0;">How Ravenkey works</h3>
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

  <section class="section">
    <div class="wrap">
      <h2>Featured village pages</h2>
      <p class="lead">Each community can have a dedicated public page with local context, key themes, and direct pathways into archival records.</p>
      <div class="portal-grid">
        <?php
          $villages = new WP_Query(array('post_type' => 'village', 'posts_per_page' => 3));
          if ($villages->have_posts()) :
            while ($villages->have_posts()) : $villages->the_post();
              $status = ravenkey_get_meta(get_the_ID(), 'ravenkey_status', 'Featured');
              $portal_url = ravenkey_get_meta(get_the_ID(), 'ravenkey_portal_url', get_permalink());
        ?>
          <article class="village-card">
            <span class="badge <?php echo strtolower($status) === 'live' ? 'live' : ''; ?>"><?php echo esc_html($status); ?></span>
            <h3><a href="<?php echo esc_url($portal_url); ?>"><?php the_title(); ?></a></h3>
            <p><?php echo esc_html(get_the_excerpt() ? get_the_excerpt() : 'Village history, memory, collections, and community context.'); ?></p>
          </article>
        <?php
            endwhile; wp_reset_postdata();
          else:
        ?>
          <article class="village-card">
            <span class="badge live">Live / Initial Focus</span>
            <h3><a href="<?php echo esc_url(home_url('/villages/nulato/')); ?>">Nulato</a></h3>
            <p>The first featured community in Ravenkey, connecting local history, oral histories, photographs, and archival discovery.</p>
          </article>
          <article class="village-card">
            <span class="badge">Future Village</span>
            <h3>Future Community</h3>
            <p>Additional village pages can be added as partnerships, collections, and review workflows are ready.</p>
          </article>
          <article class="village-card">
            <span class="badge">Future Village</span>
            <h3>Community by Community</h3>
            <p>The platform is designed to grow without flattening local identity or context.</p>
          </article>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="section feature-band">
    <div class="wrap">
      <h2>What visitors can explore</h2>
      <p class="lead">Ravenkey is organized around the materials that most often carry community memory forward.</p>
      <div class="archive-grid">
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/oral-histories/')); ?>">Oral Histories</a></h3><p>Elders’ voices, interviews, local memory, and storytelling.</p></article>
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/photographs/')); ?>">Photographs</a></h3><p>Family collections, village life, gatherings, and visual history.</p></article>
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/language/')); ?>">Language</a></h3><p>Words, place names, recordings, and language materials tied to identity.</p></article>
        <article class="archive-card"><h3><a href="<?php echo esc_url(home_url('/documents/')); ?>">Documents</a></h3><p>Records, maps, newsletters, and local historical material.</p></article>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="wrap">
      <div class="grid-2">
        <div class="quote">“Ravenkey begins with one community done well, then grows into a wider platform where each village can be represented clearly, respectfully, and on its own terms.”</div>
        <div class="card">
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
        <h2>Help shape the Ravenkey platform</h2>
        <p class="lead">Ravenkey welcomes collaboration from tribal organizations, elders, families, funders, archivists, and public partners working to preserve village history over time.</p>
        <div class="cta-row">
          <a class="btn btn-primary" href="<?php echo esc_url(home_url('/contact/')); ?>">Contact Ravenkey</a>
          <a class="btn btn-secondary" href="<?php echo esc_url(home_url('/villages/')); ?>">View Villages</a>
        </div>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
