(() => {
  const root = document.documentElement;
  root.classList.add('wijha-loading');
  let tokens = new Set(['initial']),
    sequence = 0,
    shownAt = performance.now(),
    hideTimer,
    pendingDownloadNavigation = false,
    pendingDownloadTimer;
  const label = () => {
    const node = document.querySelector('[data-loader-label]');
    if (node)
      node.textContent = root.lang === 'en' ? 'Preparing your journey…' : 'بنجهّز رحلتك…';
  };
  function render() {
    clearTimeout(hideTimer);
    if (tokens.size) {
      root.classList.add('wijha-loading');
      label();
      document.querySelector('main')?.setAttribute('aria-busy', 'true');
    } else {
      hideTimer = setTimeout(() => {
        root.classList.remove('wijha-loading');
        document.querySelector('main')?.removeAttribute('aria-busy');
      }, Math.max(0, 300 - (performance.now() - shownAt)));
    }
  }
  function begin() {
    const token = ++sequence;
    if (!tokens.size)
      shownAt = performance.now();
    tokens.add(token);
    render();
    let finished = false;
    return () => {
      if (finished)
        return;
      finished = true;
      tokens.delete(token);
      render();
    };
  }
  function isFileDownload(url, element) {
    const filePath = /\.(?:xlsx?|csv|pdf|zip)$/i.test(url.pathname);
    const exportQuery = url.searchParams.has('export') || url.searchParams.has('download');
    const label = [element?.textContent, element?.title, element?.getAttribute?.('aria-label')]
      .filter(Boolean).join(' ');
    const excelLabel = /\b(?:excel|xlsx|xls)\b/i.test(label);
    return filePath || exportQuery || excelLabel;
  }
  function markDownloadNavigation() {
    pendingDownloadNavigation = true;
    clearTimeout(pendingDownloadTimer);
    pendingDownloadTimer = setTimeout(() => {
      pendingDownloadNavigation = false;
    }, 2000);
  }
  function clearDownloadNavigation() {
    pendingDownloadNavigation = false;
    clearTimeout(pendingDownloadTimer);
  }
  function formSubmitsDownload(form) {
    const action = new URL(form.action || location.href, location.href);
    return isFileDownload(action, null) || Array.from(form.elements).some(field =>
      field.name === 'export' || field.name === 'download'
    );
  }
  function reset() {
    tokens.clear();
    render();
  }
  window.wijhaLoading = {
    begin,
    reset
  };
  function isSilentFetch(args) {
    try {
      const request = args[0] instanceof Request ? args[0] : null;
      const headers = new Headers(args[1]?.headers || request?.headers || undefined);
      return headers.get('X-Wijha-Silent-Request') === '1';
    } catch (_error) {
      return false;
    }
  }
  const originalFetch = window.fetch;
  if (originalFetch)
    window.fetch = async function (...args) {
    if (isSilentFetch(args))
      return originalFetch.apply(this, args);
    const finish = begin();
    try {
      const response = await originalFetch.apply(this, args);
      response.clone().arrayBuffer().then(finish, finish);
      return response;
    } catch (error) {
      finish();
      throw error;
    }
  };
  document.addEventListener('DOMContentLoaded', () => {
    label();
    tokens.delete('initial');
    render();
  });
  window.addEventListener('load', () => {
    tokens.delete('initial');
    render();
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted)
      reset();
  });
  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey
      || event.altKey)
      return;
    const target = event.target;
    const link = target instanceof Element ? target.closest('a[href]') : null;
    if (!link || link.getAttribute('href')?.startsWith('#') || link.hasAttribute('download') || link.target
      && link.target !== '_self')
      return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !/^https?:$/.test(url.protocol))
      return;
    if (isFileDownload(url, link)) {
      markDownloadNavigation();
      return;
    }
    clearDownloadNavigation();
    if (url.pathname === location.pathname && url.search === location.search && url.hash)
      return;
    const finish = begin();
    queueMicrotask(() => {
      if (event.defaultPrevented)
        finish();
    });
  });
  document.addEventListener('submit', event => {
    const form = event.target;
    // Closing a native <dialog> uses a submit event with method="dialog".
    // It does not navigate, so it must never start the page loading overlay.
    if (form.method === 'dialog' || event.submitter?.formMethod === 'dialog')
      return;
    if (event.defaultPrevented || form.target && form.target !== '_self')
      return;
    if (formSubmitsDownload(form)) {
      markDownloadNavigation();
      return;
    }
    clearDownloadNavigation();
    const finish = begin();
    queueMicrotask(() => {
      if (event.defaultPrevented)
        finish();
    });
  });
  window.addEventListener('beforeunload', () => {
    if (pendingDownloadNavigation) {
      clearDownloadNavigation();
      return;
    }
    begin();
  });
})();
