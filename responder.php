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
  <script src="font-size.js" defer></script>
</head>
<body data-font-user="<?= (int) $user['id'] ?>">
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
      <p id="sound-status" aria-live="polite">Sound alerts are on automatically for new emergencies.</p>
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

<dialog id="emergency-dialog" class="emergency-dialog" aria-labelledby="emergency-title">
  <h2 id="emergency-title">New emergency</h2>
  <p><strong>Type:</strong> <span id="emergency-category"></span></p>
  <p><strong>Room:</strong> <span id="emergency-room"></span></p>
  <p><strong>Details:</strong> <span id="emergency-details"></span></p>
  <p><strong>Report:</strong> <span id="emergency-report-id"></span></p>
  <p id="responding-error" class="err" role="alert"></p>
  <div class="btns">
    <button type="button" id="mark-responding">Responding</button>
    <button type="button" id="close-emergency">Close</button>
  </div>
</dialog>

<script>
const STATUSES = ['Reported', 'Responding', 'Resolved'];
const MY_DEPT = <?= json_encode($isResponder ? $user['department'] : null) ?>;
const $ = id => document.getElementById(id);

let view = 'day';
let knownReportIds = null;
let audioContext = null;
let soundReady = false;
let alarmOscillator = null;
let sirenLfo = null;
let sirenDepth = null;
let alarmGain = null;
let alarmGeneration = 0;
let dismissedReportIds = new Set();
let shownEmergencyIds = new Set();
let popupReportId = null;

async function startReportAlarm() {
  if (alarmOscillator) return;
  const generation = ++alarmGeneration;
  try {
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextClass) throw new Error('Audio unavailable');
    audioContext = audioContext || new AudioContextClass();
    if (audioContext.state === 'suspended') await audioContext.resume();
    if (audioContext.state !== 'running') {
      $('sound-status').textContent = 'Allow audio in your browser to hear emergency alerts.';
      return;
    }
    if (generation !== alarmGeneration) return;
    soundReady = true;
    alarmOscillator = audioContext.createOscillator();
    sirenLfo = audioContext.createOscillator();
    sirenDepth = audioContext.createGain();
    alarmGain = audioContext.createGain();
    alarmOscillator.type = 'sine';
    alarmOscillator.frequency.value = 850;
    sirenLfo.type = 'sine';
    sirenLfo.frequency.value = 0.8;
    sirenDepth.gain.value = 260;
    alarmGain.gain.value = 0.45;
    sirenLfo.connect(sirenDepth);
    sirenDepth.connect(alarmOscillator.frequency);
    alarmOscillator.connect(alarmGain);
    alarmGain.connect(audioContext.destination);
    alarmOscillator.start();
    sirenLfo.start();
    $('sound-status').textContent = 'Continuous siren sounding. Respond to the emergency to stop the alarm.';
  } catch (e) {}
}

function stopReportAlarm(message) {
  alarmGeneration++;
  if (alarmOscillator) {
    try { alarmOscillator.stop(); } catch (e) {}
    alarmOscillator.disconnect();
  }
  if (sirenLfo) {
    try { sirenLfo.stop(); } catch (e) {}
    sirenLfo.disconnect();
  }
  if (sirenDepth) sirenDepth.disconnect();
  if (alarmGain) alarmGain.disconnect();
  alarmOscillator = null;
  sirenLfo = null;
  sirenDepth = null;
  alarmGain = null;
  if (message) $('sound-status').textContent = message;
}

function showEmergency(report) {
  const emergencyDialog = $('emergency-dialog');
  const id = String(report.id);
  if (emergencyDialog.open || shownEmergencyIds.has(id)) return;
  shownEmergencyIds.add(id);
  popupReportId = id;
  $('emergency-category').textContent = report.category || 'Emergency';
  $('emergency-room').textContent = report.room || 'Not provided';
  $('emergency-details').textContent = report.details || '(no details provided)';
  $('emergency-report-id').textContent = '#' + id;
  $('responding-error').textContent = '';
  emergencyDialog.showModal();
}

document.addEventListener('pointerdown', async () => {
  if (soundReady) return;
  try {
    audioContext = audioContext || new (window.AudioContext || window.webkitAudioContext)();
    await audioContext.resume();
    soundReady = audioContext.state === 'running';
    if (soundReady && knownReportIds) {
      const active = Array.from(knownReportIds).some(id => !dismissedReportIds.has(id));
      if (active) await startReportAlarm();
    }
  } catch (e) {}
}, { passive: true });

const emergencyDialog = $('emergency-dialog');
$('close-emergency').addEventListener('click', () => {
  emergencyDialog.close();
  popupReportId = null;
});

$('mark-responding').addEventListener('click', async () => {
  if (!popupReportId) return;
  const button = $('mark-responding');
  button.disabled = true;
  $('responding-error').textContent = '';
  try {
    const response = await fetch('api.php', {
      method: 'POST',
      body: new URLSearchParams({ action: 'status', id: popupReportId, status: 'Responding' })
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Could not update the report.');
    if (knownReportIds) knownReportIds.forEach(id => dismissedReportIds.add(id));
    stopReportAlarm('Responder is on the way. The alarm is stopped.');
    emergencyDialog.close();
    popupReportId = null;
    await load();
    loadStats();
  } catch (error) {
    $('responding-error').textContent = error.message || 'Could not update the report. Try again.';
  } finally {
    button.disabled = false;
  }
});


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

    const reports = data.reports || [];
    {
      if (popupReportId !== null) {
        const popupReport = reports.find(report => String(report.id) === popupReportId);
        if (popupReport && popupReport.status !== 'Reported') {
          $('emergency-dialog').close();
          popupReportId = null;
        }
      }
      if (knownReportIds === null) knownReportIds = new Set();
      reports.forEach(report => {
        const id = String(report.id);
        if (report.status === 'Reported') {
          const isNewReport = !knownReportIds.has(id);
          knownReportIds.add(id);
          if (isNewReport) dismissedReportIds.delete(id);
          showEmergency(report);
        } else if (knownReportIds.has(id)) {
          knownReportIds.delete(id);
          dismissedReportIds.delete(id);
        }
      });
      const hasUndismissedEmergency = Array.from(knownReportIds)
        .some(id => !dismissedReportIds.has(id));
      if (hasUndismissedEmergency) startReportAlarm();
      else if (alarmOscillator && knownReportIds.size === 0) {
        stopReportAlarm('Emergency acknowledged. Alarm stopped.');
      }
    }
    render(reports);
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

    if (MY_DEPT === null) {
      const reporter = document.createElement('div');
      reporter.textContent = 'Student ID: ' + (r.reporter_student_id || 'Unknown');
      card.appendChild(reporter);
    }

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
  [firstHeading, 'Total', 'Reported', 'Resp.', 'Resolved'].forEach(text => {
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

    [row.total, row.reported, row.responding, row.resolved].forEach(n => {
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
  if (MY_DEPT === null) {
    knownReportIds = null;
    dismissedReportIds.clear();
    shownEmergencyIds.clear();
    popupReportId = null;
    if ($('emergency-dialog').open) $('emergency-dialog').close();
    stopReportAlarm('Sound alerts are on automatically for new emergencies.');
  }
  load();
  loadStats();
});

if (MY_DEPT !== null) {
  load();
  loadStats();
}
setInterval(load, 2000);
setInterval(loadStats, 5000);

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
