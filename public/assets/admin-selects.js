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
  const arabicCityNames = {
    'cairo': 'القاهرة',
    'new cairo': 'القاهرة الجديدة',
    'cairns': 'كيرنز',
    'cairu': 'كايرو',
    'new york': 'نيويورك',
    'abu dhabi': 'أبوظبي',
    'ad dammam': 'الدمام',
    'alexandria': 'الإسكندرية',
    'amman': 'عمّان',
    'beirut': 'بيروت',
    'casablanca': 'الدار البيضاء',
    'doha': 'الدوحة',
    'dubai': 'دبي',
    'hurghada': 'الغردقة',
    'istanbul': 'إسطنبول',
    'jeddah': 'جدة',
    'kuwait city': 'الكويت',
    'london': 'لندن',
    'manama': 'المنامة',
    'medina': 'المدينة المنورة',
    'muscat/seeb': 'مسقط',
    'paris': 'باريس',
    'riyadh': 'الرياض',
    'sharm el sheikh': 'شرم الشيخ',
    'taif': 'الطائف'
  };
  function arabicCityFallback(name) {
    const key = searchText(name).trim();
    if (arabicCityNames[key])
      return arabicCityNames[key];
    const latin = String(name || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const digraphs = [
      [/tion/g, 'شن'], [/tch/g, 'تش'], [/sh/g, 'ش'], [/ch/g, 'تش'], [/kh/g, 'خ'], [/th/g, 'ث'],
      [/dh/g, 'ذ'], [/gh/g, 'غ'], [/ph/g, 'ف'], [/ng/g, 'نج'], [/ck/g, 'ك'], [/ee|ea/g, 'ي'],
      [/oo/g, 'و'], [/ou|ow/g, 'او'], [/qu/g, 'كو'], [/wh/g, 'و']
    ];
    let value = latin;
    digraphs.forEach(([pattern, replacement]) => value = value.replace(pattern, replacement));
    const letters = { a: 'ا', b: 'ب', c: 'ك', d: 'د', e: 'ي', f: 'ف', g: 'ج', h: 'ه', i: 'ي', j: 'ج', k: 'ك', l: 'ل', m: 'م', n: 'ن', o: 'و', p: 'ب', q: 'ق', r: 'ر', s: 'س', t: 'ت', u: 'و', v: 'ف', w: 'و', x: 'كس', y: 'ي', z: 'ز' };
    value = Array.from(value, character => letters[character] || character).join('');
    return value.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
  }
  function enhance(select) {
    if (!(select instanceof HTMLSelectElement) || select.dataset.adminSelectReady === '1')
      return;
    select.dataset.adminSelectReady = '1';
    const lazyCities = select.dataset.lazyCities === 'true';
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
    select.classList.add('admin-select-native');
    select.insertAdjacentElement('afterend', wrapper);
    const selectedLabel = () => {
      const selected = Array.from(select.selectedOptions).map(optionLabel).filter(Boolean);
      return selected.join(words.separator) || (select.options.length ? optionLabel(select.options[0]) : words.select);
    };
    let cityCatalog = null,
      cityCatalogPromise = null,
      cityMatches = [],
      cityShown = 0,
      cityRenderVersion = 0;
    function close() {
      panel.hidden = true;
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
    function appendCityBatch() {
      const batch = cityMatches.slice(cityShown, cityShown + 40);
      cityShown += batch.length;
      batch.forEach(city => {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'admin-select-option';
        option.setAttribute('role', 'option');
        option.dataset.value = city.value;
        option.dataset.search = city.search;
        option.textContent = city.label;
        option.setAttribute('aria-selected', String(select.value === city.value));
        option.classList.toggle('is-selected', select.value === city.value);
        option.addEventListener('click', () => {
          let nativeOption = Array.from(select.options).find(item => item.value === city.value);
          if (!nativeOption) {
            nativeOption = document.createElement('option');
            nativeOption.value = city.value;
            nativeOption.textContent = city.label;
            select.append(nativeOption);
          }
          select.value = city.value;
          select.dispatchEvent(new Event('input', { bubbles: true }));
          select.dispatchEvent(new Event('change', { bubbles: true }));
          close();
          trigger.focus();
        });
        list.append(option);
      });
    }
    async function renderCityOptions() {
      const renderVersion = ++cityRenderVersion;
      list.replaceChildren();
      const status = document.createElement('div');
      status.className = 'admin-select-empty';
      status.textContent = en ? 'Loading cities…' : 'جارٍ تحميل المدن…';
      list.append(status);
      try {
        if (!cityCatalogPromise) {
          cityCatalogPromise = fetch(select.dataset.cityCatalog || '/assets/airports.json').then(response => {
            if (!response.ok)
              throw Error('City catalogue request failed');
            return response.json();
          }).then(airports => {
            const byCity = new Map();
            airports.forEach(airport => {
              const english = String(airport.city || '').trim();
              const arabic = String(airport.ar || '').trim();
              const key = searchText(english || arabic).trim();
              if (!key)
                return;
              let city = byCity.get(key);
              if (!city) {
                city = { english: english || arabic, arabic, searchTerms: new Set() };
                byCity.set(key, city);
              } else if (!city.arabic && arabic) {
                city.arabic = arabic;
              }
              if (english)
                city.searchTerms.add(english);
              if (arabic)
                city.searchTerms.add(arabic);
              if (airport.code)
                city.searchTerms.add(String(airport.code));
            });
            return Array.from(byCity.values()).map(city => {
              const arabic = city.arabic || arabicCityFallback(city.english);
              return {
                value: city.arabic || city.english,
                label: en ? city.english : arabic,
                search: searchText(Array.from(city.searchTerms).concat([arabic]).join(' '))
              };
            }).sort((a, b) => a.label.localeCompare(b.label, en ? 'en' : 'ar', { sensitivity: 'base' }));
          });
        }
        cityCatalog = await cityCatalogPromise;
        if (renderVersion !== cityRenderVersion || panel.hidden)
          return;
        const term = searchText(search.value.trim());
        cityMatches = term ? cityCatalog.filter(city => city.search.includes(term)) : cityCatalog;
        cityShown = 0;
        list.replaceChildren();
        if (!cityMatches.length) {
          const empty = document.createElement('div');
          empty.className = 'admin-select-empty';
          empty.textContent = words.empty;
          list.append(empty);
          return;
        }
        appendCityBatch();
      } catch {
        if (renderVersion !== cityRenderVersion || panel.hidden)
          return;
        list.replaceChildren();
        const error = document.createElement('div');
        error.className = 'admin-select-empty';
        error.textContent = en ? 'Could not load cities. Please try again.' : 'تعذر تحميل المدن، حاول مرة أخرى.';
        list.append(error);
        cityCatalogPromise = null;
      }
    }
    function renderOptions() {
      if (lazyCities) {
        renderCityOptions();
        return;
      }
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
        panel.hidden = false;
        wrapper.classList.add('is-open');
        wrapper.dataset.open = 'true';
        trigger.setAttribute('aria-expanded', 'true');
        search.value = '';
        filterOptions();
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
    search.addEventListener('input', () => lazyCities ? renderCityOptions() : filterOptions());
    list.addEventListener('scroll', () => {
      if (lazyCities && cityShown < cityMatches.length && list.scrollTop + list.clientHeight >= list.scrollHeight - 40)
        appendCityBatch();
    });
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
      if (!wrapper.contains(document.activeElement))
        close();
    }, 0));
    select.addEventListener('change', sync);
    select.form?.addEventListener('reset', () => setTimeout(sync, 0));
    if (lazyCities)
      sync();
    else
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
