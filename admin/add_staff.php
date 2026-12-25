<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize staff creation state
$errors = [];
$message = '';

// Section: Handle staff form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullName === '') $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';

    if (empty($errors)) {
        $checkQuery = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkQuery->execute(['email' => $email]);
        if ($checkQuery->fetch()) $errors[] = 'That email already exists.';
    }

    if (empty($errors)) {
        $insertQuery = $pdo->prepare('INSERT INTO users (full_name, email, phone, password, role) VALUES (:full_name, :email, :phone, :password, :role)');
        $insertQuery->execute(['full_name' => $fullName, 'email' => $email, 'phone' => $phone, 'password' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'staff']);
        $message = 'Staff account created successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Add Staff | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="role-admin"><div class="dashboard-layout"><?php $activePage = 'add_staff'; require_once '../includes/sidebar.php'; ?><div class="dashboard-main"><main class="dashboard-page section-padding"><div class="container auth-card"><div class="dashboard-topbar"><div class="dashboard-topbar-left"><button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button><div class="dashboard-title-wrap"><span class="section-label">Admin Area</span><h1>Add Staff</h1></div></div><div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="dashboard.php" class="btn btn-outline">Dashboard</a></div></div><?php if ($message !== ''): ?><div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div><?php endif; ?><?php if (!empty($errors)): ?><div class="form-alert error-alert"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?></div><?php endif; ?><form action="add_staff.php" method="POST" class="auth-form"><?= csrf_field() ?><div class="form-group"><label for="full_name">Full Name</label><input type="text" name="full_name" id="full_name" required></div><div class="form-group"><label for="email">Email Address</label><input type="email" name="email" id="email" required></div><div class="form-group"><label for="phone">Phone</label><input type="text" name="phone" id="phone"></div><div class="form-group"><label for="password">Temporary Password</label><input type="password" name="password" id="password" minlength="8" required></div><button type="submit" class="btn btn-primary">Create Staff Account <i class="fa-solid fa-user-plus"></i></button></form></div></main></div></div>
<script src="../assets/js/script.js"></script>
</body></html>