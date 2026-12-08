(() => {
  const button = document.querySelector('.mobile-menu-button');
  const nav = document.getElementById('site-nav');
  if (!button || !nav)
    return;
  document.body.classList.add('nav-ready');
  const isPublic = document.body.classList.contains('public-site');
  const mobile = window.matchMedia('(max-width: 700px)');
  let overlay = null;
  if (isPublic) {
    overlay = document.createElement('button');
    overlay.type = 'button';
    overlay.className = 'nav-drawer-overlay';
    overlay.setAttribute(
      'aria-label',
      document.documentElement.lang === 'en' ? 'Close navigation' : 'إغلاق القائمة الجانبية'
    );
    overlay.tabIndex = -1;
    document.body.append(overlay);
  }
  const setOpen = open => {
    button.setAttribute('aria-expanded', String(open));
    button.setAttribute(
      'aria-label',
      document.documentElement.lang === 'en' ? open ? 'Close menu' : 'Open menu' : open ? 'إغلاق القائمة'
        : 'فتح القائمة'
    );
    if (isPublic) {
      document.body.classList.toggle('nav-open', open && mobile.matches);
      nav.inert = mobile.matches && !open;
    }
  };
  button.addEventListener('click', () => {
    const open = button.getAttribute('aria-expanded') !== 'true';
    setOpen(open);
    if (open && isPublic) {
      const first = nav.querySelector('a');
      if (first)
        first.focus({
        preventScroll: true
      });
    }
  });
  if (overlay)
    overlay.addEventListener('click', () => {
    setOpen(false);
    button.focus({
      preventScroll: true
    });
  });
  nav.addEventListener('click', e => {
    if (e.target.closest('a'))
      setOpen(false);
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      button.focus({
        preventScroll: true
      });
    }
  });
  const syncViewport = () => {
    if (!mobile.matches) {
      setOpen(false);
      nav.inert = false;
    } else if (isPublic) {
      setOpen(false);
    }
  };
  if (mobile.addEventListener)
    mobile.addEventListener('change', syncViewport);else mobile.addListener(syncViewport);
  syncViewport();
})();
