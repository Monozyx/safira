<?php
require __DIR__ . '/auth.php';
$user = require_role(['reporter', 'responder', 'admin']);
$pdo = db();
$notice = '';
if (empty($_SESSION['notification_settings_csrf'])) {
    $_SESSION['notification_settings_csrf'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_notifications'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['notification_settings_csrf'], $token)) {
        $notice = 'Your form expired. Refresh the page and try again.';
    } else {
        $pdo->prepare('INSERT INTO notification_preferences (user_id, report_received, responder_responding, report_resolved) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE report_received = VALUES(report_received), responder_responding = VALUES(responder_responding), report_resolved = VALUES(report_resolved)')
            ->execute([$user['id'], isset($_POST['report_received']) ? 1 : 0, isset($_POST['responder_responding']) ? 1 : 0, isset($_POST['report_resolved']) ? 1 : 0]);
        $_SESSION['notification_settings_csrf'] = bin2hex(random_bytes(32));
        $notice = 'Notification preferences saved.';
    }
}
$preferenceQuery = $pdo->prepare('SELECT report_received, responder_responding, report_resolved FROM notification_preferences WHERE user_id = ?');
$preferenceQuery->execute([$user['id']]);
$notificationPreferences = $preferenceQuery->fetch() ?: ['report_received' => 1, 'responder_responding' => 1, 'report_resolved' => 1];
function settings_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SAFIRA - Settings</title>
  <link rel="stylesheet" href="style.css">
  <script src="font-size.js" defer></script>
</head>
<body data-font-user="<?= (int) $user['id'] ?>">
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>SAFIRA - Settings</header>
<main>
  <a class="back-link" href="<?= settings_escape(home_for($user)) ?>">&larr; Back</a>
  <section class="settings-form">
    <h2>Text size</h2>
    <label for="font-size-setting">Choose your preferred font size (11–32)</label>
    <select id="font-size-setting">
      <?php for ($fontSize = 11; $fontSize <= 32; $fontSize++): ?>
        <option value="<?= $fontSize ?>"><?= $fontSize ?></option>
      <?php endfor; ?>
    </select>
    <p id="font-size-status" role="status" aria-live="polite">Your choice is saved in this browser.</p>
  </section>
  <section class="settings-form">
    <h2>Appearance</h2>
    <label for="theme-setting">Color theme</label>
    <select id="theme-setting">
      <option value="light">Default</option>
      <option value="modern">Dark Modern</option>
      <option value="grey">Dark Grey</option>
      <option value="matte">Matte Black</option>
    </select>
  </section>
  <?php if ($user['role'] === 'reporter'): ?>
  <section class="settings-form">
    <h2>Notifications</h2>
    <p>Choose which report status updates to show while the reporter page is open.</p>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= settings_escape($_SESSION['notification_settings_csrf']) ?>">
      <label><input type="checkbox" name="report_received" value="1" <?= $notificationPreferences['report_received'] ? 'checked' : '' ?>> Report received</label>
      <label><input type="checkbox" name="responder_responding" value="1" <?= $notificationPreferences['responder_responding'] ? 'checked' : '' ?>> Responder is responding</label>
      <label><input type="checkbox" name="report_resolved" value="1" <?= $notificationPreferences['report_resolved'] ? 'checked' : '' ?>> Report resolved</label>
      <?php if ($notice !== ''): ?><p class="settings-success" role="status"><?= settings_escape($notice) ?></p><?php endif; ?>
      <button class="full" type="submit" name="save_notifications" value="1">Save notifications</button>
    </form>
  </section>
  <?php endif; ?>
</main>
</body>
</html>
