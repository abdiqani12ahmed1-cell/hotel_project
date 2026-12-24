<?php
// Section: Start one shared session for the whole project
if (session_status() === PHP_SESSION_NONE) {
    // Section: Configure cookie security and project-wide path
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

require_once __DIR__ . '/csrf.php';
