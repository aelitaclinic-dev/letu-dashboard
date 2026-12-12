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
        thumb.tabIndex = active ? 0 : -1;
      });
    };

    thumbs.forEach((thumb, thumbIndex) => {
      thumb.tabIndex = thumbIndex === index ? 0 : -1;
      thumb.addEventListener('click', () => {
        const i = Number(thumb.dataset.slideIndex);
        if (!Number.isNaN(i)) goTo(i);
      });
      thumb.addEventListener('keydown', (event) => {
        const key = event.key;
        if (key === 'ArrowRight' || key === 'ArrowDown') {
          event.preventDefault();
          goTo(index + 1);
          thumbs[index]?.focus();
        } else if (key === 'ArrowLeft' || key === 'ArrowUp') {
          event.preventDefault();
          goTo(index - 1);
          thumbs[index]?.focus();
        } else if (key === 'Home') {
          event.preventDefault();
          goTo(0);
          thumbs[index]?.focus();
        } else if (key === 'End') {
          event.preventDefault();
          goTo(slides.length - 1);
          thumbs[index]?.focus();
        } else if (key === 'Enter' || key === ' ') {
          event.preventDefault();
          const i = Number(thumb.dataset.slideIndex);
          if (!Number.isNaN(i)) goTo(i);
        }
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
    const dotsRoot = root.querySelector('[data-color-dots]');
    if (!viewport || !track || cards.length < 2 || !prev || !next) return;

    const AUTO_MS = 4500;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canHover = window.matchMedia('(hover: hover) and (pointer: fine)');

    let index = 0;
    let timer = null;
    let touchX = null;
    let resumeTimer = null;
    const dots = [];

    const isMobile = () => window.innerWidth <= 900;
    const visible = () => (isMobile() ? 1 : 3);
    const maxIndex = () => Math.max(0, cards.length - visible());

    const syncPortraitHeights = () => {
      const portraits = Array.from(root.querySelectorAll('.color-teaser__card--portrait'));
      if (isMobile()) {
        portraits.forEach((portrait) => {
          portrait.style.height = '';
        });
        return;
      }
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

    const stepPx = () => {
      // Prefer viewport width on mobile so one slide == one full step
      // even if a card's getBoundingClientRect is briefly wrong during layout.
      if (isMobile()) {
        const gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 14;
        return viewport.clientWidth + gap;
      }
      const cardWidth = cards[0].getBoundingClientRect().width;
      const gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 14;
      return cardWidth + gap;
    };

    const syncDots = () => {
      if (!dotsRoot) return;
      const mobile = isMobile();
      dotsRoot.hidden = !mobile;
      dotsRoot.setAttribute('aria-hidden', String(!mobile));
      if (!mobile) return;

      // One indicator per real slide (sequential mobile mode).
      while (dots.length < cards.length) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'color-teaser__dot';
        btn.setAttribute('role', 'tab');
        const slideNo = dots.length + 1;
        btn.setAttribute('aria-label', `Слайд ${slideNo}`);
        btn.dataset.slideIndex = String(dots.length);
        btn.addEventListener('click', () => {
          goTo(Number(btn.dataset.slideIndex), { wrap: false });
          restartAuto();
        });
        dotsRoot.appendChild(btn);
        dots.push(btn);
      }
      dots.forEach((dot, i) => {
        const active = i === index;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-selected', String(active));
        dot.tabIndex = active ? 0 : -1;
      });
    };

    const render = () => {
      syncPortraitHeights();
      const max = maxIndex();
      if (index > max) index = max;
      if (index < 0) index = 0;
      track.style.transform = `translateX(${-(stepPx() * index)}px)`;
      syncDots();
      prev.disabled = false;
      next.disabled = false;
    };

    const goTo = (nextIndex, { wrap = true } = {}) => {
      const max = maxIndex();
      if (wrap) {
        let target = nextIndex;
        if (target < 0) target = max;
        if (target > max) target = 0;
        index = target;
      } else {
        index = Math.max(0, Math.min(max, nextIndex));
      }
      render();
    };

    const stopAuto = () => {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
      if (resumeTimer) {
        clearTimeout(resumeTimer);
        resumeTimer = null;
      }
    };

    const startAuto = () => {
      stopAuto();
      if (reduceMotion || cards.length <= 1) return;
      timer = setInterval(() => goTo(index + 1), AUTO_MS);
    };

    const restartAuto = () => {
      stopAuto();
      // Resume the 4.5s interval after a short settle so the next slide
      // still arrives ~AUTO_MS after the gesture (never disable forever).
      resumeTimer = setTimeout(startAuto, 320);
    };

    prev.addEventListener('click', () => {
      goTo(index - 1);
      restartAuto();
    });
    next.addEventListener('click', () => {
      goTo(index + 1);
      restartAuto();
    });

    viewport.addEventListener(
      'touchstart',
      (event) => {
        if (!event.changedTouches?.[0]) return;
        touchX = event.changedTouches[0].clientX;
        stopAuto();
      },
      { passive: true }
    );

    viewport.addEventListener(
      'touchend',
      (event) => {
        if (touchX === null || !event.changedTouches?.[0]) {
          restartAuto();
          return;
        }
        const dx = event.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) >= 40) {
          goTo(index + (dx < 0 ? 1 : -1));
        }
        restartAuto();
      },
      { passive: true }
    );

    viewport.addEventListener(
      'touchcancel',
      () => {
        touchX = null;
        restartAuto();
      },
      { passive: true }
    );

    // Pause on hover only for real pointers — mobile tap must not kill autoplay.
    const onEnter = () => stopAuto();
    const onLeave = () => startAuto();
    const bindHover = () => {
      root.removeEventListener('mouseenter', onEnter);
      root.removeEventListener('mouseleave', onLeave);
      if (canHover.matches) {
        root.addEventListener('mouseenter', onEnter);
        root.addEventListener('mouseleave', onLeave);
      }
    };
    bindHover();
    canHover.addEventListener?.('change', bindHover);

    window.addEventListener('resize', () => {
      if (index > maxIndex()) index = maxIndex();
      render();
    });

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
