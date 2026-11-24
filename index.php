<?php
require __DIR__ . '/auth.php';
$user = require_role(['reporter', 'admin']);

$isAdmin = $user['role'] === 'admin';

$reporters = [];
$selectedReporterId = '';
if ($isAdmin) {
    $reporters = db()
        ->query("SELECT id, username, name FROM users WHERE role = 'reporter' ORDER BY name")
        ->fetchAll();
    $requestedReporterId = filter_input(INPUT_GET, 'reporter_id', FILTER_VALIDATE_INT);
    foreach ($reporters as $reporter) {
        if ((int) $reporter['id'] === $requestedReporterId) {
            $selectedReporterId = (string) $reporter['id'];
            break;
        }
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SAFIRA - Report an emergency</title>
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
  <?php if ($isAdmin): ?>
    Admin Reporter Page
  <?php else: ?>
    Reporter
  <?php endif; ?>

</header>

<div class="menu-backdrop" id="menu-backdrop" hidden></div>
<nav class="account-menu" id="account-menu" aria-label="Account menu" aria-hidden="true" inert>
  <a href="profile.php">Profile</a>
  <a href="settings.php">Settings</a>
  <a href="logout.php">Log out</a>
</nav>

<main class="left split">
  <?php if ($isAdmin): ?>
    <a class="back-link" href="admin.php">&larr; Back to Dashboard</a>
  <?php endif; ?>

  <div class="reporter-layout">

    <div class="send-col">

      <section id="form-view">
        <h2>What kind of emergency is it?</h2>
        <div class="cats" id="cats">
          <label><input type="radio" name="category" value="Medical"><span>Medical</span></label>
          <label><input type="radio" name="category" value="Fire"><span>Fire</span></label>
          <label><input type="radio" name="category" value="Security"><span>Security</span></label>
          <label><input type="radio" name="category" value="Plumbing"><span>Plumbing</span></label>
          <label><input type="radio" name="category" value="Electrical"><span>Electrical</span></label>
          <label><input type="radio" name="category" value="Mechanical"><span>Mechanical</span></label>
        </div>
        <label for="room">Room number</label>
        <input type="text" id="room" maxlength="50" placeholder="Example: 10th floor, Room 1004">
        <label for="details">What happened?</label>
        <textarea id="details" maxlength="500" placeholder="Example: Person unconscious on the floor"></textarea>
        <div class="err" id="err" role="alert"></div>
        <button class="full" id="send">Send report</button>
      </section>

      <section id="done-view" hidden>
        <div class="done">
          <h1>Help is on the way</h1>
          <p>Sent to: <strong id="dept"></strong></p>
          <p>Status: <span class="pill" id="status"></span></p>
        </div>
        <button class="full" id="again">Report another emergency</button>
      </section>

    </div>

    <section id="history-view" class="history-col">
      <?php if ($isAdmin): ?>
        <h2>Reporter history</h2>

        <label for="reporter-select">Reporter account</label>
        <select id="reporter-select">
          <option value="">Select a reporter</option>
          <?php foreach ($reporters as $r): ?>
          <option value="<?= (int) $r['id'] ?>" <?= (string) $r['id'] === $selectedReporterId ? 'selected' : '' ?>>
              <?= htmlspecialchars($r['name']) ?> (<?= htmlspecialchars($r['username']) ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <div id="history-list"><p>Select a reporter to view their report history.</p></div>
      <?php else: ?>
        <h2>My report history</h2>
        <div id="history-list"><p>Loading report history...</p></div>
      <?php endif; ?>
    </section>

  </div>
</main>

<script>
const IS_ADMIN = <?= json_encode($isAdmin) ?>;
const $ = id => document.getElementById(id);
let timer = null;

$('send').onclick = async () => {
  const cat = document.querySelector('input[name=category]:checked');
  $('err').textContent = '';
  if (!cat) { $('err').textContent = 'Choose an emergency type.'; return; }
  if (!$('room').value.trim()) { $('err').textContent = 'Enter the room number.'; return; }

  $('send').disabled = true;
  const body = new URLSearchParams({
    action: 'create', category: cat.value,
    room: $('room').value, details: $('details').value
  });
  try {
    const res = await fetch('api.php', { method: 'POST', body });
    if (res.status === 401) { location = 'login.php'; return; }
    const data = await res.json();
    if (!res.ok) { $('err').textContent = data.error || 'Could not send. Try again.'; $('send').disabled = false; return; }
    $('dept').textContent = data.department;
    $('status').textContent = data.status;
    $('status').className = 'pill ' + data.status;
    $('form-view').hidden = true;
    $('done-view').hidden = false;
    poll(data.id);
  } catch (e) {
    $('err').textContent = 'No connection. Try again.';
    $('send').disabled = false;
  }
};

function poll(id) {
  clearInterval(timer);
  timer = setInterval(async () => {
    try {
      const r = await (await fetch('api.php?action=get&id=' + id)).json();
      if (r.status) { $('status').textContent = r.status; $('status').className = 'pill ' + r.status; }
      if (r.status === 'Resolved') clearInterval(timer);
    } catch (e) {}
  }, 2000);
}

$('again').onclick = () => {
  clearInterval(timer);
  document.querySelectorAll('input[name=category]').forEach(r => r.checked = false);
  $('room').value = ''; $('details').value = '';
  $('send').disabled = false;
  $('done-view').hidden = true; $('form-view').hidden = false;
};

async function loadHistory() {
  const historyList = $('history-list');

  let url = 'api.php?action=history';
  if (IS_ADMIN) {
    const reporterId = $('reporter-select').value;
    if (!reporterId) {
      historyList.textContent = 'Select a reporter to view their report history.';
      return;
    }
    url += '&reporter_id=' + encodeURIComponent(reporterId);
  }

  try {
    const res = await fetch(url);

    if (res.status === 401) {
      location = 'login.php';
      return;
    }

    const data = await res.json();

    if (!res.ok) {
      historyList.textContent = data.error || 'Could not load report history.';
      return;
    }

    const reports = data.reports || [];
    historyList.textContent = '';

    if (!reports.length) {
      historyList.textContent = IS_ADMIN
        ? 'This reporter has not sent any reports yet.'
        : 'You have not sent any reports yet.';
      return;
    }

    reports.forEach(report => {
      const card = document.createElement('div');
      card.className = 'card';

      const title = document.createElement('strong');
      title.textContent = `${report.category} emergency - ${report.room}`;

      const status = document.createElement('span');
      status.className = 'pill ' + report.status;
      status.textContent = report.status;
      status.style.marginLeft = '8px';

      const department = document.createElement('div');
      department.textContent = 'Sent to: ' + report.department;

      const details = document.createElement('div');
      details.textContent = report.details || '(no details)';

      const sentAt = new Date(Number(report.created_at));
      const time = document.createElement('div');
      time.className = 'meta';
      time.textContent = Number.isNaN(sentAt.getTime())
        ? 'Sent time unavailable'
        : 'Sent at ' + new Intl.DateTimeFormat(undefined, {
            dateStyle: 'medium',
            timeStyle: 'medium'
          }).format(sentAt);

      card.append(title, status, department, details, time);
      historyList.appendChild(card);
    });
  } catch (error) {
    historyList.textContent = 'Could not load report history. Check your connection.';
  }
}

if (IS_ADMIN) {
  $('reporter-select').addEventListener('change', () => {
    $('history-list').textContent = 'Loading report history...';
    loadHistory();
  });
  if ($('reporter-select').value) $('history-list').textContent = 'Loading report history...';
}

loadHistory();
setInterval(loadHistory, 5000);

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
