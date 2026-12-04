(() => {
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
})();
