<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize page state
$errors = [];
$message = '';

// Section: Identify the target user to reset
$targetId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$targetId) {
    header('Location: manage_staff.php');
    exit;
}

// Section: Send admins to the secure self-service page for their own account
if ($targetId === (int) $_SESSION['user_id']) {
    header('Location: change_password.php');
    exit;
}

// Section: Load the target user (staff or admin accounts only)
$userQuery = $pdo->prepare("SELECT id, full_name, email, role FROM users WHERE id = :id AND role IN ('staff', 'admin') LIMIT 1");
$userQuery->execute(['id' => $targetId]);
$targetUser = $userQuery->fetch();

if (!$targetUser) {
    header('Location: manage_staff.php');
    exit;
}

// Section: Work out where the "Back" link should point
$backLink = $targetUser['role'] === 'admin' ? 'manage_admins.php' : 'manage_staff.php';

// Section: Handle new password submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($newPassword !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $updateQuery = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
        $updateQuery->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $targetUser['id']
        ]);
        $message = 'Password reset successfully for ' . $targetUser['full_name'] . '.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'reset_user_password'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-page section-padding">
        <div class="container auth-card">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left"><button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button><div class="dashboard-title-wrap"><span class="section-label">Admin Area</span><h1>Reset Password</h1></div></div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="<?= htmlspecialchars($backLink) ?>" class="btn btn-outline">Back</a>
                </div>
            </div>

            <p class="form-note">Setting a new password for <strong><?= htmlspecialchars($targetUser['full_name']) ?></strong> (<?= htmlspecialchars($targetUser['email']) ?>) &mdash; <?= htmlspecialchars(ucfirst($targetUser['role'])) ?> account.</p>

            <?php if ($message !== ''): ?>
                <div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="reset_user_password.php?id=<?= (int) $targetUser['id'] ?>" method="POST" class="auth-form"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $targetUser['id'] ?>">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" minlength="8" required autocomplete="new-password">
                    <small class="field-hint">Use at least 8 characters.</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary">Set New Password <i class="fa-solid fa-key"></i></button>
            </form>
            <p class="password-strength-hint">Share the new password with <?= htmlspecialchars($targetUser['full_name']) ?> through a secure channel. They can change it again from their own account later.</p>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
