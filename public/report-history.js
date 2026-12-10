const historyList = document.getElementById('history-list');
async function loadHistory() {
  try {
    const { reports } = await safiraApi('/api?action=history'); historyList.replaceChildren();
    if (!reports.length) { historyList.textContent = 'You have not sent any reports yet.'; return; }
    reports.forEach(report => {
      const card = document.createElement('article'); card.className = 'card';
      const title = document.createElement('strong'); title.textContent = `${report.category} emergency - ${report.room}`;
      const status = document.createElement('span'); status.className = 'pill ' + report.status; status.textContent = report.status; status.style.marginLeft = '8px';
      const department = document.createElement('div'); department.textContent = 'Sent to: ' + report.department;
      const details = document.createElement('div'); details.textContent = report.details || '(no details)';
      const time = document.createElement('div'); time.className = 'meta'; time.textContent = 'Sent at ' + new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'medium' }).format(new Date(Number(report.created_at)));
      card.append(title, status, department, details, time); historyList.append(card);
    });
  } catch (error) { historyList.textContent = error.message || 'Could not load report history. Check your connection.'; }
}
window.SAFIRA_USER_READY.then(user => { if (user) { loadHistory(); setInterval(loadHistory, 5000); } });
