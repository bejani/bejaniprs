(() => {
  const storageKey = 'bejaniprs-theme';
  const root = document.documentElement;
  const validTheme = (value) => value === 'light' || value === 'dark';
  let theme = 'light';

  try {
    const savedTheme = localStorage.getItem(storageKey);
    if (validTheme(savedTheme)) {
      theme = savedTheme;
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
      theme = 'dark';
    }
  } catch (_) {
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
      theme = 'dark';
    }
  }

  root.dataset.theme = theme;

  const updateThemeControls = () => {
    const isDark = root.dataset.theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      const label = button.querySelector('[data-theme-label]');
      const icon = button.querySelector('[data-theme-icon]');
      const action = isDark ? 'روشن' : 'تاریک';
      button.setAttribute('aria-label', `فعال‌کردن حالت ${action}`);
      button.setAttribute('aria-pressed', String(isDark));
      button.title = `تغییر به حالت ${action}`;
      if (label) label.textContent = `حالت ${action}`;
      if (icon) icon.textContent = isDark ? '☼' : '◐';
    });

    const themeColor = document.querySelector('meta[name="theme-color"]');
    if (themeColor) themeColor.content = isDark ? '#102330' : '#0b8584';
  };

  const bindThemeControls = () => {
    updateThemeControls();
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      button.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try {
          localStorage.setItem(storageKey, root.dataset.theme);
        } catch (_) {
          // Keep the selected theme for this page even when storage is unavailable.
        }
        updateThemeControls();
      });
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindThemeControls, { once: true });
  } else {
    bindThemeControls();
  }
})();
