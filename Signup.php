<?php

require __DIR__ . '/auth.php';

const STAFF_CODE = 'safira-staff-2026';

if ($u = current_user()) {
    header('Location: ' . home_for($u));
    exit;
}

$departments = [
    'Clinic',
    'Security',
    'Maintenance'
];

$error = '';
$idnum = '';
$firstName = '';
$middleName = '';
$lastName = '';
$role = 'reporter';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idnum = trim($_POST['idnum'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $middleName = trim($_POST['middle_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $name = implode(' ', array_filter([$firstName, $middleName, $lastName], fn($part) => $part !== ''));
    $role  = $_POST['role'] ?? 'reporter';
    $code  = trim($_POST['code'] ?? '');

    $pw  = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';

    $isReporter = ($role === 'reporter');
    $isResponder = in_array($role, $departments, true);

    if (!preg_match('/^\d{6,12}$/', $idnum)) {

        $error = 'ID number must be 6 to 12 digits.';

    } elseif ($firstName === '' || $lastName === '' || mb_strlen($firstName) > 80 || mb_strlen($middleName) > 80 || mb_strlen($lastName) > 80) {

        $error = 'Enter a valid first and last name. Middle name is optional.';

    } elseif (!$isReporter && !$isResponder) {

        $error = 'Choose a valid role.';

    } elseif ($isResponder && !hash_equals(STAFF_CODE, $code)) {

        $error = 'Wrong staff access code. Ask your administrator.';

    } elseif (strlen($pw) < 6) {

        $error = 'Password must be at least 6 characters.';

    } elseif ($pw !== $pw2) {

        $error = 'Passwords do not match.';

    } else {

        $pdo = db();

        $stmt = $pdo->prepare(
            "SELECT 1 FROM users WHERE username = ?"
        );

        $stmt->execute([$idnum]);

        if ($stmt->fetchColumn()) {

            $error = 'An account with this ID number already exists. Try logging in.';

        } else {

            if ($isReporter) {

                $dbRole = 'reporter';
                $department = null;

            } else {

                $dbRole = 'responder';
                $department = $role;
            }

            try {

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (
                        username,
                        password_hash,
                        name,
                        first_name,
                        middle_name,
                        last_name,
                        role,
                        department
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $idnum,
                    password_hash($pw, PASSWORD_DEFAULT),
                    $name,
                    $firstName,
                    $middleName !== '' ? $middleName : null,
                    $lastName,
                    $dbRole,
                    $department
                ]);

                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id' => (int) $pdo->lastInsertId(),
                    'username' => $idnum,
                    'name' => $name,
                    'role' => $dbRole,
                    'department' => $department
                ];

                header(
                    'Location: ' .
                    home_for($_SESSION['user'])
                );

                exit;

            } catch (PDOException $e) {

                $error = 'Unable to create the account. The ID number may already exist.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="utf-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>SAFIRA - Sign up</title>

<link rel="stylesheet" href="style.css">

<style>

input[type="password"],
input[type="text"],
select {

    width: 100%;
    padding: 10px;
    font: inherit;

    border: 1px solid #888;
    border-radius: 6px;

    background: #fff;

    box-sizing: border-box;
}

.err {

    color: #b00020;
    margin: 12px 0;

}

</style>

</head>

<body>

<div class="bear-decoration-top" aria-hidden="true"></div>
<div class="bear-decoration-top-cross" aria-hidden="true"></div>

<header>

    SAFIRA

    <a href="login.php" class="login-button ">Log in</a>

</header>

<main>

    <h2>Create an account</h2>

    <form method="post">


        <label for="idnum">
            ID number
        </label>

        <input
            type="text"
            id="idnum"
            name="idnum"
            inputmode="numeric"
            pattern="[0-9]{6,12}"
            maxlength="12"
            placeholder="Example: 2024001186"
            value="<?= htmlspecialchars($idnum) ?>"
            required
            autofocus
        >


        <label for="first_name">
            First name
        </label>

        <input
            type="text"
            id="first_name"
            name="first_name"
            maxlength="80"
            autocomplete="given-name"
            value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="middle_name">
            Middle name (optional)
        </label>

        <input
            type="text"
            id="middle_name"
            name="middle_name"
            maxlength="80"
            autocomplete="additional-name"
            value="<?= htmlspecialchars($middleName, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="last_name">
            Last name
        </label>

        <input
            type="text"
            id="last_name"
            name="last_name"
            maxlength="80"
            autocomplete="family-name"
            value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>"
            required
        >


        <label for="role">
            I am a
        </label>

        <select id="role" name="role">

            <option
                value="reporter"
                <?= $role === 'reporter' ? 'selected' : '' ?>
            >
                Reporter (student / staff reporting emergencies)
            </option>

            <?php foreach ($departments as $department): ?>

                <option
                    value="<?= htmlspecialchars($department) ?>"
                    <?= $role === $department ? 'selected' : '' ?>
                >
                    Responder - <?= htmlspecialchars($department) ?>
                </option>

            <?php endforeach; ?>

        </select>


        <div id="code-box" hidden>

            <label for="code">
                Staff access code
            </label>

            <input
                type="password"
                id="code"
                name="code"
                autocomplete="off"
                placeholder="Given to you by your administrator"
            >

        </div>


        <label for="password">
            Password
        </label>

        <input
            type="password"
            id="password"
            name="password"
            minlength="6"
            autocomplete="new-password"
            required
        >


        <label for="password2">
            Confirm password
        </label>

        <input
            type="password"
            id="password2"
            name="password2"
            minlength="6"
            autocomplete="new-password"
            required
        >


        <?php if ($error !== ''): ?>

            <div class="err" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <button
            class="full"
            type="submit"
        >
            Sign up
        </button>

        <p style="text-align:center;margin-top:18px">

            Already have an account?

            <a href="login.php">
                Log in
            </a>

        </p>

    </form>

</main>

<script>

const roleSelect =
    document.getElementById('role');

const codeBox =
    document.getElementById('code-box');

const codeInput =
    document.getElementById('code');

function updateStaffCode() {

    const responder =
        roleSelect.value !== 'reporter';

    codeBox.hidden = !responder;

    codeInput.required = responder;

    if (!responder) {
        codeInput.value = '';
    }
}

roleSelect.addEventListener(
    'change',
    updateStaffCode
);

updateStaffCode();

</script>

</body>

</html>
