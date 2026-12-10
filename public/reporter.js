const $ = id => document.getElementById(id);
let currentReportId = null;
let statusTimer = null;
const esc = value => String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

async function refreshAnnouncements() {
  try {
    const { announcements = [] } = await safiraApi('/api?action=announcements');
    $('announcement-count').hidden = !announcements.length;
    $('announcement-count').textContent = announcements.length > 9 ? '9+' : String(announcements.length);
    $('announcement-list').innerHTML = announcements.length ? announcements.map(a => `<article class="card"><strong>${esc(a.title)}</strong><p>${esc(a.message).replace(/\n/g, '<br>')}</p><small>Posted by ${esc(a.author)} · ${new Date(a.created_at).toLocaleString()}</small></article>`).join('') : '<p>No announcements.</p>';
  } catch { $('announcement-list').textContent = 'Could not load announcements.'; }
}
function setAnnouncementsOpen(open) { $('announcement-panel').hidden = !open; $('announcement-toggle').setAttribute('aria-expanded', String(open)); }
$('announcement-toggle').addEventListener('click', () => setAnnouncementsOpen($('announcement-panel').hidden));
$('announcement-close').addEventListener('click', () => setAnnouncementsOpen(false));
document.addEventListener('keydown', event => { if (event.key === 'Escape') setAnnouncementsOpen(false); });
$('announcement-form').addEventListener('submit', async event => {
  event.preventDefault(); const button = event.currentTarget.querySelector('button[type="submit"]'); button.disabled = true; $('announcement-error').textContent = '';
  try { await safiraApi('/api?action=create_announcement', { method: 'POST', body: new URLSearchParams({ title: $('announcement-title').value, message: $('announcement-message').value }) }); event.currentTarget.reset(); await refreshAnnouncements(); }
  catch (error) { $('announcement-error').textContent = error.message; }
  finally { button.disabled = false; }
});

$('send').addEventListener('click', async () => {
  const category = document.querySelector('input[name="category"]:checked'); $('err').textContent = '';
  if (!category) { $('err').textContent = 'Choose an emergency type.'; return; }
  if (!$('room').value.trim()) { $('err').textContent = 'Enter the room number.'; return; }
  $('send').disabled = true;
  try {
    const report = await safiraApi('/api?action=create', { method: 'POST', body: new URLSearchParams({ category: category.value, room: $('room').value, details: $('details').value }) });
    currentReportId = report.id; $('dept').textContent = report.department; $('status').textContent = report.status; $('status').className = 'pill ' + report.status; $('form-view').hidden = true; $('done-view').hidden = false; pollStatus();
  } catch (error) { $('err').textContent = error.message || 'Could not send. Try again.'; $('send').disabled = false; }
});
async function pollStatus() {
  clearInterval(statusTimer);
  statusTimer = setInterval(async () => {
    try {
      const report = await safiraApi('/api?action=get&id=' + encodeURIComponent(currentReportId));
      const previous = $('status').textContent;
      $('status').textContent = report.status; $('status').className = 'pill ' + report.status;
      if (report.status !== previous) {
        const prefs = await safiraApi('/api/settings').catch(() => ({ preferences: {} }));
        const enabled = report.status === 'Reported' ? prefs.preferences.report_received : report.status === 'Responding' ? prefs.preferences.responder_responding : report.status === 'Resolved' ? prefs.preferences.report_resolved : false;
        if (enabled) { $('report-notification').textContent = `Report status updated: ${report.status}`; $('report-notification').hidden = false; }
      }
      if (report.status === 'Resolved') clearInterval(statusTimer);
    } catch { clearInterval(statusTimer); }
  }, 2500);
}
$('again').addEventListener('click', () => { clearInterval(statusTimer); currentReportId = null; $('status').textContent = ''; $('report-notification').hidden = true; document.querySelectorAll('input[name="category"]').forEach(input => { input.checked = false; }); $('room').value = ''; $('details').value = ''; $('send').disabled = false; $('done-view').hidden = true; $('form-view').hidden = false; });

async function initReporter() {
  const user = await window.SAFIRA_USER_READY; if (!user) return;
  if (user.role === 'admin') {
    $('reporter-layout').classList.remove('reporter-only'); $('history-view').hidden = false;
    try {
      const { reporters } = await safiraApi('/api/reporters');
      reporters.forEach(reporter => { const option = document.createElement('option'); option.value = reporter.id; option.textContent = `${reporter.name} (${reporter.username})`; $('reporter-select').append(option); });
    } catch (error) { $('history-list').textContent = error.message; }
    $('reporter-select').addEventListener('change', loadAdminHistory);
  }
  await refreshAnnouncements(); setInterval(refreshAnnouncements, 30000);
}
async function loadAdminHistory() {
  const id = $('reporter-select').value;
  if (!id) { $('history-list').textContent = 'Select a reporter to view their report history.'; return; }
  try {
    const { reports } = await safiraApi('/api?action=history&reporter_id=' + encodeURIComponent(id));
    $('history-list').replaceChildren();
    if (!reports.length) { $('history-list').textContent = 'This reporter has not sent any reports yet.'; return; }
    reports.forEach(report => {
      const card = document.createElement('article'); card.className = 'card';
      const title = document.createElement('strong'); title.textContent = `${report.category} emergency - ${report.room}`;
      const status = document.createElement('span'); status.className = 'pill ' + report.status; status.textContent = report.status; status.style.marginLeft = '8px';
      const details = document.createElement('p'); details.textContent = report.details || '(no details)';
      const meta = document.createElement('small'); meta.textContent = `${report.department} · ${new Date(Number(report.created_at)).toLocaleString()}`;
      card.append(title, status, details, meta); $('history-list').append(card);
    });
  } catch (error) { $('history-list').textContent = error.message; }
}
initReporter();
