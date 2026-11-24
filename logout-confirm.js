document.addEventListener('click', (event) => {
  const link = event.target.closest('a[href="logout.php"]');
  if (!link) return;

  event.preventDefault();
  if (document.querySelector('.logout-confirm')) return;

  const dialog = document.createElement('dialog');
  dialog.className = 'logout-confirm';
  dialog.setAttribute('aria-labelledby', 'logout-confirm-title');
  dialog.innerHTML = `
    <form method="dialog" class="logout-confirm-card">
      <h2 id="logout-confirm-title">Log out?</h2>
      <p>Are you sure you want to log out of your account?</p>
      <div class="logout-confirm-actions">
        <button type="submit" class="logout-stay">Cancel</button>
        <button type="button" class="logout-proceed">Log out</button>
      </div>
    </form>`;

  document.body.append(dialog);
  dialog.showModal();
  dialog.querySelector('.logout-proceed').addEventListener('click', () => {
    window.location.href = link.href;
  });
  dialog.addEventListener('close', () => dialog.remove());
  dialog.addEventListener('click', (e) => {
    if (e.target === dialog) dialog.close();
  });
});
