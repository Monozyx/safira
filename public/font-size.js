window.SAFIRA_USER_READY?.then(user => {
  if (!user) return;
  const storageKey = `safira-font-size-${user.id}`;
  const themeStorageKey = `safira-theme-${user.id}`;
  const allowedSizes = new Set(Array.from({ length: 22 }, (_, index) => String(index + 11)));
  const allowedThemes = new Set(['light', 'modern', 'grey', 'matte']);
  const root = document.documentElement;
  const selector = document.getElementById('font-size-setting');
  const status = document.getElementById('font-size-status');
  const themeSelector = document.getElementById('theme-setting');
  if (selector && !selector.options.length) {
    for (let size = 11; size <= 32; size++) { const option = document.createElement('option'); option.value = String(size); option.textContent = String(size); selector.append(option); }
  }
  let savedSize = '16'; let savedTheme = 'light';
  try {
    const storedSize = localStorage.getItem(storageKey); if (storedSize && allowedSizes.has(storedSize)) savedSize = storedSize;
    const storedTheme = localStorage.getItem(themeStorageKey); if (storedTheme === 'dark') savedTheme = 'modern'; else if (storedTheme && allowedThemes.has(storedTheme)) savedTheme = storedTheme;
  } catch {}
  root.style.setProperty('--user-font-size', `${savedSize}px`);
  if (savedTheme === 'light') delete root.dataset.theme; else root.dataset.theme = savedTheme;
  if (selector) { selector.value = savedSize; selector.addEventListener('change', () => { const size = allowedSizes.has(selector.value) ? selector.value : '16'; root.style.setProperty('--user-font-size', `${size}px`); try { localStorage.setItem(storageKey, size); } catch { if (status) status.textContent = 'Your choice applies until you close this browser.'; } }); }
  if (themeSelector) { themeSelector.value = savedTheme; themeSelector.addEventListener('change', () => { const theme = allowedThemes.has(themeSelector.value) ? themeSelector.value : 'light'; if (theme === 'light') delete root.dataset.theme; else root.dataset.theme = theme; try { localStorage.setItem(themeStorageKey, theme); } catch {} }); }
});
