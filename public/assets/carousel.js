(() => {
  const hero = document.querySelector('.hero-carousel');
  if (!hero)
    return;
  const slides = [...hero.querySelectorAll('.hero-slide')],
    dots = [...hero.querySelectorAll('.hero-dot')];
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  let active = 0,
    timer,
    paused = false;
  function show(index) {
    active = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const on = i === active;
      slide.classList.toggle('is-active', on);
      slide.setAttribute('aria-hidden', String(!on));
      slide.querySelectorAll('a').forEach(link => link.tabIndex = on ? 0 : -1);
    });
    dots.forEach((dot, i) => {
      const on = i === active;
      dot.classList.toggle('is-active', on);
      dot.setAttribute('aria-current', String(on));
    });
    const counter = hero.querySelector('.hero-counter');
    if (counter)
      counter.textContent = active + 1 + ' / ' + slides.length;
  }
  function stop() {
    window.clearInterval(timer);
    timer = undefined;
  }
  function start() {
    stop();
    if (paused || reduced.matches || document.hidden || hero.matches(':hover')
      || hero.contains(document.activeElement))
      return;
    timer = window.setInterval(() => show(active + 1), 6500);
  }
  hero.querySelectorAll('[data-direction]').forEach(button => button.addEventListener('click', () => {
    show(active + (button.dataset.direction === 'next' ? 1 : -1));
    start();
  }));
  dots.forEach(dot => dot.addEventListener('click', () => {
    show(Number(dot.dataset.slide));
    start();
  }));
  hero.addEventListener('mouseenter', stop);
  hero.addEventListener('mouseleave', start);
  hero.addEventListener('focusin', stop);
  hero.addEventListener('focusout', event => {
    if (!hero.contains(event.relatedTarget))
      start();
  });
  document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());
  reduced.addEventListener('change', start);
  const pause = hero.querySelector('.hero-pause');
  pause?.addEventListener('click', () => {
    paused = !paused;
    pause.classList.toggle('is-paused', paused);
    pause.setAttribute('aria-pressed', String(paused));
    pause.setAttribute('aria-label', paused ? 'تشغيل العرض التلقائي' : 'إيقاف العرض التلقائي');
    start();
  });
  let touchX = 0;
  hero.addEventListener('touchstart', e => {
    touchX = e.changedTouches[0].clientX;
  }, {
    passive: true
  });
  hero.addEventListener('touchend', e => {
    const dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 50) {
      show(active + (dx < 0 ? 1 : -1));
      start();
    }
  }, {
    passive: true
  });
  show(0);
  start();
})();
