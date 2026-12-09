<?php
require __DIR__ . '/auth.php';
$user = require_role(['reporter', 'responder', 'admin']);
$pdo = db();
$editable = in_array($user['role'], ['reporter', 'responder'], true);
$error = '';
$success = '';

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $editable) {
    $token = $_POST['csrf_token'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');

    if (!is_string($token) || !hash_equals($_SESSION['profile_csrf'], $token)) {
        $error = 'Your form expired. Refresh the page and try again.';
    } elseif ($firstName === '' || $lastName === '' || mb_strlen($firstName) > 80 || mb_strlen($middleName) > 80 || mb_strlen($lastName) > 80) {
        $error = 'Enter a valid first and last name. Each name must be 80 characters or fewer.';
    } else {
        $name = implode(' ', array_filter([$firstName, $middleName, $lastName], static fn($part) => $part !== ''));
        $statement = $pdo->prepare('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, name = ? WHERE id = ?');
        $statement->execute([$firstName, $middleName !== '' ? $middleName : null, $lastName, $name, $user['id']]);
        $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
        $success = 'Your profile has been updated.';
    }
}

$statement = $pdo->prepare(
    'SELECT username, name, first_name, middle_name, last_name, role, department FROM users WHERE id = ?'
);
$statement->execute([$user['id']]);
$profile = $statement->fetch();

if (!$profile) {
    http_response_code(404);
    exit('Profile not found.');
}

function profile_value(?string $value): string
{
    return $value !== null && trim($value) !== '' ? $value : 'Not provided';
}

function profile_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SAFIRA - My Profile</title>
  <link rel="stylesheet" href="style.css">
  <script src="font-size.js" defer></script>
</head>
<body data-font-user="<?= (int) $user['id'] ?>">
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>
  SAFIRA - My Profile
  <a href="logout.php" class="logout-button">Log out</a>
</header>

<main class="profile-page">
  <a class="back-link" href="<?= profile_escape(home_for($user)) ?>">&larr; Back</a>
  <h2>My Profile</h2>
  <section class="profile-card" id="profile-details" aria-label="Account details"<?= $editable && $error !== '' ? ' hidden' : '' ?>>
    <div class="profile-row"><strong>First name</strong><span><?= profile_escape(profile_value($profile['first_name'])) ?></span></div>
    <div class="profile-row"><strong>Middle name</strong><span><?= profile_escape(profile_value($profile['middle_name'])) ?></span></div>
    <div class="profile-row"><strong>Last name</strong><span><?= profile_escape(profile_value($profile['last_name'])) ?></span></div>
    <div class="profile-row"><strong>ID number</strong><span><?= profile_escape($profile['username']) ?></span></div>
    <div class="profile-row"><strong>Account type</strong><span><?= profile_escape(ucfirst($profile['role'])) ?></span></div>
    <?php if ($profile['role'] === 'responder'): ?>
      <div class="profile-row"><strong>Department</strong><span><?= profile_escape(profile_value($profile['department'])) ?></span></div>
    <?php endif; ?>
  </section>
  <?php if ($editable): ?>
  <?php if ($success !== ''): ?><p class="settings-success" role="status"><?= profile_escape($success) ?></p><?php endif; ?>
  <button class="full profile-edit-toggle" id="edit-profile-button" type="button"<?= $error !== '' ? ' hidden' : '' ?>>Edit profile</button>
  <form method="post" class="profile-edit-form" id="profile-edit-form"<?= $error === '' ? ' hidden' : '' ?>>
    <input type="hidden" name="csrf_token" value="<?= profile_escape($_SESSION['profile_csrf']) ?>">
    <section class="profile-card" aria-label="Edit account details">
      <label class="profile-row"><strong>First name</strong><input name="first_name" maxlength="80" value="<?= profile_escape($profile['first_name'] ?? '') ?>" required></label>
      <label class="profile-row"><strong>Middle name</strong><input name="middle_name" maxlength="80" value="<?= profile_escape($profile['middle_name'] ?? '') ?>"></label>
      <label class="profile-row"><strong>Last name</strong><input name="last_name" maxlength="80" value="<?= profile_escape($profile['last_name'] ?? '') ?>" required></label>
    </section>
    <?php if ($error !== ''): ?><p class="err" role="alert"><?= profile_escape($error) ?></p><?php endif; ?>
    <div class="profile-edit-actions">
      <button class="full" type="submit">Save profile</button>
      <button class="profile-cancel" id="cancel-profile-edit" type="button">Cancel</button>
    </div>
  </form>
  <?php endif; ?>
  <a class="full button-link" href="change-password.php">Change password</a>
</main>
<script src="logout-confirm.js"></script>
<?php if ($editable): ?>
<script>
  const editProfileButton = document.getElementById('edit-profile-button');
  const profileDetails = document.getElementById('profile-details');
  const profileEditForm = document.getElementById('profile-edit-form');
  const cancelProfileEdit = document.getElementById('cancel-profile-edit');
  editProfileButton?.addEventListener('click', () => {
    profileDetails.hidden = true;
    editProfileButton.hidden = true;
    profileEditForm.hidden = false;
  });
  cancelProfileEdit?.addEventListener('click', () => {
    profileEditForm.hidden = true;
    profileDetails.hidden = false;
    editProfileButton.hidden = false;
  });
</script>
<?php endif; ?>
</body>
</html>
