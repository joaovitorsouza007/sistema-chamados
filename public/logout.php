<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// Logout somente via POST + CSRF (evita logout forjado por terceiros).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: login.php');
    exit;
}

require_csrf();

$user = current_user();
if ($user) {
    audit_log('logout', ['user_id' => $user['id'], 'detalhe' => $user['email']]);
}

logout_user();

header('Location: login.php');
exit;
