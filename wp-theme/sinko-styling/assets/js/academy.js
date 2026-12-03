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
  root.querySelectorAll('.academy-signup-link').forEach((el) => {
    el.addEventListener('click', () => {
      const program = el.getAttribute('data-program');
      if (program && programSelect) {
        programSelect.value = program;
      }
    });
  });

  root.querySelectorAll('.academy-card__toggle').forEach((el) => {
    el.addEventListener('click', () => {
      const program = el.getAttribute('data-program');
      if (program && programSelect) {
        programSelect.value = program;
      }
    });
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
})();
