<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize edit staff state
$errors = [];
$message = '';

// Section: Get target staff ID
$staffId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$staffId) {
    header('Location: manage_staff.php');
    exit;
}

// Section: Fetch existing staff record
$stmt = $pdo->prepare("SELECT id, full_name, email, phone, status FROM users WHERE id = :id AND role = 'staff' LIMIT 1");
$stmt->execute(['id' => $staffId]);
$staff = $stmt->fetch();

if (!$staff) {
    header('Location: manage_staff.php');
    exit;
}

// Section: Handle staff update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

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

    // Check email uniqueness among other accounts
    if (empty($errors)) {
        $checkEmail = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
        $checkEmail->execute(['email' => $email, 'id' => $staffId]);
        if ($checkEmail->fetch()) {
            $errors[] = 'That email address is already in use by another account.';
        }
    }

    // Optional password update
    $updatePassword = false;
    if ($newPassword !== '') {
        if (strlen($newPassword) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        } else {
            $updatePassword = true;
        }
    }

    // Execute update if no errors
    if (empty($errors)) {
        try {
            if ($updatePassword) {
                $updateStmt = $pdo->prepare("UPDATE users SET full_name = :full_name, email = :email, phone = :phone, status = :status, password = :password WHERE id = :id AND role = 'staff'");
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'status' => $status,
                    'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => $staffId
                ]);
            } else {
                $updateStmt = $pdo->prepare("UPDATE users SET full_name = :full_name, email = :email, phone = :phone, status = :status WHERE id = :id AND role = 'staff'");
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone ?: null,
                    'status' => $status,
                    'id' => $staffId
                ]);
            }

            // Refresh staff object
            $staff['full_name'] = $fullName;
            $staff['email'] = $email;
            $staff['phone'] = $phone;
            $staff['status'] = $status;

            $message = 'Staff details updated successfully.';
        } catch (PDOException $e) {
            $errors[] = 'Failed to update staff account: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Staff | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'edit_staff'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-page section-padding">
        <div class="container auth-card">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label">Admin Area</span>
                    <h1>Edit Staff Member</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="manage_staff.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Manage Staff</a>
                    <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
                </div>
            </div>

            <p class="form-note">Update profile information, contact details, or credentials for <strong><?= htmlspecialchars($staff['full_name']) ?></strong>.</p>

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

            <form action="edit_staff.php?id=<?= (int)$staff['id'] ?>" method="POST" class="auth-form"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$staff['id'] ?>">

                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" name="full_name" id="full_name" value="<?= htmlspecialchars($staff['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($staff['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($staff['phone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="status">Account Status</label>
                    <select name="status" id="status" required>
                        <option value="active" <?= $staff['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $staff['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 10px 0;">

                <div class="form-group">
                    <label for="new_password">New Password <small style="font-weight: normal; color: var(--muted-text);">(Leave blank to keep unchanged)</small></label>
                    <input type="password" name="new_password" id="new_password" minlength="8" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" minlength="8" autocomplete="new-password">
                </div>

                <div style="display: flex; gap: 12px; margin-top: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Save Changes
                    </button>
                    <a href="manage_staff.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>

