(() => {
  const root = document.querySelector('.flight-search-page');
  if (!root)
    return;
  const list = root.querySelector('.flight-results-list');
  const indexNode = root.querySelector('#flight-result-index');
  let records = indexNode ? JSON.parse(indexNode.textContent) : [...list.children].map(c => ({
    ...c.dataset
  }));
  const cache = new Map([...list.children].map(c => [c.dataset.flightId, c]));
  const pageSize = 24;
  let pageNumber = 0,
    sort = 'price',
    withBaggage = false,
    filtered = [],
    generation = 0,
    requestController;
  const selected = name => [...root.querySelectorAll(`input[name="${name}"]:checked`)].map(x => x.value);
  const has = (values, value) => !values.length || values.includes(String(value));
  const price = record => Number(withBaggage ? record.bagPrice : record.price);
  function formatCards() {
    const clock24 = root.querySelector('#flight-clock24').checked;
    [...list.children].forEach(card => {
      const d = card.dataset;
      card.hidden = false;
      card.querySelectorAll('.flight-fare').forEach(f => f.hidden = withBaggage
        && Number(f.dataset.checkedBag) === 0);
      card.querySelector('[data-flight-price]').textContent = price(d).toLocaleString('en-US');
    });
    list.querySelectorAll('time[data-time]').forEach(el => {
      const [h, m] = el.dataset.time.split(':');
      el.textContent = clock24 ? `${h}:${m}` : `${String(Number(h) % 12
        || 12).padStart(2, '0')}:${m} ${Number(h) < 12 ? 'ص' : 'م'}`;
    });
    window.wijhaTranslateFragment?.(list);
  }
  async function renderPage() {
    const revision = ++generation;
    requestController?.abort();
    const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    pageNumber = Math.min(pageNumber, totalPages - 1);
    const wanted = filtered.slice(pageNumber * pageSize, (pageNumber + 1) * pageSize),
      missing = wanted.filter(d => !cache.has(String(d.flightId)));
    const en = document.documentElement.lang === 'en';
    const pageLabel = root.querySelector('[data-flight-page]');
    if (pageLabel)
      pageLabel.textContent = en ? `Page ${pageNumber + 1} of ${totalPages}`
        : `صفحة ${pageNumber + 1} من ${totalPages}`;
    const prev = root.querySelector('[data-flight-prev]'),
      next = root.querySelector('[data-flight-next]');
    if (prev)
      prev.disabled = pageNumber === 0;
    if (next)
      next.disabled = pageNumber >= totalPages - 1;
    const pager = root.querySelector('.flight-pagination');
    if (pager)
      pager.hidden = filtered.length <= pageSize;
    list.setAttribute('aria-busy', 'true');
    try {
      if (missing.length) {
        requestController = new AbortController();
        const query = new URLSearchParams({
          plan: root.dataset.plan,
          step: root.dataset.step,
          ids: missing.map(d => d.flightId).join(',')
        });
        const endpoint = new URL(root.dataset.resultsUrl, window.location.href);
        endpoint.search = query.toString();
        const response = await fetch(endpoint, {
          credentials: 'same-origin',
          signal: requestController.signal
        });
        if (!response.ok)
          throw new Error('results');
        const template = document.createElement('template');
        template.innerHTML = await response.text();
        if (revision !== generation)
          return;
        const received = [...template.content.children].filter(c => c.matches('.flight-card'));
        if (received.length !== missing.length
          || missing.some(d => !received.some(c => c.dataset.flightId === String(d.flightId))))
          throw new Error('results');
        received.forEach(c => cache.set(c.dataset.flightId, c));
      }
      if (revision !== generation)
        return;
      list.replaceChildren(...wanted.map(d => cache.get(String(d.flightId))));
      formatCards();
      // Keep recently visited cards, including expanded fares, without growing the DOM.
      if (cache.size > 120) {
        const current = new Set(wanted.map(d => String(d.flightId)));
        for (const id of cache.keys()) {
          if (cache.size <= 120)
            break;
          if (!current.has(id))
            cache.delete(id);
        }
      }
    } catch (error) {
      if (error.name !== 'AbortError' && revision === generation) {
        window.wijhaNotify?.(
          en ? 'Unable to load flights. Try again.' : 'تعذر تحميل الرحلات. حاول مرة أخرى.',
          'error'
        );
      }
    } finally {
      if (revision === generation)
        list.setAttribute('aria-busy', 'false');
    }
  }
  function apply(resetPage = true) {
    if (resetPage)
      pageNumber = 0;
    withBaggage = root.querySelector('#checked-baggage').checked;
    const stops = root.querySelector('input[name="stops"]:checked').value,
      airlines = selected('airlines'),
      depart = selected('depart_slot'),
      arrive = selected('arrive_slot'),
      from = selected('depart_airport'),
      to = selected('arrive_airport'),
      max = Number(root.querySelector('#flight-price-range').value);
    root.querySelectorAll('[data-connection-filter]').forEach(button => button.setAttribute('aria-pressed',
      String(button.dataset.connectionFilter === stops)));
    filtered = records.filter(d => (!airlines.length || (d.airlines
      || d.airline).split(',').some(code => airlines.includes(code))) && has(depart, d.departSlot)
      && has(arrive, d.arriveSlot) && has(from, d.departAirport) && has(to, d.arriveAirport)
      && (stops === 'all' || (stops.endsWith('only') ? Number(d.stops) === Number(stops.replace('only', ''))
      : Number(d.stops) <= Number(stops))) && price(d) <= max && (!withBaggage
      || String(d.hasBaggage) === '1'));
    const score = d => sort === 'duration' ? Number(d.duration) : sort === 'value'
      ? price(d) + Number(d.duration) * .5 : price(d);
    filtered.sort((a, b) => score(a) - score(b) || Number(a.flightId) - Number(b.flightId));
    root.querySelector('[data-visible-count]').textContent = filtered.length;
    root.querySelector('.flight-empty').hidden = filtered.length !== 0;
    root.querySelector('#flight-price-output').textContent = max.toLocaleString('en-US') + ' ر.س';
    return renderPage();
  }
  let liveSignature = JSON.stringify(records);
  let liveRefreshBusy = false;
  async function refreshFlights() {
    if (liveRefreshBusy || document.hidden || !root.dataset.refreshUrl)
      return;
    liveRefreshBusy = true;
    list.classList.add('is-live-refreshing');
    try {
      const response = await fetch(root.dataset.refreshUrl, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' }
      });
      if (!response.ok)
        return;
      const payload = await response.json();
      if (!Array.isArray(payload.flights))
        return;
      const signature = JSON.stringify(payload.flights);
      if (signature === liveSignature)
        return;
      liveSignature = signature;
      records = payload.flights;
      if (indexNode)
        indexNode.textContent = JSON.stringify(records);
      // Cards may have expired, changed price, or become available since the last poll.
      // Re-fetch visible card markup only when the server data actually changes.
      cache.clear();
      await apply(false);
    } catch (_) {
      // Polling is best-effort; keep the current results visible if a request fails.
    } finally {
      list.classList.remove('is-live-refreshing');
      liveRefreshBusy = false;
    }
  }
  const liveRefreshTimer = window.setInterval(refreshFlights, 30000);
  window.addEventListener('pagehide', () => window.clearInterval(liveRefreshTimer), { once: true });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden)
      refreshFlights();
  });
  root.querySelector('[data-flight-prev]')?.addEventListener('click', () => {
    if (pageNumber > 0) {
      pageNumber--;
      renderPage();
    }
  });
  root.querySelector('[data-flight-next]')?.addEventListener('click', () => {
    if ((pageNumber + 1) * pageSize < filtered.length) {
      pageNumber++;
      renderPage();
    }
  });
  root.querySelectorAll('[data-connection-filter]').forEach(button => button.addEventListener('click', () => {
    root.querySelector(`input[name=stops][value="${button.dataset.connectionFilter}"]`).checked = true;
    apply();
  }));
  root.querySelector('.flight-sidebar').addEventListener('change', () => apply());
  let priceFrame;
  root.querySelector('#flight-price-range').addEventListener('input', () => {
    cancelAnimationFrame(priceFrame);
    priceFrame = requestAnimationFrame(() => apply());
  });
  root.querySelector('[data-reset-filters]').addEventListener('click', () => {
    root.querySelectorAll('.flight-sidebar input[type=checkbox]').forEach(x => x.checked = false);
    root.querySelector('input[name=stops][value=all]').checked = true;
    root.querySelector('#flight-price-range').value = root.querySelector('#flight-price-range').max;
    root.querySelectorAll(("[data-flight-controls] input[name=direct],[data-flight-controls] "
      + "input[name=baggage]")).forEach(x => x.checked = false);
    sort = 'price';
    root.querySelectorAll('[data-sort]').forEach(b => b.classList.toggle('is-active', b.dataset.sort
      === 'price'));
    apply();
    let notice = root.querySelector('.filter-reset-notice');
    if (!notice) {
      notice = document.createElement('p');
      notice.className = 'filter-reset-notice';
      notice.setAttribute('role', 'status');
      root.querySelector('.filter-title').after(notice);
    }
    notice.textContent = 'تمت إعادة ضبط الفلاتر — عرض '
      + root.querySelector('[data-visible-count]').textContent + ' رحلة مطابقة لمسار البحث.';
  });
  root.querySelectorAll('[data-sort]').forEach(button => button.addEventListener('click', () => {
    sort = button.dataset.sort;
    root.querySelectorAll('[data-sort]').forEach(b => b.classList.toggle('is-active', b === button));
    apply();
  }));
  root.addEventListener('submit', async event => {
    const form = event.target.closest('[data-flight-favorite]');
    if (!form)
      return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled)
      return;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: {
          Accept: 'application/json'
        },
        credentials: 'same-origin'
      });
      if (response.redirected) {
        location.assign(response.url);
        return;
      }
      if (!response.ok)
        throw new Error('save');
      const result = await response.json();
      if (typeof result.saved !== 'boolean')
        throw new Error('save');
      button.classList.toggle('is-saved', result.saved);
      button.setAttribute('aria-pressed', String(result.saved));
      const en = document.documentElement.lang === 'en',
        label = result.saved ? en ? 'Remove from favorites' : 'إزالة من المفضلة' : en ? 'Save to favorites'
          : 'حفظ في المفضلة';
      button.title = label;
      button.setAttribute('aria-label', label);
      if (result.saved) {
        button.classList.remove('is-bursting');
        void button.offsetWidth;
        button.classList.add('is-bursting');
        window.setTimeout(() => button.classList.remove('is-bursting'), 850);
      }
      window.wijhaNotify?.(result.message, 'success');
    } catch (error) {
      window.wijhaNotify?.(
        document.documentElement.lang === 'en' ? 'Could not update favorites. Try again.'
          : 'تعذر تحديث المفضلة. حاول مرة أخرى.',
        'error'
      );
    } finally {
      button.disabled = false;
      button.removeAttribute('aria-busy');
    }
  });
  const loading = new WeakMap();
  async function loadPanels(card, button) {
    if (!card.querySelector('[data-flight-lazy]'))
      return;
    if (loading.has(card))
      return loading.get(card);
    const job = (async () => {
      const previous = button.textContent;
      button.disabled = true;
      button.setAttribute('aria-busy', 'true');
      button.textContent = document.documentElement.lang === 'en' ? 'Loading…' : 'جارٍ التحميل…';
      try {
        const query = new URLSearchParams({
          plan: root.dataset.plan,
          step: root.dataset.step,
          id: card.dataset.flightId
        });
        const endpoint = new URL(root.dataset.panelsUrl, window.location.href);
        endpoint.search = query.toString();
        const response = await fetch(endpoint, {
          credentials: 'same-origin'
        });
        if (!response.ok)
          throw new Error('load');
        const html = await response.text();
        const template = document.createElement('template');
        template.innerHTML = html;
        if (!template.content.querySelector('.flight-fares-panel') || !template.content.querySelector('dialog'))
          throw new Error('invalid');
        card.querySelector('[data-flight-lazy]').replaceWith(template.content);
        window.wijhaTranslateFragment?.(card);
        card.querySelectorAll('.flight-fare').forEach(f => f.hidden = withBaggage
          && Number(f.dataset.checkedBag) === 0);
      } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.textContent = previous;
        loading.delete(card);
      }
    })();
    loading.set(card, job);
    return job;
  }
  root.addEventListener('click', async event => {
    const trigger = event.target.closest('.flight-fares-toggle,[data-flight-details]');
    if (trigger) {
      try {
        await loadPanels(trigger.closest('.flight-card'), trigger);
      } catch (error) {
        window.wijhaNotify?.(
          document.documentElement.lang === 'en' ? 'Unable to load details. Try again.'
            : 'تعذر تحميل التفاصيل. حاول مرة أخرى.',
          'error'
        );
        return;
      }
    }
    const toggle = event.target.closest('.flight-fares-toggle');
    if (toggle) {
      const panel = document.getElementById(toggle.getAttribute('aria-controls')),
        opening = panel.hidden;
      panel.hidden = !opening;
      toggle.setAttribute('aria-expanded', String(opening));
      toggle.firstChild.textContent = opening ? 'إخفاء الأسعار ' : 'تحقق من الأسعار ';
    }
    const shift = event.target.closest('[data-fares-shift]');
    if (shift) {
      const rail = shift.closest('.flight-fares-panel').querySelector('.flight-fare-rail');
      rail.scrollBy({
        left: (document.documentElement.dir === 'rtl' ? -1 : 1) * (shift.dataset.faresShift === 'next' ? 1
          : -1) * (rail.querySelector('.flight-fare').getBoundingClientRect().width + 16),
        behavior: 'smooth'
      });
    }
    const details = event.target.closest('[data-flight-details]');
    if (details)
      document.getElementById(details.dataset.flightDetails).showModal();
    if (event.target.matches('dialog')) {
      const r = event.target.getBoundingClientRect();
      if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top
        || event.clientY > r.bottom)
        event.target.close();
    }
    const close = event.target.closest('[data-close-dialog]');
    if (close)
      close.closest('dialog').close();
  });
  root.querySelectorAll('dialog').forEach(dialog => dialog.addEventListener('click', event => {
    if (event.target !== dialog)
      return;
    const r = dialog.getBoundingClientRect();
    if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom)
      dialog.close();
  }));
  const calendar = root.querySelector('.fare-calendar'),
    wrap = root.querySelector('#flight-calendar-wrap'),
    toggle = root.querySelector('.calendar-toggle');
  toggle.addEventListener('click', () => {
    wrap.hidden = !wrap.hidden;
    toggle.setAttribute('aria-expanded', String(!wrap.hidden));
    toggle.querySelector('span').textContent = wrap.hidden ? 'عرض تقويم الأسعار' : 'إخفاء تقويم الأسعار';
  });
  if (calendar) {
    const rail = calendar.querySelector('.fare-days');
    calendar.querySelectorAll('[data-fare-shift]').forEach(button => button.addEventListener('click', () =>
      rail.scrollBy({
      left: (document.documentElement.dir === 'rtl' ? -1 : 1) * (button.dataset.fareShift === 'next' ? 1
        : -1) * rail.clientWidth,
      behavior: 'smooth'
    })));
    const active = rail.querySelector('[aria-current=date]');
    if (active) {
      const index = [...rail.children].indexOf(active);
      rail.scrollLeft = (document.documentElement.dir === 'rtl' ? -1
        : 1) * Math.max(0, index - 3) * active.offsetWidth;
    }
  }
  const focusId = root.dataset.focusedFlight;
  if (focusId && focusId !== '0') {
    const position = records.findIndex(d => String(d.flightId) === focusId);
    if (position >= 0)
      pageNumber = Math.floor(position / pageSize);
  }
  apply(false).then(() => {
    const focused = cache.get(focusId);
    if (focused && list.contains(focused))
      focused.querySelector('.flight-fares-toggle').click();
  });
})();
