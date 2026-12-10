document.getElementById('login-form').addEventListener('submit', async event => {
  event.preventDefault();
  const form = event.currentTarget;
  const button = form.querySelector('button[type="submit"]');
  button.disabled = true;
  document.getElementById('login-error').textContent = '';
  try {
    const data = await safiraApi('/api/login', { method: 'POST', body: new URLSearchParams(new FormData(form)) });
    location.href = data.home;
  } catch (error) { document.getElementById('login-error').textContent = error.message; }
  finally { button.disabled = false; }
});
