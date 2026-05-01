<?php
/* Template Name: Archive Item Detail */
get_header();
$item_id = isset($_GET['id']) ? max(0, (int) $_GET['id']) : 0;
$rk_link_archive_records = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_records') : home_url('/archive-items/');
$rk_link_archive_collections = function_exists('ravenkey_managed_public_url') ? ravenkey_managed_public_url('archive_collections') : home_url('/archive-item-sets/');
?>
<main class="site-shell rkx-public-main rkx-v3-shell rkx-archive-route">
  <section class="rkx-portal-hero rkx-portal-hero-record-detail">
    <div class="rkx-hero-column rkx-hero-column-copy">
      <p class="rkx-kicker">Archive Item</p>
      <h1>Record detail</h1>
      <p class="rkx-page-copy">Live archive data, framed for the RavenKey portal.</p>
      <div class="rkx-link-row">
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_archive_records); ?>">Records</a>
        <a class="btn btn-ghost" href="<?php echo esc_url($rk_link_archive_collections); ?>">Collections</a>
      </div>
    </div>
  </section>

  <section class="rkx-signal-stage">
    <div class="rkx-record-detail-shell" id="rk-archive-item-detail" data-item-id="<?php echo esc_attr((string) $item_id); ?>">
      <p>Loading archive item details...</p>
    </div>
  </section>
