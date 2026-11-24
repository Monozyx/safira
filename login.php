<?php
require __DIR__ . '/auth.php';

if ($u = current_user()) {
    header('Location: ' . home_for($u));
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = db()->prepare("SELECT * FROM users WHERE username = ?");
    $st->execute([$username]);
    $row = $st->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'         => (int) $row['id'],
            'username'   => $row['username'],
            'name'       => $row['name'],
            'role'       => $row['role'],
            'department' => $row['department'],
        ];
            header('Location: ' . home_for($_SESSION['user']));
            exit;
    }
    $error = 'Wrong ID number or password.';
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SAFIRA - Log in</title>
<link rel="stylesheet" href="style.css">
<style>input[type=password]{width:100%;padding:10px;font:inherit;border:1px solid #888;border-radius:6px;background:#fff;}</style>
</head>
<body>
<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>
<header>SAFIRA</header>
<main>
  <h2>Log in</h2>
  <form method="post">
    <label for="username">ID number</label>
    <input type="text" id="username" name="username" autocomplete="username" required autofocus>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autocomplete="current-password" required>
    <div class="err" role="alert"><?= htmlspecialchars($error) ?></div>
    <button class="full" type="submit">Log in</button>
    <p style="text-align:center;margin-top:18px">No account yet? <a href="signup.php">Sign up</a></p>
  </form>
</main>
</body>
</html>
