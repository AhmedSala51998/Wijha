(() => {
  const form = document.getElementById('payment-form');
  if (!form)
    return;
  const panel = document.getElementById('visa-fields'),
    stage = document.getElementById('card-stage');
  const number = document.getElementById('card-number'),
    name = document.getElementById('card-name'),
    month = document.getElementById('card-month'),
    year = document.getElementById('card-year'),
    cvv = document.getElementById('card-cvv'),
    last4 = document.getElementById('card-last4');
  const digits = value => value.replace(/\D/g, '');
  const fields = [number, name, month, year, cvv];
  function syncMethod() {
    const visa = form.querySelector('input[name="method"]:checked')?.value === 'visa';
    panel.hidden = !visa;
    for (const field of fields) {
      field.disabled = !visa;
      field.required = visa;
    }
    last4.disabled = !visa;
    if (!visa)
      stage.classList.remove('flipped');
  }
  function showNumber() {
    const raw = digits(number.value).slice(0, 16);
    number.value = raw.replace(/(.{4})/g, '$1 ').trim();
    const shown = (raw + '••••••••••••••••').slice(0, 16);
    document.getElementById('preview-number').textContent = shown.replace(/(.{4})/g, '$1 ').trim();
    last4.value = raw.slice(-4);
  }
  function showName() {
    document.getElementById('preview-name').textContent = name.value.trim().slice(0, 28) || 'YOUR NAME';
  }
  function showExpiry() {
    document.getElementById('preview-expiry').textContent = (month.value || 'MM') + '/' + (year.value
      ? year.value.slice(-2) : 'YY');
  }
  function showCvv() {
    cvv.value = digits(cvv.value).slice(0, 3);
    document.getElementById('preview-cvv').textContent = cvv.value || '•••';
  }
  function luhn(value) {
    let sum = 0,
      double = false;
    for (let i = value.length - 1; i >= 0; i--) {
      let digit = Number(value[i]);
      if (double) {
        digit *= 2;
        if (digit > 9)
          digit -= 9;
      }
      sum += digit;
      double = !double;
    }
    return sum % 10 === 0;
  }
  form.querySelectorAll('input[name="method"]').forEach(r => r.addEventListener('change', syncMethod));
  number.addEventListener('input', showNumber);
  name.addEventListener('input', showName);
  month.addEventListener('change', showExpiry);
  year.addEventListener('change', showExpiry);
  cvv.addEventListener('input', showCvv);
  cvv.addEventListener('focus', () => stage.classList.add('flipped'));
  cvv.addEventListener('blur', () => stage.classList.remove('flipped'));
  form.addEventListener('submit', e => {
    if (panel.hidden)
      return;
    const raw = digits(number.value);
    if (raw.length !== 16 || !luhn(raw)) {
      e.preventDefault();
      number.setCustomValidity('أدخل رقم بطاقة اختبار صالحًا.');
      number.reportValidity();
      return;
    }
    number.setCustomValidity('');
    if (cvv.value.length !== 3) {
      e.preventDefault();
      cvv.setCustomValidity('أدخل ٣ أرقام فقط.');
      cvv.reportValidity();
      return;
    }
    cvv.setCustomValidity('');
    last4.value = raw.slice(-4);
  });
  number.addEventListener('input', () => number.setCustomValidity(''));
  cvv.addEventListener('input', () => cvv.setCustomValidity(''));
  syncMethod();
})();
