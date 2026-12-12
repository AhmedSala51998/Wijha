(() => {
  for (const root of document.querySelectorAll('[data-flight-controls]')) {
    const field = name => root.querySelector(`[name="${name}"]`),
      pop = root.querySelector('.traveler-popover'),
      trigger = root.querySelector('.traveler-trigger'),
      done = root.querySelector('[data-travelers-done]'),
      keys = ['adults', 'children', 'infants'];
    function syncCounts() {
      const total = keys.reduce((sum, k) => sum + Number(field(k).value), 0),
        cabin = root.querySelector('[name="cabin"]:checked');
      trigger.textContent = `${total} مسافر، ${cabin.parentElement.textContent.trim()}`;
      for (const k of keys)
        root.querySelector(`[data-value="${k}"]`).value = field(k).value;
      for (const button of root.querySelectorAll('[data-count]')) {
        const k = button.dataset.count,
          delta = Number(button.dataset.delta),
          v = Number(field(k).value);
        button.disabled = delta < 0 ? v <= (k === 'adults' ? 1 : 0) || k === 'adults'
          && v <= Number(field('infants').value) : total >= 6 || k === 'infants'
          && v >= Number(field('adults').value);
      }
    }
    function close() {
      pop.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
    }
    trigger.addEventListener('click', () => {
      pop.hidden = !pop.hidden;
      trigger.setAttribute('aria-expanded', String(!pop.hidden));
    });
    done.addEventListener('click', close);
    document.addEventListener('click', e => {
      if (!e.target.closest('.traveler-control'))
        close();
    });
    root.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        close();
        trigger.focus();
      }
    });
    for (const button of root.querySelectorAll('[data-count]'))
      button.addEventListener('click', () => {
      const input = field(button.dataset.count);
      input.value = Number(input.value) + Number(button.dataset.delta);
      syncCounts();
    });
    root.querySelectorAll('[name="cabin"]').forEach(el => el.addEventListener('change', syncCounts));
    syncCounts();
    root.querySelector('.route-swap').addEventListener('click', () => {
      const a = field('from'),
        b = field('to'),
        value = a.value;
      a.value = b.value;
      b.value = value;
    });
    root.querySelector('[data-add-return]').addEventListener('click', () => {
      root.querySelector('[name=trip][value=return]').checked = true;
      syncTrip();
      const dateTrigger = ret.querySelector('.admin-date-trigger');
      if (dateTrigger) {
        dateTrigger.focus();
        dateTrigger.click();
      } else field('return_date').focus();
    });
    const legs = root.querySelector('[data-multi-legs]'),
      add = root.querySelector('[data-add-leg]'),
      ret = root.querySelector('[data-return-field]');
    function addLeg() {
      if (legs.children.length >= 3)
        return;
      const row = document.createElement('div');
      row.className = 'multi-leg';
      row.innerHTML = ("<input name=\"leg_from[]\" placeholder=\"من\" required><input "
        + "name=\"leg_to[]\" placeholder=\"إلى\" required><input name=\"leg_date[]\" "
        + "type=\"date\" required><button type=\"button\" data-remove-leg "
        + "aria-label=\"حذف الرحلة\">×</button>");
      row.querySelector('[name="leg_from[]"]').value =
        legs.lastElementChild?.querySelector('[name="leg_to[]"]').value || field('to').value;
      row.querySelector('[type="date"]').min = legs.lastElementChild?.querySelector('[type=date]').value
        || field('date').value || field('date').min;
      legs.append(row);
      window.wijhaBindAirports?.(row);
      add.disabled = legs.children.length >= 3;
    }
    function syncTrip() {
      const type = root.querySelector('[name="trip"]:checked').value,
        date = field('return_date'),
        returnEnabled = type === 'return';
      root.querySelector('[data-add-return]').hidden = type !== 'oneway';
      ret.hidden = !returnEnabled;
      date.disabled = !returnEnabled;
      date.required = returnEnabled;
      date.dispatchEvent(new Event('wijha:sync-date-picker'));
      const picker = ret.querySelector('.admin-date-picker'),
        dateTrigger = picker?.querySelector('.admin-date-trigger');
      if (picker && dateTrigger) {
        picker.dataset.disabled = returnEnabled ? 'false' : 'true';
        dateTrigger.disabled = !returnEnabled;
        requestAnimationFrame(() => {
          picker.dataset.disabled = returnEnabled ? 'false' : 'true';
          dateTrigger.disabled = !returnEnabled;
        });
      }
      legs.hidden = type !== 'multi';
      add.hidden = type !== 'multi';
      if (type === 'multi' && !legs.children.length)
        addLeg();
      legs.querySelectorAll('input').forEach(el => {
        el.disabled = type !== 'multi';
      });
    }
    root.querySelectorAll('[name="trip"]').forEach(el => el.addEventListener('change', syncTrip));
    add.addEventListener('click', addLeg);
    legs.addEventListener('click', e => {
      const b = e.target.closest('[data-remove-leg]');
      if (b) {
        b.closest('.multi-leg').remove();
        add.disabled = false;
      }
    });
    field('date').addEventListener('change', () => {
      field('return_date').min = field('date').value;
    });
    syncTrip();
  }
})();

