(() => {
  const root = document.querySelector('.sinko-academy');
  if (!root) return;

  const header = document.getElementById('sinko-header');
  const syncHeaderOffset = () => {
    if (!header) return;
    const h = Math.ceil(header.getBoundingClientRect().height);
    document.documentElement.style.setProperty('--sinko-header-current-height', `${h}px`);
  };
  syncHeaderOffset();
  window.addEventListener('scroll', syncHeaderOffset, { passive: true });
  window.addEventListener('resize', syncHeaderOffset);

  root.querySelectorAll('.academy-card__toggle').forEach((button) => {
    button.addEventListener('click', () => {
      const details = document.getElementById(button.getAttribute('aria-controls'));
      if (!details) return;
      const open = details.hasAttribute('hidden');
      details.toggleAttribute('hidden', !open);
      button.setAttribute('aria-expanded', String(open));
      button.textContent = open ? 'Свернуть' : 'Смотреть программу';
      if (open) {
        details.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    });
  });

  const programSelect = document.getElementById('sinko-program');
  const fillProgram = (el) => {
    const program = el.getAttribute('data-program');
    if (program && programSelect) {
      programSelect.value = program;
    }
  };
  root.querySelectorAll('.academy-signup-link, .academy-card__toggle').forEach((el) => {
    el.addEventListener('click', () => fillProgram(el));
  });

  root.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const id = link.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      syncHeaderOffset();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      history.pushState(null, '', id);
    });
  });

  const video = root.querySelector('.academy-video');
  const playBtn = root.querySelector('.academy-video__play');
  const dialog = root.querySelector('.academy-video__dialog');
  const playerHost = root.querySelector('[data-player]');
  if (video && playBtn && dialog && playerHost) {
    const buildEmbed = (url) => {
      if (!url) return '';
      try {
        const u = new URL(url, window.location.origin);
        if (u.hostname.includes('youtu')) {
          let id = u.searchParams.get('v');
          if (!id && u.hostname.includes('youtu.be')) id = u.pathname.slice(1);
          if (!id && u.pathname.includes('/embed/')) id = u.pathname.split('/embed/')[1];
          if (id) {
            return `<iframe src="https://www.youtube.com/embed/${id}?autoplay=1" title="Academy video" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
          }
        }
        if (u.hostname.includes('vimeo.com')) {
          const id = u.pathname.split('/').filter(Boolean).pop();
          if (id) {
            return `<iframe src="https://player.vimeo.com/video/${id}?autoplay=1" title="Academy video" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
          }
        }
        if (/\.(mp4|webm)(\?|$)/i.test(u.pathname)) {
          return `<video src="${url}" controls autoplay playsinline></video>`;
        }
      } catch (e) {
        return '';
      }
      return '';
    };

    playBtn.addEventListener('click', () => {
      const url = video.getAttribute('data-video-url');
      playerHost.innerHTML = buildEmbed(url);
      if (typeof dialog.showModal === 'function') {
        dialog.showModal();
      } else {
        dialog.setAttribute('open', 'open');
      }
    });

    dialog.addEventListener('close', () => {
      playerHost.innerHTML = '';
    });
  }
})();
