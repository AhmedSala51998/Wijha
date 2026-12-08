(() => {
  const form = document.querySelector('.reset-resend');
  if (!form)
    return;
  const button = form.querySelector('button'),
    timer = form.querySelector('.reset-countdown');
  const readyAt = Number(form.dataset.readyAt) * 1000;
  function update() {
    const left = Math.max(0, Math.ceil((readyAt - Date.now()) / 1000));
    button.disabled = left > 0;
    timer.textContent = left ? `${String(Math.floor(left / 60)).padStart(2,
      '0')}:${String(left % 60).padStart(2, '0')}` : '';
    if (!left)
      clearInterval(interval);
  }
  const interval = setInterval(update, 1000);
  update();
  form.addEventListener('submit', () => {
    button.disabled = true;
  });
})();
