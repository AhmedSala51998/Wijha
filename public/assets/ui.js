(() => {
  const p = new URLSearchParams(location.search),
    page = location.pathname.split('/').filter(Boolean).pop() || 'home',
    kind = p.get('kind');
  let match = page === 'home' ? '?' : page === 'search' && kind === 'hotel' ? 'kind=hotel' : page === 'search'
    && kind === 'flight' ? 'kind=flight' : page === 'my' ? '/my' : page === 'account' ? '/account'
    : null;
  if (!match)
    return;
  for (const link of document.querySelectorAll('.nav nav a')) {
    const href = link.getAttribute('href') || '';
    if (match === '?' ? href.endsWith('/') : href.includes(match)) {
      link.setAttribute('aria-current', 'page');
      break;
    }
  }
})();

// Shared notifications and browser-independent field validation.
(() => {
  const en = document.documentElement.lang === 'en';
  const translate = value => window.wijhaTranslateText?.(String(value)) ?? String(value);
  const host = document.createElement('div');
  host.className = 'wijha-notifications';
  host.setAttribute('aria-live', 'polite');
  document.body.append(host);
  window.wijhaNotify = (message, type = 'error') => {
    const text = translate(message);
    if (!text.trim())
      return;
    const existing = [...host.children].find(el => el.dataset.message === text);
    if (existing)
      return;
    const success = type === 'success',
      duration = success ? 7000 : 12000;
    const item = document.createElement('div');
    item.className = 'wijha-toast ' + (success ? 'is-success' : 'is-error');
    item.dataset.message = text;
    item.setAttribute('role', success ? 'status' : 'alert');
    item.setAttribute('aria-atomic', 'true');
    item.style.setProperty('--toast-duration', duration + 'ms');
    const icon = document.createElement('span');
    icon.className = 'wijha-toast-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = success ? ("<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" "
      + "stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\">"
      + "<path d=\"m6 12 4 4 8-8\"/></svg>")
        : ("<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" "
      + "stroke-width=\"1.8\" stroke-linecap=\"round\"><circle cx=\"12\" cy=\"12\" "
      + "r=\"8\"/><path d=\"M12 8v5m0 3h.01\"/></svg>");
    const content = document.createElement('div');
    content.className = 'wijha-toast-content';
    const title = document.createElement('strong');
    title.textContent = success ? en ? 'Completed successfully' : 'تمت العملية بنجاح' : en
      ? 'Something needs attention' : 'تنبيه';
    const label = document.createElement('p');
    label.className = 'wijha-toast-message';
    label.textContent = text;
    content.append(title, label);
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'wijha-toast-close';
    close.innerHTML = ("<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" "
      + "stroke-width=\"1.8\" stroke-linecap=\"round\"><path d=\"m7 7 10 10M17 7 7 "
      + "17\"/></svg>");
    close.setAttribute('aria-label', en ? 'Dismiss notification' : 'إغلاق الرسالة');
    const progress = document.createElement('span');
    progress.className = 'wijha-toast-progress';
    progress.setAttribute('aria-hidden', 'true');
    let timer,
      remaining = duration,
      started = 0,
      removed = false;
    const dismiss = () => {
      if (removed)
        return;
      removed = true;
      clearTimeout(timer);
      item.classList.add('is-leaving');
      setTimeout(() => item.remove(), 180);
    };
    const resume = () => {
      if (removed || item.matches(':hover') || item.contains(document.activeElement))
        return;
      started = performance.now();
      item.classList.remove('is-paused');
      timer = setTimeout(dismiss, remaining);
    };
    const pause = () => {
      clearTimeout(timer);
      if (started)
        remaining = Math.max(0, remaining - (performance.now() - started));
      started = 0;
      item.classList.add('is-paused');
    };
    item.addEventListener('mouseenter', pause);
    item.addEventListener('mouseleave', resume);
    item.addEventListener('focusin', pause);
    item.addEventListener('focusout', () => queueMicrotask(resume));
    close.onclick = dismiss;
    item.append(icon, content, close, progress);
    host.append(item);
    resume();
  };
  window.alert = message => window.wijhaNotify(message, 'error');
  function validationMessage(field) {
    const name = (field.labels?.[0]?.childNodes[0]?.textContent || field.getAttribute('aria-label')
      || '').trim();
    let message;
    if (field.validity.valueMissing)
      message = en ? 'Please fill in this required field.'
        : 'من فضلك أكمل هذا الحقل المطلوب.';else if (field.validity.typeMismatch)
      message = en ? 'Please enter a valid value.'
        : 'من فضلك أدخل قيمة صحيحة.';else if (field.validity.rangeUnderflow || field.validity.rangeOverflow)
      message = en ? 'The value is outside the allowed range.'
        : 'القيمة خارج النطاق المسموح.';else if (field.validity.tooShort)
      message = en ? 'The entered value is too short.'
        : 'القيمة المدخلة أقصر من المطلوب.';else if (field.validity.patternMismatch)
      message = en ? 'Please use the required format.' : 'من فضلك استخدم الصيغة المطلوبة.';else message = en
        ? 'Please check this field.' : 'من فضلك راجع هذا الحقل.';
    return name ? name + ': ' + message : message;
  }
  document.addEventListener('invalid', event => event.preventDefault(), true);
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.noValidate && form.dataset.wijhaValidate !== '1'
      || event.submitter?.formNoValidate)
      return;
    const field = [...form.elements].find(el => el.willValidate && !el.validity.valid);
    if (field) {
      event.preventDefault();
      event.stopImmediatePropagation();
      field.setAttribute('aria-invalid', 'true');
      window.wijhaNotify(validationMessage(field));
      field.focus();
    }
  }, true);
  function bind(form) {
    if (form.dataset.wijhaValidation)
      return;
    form.dataset.wijhaValidation = '1';
    if (!form.noValidate) {
      form.dataset.wijhaValidate = '1';
      form.noValidate = true;
    }
  }
  // novalidate suppresses native bubbles; our submit handler retains all validity constraints.
  document.querySelectorAll('form').forEach(bind);
  new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(node => {
    if (node.nodeType !== 1)
      return;
    if (node.matches('form'))
      bind(node);
    node.querySelectorAll('form').forEach(bind);
  }))).observe(document.body, {
    childList: true,
    subtree: true
  });
  document.addEventListener('input', event => event.target.removeAttribute?.('aria-invalid'));
  document.querySelectorAll('.error,[data-notification],.admin-notification').forEach(el => {
    window.wijhaNotify(el.textContent, el.dataset.type || 'error');
    el.hidden = true;
  });
})();
