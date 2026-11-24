<?php
require __DIR__ . '/auth.php';

$user = require_role(['responder', 'admin']);
$isResponder = $user['role'] === 'responder';

$departments = ['Clinic', 'Security', 'Maintenance'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SAFIRA - Responder</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>
  <button class="menu-toggle" type="button" aria-label="Open account menu" aria-controls="account-menu" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>
  SAFIRA
  <?php if ($isResponder): ?>
    <?= htmlspecialchars($user['department']) ?> Responder
  <?php else: ?>
    Admin ResponderPage
  <?php endif; ?>

</header>

<div class="menu-backdrop" id="menu-backdrop" hidden></div>
<nav class="account-menu" id="account-menu" aria-label="Account menu" aria-hidden="true" inert>
  <a href="profile.php">Profile</a>
  <a href="settings.php">Settings</a>
  <a href="logout.php">Log out</a>
</nav>

<main class="left split">
  <?php if (!$isResponder): ?>
    <a class="back-link" href="admin.php">&larr; Back to Dashboard</a>
  <?php endif; ?>

  <?php if ($isResponder): ?>
    <input
      type="hidden"
      id="dept"
      value="<?= htmlspecialchars($user['department']) ?>"
    >
  <?php else: ?>
    <label for="dept">Department</label>
    <select id="dept">
      <option value="">Select a department first</option>
      <?php foreach ($departments as $department): ?>
        <option value="<?= htmlspecialchars($department) ?>">
          <?= htmlspecialchars($department) ?>
        </option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>

  <div class="responder-layout">

    <div class="reports-col">
      <h2>Incoming reports</h2>
      <div id="list">
        <p><?= $isResponder ? 'Loading reports...' : 'Select a department to view reports.' ?></p>
      </div>
    </div>

    <section id="summary" class="summary-col" <?= $isResponder ? '' : 'hidden' ?>>
      <h2 id="summary-title">Report Summary</h2>

      <div class="period-controls">
        <div class="view-tabs">
          <button type="button" class="tab on" id="tab-day">Day</button>
          <button type="button" class="tab" id="tab-month">Month</button>
        </div>
        <div class="period-form">
          <input type="date" id="period-date">
          <input type="month" id="period-month" hidden>
        </div>
      </div>

      <p class="period-label" id="period-label"></p>

      <div class="stat-row">
        <div class="stat-card total">
          <div class="stat-label">Total Reports</div>
          <div class="stat-number" id="n-total">0</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Reported</div>
          <div class="stat-number" id="n-reported">0</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Acknowledged</div>
          <div class="stat-number" id="n-acknowledged">0</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Responding</div>
          <div class="stat-number" id="n-responding">0</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Resolved</div>
          <div class="stat-number" id="n-resolved">0</div>
        </div>
      </div>

      <h2>Previous Days</h2>
      <div id="days-table"></div>

      <h2>Previous Months</h2>
      <div id="months-table"></div>
    </section>

  </div>
</main>

<script>
const STATUSES = ['Reported', 'Acknowledged', 'Responding', 'Resolved'];
const MY_DEPT = <?= json_encode($isResponder ? $user['department'] : null) ?>;
const $ = id => document.getElementById(id);

let view = 'day';


async function load() {
  const department = $('dept').value;

  if (!department) {
    $('list').textContent = 'Select a department to view reports.';
    return;
  }

  try {
    const res = await fetch(
      'api.php?action=list&department=' + encodeURIComponent(department)
    );

    if (res.status === 401) {
      location = 'login.php';
      return;
    }

    const data = await res.json();

    if (!res.ok) {
      $('list').textContent = data.error || 'Could not load reports.';
      return;
    }

    render(data.reports || []);
  } catch (e) {
  }
}

function render(reports) {
  const list = $('list');
  list.textContent = '';

  if (!reports.length) {
    const p = document.createElement('p');
    p.textContent = 'No reports yet.';
    list.appendChild(p);
    return;
  }

  reports.forEach(r => {
    const card = document.createElement('div');
    card.className = 'card';

    const title = document.createElement('strong');
    title.textContent = r.category + ' emergency - ' + r.room;

    const pill = document.createElement('span');
    pill.className = 'pill ' + r.status;
    pill.textContent = r.status;
    pill.style.marginLeft = '8px';

    const details = document.createElement('div');
    details.textContent = r.details || '(no details)';

    const meta = document.createElement('div');
    meta.className = 'meta';

    const sentAt = new Date(Number(r.created_at));
    const formattedSentAt = Number.isNaN(sentAt.getTime())
      ? 'Unknown'
      : new Intl.DateTimeFormat(undefined, {
          dateStyle: 'medium',
          timeStyle: 'medium'
        }).format(sentAt);

    meta.textContent = 'Report #' + r.id + ' - sent at ' + formattedSentAt;
    card.append(title, pill, details, meta);

    if (MY_DEPT === null) {
      const buttons = document.createElement('div');
      buttons.className = 'btns';

      STATUSES.forEach(status => {
        const button = document.createElement('button');
        button.textContent = status;

        if (status === r.status) {
          button.className = 'on';
        }

        button.onclick = async () => {
          await fetch('api.php', {
            method: 'POST',
            body: new URLSearchParams({
              action: 'status',
              id: r.id,
              status
            })
          });

          load();
          loadStats();
        };

        buttons.appendChild(button);
      });

      card.appendChild(buttons);
    }

    list.appendChild(card);
  });
}


function setView(v) {
  view = v;
  $('tab-day').classList.toggle('on', v === 'day');
  $('tab-month').classList.toggle('on', v === 'month');
  $('period-date').hidden = v !== 'day';
  $('period-month').hidden = v !== 'month';
}

async function loadStats() {
  const department = $('dept').value;

  if (!department) {
    $('summary').hidden = true;
    return;
  }
  $('summary').hidden = false;

  const params = new URLSearchParams({
    action: 'stats',
    department,
    view,
    value: view === 'month' ? $('period-month').value : $('period-date').value
  });

  try {
    const res = await fetch('api.php?' + params);

    if (res.status === 401) {
      location = 'login.php';
      return;
    }

    const data = await res.json();

    if (!res.ok) {
      $('period-label').textContent = data.error || 'Could not load totals.';
      return;
    }

    if (data.view !== view) return;
    renderStats(data);
  } catch (e) {
  }
}

function renderStats(data) {
  $('summary-title').textContent = data.department + ' Report Summary';
  $('period-label').textContent = data.label;

  $('n-total').textContent        = data.stats.total;
  $('n-reported').textContent     = data.stats.reported;
  $('n-acknowledged').textContent = data.stats.acknowledged;
  $('n-responding').textContent   = data.stats.responding;
  $('n-resolved').textContent     = data.stats.resolved;

  const dateInput = $('period-date');
  const monthInput = $('period-month');
  dateInput.max = data.today;
  monthInput.max = data.thisMonth;

  if (data.view === 'day' && document.activeElement !== dateInput) dateInput.value = data.value;
  if (data.view === 'month' && document.activeElement !== monthInput) monthInput.value = data.value;

  renderHistory($('days-table'), data.days, 'day', 'Date');
  renderHistory($('months-table'), data.months, 'month', 'Month');
}

function renderHistory(container, rows, kind, firstHeading) {
  container.textContent = '';

  if (!rows.length) {
    const p = document.createElement('p');
    p.textContent = 'No reports yet.';
    container.appendChild(p);
    return;
  }

  const table = document.createElement('table');
  table.className = 'history';

  const head = table.insertRow();
  [firstHeading, 'Total', 'Reported', 'Ack.', 'Resp.', 'Resolved'].forEach(text => {
    const th = document.createElement('th');
    th.textContent = text;
    head.appendChild(th);
  });

  rows.forEach(row => {
    const tr = table.insertRow();

    const link = document.createElement('a');
    link.href = '#';
    link.textContent = row.label;
    link.onclick = event => {
      event.preventDefault();
      setView(kind);
      (kind === 'month' ? $('period-month') : $('period-date')).value = row.period;
      loadStats();
      $('summary').scrollIntoView({ behavior: 'smooth' });
    };
    tr.insertCell().appendChild(link);

    [row.total, row.reported, row.acknowledged, row.responding, row.resolved].forEach(n => {
      tr.insertCell().textContent = n;
    });
  });

  container.appendChild(table);
}


$('tab-day').onclick   = () => { setView('day');   loadStats(); };
$('tab-month').onclick = () => { setView('month'); loadStats(); };
$('period-date').onchange  = loadStats;
$('period-month').onchange = loadStats;

$('dept').addEventListener('change', () => {
  load();
  loadStats();
});

if (MY_DEPT !== null) {
  load();
  loadStats();
  setInterval(load, 2000);
  setInterval(loadStats, 5000);
}

const menuToggle = document.querySelector('.menu-toggle');
const accountMenu = document.getElementById('account-menu');
const menuBackdrop = document.getElementById('menu-backdrop');

function setMenuOpen(open) {
  menuToggle.setAttribute('aria-expanded', String(open));
  menuToggle.setAttribute('aria-label', open ? 'Close account menu' : 'Open account menu');
  accountMenu.classList.toggle('open', open);
  accountMenu.setAttribute('aria-hidden', String(!open));
  accountMenu.inert = !open;
  menuBackdrop.hidden = !open;
  document.body.classList.toggle('menu-open', open);
}

menuToggle.addEventListener('click', () => {
  setMenuOpen(menuToggle.getAttribute('aria-expanded') !== 'true');
});
menuBackdrop.addEventListener('click', () => setMenuOpen(false));
document.addEventListener('keydown', event => {
  if (event.key === 'Escape') setMenuOpen(false);
});
</script>
<script src="logout-confirm.js"></script>
</body>
</html>
