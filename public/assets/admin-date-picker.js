(() => {
  'use strict';

  let calendarId = 0;
  const isEnglish = document.documentElement.lang === 'en';
  const weekdays = isEnglish ? ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
    : ['أحد', 'إثن', 'ثلا', 'أرب', 'خمي', 'جمع', 'سبت'];
  const monthFormat = new Intl.DateTimeFormat(isEnglish ? 'en-US' : 'ar-SA-u-ca-gregory-nu-latn', {
    month: 'long',
    year: 'numeric'
  });
  const monthOnlyFormat = new Intl.DateTimeFormat(isEnglish ? 'en-US' : 'ar-SA-u-ca-gregory-nu-latn', {
    month: 'long'
  });
  const dateFormat = new Intl.DateTimeFormat('en-US-u-ca-gregory-nu-latn', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  });
  function isoDate(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2,
      '0')}-${String(date.getDate()).padStart(2, '0')}`;
  }
  function dateFromIso(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value || ''))
      return null;
    const [year, month, day] = value.split('-').map(Number);
    return new Date(year, month - 1, day);
  }
  function enhanceMonth(input) {
    if (!(input instanceof HTMLInputElement) || input.type !== 'month' || input.dataset.adminMonthReady === '1')
      return;
    input.dataset.adminMonthReady = '1';
    const fallbackLabel = isEnglish ? 'Select month' : 'اختر الشهر';
    const label = input.labels && input.labels.length ? input.labels[0].innerText.trim() || fallbackLabel
      : fallbackLabel;
    const wrapper = document.createElement('div');
    wrapper.className = 'admin-month-picker';
    wrapper.dataset.disabled = input.disabled ? 'true' : 'false';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'admin-month-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-label', label);
    if (input.required)
      trigger.setAttribute('aria-required', 'true');
    trigger.disabled = input.disabled;
    const value = document.createElement('span');
    value.className = 'admin-month-value';
    const icon = document.createElement('span');
    icon.className = 'admin-month-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = ("<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" "
      + "stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\">"
      + "<rect x=\"4\" y=\"5\" width=\"16\" height=\"16\" rx=\"2\"/><path d=\"M8 "
      + "3v4m8-4v4M4 10h16\"/></svg>");
    trigger.append(value, icon);
    const panel = document.createElement('div');
    panel.className = 'admin-month-panel';
    panel.id = 'admin-month-panel-' + ++calendarId;
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', isEnglish ? 'Choose ' + label : 'اختيار ' + label);
    trigger.setAttribute('aria-controls', panel.id);
    const header = document.createElement('div');
    header.className = 'admin-month-panel-header';
    const previous = document.createElement('button');
    previous.type = 'button';
    previous.className = 'admin-month-nav';
    previous.setAttribute('aria-label', isEnglish ? 'Previous year' : 'السنة السابقة');
    previous.textContent = '‹';
    const yearTitle = document.createElement('strong');
    yearTitle.className = 'admin-month-year';
    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'admin-month-nav';
    next.setAttribute('aria-label', isEnglish ? 'Next year' : 'السنة التالية');
    next.textContent = '›';
    header.append(previous, yearTitle, next);
    const grid = document.createElement('div');
    grid.className = 'admin-month-grid';
    grid.setAttribute('role', 'grid');
    const clear = document.createElement('button');
    clear.type = 'button';
    clear.className = 'admin-month-clear';
    clear.textContent = isEnglish ? 'Clear month' : 'مسح الشهر';
    clear.hidden = input.required;
    panel.append(header, grid, clear);
    panel.addEventListener('click', event => {
      if (event.target.closest('button')) {
        event.preventDefault();
        event.stopPropagation();
      }
    });
    wrapper.append(trigger, panel);
    input.classList.add('admin-month-native');
    input.setAttribute('aria-hidden', 'true');
    input.tabIndex = -1;
    input.insertAdjacentElement('afterend', wrapper);
    let viewYear = /^\d{4}-\d{2}$/.test(input.value) ? Number(input.value.slice(0, 4))
      : new Date().getFullYear();
    function syncValue() {
      const match = /^(\d{4})-(\d{2})$/.exec(input.value || '');
      value.textContent = match ? monthOnlyFormat.format(new Date(Number(match[1]), Number(match[2]) - 1, 1))
        + ' ' + match[1] : fallbackLabel;
      trigger.title = match ? value.textContent : label;
      trigger.disabled = input.disabled;
      wrapper.dataset.disabled = input.disabled ? 'true' : 'false';
      if (match)
        viewYear = Number(match[1]);
    }
    function close() {
      panel.hidden = true;
      wrapper.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }
    function render() {
      yearTitle.textContent = String(viewYear);
      grid.replaceChildren();
      const current = new Date();
      const currentKey = current.getFullYear() + '-' + String(current.getMonth() + 1).padStart(2, '0');
      for (let month = 0; month < 12; month++) {
        const key = viewYear + '-' + String(month + 1).padStart(2, '0');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'admin-month-option';
        button.textContent = monthOnlyFormat.format(new Date(viewYear, month, 1));
        button.setAttribute('role', 'gridcell');
        button.setAttribute('aria-label', button.textContent + ' ' + viewYear);
        if (key === input.value) {
          button.classList.add('is-selected');
          button.setAttribute('aria-pressed', 'true');
        } else button.setAttribute('aria-pressed', 'false');
        if (key === currentKey)
          button.classList.add('is-current');
        button.disabled = input.min && key < input.min || input.max && key > input.max;
        button.addEventListener('click', () => {
          input.value = key;
          input.dispatchEvent(new Event('input', {
            bubbles: true
          }));
          input.dispatchEvent(new Event('change', {
            bubbles: true
          }));
          syncValue();
          close();
          trigger.focus();
        });
        grid.append(button);
      }
    }
    function open() {
      if (input.disabled)
        return;
      const match = /^(\d{4})-(\d{2})$/.exec(input.value || '');
      viewYear = match ? Number(match[1]) : new Date().getFullYear();
      render();
      panel.hidden = false;
      wrapper.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      panel.querySelector('.is-selected:not(:disabled)')?.focus();
    }
    trigger.addEventListener('click', event => {
      event.preventDefault();
      event.stopPropagation();
      panel.hidden ? open() : close();
    });
    trigger.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        open();
      }
    });
    previous.addEventListener('click', () => {
      viewYear--;
      render();
    });
    next.addEventListener('click', () => {
      viewYear++;
      render();
    });
    clear.addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('input', {
        bubbles: true
      }));
      input.dispatchEvent(new Event('change', {
        bubbles: true
      }));
      syncValue();
      close();
      trigger.focus();
    });
    input.addEventListener('change', syncValue);
    input.addEventListener('wijha:sync-month-picker', syncValue);
    input.addEventListener('invalid', event => {
      event.preventDefault();
      open();
      trigger.focus();
    });
    input.form?.addEventListener('reset', () => setTimeout(syncValue, 0));
    document.addEventListener('pointerdown', event => {
      if (!wrapper.contains(event.target))
        close();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !panel.hidden) {
        close();
        trigger.focus();
      }
    });
    syncValue();
  }
  function enhance(input) {
    if (!(input instanceof HTMLInputElement) || input.type !== 'date' || input.dataset.adminDateReady === '1')
      return;
    input.dataset.adminDateReady = '1';
    const fallbackLabel = isEnglish ? 'Select date' : 'اختر التاريخ';
    const label = input.labels && input.labels.length ? input.labels[0].innerText.trim() || fallbackLabel
      : fallbackLabel;
    const wrapper = document.createElement('div');
    wrapper.className = 'admin-date-picker';
    wrapper.dataset.disabled = input.disabled || input.readOnly ? 'true' : 'false';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'admin-date-trigger';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-label', label);
    if (input.required)
      trigger.setAttribute('aria-required', 'true');
    trigger.disabled = input.disabled || input.readOnly;
    const value = document.createElement('span');
    value.className = 'admin-date-value';
    const icon = document.createElement('span');
    icon.className = 'admin-date-icon';
    icon.setAttribute('aria-hidden', 'true');
    trigger.append(value, icon);
    const panel = document.createElement('div');
    panel.className = 'admin-date-panel';
    panel.id = `admin-date-panel-${++calendarId}`;
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', isEnglish ? `Choose ${label}` : `اختيار ${label}`);
    trigger.setAttribute('aria-controls', panel.id);
    const header = document.createElement('div');
    header.className = 'admin-date-panel-header';
    const previous = document.createElement('button');
    previous.type = 'button';
    previous.className = 'admin-date-nav';
    previous.setAttribute('aria-label', isEnglish ? 'Previous month' : 'الشهر السابق');
    previous.textContent = '‹';
    const monthTitle = document.createElement('strong');
    monthTitle.className = 'admin-date-month';
    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'admin-date-nav';
    next.setAttribute('aria-label', isEnglish ? 'Next month' : 'الشهر التالي');
    next.textContent = '›';
    header.append(previous, monthTitle, next);
    const weekdayRow = document.createElement('div');
    weekdayRow.className = 'admin-date-weekdays';
    weekdayRow.setAttribute('aria-hidden', 'true');
    weekdays.forEach(day => {
      const cell = document.createElement('span');
      cell.textContent = day;
      weekdayRow.append(cell);
    });
    const grid = document.createElement('div');
    grid.className = 'admin-date-days';
    grid.setAttribute('role', 'grid');
    const clear = document.createElement('button');
    clear.type = 'button';
    clear.className = 'admin-date-clear';
    clear.textContent = isEnglish ? 'Clear date' : 'مسح التاريخ';
    clear.hidden = input.required;
    panel.append(header, weekdayRow, grid, clear);
    panel.addEventListener('click', event => {
      if (event.target.closest('button')) {
        event.preventDefault();
        event.stopPropagation();
      }
    });
    wrapper.append(trigger, panel);
    input.classList.add('admin-date-native');
    input.setAttribute('aria-hidden', 'true');
    input.tabIndex = -1;
    input.insertAdjacentElement('afterend', wrapper);
    let view = dateFromIso(input.value) || new Date();
    view = new Date(view.getFullYear(), view.getMonth(), 1);
    function syncValue() {
      const selected = dateFromIso(input.value);
      value.textContent = selected ? dateFormat.format(selected) : isEnglish ? 'Select date' : 'اختر التاريخ';
      trigger.title = selected ? dateFormat.format(selected) : label;
      trigger.disabled = input.disabled || input.readOnly;
      wrapper.dataset.disabled = input.disabled || input.readOnly ? 'true' : 'false';
      if (selected)
        view = new Date(selected.getFullYear(), selected.getMonth(), 1);
    }
    function close() {
      panel.hidden = true;
      wrapper.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }
    function render() {
      monthTitle.textContent = monthFormat.format(view);
      grid.replaceChildren();
      const first = new Date(view.getFullYear(), view.getMonth(), 1);
      const start = new Date(view.getFullYear(), view.getMonth(), 1 - first.getDay());
      const selectedIso = input.value;
      const todayIso = isoDate(new Date());
      for (let i = 0; i < 42; i++) {
        const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
        const key = isoDate(date);
        const day = document.createElement('button');
        day.type = 'button';
        day.className = 'admin-date-day';
        day.textContent = String(date.getDate());
        day.setAttribute('role', 'gridcell');
        day.setAttribute('aria-label', dateFormat.format(date));
        day.title = dateFormat.format(date);
        const outsideView = date.getMonth() !== view.getMonth() || date.getFullYear() !== view.getFullYear();
        if (outsideView)
          day.classList.add('is-outside');
        if (key === todayIso)
          day.classList.add('is-today');
        if (!outsideView && key === selectedIso) {
          day.classList.add('is-selected');
          day.setAttribute('aria-pressed', 'true');
        } else day.setAttribute('aria-pressed', 'false');
        day.disabled = outsideView || input.min && key < input.min || input.max && key > input.max;
        day.addEventListener('click', () => {
          input.value = key;
          input.dispatchEvent(new Event('input', {
            bubbles: true
          }));
          input.dispatchEvent(new Event('change', {
            bubbles: true
          }));
          syncValue();
          close();
          trigger.focus();
        });
        grid.append(day);
      }
    }
    function open() {
      if (input.disabled || input.readOnly)
        return;
      const selected = dateFromIso(input.value);
      const base = selected || new Date();
      view = new Date(base.getFullYear(), base.getMonth(), 1);
      render();
      panel.hidden = false;
      wrapper.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      panel.querySelector('.is-selected:not(:disabled)')?.focus();
    }
    trigger.addEventListener('click', event => {
      event.preventDefault();
      event.stopPropagation();
      panel.hidden ? open() : close();
    });
    trigger.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        open();
      }
    });
    previous.addEventListener('click', () => {
      view = new Date(view.getFullYear(), view.getMonth() - 1, 1);
      render();
    });
    next.addEventListener('click', () => {
      view = new Date(view.getFullYear(), view.getMonth() + 1, 1);
      render();
    });
    clear.addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('input', {
        bubbles: true
      }));
      input.dispatchEvent(new Event('change', {
        bubbles: true
      }));
      syncValue();
      close();
      trigger.focus();
    });
    input.addEventListener('change', syncValue);
    input.addEventListener('wijha:sync-date-picker', syncValue);
    input.addEventListener('invalid', event => {
      event.preventDefault();
      open();
      trigger.focus();
    });
    input.form?.addEventListener('reset', () => setTimeout(syncValue, 0));
    document.addEventListener('pointerdown', event => {
      if (!wrapper.contains(event.target))
        close();
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !panel.hidden) {
        close();
        trigger.focus();
      }
    });
    syncValue();
  }
  function enhanceAll(root = document) {
    if (root instanceof HTMLInputElement) {
      if (root.type === 'month')
        enhanceMonth(root);else enhance(root);
    }
    root.querySelectorAll?.('input[type="date"]').forEach(enhance);
    root.querySelectorAll?.('input[type="month"]').forEach(enhanceMonth);
  }
  enhanceAll();
  new MutationObserver(mutations => {
    mutations.forEach(mutation => mutation.addedNodes.forEach(node => {
      if (node.nodeType === Node.ELEMENT_NODE)
        enhanceAll(node);
    }));
  }).observe(document.body, {
    childList: true,
    subtree: true
  });
})();
