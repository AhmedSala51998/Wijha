(() => {
  const read = key => {
    try {
      const data = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(data) ? data : [];
    } catch {
      return [];
    }
  };
  const write = (key, value) => {
    try {
      localStorage.setItem(key, JSON.stringify(value));
    } catch {}
  };
  let saved = read('wijha-saved-routes').filter(Number.isInteger),
    filter = 'all';
  function sync() {
    document.querySelectorAll('[data-save-route]').forEach(button => {
      const selected = saved.includes(Number(button.dataset.saveRoute));
      button.textContent = selected ? '♥' : '♡';
      button.setAttribute('aria-pressed', String(selected));
    });
    let visible = 0;
    document.querySelectorAll('[data-home-flight]').forEach(card => {
      card.hidden = filter === 'direct' ? card.dataset.direct !== '1' : filter === 'saved'
        ? !saved.includes(Number(card.dataset.homeFlight)) : false;
      if (!card.hidden)
        visible++;
    });
    document.querySelectorAll('[data-saved-count]').forEach(el => el.textContent = saved.length);
    const empty = document.querySelector('.home-routes-empty');
    if (empty)
      empty.hidden = visible !== 0;
  }
  let authenticated = false,
    favoriteCsrf = '',
    ready = false;
  const buttons = [...document.querySelectorAll('[data-save-route]')];
  const notify = (ar, en, type = 'error') => window.wijhaNotify?.(document.documentElement.lang === 'en' ? en
    : ar, type);
  const hydrated = (async () => {
    if (!buttons.length && !document.querySelector('.account-workspace')) {
      ready = true;
      return;
    }
    buttons.forEach(b => b.disabled = true);
    try {
      let response = await fetch('favorite-state', {
        credentials: 'same-origin'
      });
      if (!response.ok)
        throw new Error('state');
      let state = await response.json();
      authenticated = state.authenticated;
      favoriteCsrf = state.csrf || '';
      if (authenticated && saved.length) {
        const form = new FormData();
        form.append('csrf', favoriteCsrf);
        saved.slice(0, 200).forEach(id => form.append('ids[]', id));
        response = await fetch('favorite-state', {
          method: 'POST',
          body: form,
          credentials: 'same-origin'
        });
        if (!response.ok)
          throw new Error('import');
        state = await response.json();
        write('wijha-saved-routes', []);
        if (location.pathname.endsWith('/favorites')) {
          location.reload();
          return;
        }
      }
      if (authenticated)
        saved = state.ids;
      ready = true;
      sync();
    } catch (e) {
      notify(
        'تعذر مزامنة المفضلة. حدّث الصفحة وحاول مرة أخرى.',
        'Could not sync favorites. Refresh and try again.'
      );
    } finally {
      buttons.forEach(b => b.disabled = false);
    }
  })();
  buttons.forEach(button => button.addEventListener('click', async () => {
    await hydrated;
    if (!ready)
      return;
    const id = Number(button.dataset.saveRoute);
    button.disabled = true;
    try {
      if (authenticated) {
        const form = new FormData();
        form.append('csrf', favoriteCsrf);
        form.append('id', id);
        form.append('service_action', 'favorite');
        const response = await fetch('favorites', {
          method: 'POST',
          body: form,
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
        saved = result.saved ? [...new Set([...saved, id])] : saved.filter(v => v !== id);
        notify(result.message, result.message, 'success');
      } else {
        saved = saved.includes(id) ? saved.filter(v => v !== id) : [...saved, id];
        write('wijha-saved-routes', saved);
        notify(
          'حُفظ الاختيار على جهازك. سجّل الدخول لمزامنته مع حسابك.',
          'Saved on this device. Sign in to sync with your account.',
          'success'
        );
      }
      sync();
    } catch (e) {
      notify('تعذر حفظ المفضلة. حاول مرة أخرى.', 'Could not save favorites. Try again.');
    } finally {
      button.disabled = false;
    }
  }));
  document.querySelectorAll('[data-home-routes]').forEach(button => button.addEventListener('click', () => {
    filter = button.dataset.homeRoutes;
    document.querySelectorAll('[data-home-routes]').forEach(b => b.classList.toggle('is-active', b === button));
    sync();
  }));
  sync();
  function renderRecent() {
    const root = document.querySelector('[data-recent-searches]');
    if (!root)
      return;
    const items = read('wijha-recent-searches').filter(v => v && typeof v.from === 'string'
      && typeof v.to === 'string').slice(
      0,
      4
    );
    root.replaceChildren();
    if (!items.length) {
      const p = document.createElement('p');
      p.className = 'muted';
      p.textContent = 'عمليات البحث التي تجريها على هذا الجهاز ستظهر هنا.';
      root.append(p);
    }
    for (const item of items) {
      const a = document.createElement('a');
      a.className = 'recent-route';
      const params = new URLSearchParams({
        page: 'search',
        kind: 'flight',
        from: item.from,
        to: item.to,
        date: item.date >= new Date().toLocaleDateString('en-CA') ? item.date
          : new Date().toLocaleDateString('en-CA'),
        trip: 'oneway'
      });
      a.href = '?' + params;
      const title = document.createElement('strong');
      title.textContent = item.from + ' ← ' + item.to;
      const hint = document.createElement('small');
      hint.textContent = 'أعد البحث عن هذا المسار ↗';
      a.append(title, hint);
      root.append(a);
    }
  }
  renderRecent();
  document.querySelector('[data-clear-recent]')?.addEventListener('click', () => {
    write('wijha-recent-searches', []);
    renderRecent();
  });
  document.querySelectorAll('form').forEach(form => {
    if (!form.querySelector('[data-flight-controls]'))
      return;
    form.addEventListener('submit', () => {
      const controls = form.querySelector('[data-flight-controls]');
      if (controls.closest('fieldset')?.disabled)
        return;
      const from = controls.querySelector('[name=from]').value.trim(),
        to = controls.querySelector('[name=to]').value.trim(),
        date = controls.querySelector('[name=date]').value;
      if (!from || !to)
        return;
      write('wijha-recent-searches', [
        {
        from,
        to,
        date
      },
        ...read('wijha-recent-searches').filter(v => v.from !== from || v.to !== to)
      ].slice(0, 4));
    });
  });
})();
