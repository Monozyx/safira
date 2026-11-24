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
</body>
</html>
