(() => {
  const header = document.getElementById('sinko-header');
  if (!header) return;

  const burger = document.getElementById('sinko-burger');
  const nav = document.getElementById('sinko-nav');
  const searchPanel = document.getElementById('sinko-search-panel');
  const searchInput = document.getElementById('sinko-s');
  const searchClose = document.getElementById('sinko-search-close');
  const searchToggles = [
    document.getElementById('sinko-search-toggle'),
    document.getElementById('sinko-search-toggle-mobile'),
  ].filter(Boolean);

  const setNavOpen = (open) => {
    header.classList.toggle('is-nav-open', open);
    if (burger) burger.setAttribute('aria-expanded', String(open));
    if (open) closeSearch();
  };

  const openSearch = () => {
    if (!searchPanel) return;
    searchPanel.hidden = false;
    searchToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
    setNavOpen(false);
    window.requestAnimationFrame(() => searchInput?.focus());
  };

  const closeSearch = () => {
    if (!searchPanel) return;
    searchPanel.hidden = true;
    searchToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
  };

  burger?.addEventListener('click', () => {
    setNavOpen(!header.classList.contains('is-nav-open'));
  });

  searchToggles.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (searchPanel?.hidden) openSearch();
      else closeSearch();
    });
  });

  searchClose?.addEventListener('click', closeSearch);

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeSearch();
      setNavOpen(false);
    }
  });

  nav?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setNavOpen(false));
  });

  let ticking = false;
  const onScroll = () => {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(() => {
      header.classList.toggle('is-scrolled', window.scrollY > 12);
      ticking = false;
    });
  };
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });
})();
