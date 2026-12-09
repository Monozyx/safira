<?php
require __DIR__ . '/auth.php';
$user = require_role(['reporter']);

function history_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SAFIRA - My report history</title>
  <link rel="stylesheet" href="style.css">
  <script src="font-size.js" defer></script>
</head>
<body data-font-user="<?= (int) $user['id'] ?>">
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>SAFIRA - My Report History</header>
<main class="wide">
  <a class="back-link" href="index.php">&larr; Back to Reporter Page</a>
  <h2>My report history</h2>
  <div id="history-list" aria-live="polite"><p>Loading report history...</p></div>
</main>
<script>
const historyList = document.getElementById('history-list');

async function loadHistory() {
  try {
    const response = await fetch('api.php?action=history');
    if (response.status === 401) {
      location.href = 'login.php';
      return;
    }
    const data = await response.json();
    if (!response.ok) {
      historyList.textContent = data.error || 'Could not load report history.';
      return;
    }

    const reports = data.reports || [];
    historyList.textContent = '';
    if (!reports.length) {
      historyList.textContent = 'You have not sent any reports yet.';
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
        : 'Sent at ' + new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'medium' }).format(sentAt);
      card.append(title, status, department, details, time);
      historyList.appendChild(card);
    });
  } catch (error) {
    historyList.textContent = 'Could not load report history. Check your connection.';
  }
}

loadHistory();
setInterval(loadHistory, 5000);
</script>
<script src="logout-confirm.js"></script>
</body>
</html>
