(function () {
  function resolvePortalHome() {
    var configuredHome = (window.ravenkeyPortalHomeUrl || '').replace(/\/+$/, '');
    if (configuredHome) {
      return configuredHome;
    }

    var host = window.location.hostname || '';
    var protocol = window.location.protocol || 'https:';
    var port = window.location.port || '';

    if (host === 'localhost' || host === '127.0.0.1') {
      // Local docker dev default: Omeka 8091, WordPress 8090.
      if (port === '8091') {
        return protocol + '//' + host + ':8090';
      }
      return protocol + '//' + host + (port ? ':' + port : '');
    }

    if (host.indexOf('archive-staging.') === 0) {
      return protocol + '//' + host.replace(/^archive-staging\./, 'staging.');
    }

    if (host.indexOf('archive.') === 0) {
      return protocol + '//' + host.replace(/^archive\./, 'www.');
    }

    return protocol + '//' + host + (port ? ':' + port : '');
  }

  function updateBranding() {
    var siteVersion = document.querySelector('footer .site-version');
    if (siteVersion) {
      siteVersion.innerHTML = '<span>Ravenkey Archive Platform</span>';
    }

    var supportLinks = Array.prototype.slice.call(document.querySelectorAll('footer a'));
    supportLinks.forEach(function (link) {
      var text = (link.textContent || '').trim().toLowerCase();
      if (text === 'user manual') {
        link.textContent = 'Platform Guide';
      }
      if (text === 'support forums') {
        link.textContent = 'Support';
      }
    });
  }

  function addQuickLinks() {
    var menu = document.querySelector('#menu');
    if (!menu || menu.querySelector('.rk-omeka-admin-quick-links')) {
      return;
    }

    var portalHome = resolvePortalHome();

    var wrapper = document.createElement('div');
    wrapper.className = 'rk-omeka-admin-quick-links';
    wrapper.innerHTML =
      '<a class="is-primary" href="' + portalHome + '/staff-console/">Staff Portal</a>' +
      '<a href="' + portalHome + '/staff-settings/">Settings</a>' +
      '<a href="' + portalHome + '/staff-admin/">Admin Hub</a>' +
      '<a href="' + portalHome + '/archive/">Archive Portal</a>';
    menu.insertBefore(wrapper, menu.firstChild);
  }

  function boot() {
    updateBranding();
    addQuickLinks();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
