<?php
require __DIR__ . '/auth.php';
$user = require_role(['reporter', 'responder', 'admin']);
$pdo = db();
$error = '';
$success = '';

if (empty($_SESSION['password_csrf'])) {
    $_SESSION['password_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['password_csrf'], $token)) {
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
            $_SESSION['password_csrf'] = bin2hex(random_bytes(32));
            $success = 'Your password has been changed.';
        }
    }
}

function password_page_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SAFIRA - Change password</title>
  <link rel="stylesheet" href="style.css">
  <script src="font-size.js" defer></script>
</head>
<body data-font-user="<?= (int) $user['id'] ?>">
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>SAFIRA - Change password</header>
<main>
  <a class="back-link" href="profile.php">&larr; Back to Profile</a>
  <section class="settings-form">
    <h2>Change password</h2>
    <form method="post" id="change-password-form">
      <input type="hidden" name="csrf_token" value="<?= password_page_escape($_SESSION['password_csrf']) ?>">
      <label for="current_password">Current password</label>
      <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
      <label for="new_password">New password</label>
      <input type="password" id="new_password" name="new_password" minlength="6" autocomplete="new-password" required>
      <label for="confirm_password">Confirm new password</label>
      <input type="password" id="confirm_password" name="confirm_password" minlength="6" autocomplete="new-password" required>
      <?php if ($error !== ''): ?>
        <p class="err" role="alert"><?= password_page_escape($error) ?></p>
      <?php elseif ($success !== ''): ?>
        <p class="settings-success" role="status"><?= password_page_escape($success) ?></p>
      <?php endif; ?>
      <button class="full" type="submit">Change password</button>
    </form>
  </section>
</main>
<dialog id="password-confirm-dialog" aria-labelledby="password-confirm-title">
  <h2 id="password-confirm-title">Change your password?</h2>
  <p>Are you sure you want to change your password?</p>
  <div class="password-confirm-actions">
    <button type="button" id="cancel-password-change" class="profile-cancel">Cancel</button>
    <button type="button" id="confirm-password-change">Yes, change password</button>
  </div>
</dialog>
<style>
  #password-confirm-dialog {
    width: min(420px, calc(100% - 40px));
    border: 0;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 16px 48px rgba(0, 0, 0, .28);
  }
  #password-confirm-dialog::backdrop { background: rgba(0, 0, 0, .55); }
  #password-confirm-dialog h2 { margin-top: 0; }
  .password-confirm-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
</style>
<script>
const passwordForm = document.getElementById('change-password-form');
const passwordDialog = document.getElementById('password-confirm-dialog');
let passwordChangeConfirmed = false;

passwordForm.addEventListener('submit', event => {
  if (passwordChangeConfirmed) return;
  event.preventDefault();
  passwordDialog.showModal();
});
document.getElementById('cancel-password-change').addEventListener('click', () => passwordDialog.close());
document.getElementById('confirm-password-change').addEventListener('click', () => {
  passwordChangeConfirmed = true;
  passwordDialog.close();
  passwordForm.requestSubmit();
});
</script>
<script src="logout-confirm.js"></script>
</body>
</html>
