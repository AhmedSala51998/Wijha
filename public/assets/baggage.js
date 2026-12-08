document.querySelectorAll('.extra-baggage').forEach(section => {
  const fields = [...section.querySelectorAll('[data-baggage-rate]')];
  function update() {
    const extra = fields.reduce(
      (sum, field) => sum + Number(field.value) * Number(field.dataset.baggageRate),
      0
    );
    const format = value => value.toLocaleString(document.documentElement.lang === 'en' ? 'en-US' : 'ar-SA', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }) + (document.documentElement.lang === 'en' ? ' SAR' : ' ر.س');
    section.querySelector('[data-baggage-total]').textContent = format(extra);
    section.querySelector('[data-booking-total]').textContent = format(Number(section.dataset.baseTotal)
      + extra);
  }
  fields.forEach(field => field.addEventListener('change', update));
  update();
});
