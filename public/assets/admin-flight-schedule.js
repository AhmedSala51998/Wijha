(() => {
  const init = () => {
    const type = document.querySelector('[data-flight-schedule-type]');
    if (!type) return;

    const sync = () => {
      document.querySelectorAll('[data-flight-schedule-panel]').forEach(panel => {
        const active = panel.dataset.flightSchedulePanel === type.value;
        panel.hidden = !active;
        panel.querySelectorAll('input').forEach(input => {
          input.disabled = !active;
          if (['schedule_date', 'schedule_start_date', 'schedule_end_date'].includes(input.name)) {
            input.required = active;
          }
        });
      });
    };

    type.addEventListener('change', sync);
    sync();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
