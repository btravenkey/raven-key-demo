<?php
get_header();
$rkx_link_archive_gateway = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_gateway') : home_url('/archive/');
$rkx_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rkx_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
$rkx_link_villages = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('villages') : home_url('/villages/');
$rkx_link_submit = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('submit') : home_url('/submit/');
$rkx_link_request_access = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('request_access') : home_url('/request-access/');
$rkx_link_about = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('about') : home_url('/about/');
$rkx_link_contact = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('contact') : home_url('/contact/');
$rkx_gallery = [
  ['image' => get_template_directory_uri() . '/assets/marquee/nulato-nara-23942227.jpg', 'alt' => 'Nulato, Alaska village view, historic archive photograph'],
  ['image' => get_template_directory_uri() . '/assets/marquee/nulato-nara-23942229.jpg', 'alt' => 'Nulato, Alaska community scene, historic archive photograph'],
  ['image' => get_template_directory_uri() . '/assets/marquee/alaska-canoe-race-1907.jpg', 'alt' => 'Alaska canoe race, 1907'],
  ['image' => get_template_directory_uri() . '/assets/marquee/alaska-native-canoe-race.jpg', 'alt' => 'Alaska Native canoe race in Juneau'],
  ['image' => get_template_directory_uri() . '/assets/marquee/aleut-bridal-party-1896.jpg', 'alt' => 'Aleut bridal party portrait, Alaska, 1896'],
  ['image' => get_template_directory_uri() . '/assets/marquee/innoko-schoolhouse-1914.jpg', 'alt' => 'Community schoolhouse at Innoko, Alaska, 1914'],
  ['image' => get_template_directory_uri() . '/assets/marquee/native-women-salmon.jpg', 'alt' => 'Alaska Native women processing salmon at fish camp'],
  ['image' => get_template_directory_uri() . '/assets/marquee/tlingit-women-canoes.jpg', 'alt' => 'Tlingit women in canoes, coastal Alaska'],
  ['image' => get_template_directory_uri() . '/assets/marquee/innoko-canoes-1914.jpg', 'alt' => 'Canoes moored at Innoko River village, Alaska'],
  ['image' => get_template_directory_uri() . '/assets/marquee/wrangell-canoes-homes.jpg', 'alt' => 'Canoes and shoreline homes near Wrangell, Alaska'],
];
?>
<main class="site-shell rkx-v3-home">
  <section class="rkx-v3-hero">
    <div class="rkx-v3-hero-copy" data-rkx-shape-target>
      <p class="rkx-v3-kicker">RavenKey Archive Portal</p>
      <h1>Where village memory stays connected to people, place, and story.</h1>
      <p class="rkx-v3-lead">Built with community stewardship in mind, this portal keeps village voices, language, family history, and place-based knowledge centered while connecting people to living records and collections.</p>
    </div>
    <div class="rkx-v3-hero-panel" data-rkx-shape-target>
      <h2>Operational Lanes</h2>
      <a href="<?php echo esc_url($rkx_link_archive_records); ?>"><strong>Records</strong><span>Browse public records and metadata.</span></a>
      <a href="<?php echo esc_url($rkx_link_archive_collections); ?>"><strong>Collections</strong><span>Navigate curated cultural groupings.</span></a>
      <a href="<?php echo esc_url($rkx_link_submit); ?>"><strong>Submit Idea</strong><span>Contribute stories and material for review.</span></a>
      <a href="<?php echo esc_url($rkx_link_request_access); ?>"><strong>Request Access</strong><span>Apply for contributor and staff workflows.</span></a>
      <div class="rkx-v3-actions rkx-v3-actions-panel">
        <a class="btn rkx-v3-btn rkx-home-hero-primary" style="color:#fff;border:1px solid rgba(20,78,118,.34);background:linear-gradient(135deg,#123b58,#1a4f71 55%,#2b6f93);" href="<?php echo esc_url($rkx_link_archive_gateway); ?>">Open Archive Gateway</a>
        <a class="btn rkx-v3-btn rkx-home-hero-ghost" style="color:#143250;border:1px solid rgba(20,78,118,.2);background:linear-gradient(180deg,rgba(255,255,255,.97),rgba(240,248,255,.93));" href="<?php echo esc_url($rkx_link_villages); ?>">Explore Villages</a>
      </div>
    </div>
  </section>

  <section class="rkx-v3-gallery rkx-v3-gallery-marquee" aria-label="Community image stream" data-rkx-museum-marquee>
    <div class="rkx-marquee-viewport" data-rkx-marquee-viewport>
      <div class="rkx-marquee-v3-track" data-rkx-marquee-track>
        <?php for ($rkx_loop = 0; $rkx_loop < 2; $rkx_loop++): ?>
          <?php foreach ($rkx_gallery as $item): ?>
          <figure class="rkx-v3-gallery-item">
            <img src="<?php echo esc_url((string) $item['image']); ?>" alt="<?php echo esc_attr((string) $item['alt']); ?>">
          </figure>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
  </section>

  <section class="rkx-v3-grid">
    <article class="rkx-v3-card" data-rkx-shape-target>
      <p class="rkx-v3-kicker">Archive Flow</p>
      <h3>From place-based narrative to record-level evidence.</h3>
      <p>Portal routes are designed so community context appears first, and detailed metadata appears exactly when needed.</p>
      <a href="<?php echo esc_url($rkx_link_about); ?>">Read platform direction</a>
    </article>
    <article class="rkx-v3-card" data-rkx-shape-target>
      <p class="rkx-v3-kicker">Live Data</p>
      <h3>Powered by the active archive, not static copies.</h3>
      <p>Search, records, and collection detail pages pull current archive data through RavenKey portal services.</p>
      <a href="<?php echo esc_url($rkx_link_archive_gateway); ?>">Enter live archive</a>
    </article>
    <article class="rkx-v3-card" data-rkx-shape-target>
      <p class="rkx-v3-kicker">Stewardship</p>
      <h3>Public access and staff review, inside one connected system.</h3>
      <p>Submission and access workflows support long-term care, publication review, and accountable collaboration.</p>
      <a href="<?php echo esc_url($rkx_link_contact); ?>">Contact RavenKey</a>
    </article>
  </section>
