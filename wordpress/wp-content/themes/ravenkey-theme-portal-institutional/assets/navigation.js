document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('[data-nav-toggle]');
  var panel = document.querySelector('[data-nav-panel]');

  if (!toggle || !panel) {
    return;
  }

  var closeMenu = function () {
    toggle.setAttribute('aria-expanded', 'false');
    panel.classList.remove('is-open');
    document.body.classList.remove('nav-open');
  };

  var closeLoginDropdowns = function () {
    var openDropdowns = document.querySelectorAll('.nav-login-dropdown[open]');
    openDropdowns.forEach(function (dropdown) {
      dropdown.removeAttribute('open');
    });
  };

  var openMenu = function () {
    toggle.setAttribute('aria-expanded', 'true');
    panel.classList.add('is-open');
    document.body.classList.add('nav-open');
  };

  toggle.addEventListener('click', function () {
    var expanded = toggle.getAttribute('aria-expanded') === 'true';
    if (expanded) {
      closeMenu();
      return;
    }

    openMenu();
  });

  panel.addEventListener('click', function (event) {
    if (event.target instanceof HTMLElement && event.target.tagName === 'A' && window.innerWidth < 981) {
      closeMenu();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeMenu();
      closeLoginDropdowns();
    }
  });

  document.addEventListener('click', function (event) {
    var target = event.target;
    if (!(target instanceof Node)) {
      return;
    }

    // Mobile/compact menu: close if click happens outside nav toggle + panel.
    var menuOpen = panel.classList.contains('is-open');
    if (menuOpen && !panel.contains(target) && !toggle.contains(target)) {
      closeMenu();
    }

    // Header login/staff dropdown: close when clicking anywhere outside dropdown.
    var targetElement = target instanceof Element ? target : target.parentElement;
    var dropdown = targetElement ? targetElement.closest('.nav-login-dropdown') : null;
    if (!dropdown) {
      closeLoginDropdowns();
    }
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 980) {
      document.body.classList.remove('nav-open');
      panel.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    }
  });
});
