(() => {
  'use strict';

  document.querySelectorAll('[data-edit-flight-search]').forEach(button => button.addEventListener('click',
    () => {
    const form = document.getElementById('flight-route-form');
    if (!form)
      return;
    form.scrollIntoView({
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
      block: 'start'
    });
    const input = form.querySelector('input[name="date"]') || form.querySelector('input:not([type="hidden"])');
    if (input)
      input.focus({
      preventScroll: true
    });
  }));
  document.querySelectorAll('[data-empty-reset]').forEach(button => button.addEventListener('click', () => {
    document.querySelector('[data-reset-filters]')?.click();
  }));
})();
