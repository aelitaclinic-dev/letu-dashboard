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

  const isDesktop = () => window.matchMedia('(min-width: 901px)').matches;

  const megaRoots = Array.from(header.querySelectorAll('.sinko-mega'));
  const controllers = [];

  const closeAllMegas = (except, restoreFocus) => {
    controllers.forEach((ctrl) => {
      if (except && ctrl.root === except) return;
      ctrl.close(restoreFocus && !except);
    });
  };

  const setNavOpen = (open) => {
    header.classList.toggle('is-nav-open', open);
    if (burger) burger.setAttribute('aria-expanded', String(open));
    if (open) closeSearch();
    if (!open) closeAllMegas(null, false);
  };

  const openSearch = () => {
    if (!searchPanel) return;
    searchPanel.hidden = false;
    searchToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
    setNavOpen(false);
    closeAllMegas(null, false);
    window.requestAnimationFrame(() => searchInput?.focus());
  };

  const closeSearch = () => {
    if (!searchPanel) return;
    searchPanel.hidden = true;
    searchToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
  };

  const bindMega = (root) => {
    const toggle = root.querySelector('.sinko-mega__toggle');
    const panel = root.querySelector('.sinko-mega__panel');
    const sectionButtons = Array.from(root.querySelectorAll('.sinko-mega__section'));
    const panes = Array.from(root.querySelectorAll('.sinko-mega__pane'));
    if (!toggle || !panel) return null;

    let openedByHover = false;
    let leaveTimer = null;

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
      const preferred = root.dataset.defaultSection || sectionButtons[0]?.dataset.section;
      if (preferred) activateSection(preferred);
    };

    const clearLeave = () => {
      if (leaveTimer) {
        window.clearTimeout(leaveTimer);
        leaveTimer = null;
      }
    };

    const close = (restoreFocus) => {
      const wasOpen = root.classList.contains('is-open');
      clearLeave();
      root.classList.remove('is-open');
      panel.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      toggle.classList.remove('is-open');
      openedByHover = false;
      if (restoreFocus && wasOpen) toggle.focus();
    };

    const open = () => {
      closeAllMegas(root, false);
      root.classList.add('is-open');
      panel.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      toggle.classList.add('is-open');
      closeSearch();
      resetDefaultSection();
    };

    const toggleOpen = () => {
      if (root.classList.contains('is-open')) close(false);
      else open();
    };

    const scheduleLeave = () => {
      if (!isDesktop()) return;
      clearLeave();
      leaveTimer = window.setTimeout(() => {
        openedByHover = false;
        close(false);
      }, 180);
    };

    const hoverOpen = () => {
      if (!isDesktop()) return;
      clearLeave();
      open();
      openedByHover = true;
    };

    toggle.addEventListener('click', (event) => {
      event.preventDefault();
      if (isDesktop() && openedByHover && root.classList.contains('is-open')) {
        openedByHover = false;
        return;
      }
      openedByHover = false;
      toggleOpen();
    });

    toggle.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      toggleOpen();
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

    panel.addEventListener('click', (event) => {
      const stub = event.target.closest('.sinko-mega__stub, .sinko-mega__section');
      if (stub) event.preventDefault();
    });

    toggle.addEventListener('mouseenter', hoverOpen);
    root.addEventListener('mouseenter', () => {
      if (!isDesktop()) return;
      clearLeave();
    });
    panel.addEventListener('mouseenter', () => {
      if (!isDesktop()) return;
      clearLeave();
      openedByHover = false;
    });
    root.addEventListener('mouseleave', scheduleLeave);

    return { root, toggle, panel, open, close, isOpen: () => root.classList.contains('is-open') };
  };

  megaRoots.forEach((root) => {
    const ctrl = bindMega(root);
    if (ctrl) controllers.push(ctrl);
  });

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

  document.addEventListener('click', (event) => {
    const openCtrl = controllers.find((c) => c.isOpen());
    if (!openCtrl) return;
    if (openCtrl.root.contains(event.target)) return;
    openCtrl.close(false);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openCtrl = controllers.find((c) => c.isOpen());
    if (openCtrl) {
      openCtrl.close(true);
      return;
    }
    closeSearch();
    setNavOpen(false);
  });

  nav?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => {
      setNavOpen(false);
      closeAllMegas(null, false);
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
