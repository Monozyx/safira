<?php
require __DIR__ . '/auth.php';
$user = require_role(['admin']);

date_default_timezone_set('Asia/Manila');
$tz  = new DateTimeZone('Asia/Manila');
$pdo = db();

function period_range(string $view, string $value, DateTimeZone $tz): array {
    if ($view === 'month') {
        $start = new DateTimeImmutable($value . '-01 00:00:00', $tz);
        $end   = $start->modify('+1 month');
    } else {
        $start = new DateTimeImmutable($value . ' 00:00:00', $tz);
        $end   = $start->modify('+1 day');
    }
    return [$start->getTimestamp() * 1000, $end->getTimestamp() * 1000];
}

function period_stats(PDO $pdo, int $from, int $to): array {
    $st = $pdo->prepare("
        SELECT COUNT(*) AS total,
               SUM(status = 'Reported')     AS reported,
               SUM(status = 'Acknowledged') AS acknowledged,
               SUM(status = 'Responding')   AS responding,
               SUM(status = 'Resolved')     AS resolved
        FROM reports
        WHERE created_at >= ? AND created_at < ?
    ");
    $st->execute([$from, $to]);
    $r = $st->fetch();
    return [
        'total'        => (int) ($r['total'] ?? 0),
        'reported'     => (int) ($r['reported'] ?? 0),
        'acknowledged' => (int) ($r['acknowledged'] ?? 0),
        'responding'   => (int) ($r['responding'] ?? 0),
        'resolved'     => (int) ($r['resolved'] ?? 0),
    ];
}

function history_rows(PDO $pdo, string $format, int $limit): array {
    $st = $pdo->prepare("
        SELECT DATE_FORMAT(FROM_UNIXTIME(created_at / 1000), ?) AS period,
               COUNT(*) AS total,
               SUM(status = 'Reported')     AS reported,
               SUM(status = 'Acknowledged') AS acknowledged,
               SUM(status = 'Responding')   AS responding,
               SUM(status = 'Resolved')     AS resolved
        FROM reports
        GROUP BY period
        ORDER BY period DESC
        LIMIT $limit
    ");
    $st->execute([$format]);
    return $st->fetchAll();
}

$today        = date('Y-m-d');
$currentMonth = date('Y-m');

$view = ($_GET['view'] ?? 'day') === 'month' ? 'month' : 'day';

if ($view === 'month') {
    $value = $_GET['month'] ?? $currentMonth;
    $d = DateTimeImmutable::createFromFormat('!Y-m', $value, $tz);
    if (!$d || $d->format('Y-m') !== $value || $value > $currentMonth) {
        $value = $currentMonth;
    }
    $label = (new DateTimeImmutable($value . '-01', $tz))->format('F Y');
} else {
    $value = $_GET['date'] ?? $today;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
    if (!$d || $d->format('Y-m-d') !== $value || $value > $today) {
        $value = $today;
    }
    $label = (new DateTimeImmutable($value, $tz))->format('F j, Y');
    if ($value === $today) $label = 'Today, ' . $label;
}

[$from, $to] = period_range($view, $value, $tz);
$stats = period_stats($pdo, $from, $to);

$dayHistory   = history_rows($pdo, '%Y-%m-%d', 14);
$monthHistory = history_rows($pdo, '%Y-%m', 12);

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SAFIRA - Admin Dashboard</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>
  <button class="menu-toggle" type="button" aria-label="Open account menu" aria-controls="account-menu" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>
  SAFIRA Admin Dashboard
</header>

<div class="menu-backdrop" id="menu-backdrop" hidden></div>
<nav class="account-menu" id="account-menu" aria-label="Account menu" aria-hidden="true" inert>
  <a href="profile.php">Profile</a>
  <a href="settings.php">Settings</a>
  <a href="logout.php">Log out</a>
</nav>

<main class="wide">
  <h2>Admin Dashboard</h2>

  <p class="dashboard-actions">
    <a class="dashboard-button" href="index.php">Reporter Page</a>
    <a class="dashboard-button" href="responder.php">Responder Page</a>
  </p>

  <h2>Report Summary</h2>

  <div class="period-controls">
    <div class="view-tabs">
      <a class="tab <?= $view === 'day' ? 'on' : '' ?>" href="?view=day">Day</a>
      <a class="tab <?= $view === 'month' ? 'on' : '' ?>" href="?view=month">Month</a>
    </div>

    <form method="get" class="period-form">
      <input type="hidden" name="view" value="<?= e($view) ?>">
      <?php if ($view === 'month'): ?>
        <input type="month" name="month" value="<?= e($value) ?>"
               max="<?= e($currentMonth) ?>" onchange="this.form.submit()">
      <?php else: ?>
        <input type="date" name="date" value="<?= e($value) ?>"
               max="<?= e($today) ?>" onchange="this.form.submit()">
      <?php endif; ?>
    </form>
  </div>

  <p class="period-label"><?= e($label) ?></p>

  <div class="stat-row">
    <div class="stat-card total">
      <div class="stat-label">Total Reports</div>
      <div class="stat-number"><?= $stats['total'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Reported</div>
      <div class="stat-number"><?= $stats['reported'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Acknowledged</div>
      <div class="stat-number"><?= $stats['acknowledged'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Responding</div>
      <div class="stat-number"><?= $stats['responding'] ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Resolved</div>
      <div class="stat-number"><?= $stats['resolved'] ?></div>
    </div>
  </div>

  <h2>Previous Days</h2>
  <?php if (!$dayHistory): ?>
    <p>No reports yet.</p>
  <?php else: ?>
    <table class="history">
      <tr>
        <th>Date</th><th>Total</th><th>Reported</th>
        <th>Ack.</th><th>Resp.</th><th>Resolved</th>
      </tr>
      <?php foreach ($dayHistory as $row): ?>
        <tr>
          <td><a href="?view=day&date=<?= e($row['period']) ?>">
            <?= e(date('M j, Y', strtotime($row['period']))) ?></a></td>
          <td><?= (int) $row['total'] ?></td>
          <td><?= (int) $row['reported'] ?></td>
          <td><?= (int) $row['acknowledged'] ?></td>
          <td><?= (int) $row['responding'] ?></td>
          <td><?= (int) $row['resolved'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>

  <h2>Previous Months</h2>
  <?php if (!$monthHistory): ?>
    <p>No reports yet.</p>
  <?php else: ?>
    <table class="history">
      <tr>
        <th>Month</th><th>Total</th><th>Reported</th>
        <th>Ack.</th><th>Resp.</th><th>Resolved</th>
      </tr>
      <?php foreach ($monthHistory as $row): ?>
        <tr>
          <td><a href="?view=month&month=<?= e($row['period']) ?>">
            <?= e(date('F Y', strtotime($row['period'] . '-01'))) ?></a></td>
          <td><?= (int) $row['total'] ?></td>
          <td><?= (int) $row['reported'] ?></td>
          <td><?= (int) $row['acknowledged'] ?></td>
          <td><?= (int) $row['responding'] ?></td>
          <td><?= (int) $row['resolved'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</main>
<script>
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
