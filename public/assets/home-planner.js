(() => {
  'use strict';

  const form = document.querySelector('[data-trip-planner]');
  if (form) {
    const cards = [...document.querySelectorAll('[data-planner-route]')],
      empty = document.querySelector('[data-planner-empty]'),
      summary = document.querySelector('[data-planner-summary]');
    function apply() {
      const origin = form.elements.origin.value,
        budget = form.elements.budget.value.trim();
      let count = 0;
      cards.forEach(card => {
        const visible = (!origin || card.dataset.origin === origin) && (budget === ''
          || Number(card.dataset.price) <= Number(budget));
        card.hidden = !visible;
        if (visible)
          count++;
      });
      empty.hidden = count > 0;
      summary.textContent = summary.dataset.template.replace('{count}', count);
    }
    form.addEventListener('submit', event => {
      event.preventDefault();
      if (form.reportValidity())
        apply();
    });
    document.querySelector('[data-planner-reset]').addEventListener('click', () => {
      form.reset();
      apply();
    });
  }
  const checks = [...document.querySelectorAll('[data-ready-item]')],
    count = document.querySelector('[data-ready-count]'),
    progress = document.querySelector('[data-ready-progress]');
  function update() {
    const done = checks.filter(check => check.checked).length;
    if (count)
      count.textContent = done + ' / ' + checks.length;
    if (progress)
      progress.value = done;
  }
  checks.forEach(check => check.addEventListener('change', update));
  update();
})();
