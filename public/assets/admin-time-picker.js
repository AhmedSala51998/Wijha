(() => {
  'use strict';

  let pickerId = 0;
  const isEnglish = document.documentElement.lang === 'en';
  const labels = isEnglish ? {
    placeholder: 'Select time',
    title: 'Choose a time',
    hour: 'Hour',
    minute: 'Minute',
    done: 'Apply time',
    clear: 'Clear time'
  } : {
    placeholder: 'اختر الوقت',
    title: 'اختيار الوقت',
    hour: 'الساعة',
    minute: 'الدقيقة',
    done: 'اعتماد الوقت',
    clear: 'مسح الوقت'
  };
  function enhance(input) {
    if (!(input instanceof HTMLInputElement) || input.type !== 'time' || input.dataset.wijhaTimeReady === '1')
      return;
    input.dataset.wijhaTimeReady = '1';
    const sourceLabel = input.labels && input.labels.length ? input.labels[0].innerText.trim() : '';
    const label = sourceLabel || labels.title;
    const wrapper = document.createElement('div');
    wrapper.className = 'admin-time-picker';
    wrapper.dataset.disabled = input.disabled ? 'true' : 'false';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'admin-time-trigger';
    trigger.style.setProperty('display', 'grid', 'important');
    trigger.style.setProperty('grid-template-columns', 'minmax(0, 1fr) 22px', 'important');
    trigger.style.setProperty('align-items', 'center', 'important');
    trigger.style.setProperty('direction', 'ltr', 'important');
    trigger.style.setProperty('padding', '9px 12px', 'important');
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-label', label);
    if (input.required)
      trigger.setAttribute('aria-required', 'true');
    trigger.disabled = input.disabled;
    const value = document.createElement('span');
    value.className = 'admin-time-value';
    value.style.setProperty('grid-column', '1', 'important');
    value.style.setProperty('min-width', '0', 'important');
    value.style.setProperty('text-align', isEnglish ? 'left' : 'right', 'important');
    value.style.setProperty('direction', isEnglish ? 'ltr' : 'rtl', 'important');
    const icon = document.createElement('span');
    icon.className = 'admin-time-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = ("<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" "
      + "stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\">"
      + "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 7v5l3 2\"/></svg>");
    // Keep the icon in the second physical grid column so RTL cannot mirror it.
    for (const [property, value] of Object.entries({
      position: 'static',
      gridColumn: '2',
      gridRow: '1',
      justifySelf: 'end',
      transform: 'none',
      width: '22px',
      height: '22px',
      display: 'grid',
      placeItems: 'center',
      pointerEvents: 'none'
    })) icon.style.setProperty(
      property.replace(/[A-Z]/g, letter => `-${letter.toLowerCase()}`),
      value,
      'important'
    );
    trigger.append(value, icon);
    const panel = document.createElement('div');
    panel.className = 'admin-time-panel';
    panel.id = `wijha-time-panel-${++pickerId}`;
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', `${labels.title}: ${label}`);
    trigger.setAttribute('aria-controls', panel.id);
    const heading = document.createElement('div');
    heading.className = 'admin-time-heading';
    const headingIcon = document.createElement('span');
    headingIcon.className = 'admin-time-heading-icon';
    headingIcon.innerHTML = icon.innerHTML;
    heading.append(headingIcon, document.createTextNode(labels.title));
    const columns = document.createElement('div');
    columns.className = 'admin-time-columns';
    const hourColumn = buildColumn('hour', labels.hour, 24);
    const minuteColumn = buildColumn('minute', labels.minute, 60);
    columns.append(hourColumn.root, minuteColumn.root);
    const footer = document.createElement('div');
    footer.className = 'admin-time-footer';
    const clear = document.createElement('button');
    clear.type = 'button';
    clear.className = 'admin-time-clear';
    clear.textContent = labels.clear;
    clear.hidden = input.required;
    const done = document.createElement('button');
    done.type = 'button';
    done.className = 'admin-time-done';
    done.textContent = labels.done;
    footer.append(clear, done);
    panel.append(heading, columns, footer);
    panel.addEventListener('click', event => {
      if (event.target.closest('button')) {
        event.preventDefault();
        event.stopPropagation();
      }
    });
    wrapper.append(trigger, panel);
    input.classList.add('admin-time-native');
    input.setAttribute('aria-hidden', 'true');
    input.tabIndex = -1;
    input.insertAdjacentElement('afterend', wrapper);
    let draftHour = 0;
    let draftMinute = 0;
    function buildColumn(type, title, count) {
      const root = document.createElement('section');
      root.className = `admin-time-column admin-time-${type}-column`;
      const heading = document.createElement('strong');
      heading.className = 'admin-time-column-title';
      heading.textContent = title;
      const list = document.createElement('div');
      list.className = 'admin-time-option-list';
      list.setAttribute('role', 'listbox');
      list.setAttribute('aria-label', title);
      const buttons = [];
      for (let number = 0; number < count; number++) {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'admin-time-option';
        option.textContent = String(number).padStart(2, '0');
        option.setAttribute('role', 'option');
        option.addEventListener('click', () => {
          if (type === 'hour')
            draftHour = number;else draftMinute = number;
          renderDraft();
        });
        buttons.push(option);
        list.append(option);
      }
      root.append(heading, list);
      return {
        root,
        list,
        buttons,
        type
      };
    }
    function selectedParts() {
      const match = /^(\d{2}):(\d{2})/.exec(input.value || '');
      return match ? [Number(match[1]), Number(match[2])] : null;
    }
    function renderDraft() {
      [hourColumn, minuteColumn].forEach(column => {
        const selected = column.type === 'hour' ? draftHour : draftMinute;
        column.buttons.forEach((button, index) => {
          const active = index === selected;
          button.classList.toggle('is-selected', active);
          button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        const selectedButton = column.buttons[selected];
        if (selectedButton)
          selectedButton.scrollIntoView({
          block: 'nearest'
        });
      });
    }
    function syncValue() {
      const selected = selectedParts();
      value.textContent = selected ? `${String(selected[0]).padStart(2, '0')}:${String(selected[1]).padStart(2,
        '0')}` : labels.placeholder;
      trigger.title = selected ? value.textContent : label;
      trigger.disabled = input.disabled;
      wrapper.dataset.disabled = input.disabled ? 'true' : 'false';
    }
    function close() {
      panel.hidden = true;
      wrapper.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }
    function open() {
      if (input.disabled)
        return;
      const selected = selectedParts();
      const now = new Date();
      draftHour = selected ? selected[0] : now.getHours();
      draftMinute = selected ? selected[1] : now.getMinutes();
      renderDraft();
      panel.hidden = false;
      wrapper.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      hourColumn.buttons[draftHour]?.focus({
        preventScroll: true
      });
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
    done.addEventListener('click', () => {
      input.value = `${String(draftHour).padStart(2, '0')}:${String(draftMinute).padStart(2, '0')}`;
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
    input.addEventListener('wijha:sync-time-picker', syncValue);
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
    if (root instanceof HTMLInputElement)
      enhance(root);
    root.querySelectorAll?.('input[type="time"]').forEach(enhance);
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
