<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize admin creation state
$errors = [];
$message = '';

// Section: Handle new admin form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $yourPassword = $_POST['your_password'] ?? '';

    if ($fullName === '') $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';

    // Section: Confirm the acting admin's own password before granting admin access
    if (empty($errors)) {
        $ownQuery = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
        $ownQuery->execute(['id' => $_SESSION['user_id']]);
        $ownUser = $ownQuery->fetch();

        if (!$ownUser || !password_verify($yourPassword, $ownUser['password'])) {
            $errors[] = 'Your password is incorrect. Please confirm your own password to continue.';
        }
    }

    if (empty($errors)) {
        $checkQuery = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkQuery->execute(['email' => $email]);
        if ($checkQuery->fetch()) $errors[] = 'That email already exists.';
    }

    if (empty($errors)) {
        $insertQuery = $pdo->prepare('INSERT INTO users (full_name, email, phone, password, role, status) VALUES (:full_name, :email, :phone, :password, :role, :status)');
        $insertQuery->execute([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active'
        ]);
        $message = 'Admin account created successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'create_admin'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-page section-padding">
        <div class="container auth-card">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left"><button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button><div class="dashboard-title-wrap"><span class="section-label">Admin Area</span><h1>Create Admin</h1></div></div>
                <div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="manage_admins.php" class="btn btn-outline">Manage Admins</a><a href="dashboard.php" class="btn btn-outline">Dashboard</a></div>
            </div>

            <p class="form-note">This creates a new account with full admin access. Only do this for people you trust.</p>

            <?php if ($message !== ''): ?>
                <div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="create_admin.php" method="POST" class="auth-form"><?= csrf_field() ?>
                <div class="form-group"><label for="full_name">Full Name</label><input type="text" name="full_name" id="full_name" required></div>
                <div class="form-group"><label for="email">Email Address</label><input type="email" name="email" id="email" required></div>
                <div class="form-group"><label for="phone">Phone</label><input type="text" name="phone" id="phone"></div>
                <div class="form-group"><label for="password">Password</label><input type="password" name="password" id="password" minlength="8" required></div>
                <div class="form-group"><label for="confirm_password">Confirm Password</label><input type="password" name="confirm_password" id="confirm_password" minlength="8" required></div>
                <div class="form-group">
                    <label for="your_password">Your Password (confirm it's you)</label>
                    <input type="password" name="your_password" id="your_password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary">Create Admin Account <i class="fa-solid fa-user-shield"></i></button>
            </form>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
