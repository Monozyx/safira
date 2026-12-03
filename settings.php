<?php
require __DIR__ . '/auth.php';
$user = require_role(['reporter', 'responder', 'admin']);
$pdo = db();
$error = '';
$success = '';

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['settings_csrf'], $token)) {
        $error = 'Your form expired. Refresh the page and try again.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'The new password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'The new passwords do not match.';
    } else {
        $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $statement->execute([$user['id']]);
        $passwordHash = $statement->fetchColumn();

        if (!$passwordHash || !password_verify($currentPassword, $passwordHash)) {
            $error = 'The current password is incorrect.';
        } else {
            $statement = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $statement->execute([password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
            $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
            $success = 'Your password has been changed.';
        }
    }
}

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
</head>
<body>
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>SAFIRA - Settings</header>
<main>
  <a class="back-link" href="<?= settings_escape(home_for($user)) ?>">&larr; Back</a>
  <section class="settings-form">
    <h2>Campus announcements</h2>
    <?php if ($user['role'] === 'admin'): ?>
      <form id="announcement-form">
        <label for="announcement-title">Announcement title</label>
        <input id="announcement-title" maxlength="150" required>
        <label for="announcement-message">Message</label>
        <textarea id="announcement-message" maxlength="5000" required></textarea>
        <button class="full" type="submit">Post announcement</button>
      </form>
    <?php endif; ?>
    <div id="announcement-list" aria-live="polite">Loading announcements...</div>
  </section>

<h2>Change password</h2>
  <form method="post" class="settings-form">
    <input type="hidden" name="csrf_token" value="<?= settings_escape($_SESSION['settings_csrf']) ?>">

    <label for="current_password">Current password</label>
    <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>

    <label for="new_password">New password</label>
    <input type="password" id="new_password" name="new_password" minlength="6" autocomplete="new-password" required>

    <label for="confirm_password">Confirm new password</label>
    <input type="password" id="confirm_password" name="confirm_password" minlength="6" autocomplete="new-password" required>

    <?php if ($error !== ''): ?>
      <p class="err" role="alert"><?= settings_escape($error) ?></p>
    <?php elseif ($success !== ''): ?>
      <p class="settings-success" role="status"><?= settings_escape($success) ?></p>
    <?php endif; ?>

    <button class="full" type="submit">Change password</button>
  </form>
</main>
<script>
const esc = value => String(value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
async function refreshNotices() {`r`n  const response = await fetch('api.php?action=announcements');`r`n  const {announcements} = await response.json();`r`n  document.getElementById('announcement-list').innerHTML = announcements.length ? announcements.map(a => `<article class="card"><strong>${esc(a.title)}</strong><p>${esc(a.message).replace(/\\n/g,'<br>')}</p><small>Posted by ${esc(a.author)} � ${new Date(a.created_at.replace(' ','T')+'Z').toLocaleString()}</small></article>`).join('') : '<p>No announcements.</p>';`r`n}`r`nasync function post(data) { const r = await fetch('api.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({action:'create_announcement',...data})}); const d=await r.json(); if(!r.ok) throw new Error(d.error || 'Request failed'); return d; }`r`ndocument.getElementById('announcement-form')?.addEventListener('submit', async e => { e.preventDefault(); const f=e.currentTarget; await post('create_announcement',{title:document.getElementById('announcement-title').value,message:document.getElementById('announcement-message').value}); f.reset(); refreshNotices(); });
refreshNotices(); setInterval(refreshNotices,5000);
</script>
</body>
</html>
