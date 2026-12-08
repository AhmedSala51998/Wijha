(() => {
  const toggle = document.querySelector('[data-admin-menu-toggle]');
  const sidebar = document.getElementById('admin-sidebar');
  const bar = document.querySelector('.admin-mobile-menu-bar');
  const tools = bar?.querySelector('.admin-mobile-menu-tools');
  const actions = document.querySelector('.admin-topbar-actions');
  const closers = document.querySelectorAll('[data-admin-menu-close]');
  if (!toggle || !sidebar)
    return;
  const backdrop = document.querySelector('.admin-sidebar-backdrop');
  const closeButton = sidebar.querySelector('.admin-sidebar-close');
  const actionHome = actions?.parentElement;
  const actionPlaceholder = actions ? document.createComment('admin-topbar-actions') : null;
  if (actions && actionHome)
    actionHome.insertBefore(actionPlaceholder, actions);
  function placeResponsiveActions() {
    if (!actions || !tools || !actionPlaceholder?.parentNode)
      return;
    if (window.innerWidth <= 900) {
      if (!tools.contains(actions))
        tools.append(actions);
    } else if (actions.parentElement !== actionHome)
      actionHome.insertBefore(actions, actionPlaceholder.nextSibling);
  }
  placeResponsiveActions();
  let previousFocus = null;
  function openMenu() {
    previousFocus = document.activeElement;
    document.body.classList.add('admin-menu-open');
    toggle.setAttribute('aria-expanded', 'true');
    if (backdrop)
      backdrop.hidden = false;
    requestAnimationFrame(() => closeButton?.focus());
  }
  function closeMenu(restore = true) {
    document.body.classList.remove('admin-menu-open');
    toggle.setAttribute('aria-expanded', 'false');
    if (backdrop)
      backdrop.hidden = true;
    if (restore)
      (previousFocus instanceof HTMLElement ? previousFocus : toggle).focus({
      preventScroll: true
    });
    previousFocus = null;
  }
  toggle.addEventListener('click', openMenu);
  closers.forEach(button => button.addEventListener('click', () => closeMenu()));
  sidebar.querySelectorAll('.admin-menu-link').forEach(link => link.addEventListener('click', () =>
    closeMenu(false)));
  document.addEventListener('keydown', event => {
    if (!document.body.classList.contains('admin-menu-open'))
      return;
    if (event.key === 'Escape') {
      event.preventDefault();
      closeMenu();
      return;
    }
    if (event.key === 'Tab') {
      const focusable = [...sidebar.querySelectorAll('a[href],button:not([disabled])')].filter(el =>
        el.offsetParent !== null);
      if (!focusable.length)
        return;
      const first = focusable[0],
        last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });
  window.addEventListener('resize', () => {
    placeResponsiveActions();
    if (window.innerWidth > 900 && document.body.classList.contains('admin-menu-open'))
      closeMenu(false);
  });
})();
