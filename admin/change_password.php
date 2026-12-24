<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize page state
$errors = [];
$message = '';

// Section: Handle password change submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Section: Load the current password hash
    $userQuery = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
    $userQuery->execute(['id' => $_SESSION['user_id']]);
    $currentUser = $userQuery->fetch();

    if (!$currentUser || !password_verify($currentPassword, $currentUser['password'])) {
        $errors[] = 'Your current password is incorrect.';
    }

    if (strlen($newPassword) < 8) {
        $errors[] = 'New password must contain at least 8 characters.';
    }

    if ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match.';
    }

    if ($newPassword !== '' && $currentPassword !== '' && $newPassword === $currentPassword) {
        $errors[] = 'New password must be different from your current password.';
    }

    if (empty($errors)) {
        $updateQuery = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
        $updateQuery->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $_SESSION['user_id']
        ]);
        $message = 'Your password has been updated successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'change_password'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-page section-padding">
        <div class="container auth-card">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left"><button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button><div class="dashboard-title-wrap"><span class="section-label">Admin Area</span><h1>Change Password</h1></div></div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
                </div>
            </div>

            <p class="form-note">Update the password for your own admin account, <?= htmlspecialchars($_SESSION['full_name']) ?>.</p>

            <?php if ($message !== ''): ?>
                <div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="change_password.php" method="POST" class="auth-form"><?= csrf_field() ?>
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" minlength="8" required autocomplete="new-password">
                    <small class="field-hint">Use at least 8 characters.</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary">Update Password <i class="fa-solid fa-key"></i></button>
            </form>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
