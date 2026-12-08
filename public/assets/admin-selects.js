(() => {
  'use strict';

  let nextId = 0;
  const en = document.documentElement.lang === 'en';
  const words = en ? {
    choose: 'Choose a value',
    search: 'Search options…',
    searchLabel: 'Search options',
    empty: 'No matching results',
    select: 'Select',
    separator: ', '
  } : {
    choose: 'اختر قيمة',
    search: 'ابحث في القائمة…',
    searchLabel: 'ابحث في الخيارات',
    empty: 'لا توجد نتائج مطابقة',
    select: 'اختر',
    separator: '، '
  };
  function optionLabel(option) {
    return (option.textContent || '').trim();
  }
  function searchText(value) {
    return String(value || '').normalize('NFKD').replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(
        /[أإآ]/g,
        'ا'
      ).replace(
      /ى/g,
      'ي'
    ).toLocaleLowerCase();
  }
  function enhance(select) {
    if (!(select instanceof HTMLSelectElement) || select.dataset.adminSelectReady === '1')
      return;
    select.dataset.adminSelectReady = '1';
    const wrapper = document.createElement('div');
    wrapper.className = 'admin-select';
    wrapper.dataset.open = 'false';
    wrapper.dataset.disabled = select.matches(':disabled') ? 'true' : 'false';
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'admin-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('role', 'combobox');
    const parentLabel = select.labels && select.labels.length ? select.labels[0].innerText.trim() : '';
    trigger.setAttribute('aria-label', parentLabel || words.choose);
    trigger.disabled = select.matches(':disabled');
    const value = document.createElement('span');
    value.className = 'admin-select-value';
    const arrow = document.createElement('svg');
    arrow.classList.add('admin-select-arrow');
    arrow.setAttribute('viewBox', '0 0 20 20');
    arrow.setAttribute('aria-hidden', 'true');
    arrow.innerHTML = ("<path d=\"m5 7.5 5 5 5-5\" fill=\"none\" stroke=\"currentColor\" "
      + "stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"/>");
    trigger.append(value, arrow);
    const panel = document.createElement('div');
    panel.className = 'admin-select-panel';
    panel.hidden = true;
    const search = document.createElement('input');
    search.type = 'search';
    search.className = 'admin-select-search';
    search.autocomplete = 'off';
    search.placeholder = words.search;
    search.setAttribute('aria-label', words.searchLabel);
    const list = document.createElement('div');
    list.className = 'admin-select-options';
    list.setAttribute('role', 'listbox');
    list.id = 'admin-select-list-' + ++nextId;
    list.setAttribute('aria-multiselectable', select.multiple ? 'true' : 'false');
    trigger.setAttribute('aria-controls', list.id);
    panel.append(search, list);
    wrapper.append(trigger, panel);
    const portalPanel = select.dataset.panelPortal === 'true';
    const hotelSearchSelect = Boolean(select.closest('.hotel-search-controls'));
    const minPanelWidth = 260;
    let panelIsPortaled = false;
    let repositionPanel = null;
    function positionPortaledPanel() {
      if (!panelIsPortaled || panel.hidden)
        return;
      const rect = trigger.getBoundingClientRect();
      const edge = 8;
      const width = Math.min(Math.max(rect.width, minPanelWidth), window.innerWidth - edge * 2);
      panel.style.setProperty('width', `${width}px`, 'important');
      panel.style.setProperty('left', `${Math.max(edge, Math.min(rect.left, window.innerWidth - width - edge))}px`, 'important');
      panel.style.setProperty('right', 'auto', 'important');
      const height = panel.getBoundingClientRect().height;
      const below = window.innerHeight - rect.bottom - edge;
      const above = rect.top - edge;
      const openAbove = !hotelSearchSelect && below < Math.min(height, 180) && above > below;
      const available = Math.max(hotelSearchSelect ? 96 : 120, (openAbove ? above : below) - 6);
      panel.style.setProperty('max-height', `${Math.min(320, available)}px`, 'important');
      panel.style.setProperty('top', openAbove
        ? `${Math.max(edge, rect.top - Math.min(height, available) - 6)}px`
        : `${Math.min(window.innerHeight - edge, rect.bottom + 6)}px`, 'important');
    }
    function startPortalPositioning() {
      const narrowSelect = wrapper.getBoundingClientRect().width > 0
        && wrapper.getBoundingClientRect().width < minPanelWidth;
      if ((!portalPanel && !hotelSearchSelect && !narrowSelect) || panelIsPortaled)
        return;
      panelIsPortaled = true;
      panel.classList.add('admin-select-panel-portal');
      document.body.append(panel);
      repositionPanel = positionPortaledPanel;
      window.addEventListener('resize', repositionPanel);
      window.addEventListener('scroll', repositionPanel, true);
      requestAnimationFrame(positionPortaledPanel);
    }
    function stopPortalPositioning() {
      if (!panelIsPortaled)
        return;
      window.removeEventListener('resize', repositionPanel);
      window.removeEventListener('scroll', repositionPanel, true);
      repositionPanel = null;
      panelIsPortaled = false;
      panel.classList.remove('admin-select-panel-portal');
      panel.removeAttribute('style');
      wrapper.append(panel);
    }
    select.classList.add('admin-select-native');
    select.insertAdjacentElement('afterend', wrapper);
    const selectedLabel = () => {
      const selected = Array.from(select.selectedOptions).map(optionLabel).filter(Boolean);
      return selected.join(words.separator) || (select.options.length ? optionLabel(select.options[0]) : words.select);
    };
    function close() {
      panel.hidden = true;
      stopPortalPositioning();
      wrapper.classList.remove('is-open');
      wrapper.dataset.open = 'false';
      trigger.setAttribute('aria-expanded', 'false');
      search.value = '';
      filterOptions();
    }
    function filterOptions() {
      const term = searchText(search.value.trim());
      let visible = 0;
      list.querySelectorAll('[role="option"]').forEach(option => {
        const show = !term || option.dataset.search.includes(term);
        option.hidden = !show;
        if (show)
          visible++;
      });
      const empty = list.querySelector('.admin-select-empty');
      if (empty)
        empty.hidden = visible !== 0;
    }
    function renderOptions() {
      list.replaceChildren();
      Array.from(select.children || []).forEach(node => {
        if (node instanceof HTMLOptGroupElement) {
          const groupTitle = document.createElement('div');
          groupTitle.className = 'admin-select-group-label';
          groupTitle.textContent = node.label;
          list.append(groupTitle);
          Array.from(node.children || []).forEach(option => {
            if (option instanceof HTMLOptionElement)
              addOption(option);
          });
        } else if (node instanceof HTMLOptionElement) {
          addOption(node);
        }
      });
      const empty = document.createElement('div');
      empty.className = 'admin-select-empty';
      empty.textContent = words.empty;
      empty.hidden = true;
      list.append(empty);
      sync();
      filterOptions();
    }
    function addOption(option) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'admin-select-option';
      button.setAttribute('role', 'option');
      button.dataset.value = option.value;
      button.dataset.search = searchText(optionLabel(option) + ' ' + option.value);
      if (option.dataset.bookingReference) {
        const primary = document.createElement('span');
        primary.className = 'admin-select-booking-primary';
        primary.textContent = `${option.dataset.bookingReference} · ${option.dataset.bookingPassenger || ''}`;
        const route = document.createElement('span');
        route.className = 'admin-select-booking-route';
        route.textContent = option.dataset.bookingTitle || '';
        const details = document.createElement('span');
        details.className = 'admin-select-booking-details';
        const provider = document.createElement('span');
        provider.className = 'admin-select-booking-provider';
        const kindLabel = option.dataset.bookingKind === 'hotel'
          ? (en ? 'Hotel provider' : 'مزود الفندق') : (en ? 'Airline' : 'شركة الطيران');
        provider.textContent = option.dataset.bookingProvider
          ? `${kindLabel}: ${option.dataset.bookingProvider}`
          : (en ? 'Provider not specified' : 'المزود غير محدد');
        const price = document.createElement('strong');
        price.className = 'admin-select-booking-price';
        price.textContent = option.dataset.bookingPrice || '';
        details.append(provider, price);
        button.classList.add('admin-select-option-booking');
        button.setAttribute('aria-label', optionLabel(option));
        button.append(primary, route, details);
      } else {
        button.textContent = optionLabel(option);
      }
      button.disabled = option.disabled || option.parentElement instanceof HTMLOptGroupElement
        && option.parentElement.disabled;
      button.addEventListener('click', () => {
        if (select.multiple) {
          option.selected = !option.selected;
        } else {
          select.value = option.value;
        }
        select.dispatchEvent(new Event('input', {
          bubbles: true
        }));
        select.dispatchEvent(new Event('change', {
          bubbles: true
        }));
        if (!select.multiple)
          close();
        search.focus();
      });
      list.append(button);
    }
    function sync() {
      value.textContent = selectedLabel();
      trigger.title = selectedLabel();
      wrapper.dataset.disabled = select.matches(':disabled') ? 'true' : 'false';
      trigger.disabled = select.matches(':disabled');
      list.querySelectorAll('[role="option"]').forEach(button => {
        const option = Array.from(select.options).find(item => item.value === button.dataset.value);
        const selected = Boolean(option && option.selected);
        button.setAttribute('aria-selected', selected ? 'true' : 'false');
        button.classList.toggle('is-selected', selected);
      });
    }
    select._wijhaSelectSync = sync;
    trigger.addEventListener('click', () => {
      if (panel.hidden) {
        // Selects populated by scripts may change after initial page load.
        // Rebuild before opening so search always sees the current options.
        renderOptions();
        if (hotelSearchSelect) {
          const spaceBelow = window.innerHeight - trigger.getBoundingClientRect().bottom;
          if (spaceBelow < 220)
            trigger.scrollIntoView({ block: 'center', behavior: 'auto' });
        }
        startPortalPositioning();
        panel.hidden = false;
        wrapper.classList.add('is-open');
        wrapper.dataset.open = 'true';
        trigger.setAttribute('aria-expanded', 'true');
        search.value = '';
        filterOptions();
        positionPortaledPanel();
        search.focus();
      } else {
        close();
      }
    });
    trigger.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (panel.hidden)
          trigger.click();
      }
    });
    search.addEventListener('input', filterOptions);
    search.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        trigger.focus();
      } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        list.querySelector('[role="option"]:not([hidden]):not(:disabled)')?.focus();
      }
    });
    list.addEventListener('keydown', event => {
      const options = Array.from(list.querySelectorAll('[role="option"]:not([hidden]):not(:disabled)'));
      const index = options.indexOf(document.activeElement);
      if (event.key === 'Escape') {
        event.preventDefault();
        close();
        trigger.focus();
      } else if (event.key === 'ArrowDown' && options.length) {
        event.preventDefault();
        options[Math.min(index + 1, options.length - 1)].focus();
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (index <= 0)
          search.focus();else options[index - 1].focus();
      }
    });
    wrapper.addEventListener('focusout', () => setTimeout(() => {
      if (!wrapper.contains(document.activeElement) && !panel.contains(document.activeElement))
        close();
    }, 0));
    select.addEventListener('change', sync);
    select.form?.addEventListener('reset', () => setTimeout(sync, 0));
    renderOptions();
  }
  function enhanceAll(root = document) {
    if (root instanceof HTMLSelectElement)
      enhance(root);
    root.querySelectorAll?.('select').forEach(enhance);
  }
  window.wijhaEnhanceAdminSelects = enhanceAll;
  enhanceAll();
  new MutationObserver(mutations => {
    mutations.forEach(mutation => {
      if (mutation.type === 'attributes') {
        const target = mutation.target;
        if (target instanceof HTMLSelectElement)
          target._wijhaSelectSync?.();else target.querySelectorAll?.('select').forEach(select =>
            select._wijhaSelectSync?.());
      }
      mutation.addedNodes?.forEach(node => {
        if (node.nodeType === Node.ELEMENT_NODE)
          enhanceAll(node);
      });
    });
  }).observe(document.body, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['disabled']
  });
})();
