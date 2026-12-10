document.getElementById('change-password-form').addEventListener('submit', async event => {
  event.preventDefault(); const form = event.currentTarget; const button = form.querySelector('button'); button.disabled = true;
  document.getElementById('password-error').textContent = ''; document.getElementById('password-message').textContent = '';
  try { const data = await safiraApi('/api/change-password', { method: 'POST', body: new URLSearchParams(new FormData(form)) }); document.getElementById('password-message').textContent = data.message; form.reset(); }
  catch (error) { document.getElementById('password-error').textContent = error.message; }
  finally { button.disabled = false; }
});
