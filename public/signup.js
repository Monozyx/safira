const roleSelect = document.getElementById('role');
const codeBox = document.getElementById('code-box');
const staffCode = document.getElementById('code');
function updateCodeVisibility() { const responder = roleSelect.value !== 'reporter'; codeBox.hidden = !responder; staffCode.required = responder; }
roleSelect.addEventListener('change', updateCodeVisibility);
updateCodeVisibility();
document.getElementById('signup-form').addEventListener('submit', async event => {
  event.preventDefault(); const form = event.currentTarget; const button = form.querySelector('button[type="submit"]'); button.disabled = true;
  document.getElementById('signup-error').textContent = '';
  try { const data = await safiraApi('/api/signup', { method: 'POST', body: new URLSearchParams(new FormData(form)) }); sessionStorage.setItem(window.SAFIRA_TAB_SESSION_KEY, 'active'); location.href = data.home; }
  catch (error) { document.getElementById('signup-error').textContent = error.message; }
  finally { button.disabled = false; }
});
