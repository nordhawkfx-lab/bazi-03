const dsIcon = {
  sun: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>',
  moon: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>'
};

function initDsTheme() {
  const button = document.querySelector('[data-ds-theme]');
  const saved = localStorage.getItem('lp-theme');
  if (saved) document.documentElement.dataset.theme = saved;
  if (!button) return;
  const sync = () => { button.innerHTML = document.documentElement.dataset.theme === 'dark' ? dsIcon.sun : dsIcon.moon; };
  sync();
  button.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('lp-theme', next);
    sync();
  });
}

function initReveal() {
  const items = document.querySelectorAll('[data-reveal]');
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    items.forEach(item => item.classList.add('in-view'));
    return;
  }
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('in-view');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -40px' });
  items.forEach(item => observer.observe(item));
}

function initSectionSpy() {
  const links = [...document.querySelectorAll('.ds-nav a')];
  const sections = links.map(link => document.querySelector(link.getAttribute('href'))).filter(Boolean);
  const observer = new IntersectionObserver(entries => {
    const visible = entries.filter(entry => entry.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
    if (!visible) return;
    links.forEach(link => link.classList.toggle('active', link.getAttribute('href') === `#${visible.target.id}`));
  }, { rootMargin: '-20% 0px -65%', threshold: [0, 0.25, 0.6] });
  sections.forEach(section => observer.observe(section));
}

function initMotionDemo() {
  const stage = document.querySelector('[data-motion-stage]');
  document.querySelector('[data-motion-replay]')?.addEventListener('click', () => {
    if (!stage) return;
    stage.classList.remove('is-running');
    void stage.offsetWidth;
    stage.classList.add('is-running');
  });
  stage?.classList.add('is-running');
}

function initComponentDemos() {
  document.querySelectorAll('.c-toggle').forEach(toggle => {
    toggle.addEventListener('click', () => toggle.setAttribute('aria-checked', String(toggle.getAttribute('aria-checked') !== 'true')));
  });

  document.querySelectorAll('.c-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      tab.parentElement.querySelectorAll('.c-tab').forEach(item => item.setAttribute('aria-selected', String(item === tab)));
    });
  });

  document.querySelectorAll('.c-accordion-button').forEach(button => {
    button.addEventListener('click', () => {
      const item = button.closest('.c-accordion-item');
      item.classList.toggle('open');
      button.setAttribute('aria-expanded', String(item.classList.contains('open')));
    });
  });

  const modal = document.querySelector('[data-ds-modal]');
  const closeModal = () => {
    modal?.classList.remove('open');
    modal?.setAttribute('aria-hidden', 'true');
  };
  document.querySelector('[data-open-modal]')?.addEventListener('click', () => {
    modal?.classList.add('open');
    modal?.setAttribute('aria-hidden', 'false');
    setTimeout(() => modal?.querySelector('button')?.focus(), 20);
  });
  document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', closeModal));
  modal?.addEventListener('click', event => { if (event.target === modal) closeModal(); });

  const toast = document.querySelector('[data-ds-toast]');
  let toastTimer;
  document.querySelector('[data-show-toast]')?.addEventListener('click', () => {
    clearTimeout(toastTimer);
    toast?.classList.add('show');
    toastTimer = setTimeout(() => toast?.classList.remove('show'), 2800);
  });

  document.addEventListener('keydown', event => { if (event.key === 'Escape') closeModal(); });
}

document.addEventListener('DOMContentLoaded', () => {
  initDsTheme();
  initReveal();
  initSectionSpy();
  initMotionDemo();
  initComponentDemos();
});
