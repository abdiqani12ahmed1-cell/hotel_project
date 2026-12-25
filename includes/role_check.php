<?php
// Section: Start the shared project session
require_once __DIR__ . '/session.php';

// Section: Require one of the allowed user roles
function requireRole(array $allowedRoles): void
{
    $scriptDepth = substr_count(trim($_SERVER['SCRIPT_NAME'] ?? '', '/'), '/');
    $redirectPrefix = ($scriptDepth > 1) ? '../' : '';

    // Section: Check whether the user is logged in
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header('Location: ' . $redirectPrefix . 'login.php');
        exit;
    }

    // Section: Re-check the account in the database (deactivated users lose access at once)
    global $pdo;
    $check = $pdo->prepare('SELECT role, status FROM users WHERE id = :id LIMIT 1');
    $check->execute(['id' => $_SESSION['user_id']]);
    $account = $check->fetch();
    if (!$account || $account['status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . $redirectPrefix . 'login.php');
        exit;
    }
    $_SESSION['role'] = $account['role'];

    // Section: Check whether the current role is allowed
    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        header('Location: ' . $redirectPrefix . 'unauthorized.php');
        exit;
    }
}
