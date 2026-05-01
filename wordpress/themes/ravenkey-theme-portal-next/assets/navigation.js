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
  var appToastTimer = null;

  window.rkNotify = function (status, message) {
    var kind = status === 'error' ? 'error' : 'success';
    var text = String(message || '').trim();
    if (!text) return;
    var existing = document.querySelector('[data-rk-app-toast-wrap]');
    if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
    var wrap = document.createElement('div');
    wrap.className = 'rkx-app-toast-wrap';
    wrap.setAttribute('data-rk-app-toast-wrap', '');
    wrap.innerHTML = '<div class="rkx-app-toast rkx-app-toast-' + kind + '" role="status" aria-live="polite"><p><strong>' + (kind === 'error' ? 'Error' : 'Success') + ':</strong> ' + text.replace(/[&<>"]/g, function (ch) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[ch]; }) + '</p><button type="button" class="rkx-app-toast-close" aria-label="Dismiss status">&times;</button></div>';
    document.body.appendChild(wrap);
    var toast = wrap.querySelector('.rkx-app-toast');
    var close = wrap.querySelector('.rkx-app-toast-close');
    var dismiss = function () {
      if (!toast) return;
      toast.classList.add('is-leaving');
      window.setTimeout(function () { if (wrap.parentNode) wrap.parentNode.removeChild(wrap); }, 220);
    };
    if (close) close.addEventListener('click', dismiss);
    if (appToastTimer) window.clearTimeout(appToastTimer);
    appToastTimer = window.setTimeout(dismiss, 4800);
  };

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

    var loginError = loginModal.getAttribute('data-rk-login-error');
    if (loginModal.classList.contains('is-open') && loginError && typeof window.rkNotify === 'function') {
      window.rkNotify('error', loginError);
    }
  }

  var accentCandidates = Array.prototype.slice.call(document.querySelectorAll(
    '.rkx-v3-hero-copy, .rkx-v3-hero-panel, .rkx-v3-card, .rkx-page-stack-card, .rkx-about-flow-card, .rkx-staff-panel, .rkx-staff-summary-card'
  ));
  if (accentCandidates.length) {
    var variants = ['rkx-accent-motif-a', 'rkx-accent-motif-b', 'rkx-accent-motif-c', 'rkx-accent-motif-d'];
    accentCandidates.sort(function () { return Math.random() - 0.5; });
    accentCandidates.slice(0, Math.min(8, accentCandidates.length)).forEach(function (card, index) {
      if (!(card instanceof HTMLElement)) return;
      card.classList.add('rkx-accent-host');
      var motif = document.createElement('span');
      motif.className = 'rkx-accent-motif ' + variants[index % variants.length];
      motif.setAttribute('aria-hidden', 'true');
      card.appendChild(motif);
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
