/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
(() => {
  const content = document.querySelector('#page-content');
  const list = document.querySelector('[data-toc]');
  if (!content || !list) return;

  const headings = Array.from(content.querySelectorAll('h2, h3'))
    .filter((h) => h.textContent.trim().length > 0);
  if (!headings.length) {
    list.closest('.on-this-page')?.remove();
    return;
  }

  const slugify = (text) =>
    text
      .toLowerCase()
      .trim()
      .replace(/[^\w\s-]/g, '')
      .replace(/\s+/g, '-')
      .replace(/-+/g, '-');

  const ids = new Set();
  headings.forEach((h) => {
    if (!h.id) {
      let id = slugify(h.textContent);
      while (ids.has(id)) id = `${id}-${Math.floor(Math.random() * 1000)}`;
      h.id = id;
      ids.add(id);
    }
  });

  const fragment = document.createDocumentFragment();
  headings.forEach((h) => {
    const li = document.createElement('li');
    if (h.tagName.toLowerCase() === 'h3') li.classList.add('toc-depth-3');
    const a = document.createElement('a');
    a.href = `#${h.id}`;
    a.textContent = h.textContent.trim();
    li.appendChild(a);
    fragment.appendChild(li);
  });

  list.appendChild(fragment);
})();
