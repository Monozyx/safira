<?php

const ROUTES = [
    'Medical'    => 'Clinic',
    'Fire'       => 'Security',
    'Hazardous Material' => 'Security',
    'Security'   => 'Security',
    'Suspicious Activity' => 'Security',
    'Violence or Threat' => 'Security',
    'Missing Person' => 'Security',
    'Earthquake' => 'Security',
    'Flooding' => 'Maintenance',
    'Plumbing'   => 'Maintenance',
    'Electrical' => 'Maintenance',
    'Mechanical' => 'Maintenance',
    'Elevator Entrapment' => 'Maintenance',
];

const STATUSES = [
    'Reported',
    'Responding',
    'Resolved'
];

function db(): PDO
{
    $host = getenv('SAFIRA_DB_HOST') ?: '127.0.0.1';
    $name = getenv('SAFIRA_DB_NAME') ?: 'safira';
    $user = getenv('SAFIRA_DB_USER') ?: 'root';
    $pass = getenv('SAFIRA_DB_PASSWORD') ?: 'Apr1l13';
    $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass);

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET time_zone = '+08:00'");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reports (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            category   VARCHAR(100) NOT NULL,
            department VARCHAR(100) NOT NULL,
            room       VARCHAR(100) NOT NULL,
            details    TEXT NOT NULL,
            status     VARCHAR(50) NOT NULL DEFAULT 'Reported',
            created_at BIGINT NOT NULL,
            updated_at BIGINT NOT NULL,
            reporter_id INT UNSIGNED NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS status_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            report_id INT UNSIGNED NOT NULL,
            status    VARCHAR(50) NOT NULL,
            at        BIGINT NOT NULL,
            INDEX idx_status_log_report_id (report_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username      VARCHAR(191) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            name          VARCHAR(255) NOT NULL,
            first_name    VARCHAR(100) NULL,
            middle_name   VARCHAR(100) NULL,
            last_name     VARCHAR(100) NULL,
            role          VARCHAR(50) NOT NULL,
            department    VARCHAR(100) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("CREATE TABLE IF NOT EXISTS notification_preferences (
        user_id INT UNSIGNED NOT NULL PRIMARY KEY,
        report_received TINYINT(1) NOT NULL DEFAULT 1,
        responder_responding TINYINT(1) NOT NULL DEFAULT 1,
        report_resolved TINYINT(1) NOT NULL DEFAULT 1,
        CONSTRAINT fk_notification_preferences_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $columnExists = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    };
    foreach (['first_name', 'middle_name', 'last_name'] as $column) {
        if (!$columnExists('users', $column)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $column VARCHAR(100) NULL");
        }
    }

    if (!$columnExists('reports', 'reporter_id')) {
        $pdo->exec("ALTER TABLE reports ADD COLUMN reporter_id INT UNSIGNED NULL");
    }

    $pdo->exec("UPDATE reports SET category = 'Mechanical', department = 'Maintenance' WHERE category = 'Other'");
    $pdo->exec("UPDATE reports SET department = 'Maintenance' WHERE department = 'Admin Office'");
    $pdo->exec("UPDATE users SET department = 'Maintenance' WHERE department = 'Admin Office'");

    $userCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM users")
        ->fetchColumn();

    if ($userCount === 0) {

        $password = password_hash(
            'admin123',
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare("
            INSERT INTO users
                (username, password_hash, name, role, department)
            VALUES
                (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            'admin',
            $password,
            'Admin',
            'admin',
            null
        ]);
    }

    return $pdo;
}

function now_ms(): int
{
    return (int) round(microtime(true) * 1000);
}
