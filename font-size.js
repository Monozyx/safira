(() => {
  const userId = document.body?.dataset.fontUser;
  if (!userId) return;
  const storageKey = `safira-font-size-${userId}`;
  const allowedSizes = new Set(Array.from({ length: 22 }, (_, index) => String(index + 11)));
  const root = document.documentElement;
  const selector = document.getElementById('font-size-setting');
  const status = document.getElementById('font-size-status');
  const themeSelector = document.getElementById('theme-setting');
  const themeStorageKey = `safira-theme-${userId}`;
  const allowedThemes = new Set(['light', 'modern', 'grey', 'matte']);

  let savedSize = '16';
  try {
    const storedSize = localStorage.getItem(storageKey);
    if (storedSize && allowedSizes.has(storedSize)) savedSize = storedSize;
  } catch (error) {
    // Keep the default size when browser storage is unavailable.
  }

  const applySize = size => {
    root.style.setProperty('--user-font-size', `${size}px`);
  };

  applySize(savedSize);
  let savedTheme = 'light';
  try {
    const storedTheme = localStorage.getItem(themeStorageKey);
    if (storedTheme === 'dark') savedTheme = 'modern';
    else if (storedTheme && allowedThemes.has(storedTheme)) savedTheme = storedTheme;
  } catch (error) {
    // Keep the light theme when browser storage is unavailable.
  }

  const applyTheme = theme => {
    if (theme === 'light') delete root.dataset.theme;
    else root.dataset.theme = theme;
  };

  applyTheme(savedTheme);
  if (themeSelector) {
    themeSelector.value = savedTheme;
    themeSelector.addEventListener('change', () => {
      const theme = allowedThemes.has(themeSelector.value) ? themeSelector.value : 'light';
      applyTheme(theme);
      try {
        localStorage.setItem(themeStorageKey, theme);
      } catch (error) {
        // Keep the selected theme for the current page when storage is unavailable.
      }
    });
  }

  if (selector) {
    selector.value = savedSize;
    selector.addEventListener('change', () => {
      const size = allowedSizes.has(selector.value) ? selector.value : '16';
      applySize(size);
      try {
        localStorage.setItem(storageKey, size);
      } catch (error) {
        if (status) status.textContent = 'Your choice applies until you close this browser.';
      }
    });
  }
})();
