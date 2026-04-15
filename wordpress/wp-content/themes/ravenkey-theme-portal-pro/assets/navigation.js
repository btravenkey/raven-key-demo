/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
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
