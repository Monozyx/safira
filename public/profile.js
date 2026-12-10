const profileDetails = document.getElementById('profile-details');
const displayValue = value => value && String(value).trim() ? value : 'Not provided';
function addProfileRow(label, value) { const row = document.createElement('div'); row.className = 'profile-row'; const title = document.createElement('strong'); title.textContent = label; const text = document.createElement('span'); text.textContent = displayValue(value); row.append(title, text); profileDetails.append(row); }
window.SAFIRA_USER_READY.then(async user => {
  if (!user) return;
  const home = user.role === 'admin' ? 'admin.html' : user.role === 'responder' ? 'responder.html' : 'index.html'; document.getElementById('profile-back').href = home;
  try {
    const { profile, editable } = await safiraApi('/api/profile');
    [['First name', profile.first_name], ['Middle name', profile.middle_name], ['Last name', profile.last_name], ['ID number', profile.username], ['Account type', profile.role[0].toUpperCase() + profile.role.slice(1)]].forEach(([a,b]) => addProfileRow(a,b));
    if (profile.role === 'responder') addProfileRow('Department', profile.department);
    const editButton = document.getElementById('edit-profile-button'); const form = document.getElementById('profile-edit-form');
    if (!editable) return;
    editButton.hidden = false; form.elements.first_name.value = profile.first_name || ''; form.elements.middle_name.value = profile.middle_name || ''; form.elements.last_name.value = profile.last_name || '';
    editButton.addEventListener('click', () => { profileDetails.hidden = true; editButton.hidden = true; form.hidden = false; });
    document.getElementById('cancel-profile-edit').addEventListener('click', () => { form.hidden = true; profileDetails.hidden = false; editButton.hidden = false; });
    form.addEventListener('submit', async event => { event.preventDefault(); document.getElementById('profile-error').textContent = ''; try { const data = await safiraApi('/api/profile', { method:'POST', body:new URLSearchParams(new FormData(form)) }); document.getElementById('profile-success').textContent = data.message; document.getElementById('profile-success').hidden = false; location.reload(); } catch (error) { document.getElementById('profile-error').textContent = error.message; } });
  } catch (error) { profileDetails.textContent = error.message; }
});
