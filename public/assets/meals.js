(() => {
  const selects = [...document.querySelectorAll('[name^="flight_meals["]')];
  if (!selects.length)
    return;
  const section = document.querySelector('.meal-checkout'),
    total = document.createElement('p');
  total.className = 'meal-selection-total';
  section.append(total);
  function update() {
    const amount = selects.reduce((sum, s) => sum + Number(s.selectedOptions[0]?.dataset.mealPrice || 0), 0);
    total.textContent = (document.documentElement.lang === 'en' ? 'Selected meals: '
      : 'إجمالي الوجبات المختارة: ') + amount.toFixed(2) + (document.documentElement.lang === 'en' ? ' SAR'
      : ' ر.س');
  }
  selects.forEach(s => s.addEventListener('change', update));
  update();
})();
