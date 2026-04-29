(function () {
  function updateBranding() {
    var siteVersion = document.querySelector('footer .site-version');
    if (siteVersion) {
      siteVersion.innerHTML = '<span>RavenKey LLC Archive Platform</span>';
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

    var portalHome = (window.ravenkeyPortalHomeUrl || '').replace(/\/+$/, '');
    if (!portalHome) {
      return;
    }

    var wrapper = document.createElement('div');
    wrapper.className = 'rk-omeka-admin-quick-links';
    wrapper.innerHTML =
      '<a href="' + portalHome + '/staff-console/">Staff Portal</a>' +
      '<a href="' + portalHome + '/staff-admin/">Admin Hub</a>' +
      '<a href="' + portalHome + '/staff-settings/">Settings</a>' +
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
