<?php
require_once __DIR__ . '/db.php';
session_start();

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function home_for(array $user): string
{
    if ($user['role'] === 'admin') {
        return 'admin.php';
    }

    if ($user['role'] === 'responder') {
        return 'responder.php';
    }

    return 'index.php';
}

function require_role(array $roles, bool $json = false): array {
    $u = current_user();
    if (!$u) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Please log in.']);
            exit;
        }
        header('Location: login.php');
        exit;
    }
    if (!in_array($u['role'], $roles, true)) {
        if ($json) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'You do not have access to this.']);
            exit;
        }
        header('Location: ' . home_for($u));
        exit;
    }
    return $u;
}
