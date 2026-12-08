(() => {
  document.querySelectorAll('[data-seat-stage]').forEach(stage => {
    const selects = [...stage.querySelectorAll('select')],
      seats = [...stage.querySelectorAll('[data-seat-code]')];
    let active = selects[0];
    function sync() {
      const values = new Set(selects.map(s => s.value).filter(Boolean));
      for (const seat of seats) {
        const chosen = values.has(seat.dataset.seatCode);
        seat.classList.toggle('selected', chosen);
        seat.setAttribute('aria-pressed', String(chosen));
      }
      selects.forEach(s => s.closest('label').classList.toggle('seat-active-traveler', s === active));
    }
    for (const select of selects) {
      select.addEventListener('focus', () => {
        active = select;
        sync();
      });
      select.addEventListener('change', () => {
        if (selects.some(other => other !== select && other.value && other.value === select.value)) {
          select.value = '';
          window.wijhaNotify?.(
            document.documentElement.lang === 'en' ? 'That seat is already selected for another traveler.'
              : 'المقعد مختار لمسافر آخر.',
            'error'
          );
        }
        sync();
      });
    }
    for (const seat of seats)
      seat.addEventListener('click', () => {
      if (!active || seat.disabled)
        return;
      if (selects.some(s => s !== active && s.value === seat.dataset.seatCode)) {
        window.wijhaNotify?.(
          document.documentElement.lang === 'en' ? 'Choose a different seat.' : 'اختر مقعدًا مختلفًا.',
          'error'
        );
        return;
      }
      active.value = seat.dataset.seatCode;
      sync();
    });
    sync();
  });
})();
