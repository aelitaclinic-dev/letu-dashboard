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

  const mega = document.getElementById('sinko-mega');
  const careToggle = document.getElementById('sinko-care-toggle');
  const megaPanel = document.getElementById('sinko-mega-panel');
  const sectionButtons = mega ? Array.from(mega.querySelectorAll('.sinko-mega__section')) : [];
  const panes = mega ? Array.from(mega.querySelectorAll('.sinko-mega__pane')) : [];

  const isDesktop = () => window.matchMedia('(min-width: 901px)').matches;

  const setNavOpen = (open) => {
    header.classList.toggle('is-nav-open', open);
    if (burger) burger.setAttribute('aria-expanded', String(open));
    if (open) closeSearch();
    if (!open) closeMega(false);
  };

  const openSearch = () => {
    if (!searchPanel) return;
    searchPanel.hidden = false;
    searchToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
    setNavOpen(false);
    closeMega(false);
    window.requestAnimationFrame(() => searchInput?.focus());
  };

  const closeSearch = () => {
    if (!searchPanel) return;
    searchPanel.hidden = true;
    searchToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
  };

  const activateSection = (sectionId) => {
    sectionButtons.forEach((btn) => {
      const active = btn.dataset.section === sectionId;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', String(active));
    });
    panes.forEach((pane) => {
      const active = pane.dataset.section === sectionId;
      pane.classList.toggle('is-active', active);
      pane.hidden = !active;
    });
  };

  const resetDefaultSection = () => {
    const preferred = mega?.dataset.defaultSection || sectionButtons[0]?.dataset.section || 'type';
    activateSection(preferred);
  };

  const openMega = () => {
    if (!mega || !megaPanel || !careToggle) return;
    mega.classList.add('is-open');
    megaPanel.hidden = false;
    careToggle.setAttribute('aria-expanded', 'true');
    careToggle.classList.add('is-open');
    closeSearch();
    resetDefaultSection();
  };

  const closeMega = (restoreFocus) => {
    if (!mega || !megaPanel || !careToggle) return;
    const wasOpen = mega.classList.contains('is-open');
    mega.classList.remove('is-open');
    megaPanel.hidden = true;
    careToggle.setAttribute('aria-expanded', 'false');
    careToggle.classList.remove('is-open');
    if (restoreFocus && wasOpen) careToggle.focus();
  };

  const toggleMega = () => {
    if (!mega) return;
    if (mega.classList.contains('is-open')) closeMega(false);
    else openMega();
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

  let openedByHover = false;

  careToggle?.addEventListener('click', (event) => {
    event.preventDefault();
    // Desktop hover already opened the panel; ignore the trailing click.
    if (isDesktop() && openedByHover && mega?.classList.contains('is-open')) {
      openedByHover = false;
      return;
    }
    openedByHover = false;
    toggleMega();
  });

  sectionButtons.forEach((btn) => {
    btn.addEventListener('mouseenter', () => {
      if (isDesktop()) activateSection(btn.dataset.section);
    });
    btn.addEventListener('focus', () => activateSection(btn.dataset.section));
    btn.addEventListener('click', (event) => {
      event.preventDefault();
      activateSection(btn.dataset.section);
    });
    btn.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      activateSection(btn.dataset.section);
    });
  });

  // Placeholder items must not navigate or scroll.
  megaPanel?.addEventListener('click', (event) => {
    const stub = event.target.closest('.sinko-mega__stub, .sinko-mega__section');
    if (stub) event.preventDefault();
  });

  if (mega && careToggle) {
    let leaveTimer = null;
    const clearLeave = () => {
      if (leaveTimer) {
        window.clearTimeout(leaveTimer);
        leaveTimer = null;
      }
    };

    const scheduleLeave = () => {
      if (!isDesktop()) return;
      clearLeave();
      leaveTimer = window.setTimeout(() => {
        openedByHover = false;
        closeMega(false);
      }, 160);
    };

    const hoverOpen = () => {
      if (!isDesktop()) return;
      clearLeave();
      openMega();
      openedByHover = true;
    };

    // Open when pointer enters the nav label; keep open across label → panel.
    careToggle.addEventListener('mouseenter', hoverOpen);
    mega.addEventListener('mouseenter', () => {
      if (!isDesktop()) return;
      clearLeave();
    });
    megaPanel?.addEventListener('mouseenter', () => {
      if (!isDesktop()) return;
      clearLeave();
      openedByHover = false;
    });
    mega.addEventListener('mouseleave', scheduleLeave);
  }

  document.addEventListener('click', (event) => {
    if (!mega?.classList.contains('is-open')) return;
    if (mega.contains(event.target)) return;
    closeMega(false);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (mega?.classList.contains('is-open')) {
      closeMega(true);
      return;
    }
    closeSearch();
    setNavOpen(false);
  });

  nav?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      setNavOpen(false);
      closeMega(false);
    });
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
