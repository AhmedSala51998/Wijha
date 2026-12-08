(() => {
  const form = document.getElementById('reset-code-form');
  if (!form)
    return;
  const boxes = [...form.querySelectorAll('.reset-digit')],
    combined = form.querySelector('#reset-combined-code'),
    error = form.querySelector('.reset-code-error');
  function sync() {
    combined.value = boxes.map(box => box.value).join('');
    if (combined.value.length === 6)
      error.hidden = true;
  }
  function distribute(value, index = 0) {
    const digits = (value.match(/[0-9]/g) || []).slice(0, 6 - index);
    digits.forEach((digit, offset) => {
      boxes[index + offset].value = digit;
    });
    sync();
    boxes[Math.min(index + digits.length, 5)].focus();
  }
  boxes.forEach((box, index) => {
    box.addEventListener('input', () => {
      const digits = box.value.match(/[0-9]/g) || [];
      if (digits.length > 1) {
        distribute(digits.join(''), index);
        return;
      }
      box.value = digits[0] || '';
      sync();
      if (box.value && index < 5)
        boxes[index + 1].focus();
    });
    box.addEventListener('paste', event => {
      const text = event.clipboardData?.getData('text') || '';
      if (!/[0-9]/.test(text))
        return;
      event.preventDefault();
      distribute(text, index);
    });
    box.addEventListener('keydown', event => {
      if (event.key === 'Backspace' && !box.value && index > 0) {
        event.preventDefault();
        boxes[index - 1].value = '';
        boxes[index - 1].focus();
        sync();
      } else if (event.key === 'ArrowLeft' && index > 0) {
        event.preventDefault();
        boxes[index - 1].focus();
      } else if (event.key === 'ArrowRight' && index < 5) {
        event.preventDefault();
        boxes[index + 1].focus();
      }
    });
    box.addEventListener('focus', () => box.select());
  });
  form.addEventListener('submit', event => {
    sync();
    if (!/^[0-9]{6}$/.test(combined.value)) {
      event.preventDefault();
      error.hidden = false;
      (boxes.find(box => !box.value) || boxes[0]).focus();
    }
  });
})();
