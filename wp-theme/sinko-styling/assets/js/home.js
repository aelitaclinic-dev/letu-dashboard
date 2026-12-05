(() => {
  const initHeroSlider = () => {
    const root = document.getElementById('sinko-hero-slider');
    if (!root) return;

    const slides = Array.from(root.querySelectorAll('.hero-slide'));
    const thumbs = Array.from(root.querySelectorAll('.hero-thumb'));
    if (!slides.length || !thumbs.length) return;

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let index = Math.max(0, slides.findIndex((s) => s.classList.contains('is-active')));
    let touchX = null;

    const goTo = (next) => {
      const total = slides.length;
      const target = ((next % total) + total) % total;
      if (target === index) return;
      index = target;

      slides.forEach((slide, i) => {
        const active = i === index;
        slide.classList.toggle('is-active', active);
        slide.hidden = !active;
        slide.setAttribute('aria-hidden', String(!active));
      });

      thumbs.forEach((thumb, i) => {
        const active = i === index;
        thumb.classList.toggle('is-active', active);
        thumb.setAttribute('aria-selected', String(active));
      });
    };

    thumbs.forEach((thumb) => {
      thumb.addEventListener('click', () => {
        const i = Number(thumb.dataset.slideIndex);
        if (!Number.isNaN(i)) goTo(i);
      });
    });

    root.addEventListener(
      'touchstart',
      (event) => {
        if (!event.changedTouches?.[0]) return;
        touchX = event.changedTouches[0].clientX;
      },
      { passive: true }
    );

    root.addEventListener(
      'touchend',
      (event) => {
        if (touchX === null || !event.changedTouches?.[0]) return;
        const dx = event.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) < 40) return;
        goTo(index + (dx < 0 ? 1 : -1));
      },
      { passive: true }
    );

    if (reduceMotion) {
      root.classList.add('is-reduced-motion');
    }
  };

  const initColorMiniSlider = () => {
    const root = document.getElementById('color-mini-slider');
    if (!root) return;
    const viewport = root.querySelector('.color-teaser__viewport');
    const track = root.querySelector('.color-teaser__track');
    const cards = Array.from(root.querySelectorAll('.color-teaser__card'));
    const prev = root.querySelector('[data-color-prev]');
    const next = root.querySelector('[data-color-next]');
    if (!viewport || !track || cards.length < 4 || !prev || !next) return;

    let index = 0;
    let timer = null;
    const visible = () => (window.innerWidth <= 900 ? 1 : 3);
    const maxIndex = () => Math.max(0, cards.length - visible());

    const syncPortraitHeights = () => {
      const portraits = Array.from(root.querySelectorAll('.color-teaser__card--portrait'));
      if (window.innerWidth <= 900) {
        portraits.forEach((portrait) => {
          portrait.style.height = '';
        });
        return;
      }
      // Match every portrait to the tallest product card so bottoms stay flush.
      let maxH = 0;
      cards.forEach((card) => {
        if (card.classList.contains('color-teaser__card--portrait')) return;
        card.style.height = '';
        maxH = Math.max(maxH, card.getBoundingClientRect().height);
      });
      portraits.forEach((portrait) => {
        if (maxH > 0) {
          portrait.style.height = `${Math.round(maxH)}px`;
        }
      });
    };

    const render = () => {
      syncPortraitHeights();
      const cardWidth = cards[0].getBoundingClientRect().width;
      const gap = 14;
      track.style.transform = `translateX(${-(cardWidth + gap) * index}px)`;
    };

    const go = (nextIndex) => {
      const max = maxIndex();
      index = nextIndex;
      if (index < 0) index = max;
      if (index > max) index = 0;
      render();
    };

    const startAuto = () => {
      if (timer) clearInterval(timer);
      timer = setInterval(() => go(index + 1), 4000);
    };

    prev.addEventListener('click', () => go(index - 1));
    next.addEventListener('click', () => go(index + 1));
    window.addEventListener('resize', () => {
      if (index > maxIndex()) index = maxIndex();
      render();
    });
    root.addEventListener('mouseenter', () => timer && clearInterval(timer));
    root.addEventListener('mouseleave', startAuto);

    if (document.fonts?.ready) {
      document.fonts.ready.then(() => render());
    }
    window.addEventListener('load', () => render());
    render();
    startAuto();
  };

  initHeroSlider();
  initColorMiniSlider();
})();
