let adminView = 'day';
const $ = id => document.getElementById(id);
function setAdminView(view) { adminView = view; $('tab-day').classList.toggle('on', view === 'day'); $('tab-month').classList.toggle('on', view === 'month'); $('period-date').hidden = view !== 'day'; $('period-month').hidden = view !== 'month'; loadAdminStats(); }
function renderAdminHistory(container, rows, view, label) {
  container.replaceChildren(); if (!rows.length) { container.textContent = 'No reports yet.'; return; }
  const table = document.createElement('table'); table.className = 'history'; const head = table.insertRow();
  [label, 'Total', 'Reported', 'Resp.', 'Resolved'].forEach(name => { const cell = document.createElement('th'); cell.textContent = name; head.append(cell); });
  rows.forEach(row => { const tr = table.insertRow(); const link = document.createElement('a'); link.href = '#'; link.textContent = view === 'month' ? new Date(`${row.period}-01T00:00:00`).toLocaleDateString(undefined, { month: 'long', year: 'numeric' }) : new Date(`${row.period}T00:00:00`).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }); link.addEventListener('click', event => { event.preventDefault(); setAdminView(view); (view === 'month' ? $('period-month') : $('period-date')).value = row.period; loadAdminStats(); }); tr.insertCell().append(link); ['total','reported','responding','resolved'].forEach(key => { tr.insertCell().textContent = row[key]; }); }); container.append(table);
}
async function loadAdminStats() {
  const params = new URLSearchParams({ action: 'admin_stats', view: adminView, value: adminView === 'month' ? $('period-month').value : $('period-date').value });
  try {
    const data = await safiraApi('/api?' + params);
    $('period-label').textContent = data.label; $('n-total').textContent = data.stats.total; $('n-reported').textContent = data.stats.reported; $('n-responding').textContent = data.stats.responding; $('n-resolved').textContent = data.stats.resolved;
    $('period-date').max = data.today; $('period-month').max = data.thisMonth;
    if (data.view === 'day') $('period-date').value = data.value; else $('period-month').value = data.value;
    renderAdminHistory($('days-table'), data.days, 'day', 'Date'); renderAdminHistory($('months-table'), data.months, 'month', 'Month');
  } catch (error) { $('period-label').textContent = error.message; }
}
$('tab-day').addEventListener('click', () => setAdminView('day')); $('tab-month').addEventListener('click', () => setAdminView('month')); $('period-date').addEventListener('change', loadAdminStats); $('period-month').addEventListener('change', loadAdminStats);
window.SAFIRA_USER_READY.then(user => { if (user) loadAdminStats(); });
