(() => {
  const root = document.documentElement;
  const adminMode = Boolean(document.querySelector('[data-admin-theme-toggle]'))
    || document.body.classList.contains('admin-page');
  const key = adminMode ? 'wijha-admin-theme' : 'wijha-theme';
  const selector = adminMode ? '[data-admin-theme-toggle]' : '[data-theme-toggle]';
  const english = root.lang === 'en';
  function render() {
    const dark = root.dataset.theme === 'dark';
    document.querySelectorAll(selector).forEach(button => {
      button.setAttribute('aria-pressed', String(dark));
      button.setAttribute(
        'aria-label',
        english ? dark ? 'Switch to light mode' : 'Switch to dark mode' : dark ? 'تفعيل الوضع الفاتح'
          : 'تفعيل الوضع الداكن'
      );
      const label = button.querySelector('.theme-label');
      if (label)
        label.textContent = english ? dark ? 'Light mode' : 'Dark mode' : dark ? 'الوضع الفاتح'
          : 'الوضع الداكن';
      const icon = button.querySelector('.admin-theme-icon');
      if (icon)
        icon.textContent = dark ? '☼' : '◐';
    });
  }
  document.addEventListener('click', event => {
    const button = event.target.closest(selector);
    if (!button)
      return;
    event.preventDefault();
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try {
      localStorage.setItem(key, root.dataset.theme);
    } catch (e) {}
    render();
  });
  render();
})();
