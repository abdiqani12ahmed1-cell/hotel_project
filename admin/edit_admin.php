<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize edit admin state
$errors = [];
$message = '';

// Section: Get target admin ID
$adminId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$adminId) {
    header('Location: manage_admins.php');
    exit;
}

// Section: Fetch existing admin record
$stmt = $pdo->prepare("SELECT id, full_name, email, phone, status FROM users WHERE id = :id AND role = 'admin' LIMIT 1");
$stmt->execute(['id' => $adminId]);
$targetAdmin = $stmt->fetch();

if (!$targetAdmin) {
    header('Location: manage_admins.php');
    exit;
}

$isSelf = ((int)$targetAdmin['id'] === (int)$_SESSION['user_id']);

// Section: Handle admin update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $status = $isSelf ? 'active' : ($_POST['status'] ?? 'active');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $yourPassword = $_POST['your_password'] ?? '';

    // Validation
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        $errors[] = 'Invalid status selected.';
    }

    // Verify acting admin's own password for authorization
    if (empty($errors)) {
        $ownQuery = $pdo->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
        $ownQuery->execute(['id' => $_SESSION['user_id']]);
        $ownUser = $ownQuery->fetch();

        if (!$ownUser || !password_verify($yourPassword, $ownUser['password'])) {
            $errors[] = 'Your current password is incorrect. Please confirm your password to save changes.';
        }
    }

    // Check email uniqueness among other accounts
    if (empty($errors)) {
        $checkEmail = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
        $checkEmail->execute(['email' => $email, 'id' => $adminId]);
        if ($checkEmail->fetch()) {
            $errors[] = 'That email address is already in use by another account.';
        }
    }

    // Optional password update
    $updatePassword = false;
    if ($newPassword !== '') {
        if (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        } else {
            $updatePassword = true;
        }
    }

    // Execute update if no errors
    if (empty($errors)) {
        try {
            if ($updatePassword) {
                $updateStmt = $pdo->prepare("UPDATE users SET full_name = :full_name, email = :email, phone = :phone, status = :status, password = :password WHERE id = :id AND role = 'admin'");
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'status' => $status,
                    'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => $adminId
                ]);
            } else {
                $updateStmt = $pdo->prepare("UPDATE users SET full_name = :full_name, email = :email, phone = :phone, status = :status WHERE id = :id AND role = 'admin'");
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'status' => $status,
                    'id' => $adminId
                ]);
            }

            // If updating self, update session variables as well
            if ($isSelf) {
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;
            }

            // Refresh target admin object
            $targetAdmin['full_name'] = $fullName;
            $targetAdmin['email'] = $email;
            $targetAdmin['phone'] = $phone;
            $targetAdmin['status'] = $status;

            $message = 'Admin details updated successfully.';
        } catch (PDOException $e) {
            $errors[] = 'Failed to update admin account: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Admin | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'edit_admin'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-page section-padding">
        <div class="container auth-card">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label">Admin Area</span>
                    <h1>Edit Admin Account</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="manage_admins.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Manage Admins</a>
                    <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
                </div>
            </div>

            <p class="form-note">
                Editing admin account for <strong><?= htmlspecialchars($targetAdmin['full_name']) ?></strong> (<?= htmlspecialchars($targetAdmin['email']) ?>)
                <?php if ($isSelf): ?>
                    <span class="user-you-tag">You</span>
                <?php endif; ?>
            </p>

            <?php if ($message !== ''): ?>
                <div class="form-alert success-alert">
                    <p><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?>
                        <p><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="edit_admin.php?id=<?= (int)$targetAdmin['id'] ?>" method="POST" class="auth-form"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$targetAdmin['id'] ?>">

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" name="full_name" id="full_name" value="<?= htmlspecialchars($targetAdmin['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($targetAdmin['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($targetAdmin['phone'] ?? '') ?>">
                </div>

                <?php if ($isSelf): ?>
                    <div class="form-group">
                        <label>Account Status</label>
                        <input type="text" value="Active (Your Account)" disabled style="opacity: 0.7; cursor: not-allowed;">
                        <input type="hidden" name="status" value="active">
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="status">Account Status</label>
                        <select name="status" id="status" required>
                            <option value="active" <?= $targetAdmin['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $targetAdmin['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                <?php endif; ?>

                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 10px 0;">

                <div class="form-group">
                    <label for="new_password">New Password <small style="font-weight: normal; color: var(--muted-text);">(Leave blank to keep unchanged)</small></label>
                    <input type="password" name="new_password" id="new_password" minlength="8" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" minlength="8" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="your_password">Your Current Password <small style="color: var(--danger); font-weight: normal;">* Required for security confirmation</small></label>
                    <input type="password" name="your_password" id="your_password" required autocomplete="current-password">
                </div>

                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Save Admin Changes
                    </button>
                    <a href="manage_admins.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>

