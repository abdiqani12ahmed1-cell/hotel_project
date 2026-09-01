<?php
// Section: Start the shared project session
require_once 'includes/session.php';

// Section: Clear all session values
$_SESSION = [];

// Section: Remove the project session cookie
if (ini_get('session.use_cookies')) {
    $cookieParameters = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParameters['path'],
        $cookieParameters['domain'] ?? '',
        $cookieParameters['secure'],
        $cookieParameters['httponly']
    );
}

// Section: Destroy the session
session_destroy();

// Section: Redirect to login page
header('Location: login.php?logged_out=1');
exit;