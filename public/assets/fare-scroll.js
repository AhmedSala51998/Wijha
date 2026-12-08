(() => {
  if (document.querySelector('.flight-search-page'))
    return;
  const calendar = document.querySelector('.fare-calendar');
  if (!calendar)
    return;
  const rail = calendar.querySelector('.fare-days');
  const cards = [...rail.querySelectorAll('.fare-day')];
  const previous = calendar.querySelector('[data-fare-shift="previous"]');
  const next = calendar.querySelector('[data-fare-shift="next"]');
  if (!rail || !previous || !next || !cards.length)
    return;
  const rtl = document.documentElement.dir === 'rtl',
    gap = 7;
  let visible = 1,
    first = 0;
  function go(smooth = false) {
    const width = cards[0].getBoundingClientRect().width;
    rail.scrollTo({
      left: (rtl ? -1 : 1) * first * (width + gap),
      behavior: smooth ? 'smooth' : 'auto'
    });
    previous.disabled = first === 0;
    next.disabled = first >= cards.length - visible;
  }
  function layout() {
    const width = rail.getBoundingClientRect().width;
    visible = Math.max(1, Math.floor((width + gap) / 90));
    rail.style.setProperty(
      '--fare-card-width',
      ((width - (visible - 1) * gap) / visible).toFixed(3) + 'px'
    );
    first = Math.min(first, cards.length - visible);
    go();
  }
  previous.addEventListener('click', () => {
    first = Math.max(0, first - visible);
    go(true);
  });
  next.addEventListener('click', () => {
    first = Math.min(cards.length - visible, first + visible);
    go(true);
  });
  let pending;
  rail.addEventListener('click', async event => {
    const day = event.target.closest('.fare-day');
    if (!day || !rail.contains(day))
      return;
    event.preventDefault();
    if (day.getAttribute('aria-current') === 'date')
      return;
    pending?.abort();
    pending = new AbortController();
    const previousDay = rail.querySelector('.fare-day[aria-current="date"]');
    previousDay?.classList.remove('selected');
    previousDay?.removeAttribute('aria-current');
    day.classList.add('selected');
    day.setAttribute('aria-current', 'date');
    const list = document.querySelector('main .section > .list');
    calendar.setAttribute('aria-busy', 'true');
    list?.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(day.href, {
        signal: pending.signal,
        headers: {
          'Accept': 'text/html'
        }
      });
      if (!response.ok)
        throw new Error('Unable to load flights');
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      const fresh = doc.querySelector('main .section > .list');
      if (!fresh || !list)
        throw new Error('Results not found');
      window.wijhaTranslateFragment?.(fresh);
      list.replaceWith(fresh);
      const currentPages = document.querySelector('main .section > .pagination');
      const freshPages = doc.querySelector('main .section > .pagination');
      if (currentPages && freshPages) {
        window.wijhaTranslateFragment?.(freshPages);
        currentPages.replaceWith(freshPages);
      } else if (currentPages)
        currentPages.remove();else if (freshPages) {
        window.wijhaTranslateFragment?.(freshPages);
        fresh.after(freshPages);
      }
      const date = new URL(day.href).searchParams.get('date');
      const dateField = document.querySelector('#results-filters [data-filter="flight"] [name="date"]');
      if (dateField)
        dateField.value = date || '';
      history.replaceState(history.state, '', day.href);
    } catch (error) {
      if (error.name === 'AbortError')
        return;
      day.classList.remove('selected');
      day.removeAttribute('aria-current');
      previousDay?.classList.add('selected');
      previousDay?.setAttribute('aria-current', 'date');
      location.assign(day.href);
    } finally {
      calendar.removeAttribute('aria-busy');
      document.querySelector('main .section > .list')?.removeAttribute('aria-busy');
    }
  });
  new ResizeObserver(layout).observe(rail);
  layout();
})();
