<?php
require __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

function out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$user = require_role(['reporter', 'responder', 'admin'], true);

try {
    $pdo = db();
    $action = $_REQUEST['action'] ?? '';

    if ($action === 'active_alert') {
        $alert = $pdo->query("SELECT a.id, a.type, a.message, a.created_at, u.name AS created_by
            FROM emergency_alerts a JOIN users u ON u.id = a.created_by
            WHERE a.is_active = 1 ORDER BY a.created_at DESC LIMIT 1")->fetch();
        if ($alert && $user['role'] === 'admin') {
            $st = $pdo->prepare("SELECT u.id, u.name, u.role, c.checked_in_at FROM emergency_checkins c
                JOIN users u ON u.id = c.user_id WHERE c.alert_id = ? ORDER BY c.checked_in_at DESC");
            $st->execute([$alert['id']]);
            $alert['checkins'] = $st->fetchAll();
        }
        if ($alert && $user['role'] !== 'admin') {
            $st = $pdo->prepare('SELECT 1 FROM emergency_checkins WHERE alert_id = ? AND user_id = ?');
            $st->execute([$alert['id'], $user['id']]);
            $alert['checked_in'] = (bool) $st->fetchColumn();
        }
        out(['alert' => $alert ?: null]);
    }

    if ($action === 'activate_alert' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($user['role'] !== 'admin') out(['error' => 'Only admins can activate alerts.'], 403);
        $message = trim($_POST['message'] ?? '');
        if ($message === '' || strlen($message) > 5000) out(['error' => 'Enter approved safety instructions (up to 5000 characters).'], 400);
        $pdo->prepare('UPDATE emergency_alerts SET is_active = 0, ended_at = CURRENT_TIMESTAMP WHERE is_active = 1')->execute();
        $pdo->prepare("INSERT INTO emergency_alerts (type, message, is_active, created_by) VALUES ('Earthquake', ?, 1, ?)")->execute([$message, $user['id']]);
        out(['id' => (int) $pdo->lastInsertId()]);
    }

    if ($action === 'end_alert' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($user['role'] !== 'admin') out(['error' => 'Only admins can end alerts.'], 403);
        $st = $pdo->prepare('UPDATE emergency_alerts SET is_active = 0, ended_at = CURRENT_TIMESTAMP WHERE id = ? AND is_active = 1');
        $st->execute([(int) ($_POST['id'] ?? 0)]);
        out(['ended' => $st->rowCount() > 0]);
    }

    if ($action === 'check_in' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $alert = $pdo->query('SELECT id FROM emergency_alerts WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1')->fetch();
        if (!$alert) out(['error' => 'There is no active alert.'], 409);
        $st = $pdo->prepare('INSERT IGNORE INTO emergency_checkins (alert_id, user_id) VALUES (?, ?)');
        $st->execute([$alert['id'], $user['id']]);
        out(['checked_in' => true]);
    }

    if ($action === 'announcements') {
        $rows = $pdo->query("SELECT a.id, a.title, a.message, a.created_at, a.expires_at, u.name AS author
            FROM announcements a JOIN users u ON u.id = a.created_by
            WHERE a.expires_at IS NULL OR a.expires_at > CURRENT_TIMESTAMP
            ORDER BY a.created_at DESC LIMIT 50")->fetchAll();
        out(['announcements' => $rows]);
    }

    if ($action === 'create_announcement' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($user['role'] !== 'admin') out(['error' => 'Only admins can post announcements.'], 403);
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($title === '' || strlen($title) > 150 || $message === '' || strlen($message) > 5000) out(['error' => 'Enter a title (up to 150 characters) and message (up to 5000 characters).'], 400);
        $pdo->prepare('INSERT INTO announcements (title, message, created_by) VALUES (?, ?, ?)')->execute([$title, $message, $user['id']]);
        out(['id' => (int) $pdo->lastInsertId()]);
    }

if ($action === 'dashboard') {
    if ($user['role'] !== 'admin') {
        out(['error' => 'You do not have access to this.'], 403);
    }

    $summary = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status <> 'Resolved' THEN 1 ELSE 0 END) AS unresolved,
            SUM(CASE WHEN status = 'Acknowledged' THEN 1 ELSE 0 END) AS acknowledged,
            SUM(CASE WHEN status = 'Responding' THEN 1 ELSE 0 END) AS responding,
            SUM(CASE WHEN status = 'Reported' THEN 1 ELSE 0 END) AS reported
        FROM reports
    ")->fetch();

    $departments = $pdo->query("
        SELECT department, COUNT(*) AS total
        FROM reports
        GROUP BY department
        ORDER BY department
    ")->fetchAll();

    out([
        'summary' => [
            'total' => (int) ($summary['total'] ?? 0),
            'unresolved' => (int) ($summary['unresolved'] ?? 0),
            'acknowledged' => (int) ($summary['acknowledged'] ?? 0),
            'responding' => (int) ($summary['responding'] ?? 0),
            'reported' => (int) ($summary['reported'] ?? 0),
        ],
        'departments' => array_map(
            static fn(array $row): array => [
                'department' => $row['department'],
                'total' => (int) $row['total'],
            ],
            $departments
        ),
    ]);
}

    if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($user['role'] === 'responder') out(['error' => 'Responders cannot send reports.'], 403);

        $category = $_POST['category'] ?? '';
        $room     = trim($_POST['room'] ?? '');
        $details  = trim($_POST['details'] ?? '');

        if (!isset(ROUTES[$category])) out(['error' => 'Choose an emergency type.'], 400);
        if ($room === '')              out(['error' => 'Enter the room number.'], 400);
        if (strlen($room) > 50)        out(['error' => 'Room number is too long.'], 400);
        if (strlen($details) > 500)    out(['error' => 'Details are too long (max 500 characters).'], 400);

        $t = now_ms();
        $pdo->prepare("INSERT INTO reports (category, department, room, details, status, created_at, updated_at, reporter_id)
                       VALUES (?, ?, ?, ?, 'Reported', ?, ?, ?)")
            ->execute([$category, ROUTES[$category], $room, $details, $t, $t, $user['id']]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO status_log (report_id, status, at) VALUES (?, 'Reported', ?)")->execute([$id, $t]);

        out(['id' => $id, 'department' => ROUTES[$category], 'status' => 'Reported', 'created_at' => $t]);
    }

    if ($action === 'get') {
        $st = $pdo->prepare("SELECT id, category, department, status, created_at, updated_at, reporter_id FROM reports WHERE id = ?");
        $st->execute([(int) ($_GET['id'] ?? 0)]);
        $row = $st->fetch();
        if (!$row) out(['error' => 'Report not found.'], 404);

        if ($user['role'] === 'reporter' && (int) $row['reporter_id'] !== $user['id'])  out(['error' => 'Report not found.'], 404);
        if ($user['role'] === 'responder' && $row['department'] !== $user['department']) out(['error' => 'Report not found.'], 404);

        unset($row['reporter_id']);
        out($row);
    }

    if ($action === 'history') {
        if ($user['role'] === 'admin') {
            $reporterId = filter_input(INPUT_GET, 'reporter_id', FILTER_VALIDATE_INT);
            if (!$reporterId || $reporterId < 1) {
                out(['error' => 'Select a valid reporter account.'], 400);
            }

            $account = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'reporter'");
            $account->execute([$reporterId]);
            if (!$account->fetchColumn()) {
                out(['error' => 'Reporter account not found.'], 404);
            }
        } elseif ($user['role'] === 'reporter') {
            $reporterId = (int) $user['id'];
        } else {
            out(['error' => 'You do not have access to report history.'], 403);
        }

        $st = $pdo->prepare(
            "SELECT id, category, department, room, details, status, created_at
             FROM reports
             WHERE reporter_id = ?
             ORDER BY created_at DESC
             LIMIT 100"
        );
        $st->execute([$reporterId]);
        out(['reports' => $st->fetchAll()]);
    }

    if ($action === 'list') {
        if ($user['role'] === 'reporter') out(['error' => 'You do not have access to this.'], 403);

        $dept = $_GET['department'] ?? '';
        if ($user['role'] === 'responder') $dept = $user['department'];
        if (!in_array($dept, array_values(ROUTES), true)) out(['error' => 'Unknown department.'], 400);

        if ($user['role'] === 'admin') {
            $st = $pdo->prepare("SELECT r.*, u.username AS reporter_student_id
                FROM reports r
                LEFT JOIN users u ON u.id = r.reporter_id
                WHERE r.department = ?
                ORDER BY r.created_at DESC
                LIMIT 50");
        } else {
            $st = $pdo->prepare("SELECT * FROM reports WHERE department = ? ORDER BY created_at DESC LIMIT 50");
        }
        $st->execute([$dept]);
        out(['reports' => $st->fetchAll()]);
    }

    if ($action === 'status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($user['role'] === 'reporter') out(['error' => 'You do not have access to this.'], 403);

        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, STATUSES, true)) out(['error' => 'Invalid status.'], 400);

        $chk = $pdo->prepare("SELECT department FROM reports WHERE id = ?");
        $chk->execute([$id]);
        $dept = $chk->fetchColumn();
        if ($dept === false) out(['error' => 'Report not found.'], 404);
        if ($user['role'] === 'responder' && $dept !== $user['department']) out(['error' => 'Not your department.'], 403);

        $t  = now_ms();
        $pdo->prepare("UPDATE reports SET status = ?, updated_at = ? WHERE id = ?")->execute([$status, $t, $id]);
        $pdo->prepare("INSERT INTO status_log (report_id, status, at) VALUES (?, ?, ?)")->execute([$id, $status, $t]);
        out(['id' => $id, 'status' => $status]);
    }

    if ($action === 'stats') {
        if ($user['role'] === 'reporter') out(['error' => 'You do not have access to this.'], 403);

        $dept = $_GET['department'] ?? '';
        if ($user['role'] === 'responder') $dept = $user['department'];
        if (!in_array($dept, array_values(ROUTES), true)) out(['error' => 'Unknown department.'], 400);

        $tz        = new DateTimeZone('Asia/Manila');
        $now       = new DateTimeImmutable('now', $tz);
        $today     = $now->format('Y-m-d');
        $thisMonth = $now->format('Y-m');

        $view  = ($_GET['view'] ?? 'day') === 'month' ? 'month' : 'day';
        $value = $_GET['value'] ?? '';

        if ($view === 'month') {
            $d = DateTimeImmutable::createFromFormat('!Y-m', $value, $tz);
            if (!$d || $d->format('Y-m') !== $value || $value > $thisMonth) $value = $thisMonth;
            $start = new DateTimeImmutable($value . '-01 00:00:00', $tz);
            $end   = $start->modify('+1 month');
            $label = $start->format('F Y');
        } else {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
            if (!$d || $d->format('Y-m-d') !== $value || $value > $today) $value = $today;
            $start = new DateTimeImmutable($value . ' 00:00:00', $tz);
            $end   = $start->modify('+1 day');
            $label = ($value === $today ? 'Today, ' : '') . $start->format('F j, Y');
        }

        $st = $pdo->prepare("
            SELECT COUNT(*) AS total,
                   SUM(status = 'Reported')     AS reported,
                   SUM(status = 'Acknowledged') AS acknowledged,
                   SUM(status = 'Responding')   AS responding,
                   SUM(status = 'Resolved')     AS resolved
            FROM reports
            WHERE department = ? AND created_at >= ? AND created_at < ?
        ");
        $st->execute([$dept, $start->getTimestamp() * 1000, $end->getTimestamp() * 1000]);
        $r = $st->fetch();

        $history = function (string $format, int $limit, string $kind) use ($pdo, $dept): array {
            $st = $pdo->prepare("
                SELECT DATE_FORMAT(FROM_UNIXTIME(created_at / 1000), ?) AS period,
                       COUNT(*) AS total,
                       SUM(status = 'Reported')     AS reported,
                       SUM(status = 'Acknowledged') AS acknowledged,
                       SUM(status = 'Responding')   AS responding,
                       SUM(status = 'Resolved')     AS resolved
                FROM reports
                WHERE department = ?
                GROUP BY period
                ORDER BY period DESC
                LIMIT $limit
            ");
            $st->execute([$format, $dept]);
            return array_map(static fn(array $row): array => [
                'period'       => $row['period'],
                'label'        => $kind === 'month'
                                    ? date('F Y', strtotime($row['period'] . '-01'))
                                    : date('M j, Y', strtotime($row['period'])),
                'total'        => (int) $row['total'],
                'reported'     => (int) $row['reported'],
                'acknowledged' => (int) $row['acknowledged'],
                'responding'   => (int) $row['responding'],
                'resolved'     => (int) $row['resolved'],
            ], $st->fetchAll());
        };

        out([
            'department' => $dept,
            'view'       => $view,
            'value'      => $value,
            'label'      => $label,
            'today'      => $today,
            'thisMonth'  => $thisMonth,
            'stats'      => [
                'total'        => (int) ($r['total'] ?? 0),
                'reported'     => (int) ($r['reported'] ?? 0),
                'acknowledged' => (int) ($r['acknowledged'] ?? 0),
                'responding'   => (int) ($r['responding'] ?? 0),
                'resolved'     => (int) ($r['resolved'] ?? 0),
            ],
            'days'   => $history('%Y-%m-%d', 14, 'day'),
            'months' => $history('%Y-%m', 12, 'month'),
        ]);
    }

    out(['error' => 'Unknown action.'], 400);
} catch (Throwable $e) {
    out(['error' => $e->getMessage()], 500);
}