</main>
<script>
(function(){
  var shapeTargets = Array.prototype.slice.call(document.querySelectorAll('[data-rkx-shape-target]'));
  if (shapeTargets.length) {
    var shapeClasses = ['rkx-v3-shape-wave', 'rkx-v3-shape-diamond', 'rkx-v3-shape-arc'];
    shapeTargets.sort(function(){ return Math.random() - 0.5; });
    shapeTargets.slice(0, Math.min(3, shapeTargets.length)).forEach(function(node, index){
      node.classList.add('rkx-v3-shape-host');
      node.classList.add(shapeClasses[index % shapeClasses.length]);
    });
  }

  var roots = Array.prototype.slice.call(document.querySelectorAll('[data-rkx-museum-marquee]'));
  roots.forEach(function(root){
    var viewport = root.querySelector('[data-rkx-marquee-viewport]');
    var track = root.querySelector('[data-rkx-marquee-track]');
    if (!viewport || !track) return;
    var paused = false;
    var dragging = false;
    var moved = false;
    var startX = 0;
    var startScroll = 0;
    var last = 0;
    var speed = 0.028;

    function halfWidth(){
      return Math.max(1, track.scrollWidth / 2);
    }

    function setPaused(next){
      paused = !!next;
      root.classList.toggle('is-paused', paused);
      root.setAttribute('aria-label', paused ? 'Community image stream paused' : 'Community image stream moving');
    }

    function tick(now){
      if (!last) last = now;
      var delta = Math.min(48, now - last);
      last = now;
      if (!paused) {
        viewport.scrollLeft += delta * speed;
        var midpoint = halfWidth();
        if (viewport.scrollLeft >= midpoint) {
          viewport.scrollLeft -= midpoint;
        }
      }
      window.requestAnimationFrame(tick);
    }

    viewport.addEventListener('pointerdown', function(event){
      dragging = true;
      moved = false;
      startX = event.clientX;
      startScroll = viewport.scrollLeft;
      viewport.classList.add('is-dragging');
      viewport.setPointerCapture(event.pointerId);
    });

    viewport.addEventListener('pointermove', function(event){
      if (!dragging) return;
      var delta = event.clientX - startX;
      if (Math.abs(delta) > 4) {
        moved = true;
        setPaused(true);
      }
      viewport.scrollLeft = startScroll - delta;
    });

    function endDrag(event){
      if (!dragging) return;
      dragging = false;
      viewport.classList.remove('is-dragging');
      if (viewport.hasPointerCapture(event.pointerId)) {
        viewport.releasePointerCapture(event.pointerId);
      }
    }

    viewport.addEventListener('pointerup', endDrag);
    viewport.addEventListener('pointercancel', endDrag);
    viewport.addEventListener('click', function(){
      if (moved) {
        moved = false;
        return;
      }
      setPaused(!paused);
    });
    window.requestAnimationFrame(tick);
  });
})();
</script>
<?php get_footer(); ?>