</main>
<script>
(function(){
  var root = document.getElementById('rk-archive-item-detail');
  if (!root) return;
  var itemId = parseInt(root.getAttribute('data-item-id') || '0', 10);
  if (!itemId) { root.innerHTML = renderEmptyState('Archive item id is required.'); return; }
  var endpoint = <?php echo json_encode(rest_url('ravenkey/v1/archive-item/')); ?> + itemId;
  fetch(endpoint, { credentials: 'same-origin' })
    .then(function(r){ if (!r.ok) throw new Error('not_found'); return r.json(); })
    .then(function(data){
      var html = '';
      html += '<article class="rkx-record-stage rkx-record-stage-detail' + (data.thumbnail ? ' has-thumbnail' : ' has-no-thumbnail') + '">';
      if (data.thumbnail) {
        html += '<div class="rkx-record-stage-media">';
        html += '<img class="rk-item-thumb" src="' + esc(data.thumbnail) + '" alt="">';
        html += '</div>';
      }
      html += '<div class="rkx-record-stage-copy">';
      html += '<p class="rkx-kicker">Live from the archive</p>';
      html += '<h2>' + esc(data.title || 'Untitled') + '</h2>';
      html += '<div class="rkx-record-meta-grid">';
      var itemIdentifier = String(data.identifier || data.id || '').trim();
      if (itemIdentifier) html += '<div class="rkx-record-meta-pill"><span>Item ID</span><strong>' + esc(itemIdentifier) + '</strong></div>';
      if (data.type) html += '<div class="rkx-record-meta-pill"><span>Type</span><strong>' + esc(data.type) + '</strong></div>';
      if (data.community) html += '<div class="rkx-record-meta-pill"><span>Community</span><strong>' + esc(data.community) + '</strong></div>';
      if (data.date) html += '<div class="rkx-record-meta-pill"><span>Date</span><strong>' + esc(data.date) + '</strong></div>';
      html += '</div>';
      if (data.description) html += '<p class="rkx-record-description">' + esc(data.description) + '</p>';
      html += '</div>';
      html += '</article>';
      if (Array.isArray(data.media) && data.media.length) {
        html += '<section class="rkx-record-media-block">';
        html += '<div class="rkx-section-heading"><div><p class="rkx-kicker">Attached Media</p><h2>Media</h2></div></div>';
        html += '<div class="rkx-record-media-grid">';
        data.media.forEach(function(m){
          html += '<div class="rkx-record-media-card">';
          if (m.title) html += '<h3>' + esc(m.title) + '</h3>';
          if (m.is_audio && m.original_url) {
            html += '<div class="rk-audio-player" data-rk-audio-player>';
            html += '<button class="rk-audio-play" type="button" aria-label="Play audio" data-rk-audio-play>Play</button>';
            html += '<div class="rk-audio-meter"><input class="rk-audio-seek" type="range" min="0" max="1000" value="0" step="1" aria-label="Audio position" data-rk-audio-seek></div>';
            html += '<span class="rk-audio-time" data-rk-audio-time>0:00 / 0:00</span>';
            html += '<audio class="rk-media-audio" preload="metadata"><source src="' + esc(m.original_url) + '" type="' + esc(m.media_type || 'audio/mpeg') + '">Your browser does not support audio playback.</audio>';
            html += '</div>';
          } else if (m.is_video && m.original_url) {
            html += '<div class="rk-video-player">';
            html += '<video class="rk-media-video" controls preload="metadata" playsinline';
            if (m.thumbnail) html += ' poster="' + esc(m.thumbnail) + '"';
            html += '><source src="' + esc(m.original_url) + '" type="' + esc(m.media_type || 'video/mp4') + '">Your browser does not support video playback.</video>';
            html += '</div>';
          } else if (m.is_image && m.original_url) {
            html += '<img class="rk-media-image" src="' + esc(m.original_url) + '" alt="">';
          } else if (m.thumbnail) {
            html += '<img class="rk-media-image rk-media-image--thumb" src="' + esc(m.thumbnail) + '" alt="">';
          }
          if (m.original_url) html += '<a class="rk-media-action" href="' + esc(m.original_url) + '" target="_blank" rel="noopener">Open media file</a>';
          html += '</div>';
        });
        html += '</div></section>';
      }
      html += '<div class="rkx-record-actions">';
      html += '<a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_records); ?>">Browse Archive Items</a>';
      html += '<a class="rkx-link-pill rkx-link-pill-secondary" href="<?php echo esc_url($rk_link_archive_collections); ?>">Browse Collections</a>';
      html += '</div>';
      root.innerHTML = html;
      bindAudioPlayers(root);
    })
    .catch(function(){ root.innerHTML = renderEmptyState('Archive item not found.'); });
  function renderEmptyState(message){
    var html = '';
    html += '<div class="rkx-record-empty">';
    html += '<p class="rkx-kicker">Archive lookup</p>';
    html += '<h2>We could not load this archive item</h2>';
    html += '<p>' + esc(message) + ' Try the archive routes below.</p>';
    html += '<div class="rkx-record-actions">';
    html += '<a class="rkx-link-pill" href="<?php echo esc_url($rk_link_archive_records); ?>">Browse Archive Items</a>';
    html += '<a class="rkx-link-pill rkx-link-pill-secondary" href="<?php echo esc_url($rk_link_archive_collections); ?>">Browse Collections</a>';
    html += '</div>';
    html += '</div>';
    return html;
  }
  function bindAudioPlayers(scope){
    Array.prototype.slice.call(scope.querySelectorAll('[data-rk-audio-player]')).forEach(function(player){
      var audio = player.querySelector('audio');
      var button = player.querySelector('[data-rk-audio-play]');
      var seek = player.querySelector('[data-rk-audio-seek]');
      var time = player.querySelector('[data-rk-audio-time]');
      if (!audio || !button || !seek || !time) return;
      function format(seconds){
        seconds = isFinite(seconds) && seconds > 0 ? Math.floor(seconds) : 0;
        var minutes = Math.floor(seconds / 60);
        var remain = String(seconds % 60).padStart(2, '0');
        return minutes + ':' + remain;
      }
      function sync(){
        var duration = audio.duration || 0;
        var current = audio.currentTime || 0;
        seek.value = duration > 0 ? String(Math.round((current / duration) * 1000)) : '0';
        time.textContent = format(current) + ' / ' + format(duration);
        button.textContent = audio.paused ? 'Play' : 'Pause';
        button.setAttribute('aria-label', audio.paused ? 'Play audio' : 'Pause audio');
        player.classList.toggle('is-playing', !audio.paused);
      }
      button.addEventListener('click', function(){
        if (audio.paused) {
          audio.play().catch(function(){});
        } else {
          audio.pause();
        }
      });
      seek.addEventListener('input', function(){
        var duration = audio.duration || 0;
        if (duration > 0) {
          audio.currentTime = (parseInt(seek.value, 10) / 1000) * duration;
        }
      });
      ['loadedmetadata', 'timeupdate', 'play', 'pause', 'ended'].forEach(function(eventName){
        audio.addEventListener(eventName, sync);
      });
      sync();
    });
  }
  function esc(s){ var d = document.createElement('div'); d.appendChild(document.createTextNode(String(s || ''))); return d.innerHTML; }
})();
</script>
<?php get_footer(); ?>
