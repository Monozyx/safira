(() => {
  const page = document.body.dataset.page || '';
  const required = (document.body.dataset.roles || '').split(',').filter(Boolean);
  const tabSessionKey = 'safira-tab-session';
  window.SAFIRA_TAB_SESSION_KEY = tabSessionKey;
  const hasTabSession = sessionStorage.getItem(tabSessionKey) === 'active';
  const api = async (url, options = {}) => {
    const response = await fetch(url, { credentials: 'same-origin', ...options });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.error || 'Request failed.');
    return data;
  };
  window.safiraApi = api;
  document.addEventListener('click', async event => {
    const logout = event.target.closest('[data-logout]');
    if (!logout) return;
    event.preventDefault();
    if (!window.confirm('Log out of SAFIRA?')) return;
    try { await api('/api/logout', { method: 'POST' }); sessionStorage.removeItem(tabSessionKey); location.href = 'login.html'; }
    catch (error) { window.alert(error.message); }
  });
  window.SAFIRA_USER_READY = api('/api/session').then(({ user }) => {
    window.SAFIRA_USER = user;
    if (required.length && (!user || !hasTabSession)) { location.replace('login.html'); return null; }
    if (required.length && user && !required.includes(user.role)) {
      const home = user.role === 'admin' ? 'admin.html' : user.role === 'responder' ? 'responder.html' : 'index.html';
      location.replace(home); return null;
    }
    if ((page === 'login' || page === 'signup') && user && hasTabSession) {
      location.replace(user.role === 'admin' ? 'admin.html' : user.role === 'responder' ? 'responder.html' : 'index.html');
      return null;
    }
    document.body.classList.add('auth-ready');
    document.querySelectorAll('[data-user-name]').forEach(node => { node.textContent = user?.name || ''; });
    document.querySelectorAll('[data-role-only]').forEach(node => { node.hidden = !user || !node.dataset.roleOnly.split(',').includes(user.role); });
    return user;
  }).catch(() => {
    if (required.length) location.replace('login.html');
    else document.body.classList.add('auth-ready');
    return null;
  });

  const menuToggle = document.querySelector('.menu-toggle');
  const menu = document.getElementById('account-menu');
  const backdrop = document.getElementById('menu-backdrop');
  if (!menuToggle || !menu || !backdrop) return;
  const setOpen = open => {
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Close account menu' : 'Open account menu');
    menu.classList.toggle('open', open);
    menu.setAttribute('aria-hidden', String(!open));
    menu.inert = !open;
    backdrop.hidden = !open;
    document.body.classList.toggle('menu-open', open);
  };
  menuToggle.addEventListener('click', () => setOpen(menuToggle.getAttribute('aria-expanded') !== 'true'));
  backdrop.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', event => { if (event.key === 'Escape') setOpen(false); });
})();
