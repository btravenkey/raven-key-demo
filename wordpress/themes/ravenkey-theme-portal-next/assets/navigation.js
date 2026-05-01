(function () {
  var navToggle = document.querySelector('[data-nav-toggle]');
  var navPanel = document.querySelector('[data-nav-panel]');
  var navHoverShell = document.querySelector('.rkx-header-bar');
  var detailMenus = document.querySelectorAll('.rkx-mega-nav, .nav-login-dropdown');

  if (navToggle && navPanel) {
    var navCloseTimer = null;
    var canHoverNav = function () {
      return window.matchMedia && window.matchMedia('(hover: hover)').matches;
    };
    var openNavPanel = function () {
      if (navCloseTimer) {
        window.clearTimeout(navCloseTimer);
        navCloseTimer = null;
      }
      navPanel.classList.add('is-open');
      navToggle.setAttribute('aria-expanded', 'true');
    };
    var scheduleNavClose = function () {
      if (navCloseTimer) {
        window.clearTimeout(navCloseTimer);
      }
      navCloseTimer = window.setTimeout(function () {
        navPanel.classList.remove('is-open');
        navToggle.setAttribute('aria-expanded', 'false');
      }, 180);
    };

    navToggle.addEventListener('click', function () {
      var open = navPanel.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    navToggle.addEventListener('mouseenter', function () {
      if (canHoverNav()) {
        openNavPanel();
      }
    });

    if (navHoverShell) {
      navHoverShell.addEventListener('mouseenter', function () {
        if (canHoverNav() && navPanel.classList.contains('is-open')) {
          openNavPanel();
        }
      });
      navHoverShell.addEventListener('mouseleave', function () {
        if (canHoverNav()) {
          scheduleNavClose();
        }
      });
    }
  }

  var isDesktopNav = function () {
    return window.innerWidth > 980;
  };

  var closeDetailMenus = function (exceptMenu) {
    detailMenus.forEach(function (menu) {
      if (menu !== exceptMenu) {
        menu.removeAttribute('open');
      }
    });
  };

  detailMenus.forEach(function (menu) {
    var closeTimer = null;
    var summary = menu.querySelector('summary');

    var cancelClose = function () {
      if (closeTimer) {
        window.clearTimeout(closeTimer);
        closeTimer = null;
      }
    };

    var scheduleClose = function () {
      cancelClose();
      closeTimer = window.setTimeout(function () {
        menu.removeAttribute('open');
      }, 180);
    };

    menu.addEventListener('toggle', function () {
      if (menu.open) {
        closeDetailMenus(menu);
      }
    });

    if (summary) {
      summary.addEventListener('click', function (event) {
        if (isDesktopNav() && event.detail > 0) {
          event.preventDefault();
        }
      });
    }

    menu.addEventListener('mouseenter', function () {
      if (isDesktopNav()) {
        cancelClose();
        menu.setAttribute('open', 'open');
        closeDetailMenus(menu);
      }
    });

    menu.addEventListener('mouseleave', function (event) {
      if (isDesktopNav()) {
        if (event.relatedTarget instanceof Node && menu.contains(event.relatedTarget)) {
          return;
        }
        scheduleClose();
      }
    });

    menu.addEventListener('focusin', function () {
      cancelClose();
      if (isDesktopNav()) {
        menu.setAttribute('open', 'open');
        closeDetailMenus(menu);
      }
    });

    menu.addEventListener('focusout', function (event) {
      if (event.relatedTarget instanceof Node && menu.contains(event.relatedTarget)) {
        return;
      }
      scheduleClose();
    });
  });

  document.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) {
      return;
    }
    var insideMenu = event.target.closest('.rkx-mega-nav, .nav-login-dropdown');
    if (!insideMenu) {
      closeDetailMenus(null);
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeDetailMenus(null);
    }
  });

  var loginModal = document.querySelector('[data-login-modal]');
  var loginOpeners = document.querySelectorAll('[data-login-modal-open]');
  var loginClosers = document.querySelectorAll('[data-login-modal-close]');

  if (loginModal) {
    var openLoginModal = function () {
      loginModal.classList.add('is-open');
      loginModal.removeAttribute('hidden');
      document.body.classList.add('login-modal-open');
      var firstInput = loginModal.querySelector('input');
      if (firstInput) {
        firstInput.focus();
      }
    };

    var closeLoginModal = function () {
      loginModal.classList.remove('is-open');
      loginModal.setAttribute('hidden', '');
      document.body.classList.remove('login-modal-open');
    };

    loginOpeners.forEach(function (button) {
      button.addEventListener('click', function (event) {
        event.preventDefault();
        openLoginModal();
      });
    });

    loginClosers.forEach(function (button) {
      button.addEventListener('click', closeLoginModal);
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && loginModal.classList.contains('is-open')) {
        closeLoginModal();
      }
    });
  }

  document.addEventListener('error', function (event) {
    var target = event.target;
    if (!(target instanceof HTMLImageElement)) {
      return;
    }
    if (
      target.classList.contains('rab-card-image') ||
      target.classList.contains('rk-item-thumb') ||
      target.classList.contains('rk-media-image') ||
      target.classList.contains('rk-archive-thumb')
    ) {
      target.style.display = 'none';
      if (target.parentElement) {
        target.parentElement.classList.add('is-image-missing');
      }
    }
  }, true);

  // Keep browser history/autofill from covering the live search results UI.
  var searchInputs = document.querySelectorAll(
    'input[type="search"], .header-search-input, .rab-search-form input[type="search"]'
  );
  searchInputs.forEach(function (input) {
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('autocorrect', 'off');
    input.setAttribute('autocapitalize', 'none');
    input.setAttribute('spellcheck', 'false');
    input.setAttribute('data-lpignore', 'true');
  });

}());
