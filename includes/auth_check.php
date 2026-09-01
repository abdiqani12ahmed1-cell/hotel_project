<?php
// Section: Start the shared project session
require_once __DIR__ . '/session.php';

// Section: Require authenticated user
if (empty($_SESSION['user_id'])) {
    $scriptDepth = substr_count(trim($_SERVER['SCRIPT_NAME'] ?? '', '/'), '/');
    $redirectPrefix = ($scriptDepth > 1) ? '../' : '';
    header('Location: ' . $redirectPrefix . 'login.php');
    exit;
}