// Search the bundled global airport catalogue; no third-party request at runtime.
(() => {
  let catalog;
  const load = () => catalog ||= fetch('assets/airports.json').then(r => {
    if (!r.ok)
      throw Error();
    return r.json();
  });
  const normalize = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f]/g, '').replace(
      /[أإآ]/g,
      'ا'
    ).replace(
    /ى/g,
    'ي'
  );
  window.wijhaBindAirports = scope => {
    scope.querySelectorAll(("input[name=\"from\"],input[name=\"to\"],input[name=\"leg_from[]\"],"
      + "input[name=\"leg_to[]\"]")).forEach(input => {
      // The results page also has generic and hotel city filters. Only its
      // flight departure/arrival controls use the airport catalogue.
      if (input.closest('#results-filters')
        && !input.closest('#results-filters [data-filter="flight"]'))
        return;
      if (input.dataset.airportPicker)
        return;
      input.dataset.airportPicker = '1';
      input.removeAttribute('list');
      input.autocomplete = 'off';
      const wrap = document.createElement('div');
      wrap.className = 'airport-combobox';
      input.before(wrap);
      wrap.append(input);
      if (input.name.startsWith('leg_')) {
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('class', 'flight-icon multi-airport-icon');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('fill', 'none');
        icon.setAttribute('stroke', 'currentColor');
        icon.setAttribute('stroke-width', '1.5');
        icon.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute(
          'd',
          input.name === 'leg_from[]'
            ? 'M2 22h20M2 16l5 1 4-2 1-7 2-1 1 6 6-3c2-1 1-4-1-3l-6 3-6-3-2 1 4 4-5 2Z'
            : 'M2 22h20M2 8l5 1 4 2 1-7 2 1 1 8 6 3c2 1 1 4-1 3l-9-4-6-1-3-6Z'
        );
        icon.append(path);
        wrap.append(icon);
        input.setAttribute(
          'aria-label',
          input.name === 'leg_from[]' ? 'مطار المغادرة للرحلة الإضافية' : 'مطار الوصول للرحلة الإضافية'
        );
      }
      const panel = document.createElement('div');
      panel.className = 'airport-menu';
      panel.hidden = true;
      panel.id = 'airports-' + Math.random().toString(36).slice(2);
      panel.setAttribute('role', 'listbox');
      wrap.append(panel);
      input.setAttribute('role', 'combobox');
      input.setAttribute('aria-autocomplete', 'list');
      input.setAttribute('aria-controls', panel.id);
      input.setAttribute('aria-expanded', 'false');
      let shown = 0,
        matched = [],
        active = -1,
        version = 0;
      function close() {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
      }
      function choose(a) {
        input.value = a.code;
        input.dispatchEvent(new Event('change', {
          bubbles: true
        }));
        close();
        input.focus();
      }
      function append() {
        const next = matched.slice(shown, shown + 40);
        shown += next.length;
        for (const a of next) {
          const option = document.createElement('button');
          option.type = 'button';
          option.className = 'airport-result';
          option.setAttribute('role', 'option');
          option.id = panel.id + '-' + panel.children.length;
          const title = document.createElement('strong');
          title.textContent = (document.documentElement.lang === 'en' ? a.city : a.ar
            || a.city) + ' · ' + a.code;
          const detail = document.createElement('small');
          detail.textContent = a.name + ' — ' + a.country;
          option.append(title, detail);
          option.addEventListener('mousedown', e => e.preventDefault());
          option.addEventListener('click', () => choose(a));
          panel.append(option);
        }
      }
      async function search() {
        const current = ++version;
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        panel.textContent = 'جاري تحميل المطارات…';
        try {
          const airports = await load();
          if (current !== version || document.activeElement !== input)
            return;
          const q = normalize(input.value.trim());
          matched = airports.filter(a => !q
            || normalize([a.code, a.name, a.city, a.ar, a.country].join(' ')).includes(q));
          matched.sort((a, b) => (b.code.toLowerCase() === q) - (a.code.toLowerCase() === q));
          panel.replaceChildren();
          shown = 0;
          active = -1;
          append();
          if (!matched.length)
            panel.textContent = 'لا توجد مطارات مطابقة، جرّب اسم المدينة أو رمز المطار.';
        } catch {
          catalog = null;
          panel.textContent = 'تعذر تحميل المطارات. يمكنك كتابة المدينة أو رمز المطار.';
        }
      }
      input.addEventListener('focus', search);
      input.addEventListener('input', search);
      input.addEventListener('blur', () => setTimeout(close, 160));
      panel.addEventListener('scroll', () => {
        if (panel.scrollTop + panel.clientHeight >= panel.scrollHeight - 30)
          append();
      });
      input.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
          close();
          return;
        }
        if (panel.hidden)
          return;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          const options = [...panel.querySelectorAll('[role=option]')];
          if (!options.length)
            return;
          active = Math.max(0, Math.min(options.length - 1, active + (e.key === 'ArrowDown' ? 1 : -1)));
          options.forEach((o, i) => o.setAttribute('aria-selected', String(i === active)));
          input.setAttribute('aria-activedescendant', options[active].id);
          options[active].scrollIntoView({
            block: 'nearest'
          });
        }
        if (e.key === 'Enter' && active >= 0) {
          e.preventDefault();
          choose(matched[active]);
        }
      });
    });
  };
  window.wijhaBindAirports(document);
})();
