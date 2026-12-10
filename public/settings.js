window.SAFIRA_USER_READY.then(async user => {
  if (!user) return;
  document.getElementById('settings-back').href = user.role === 'admin' ? 'admin.html' : user.role === 'responder' ? 'responder.html' : 'index.html';
  if (user.role !== 'reporter') return;
  const section = document.getElementById('notification-settings'); section.hidden = false;
  const form = document.getElementById('settings-form');
  try { const { preferences } = await safiraApi('/api/settings'); Object.keys(preferences).forEach(key => { if (form.elements[key]) form.elements[key].checked = Boolean(preferences[key]); }); }
  catch (error) { document.getElementById('settings-error').textContent = error.message; }
  form.addEventListener('submit', async event => {
    event.preventDefault(); document.getElementById('settings-error').textContent = ''; document.getElementById('settings-success').textContent = '';
    try { const data = await safiraApi('/api/settings', { method: 'POST', body: new URLSearchParams(new FormData(form)) }); document.getElementById('settings-success').textContent = data.message; }
    catch (error) { document.getElementById('settings-error').textContent = error.message; }
  });
});
