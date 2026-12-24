<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize page state
$message = '';
$errors = [];

// Section: Handle admin actions (Status Update and Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_status';
    $targetId = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);

    if (!$targetId) {
        $errors[] = 'Invalid admin account specified.';
    } elseif ($action === 'delete') {
        // Guard: Prevent deleting oneself
        if ($targetId === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot delete your own admin account.';
        } else {
            // Guard: Check how many total admins exist to avoid locking out the system
            $adminCountQuery = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
            $totalAdminsCount = (int) $adminCountQuery->fetchColumn();

            if ($totalAdminsCount <= 1) {
                $errors[] = 'Cannot delete the only admin account in the system.';
            } else {
                try {
                    $deleteQuery = $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'admin'");
                    $deleteQuery->execute(['id' => $targetId]);

                    if ($deleteQuery->rowCount() > 0) {
                        $message = 'Admin account deleted successfully.';
                    } else {
                        $errors[] = 'Admin account not found or already deleted.';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Cannot delete this admin account because it is referenced in system records. You can deactivate it instead.';
                }
            }
        }
    } elseif ($action === 'update_status') {
        $status = $_POST['status'] ?? '';
        if ($targetId === (int) $_SESSION['user_id']) {
            $errors[] = 'You cannot change your own account status.';
        } elseif (in_array($status, ['active', 'inactive'], true)) {
            $updateQuery = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id AND role = 'admin'");
            $updateQuery->execute(['status' => $status, 'id' => $targetId]);
            $message = 'Admin status updated successfully.';
        } else {
            $errors[] = 'Invalid status selected.';
        }
    }
}

// Section: Load admin accounts
$admins = $pdo->query("SELECT id, full_name, email, phone, status, created_at FROM users WHERE role = 'admin' ORDER BY created_at ASC")->fetchAll();

// Section: Calculate metrics
$totalAdmins = count($admins);
$activeAdmins = 0;
foreach ($admins as $a) {
    if ($a['status'] === 'active') {
        $activeAdmins++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'manage_admins'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-content">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label">Admin Area</span>
                    <h1>Manage Admins</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="create_admin.php" class="btn btn-primary"><i class="fa-solid fa-user-shield"></i> Create Admin</a>
                    <a href="dashboard.php" class="btn btn-outline"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                </div>
            </div>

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

            <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-user-shield" style="color: var(--gold-dark); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Total Admins</small>
                        <strong style="font-size: 1.1rem; color: var(--navy);"><?= $totalAdmins ?></strong>
                    </div>
                </div>
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-circle-check" style="color: var(--success); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Active Admins</small>
                        <strong style="font-size: 1.1rem; color: var(--navy);"><?= $activeAdmins ?></strong>
                    </div>
                </div>
            </div>

            <div class="booking-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $adminUser): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($adminUser['full_name']) ?></strong>
                                    <?php if ((int) $adminUser['id'] === (int) $_SESSION['user_id']): ?>
                                        <span class="user-you-tag">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($adminUser['email']) ?></td>
                                <td><?= htmlspecialchars($adminUser['phone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d', strtotime($adminUser['created_at']))) ?></td>
                                <td>
                                    <span class="status-badge status-<?= htmlspecialchars($adminUser['status']) ?>">
                                        <?= htmlspecialchars(ucfirst($adminUser['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons-wrap">
                                        <!-- Edit Admin Button -->
                                        <a href="edit_admin.php?id=<?= (int) $adminUser['id'] ?>" class="btn btn-small btn-outline" title="Edit Admin Profile">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>

                                        <?php if ((int) $adminUser['id'] === (int) $_SESSION['user_id']): ?>
                                            <!-- Change Self Password Button -->
                                            <a href="change_password.php" class="btn btn-small btn-outline" title="Change Password">
                                                <i class="fa-solid fa-key"></i> Change Password
                                            </a>
                                        <?php else: ?>
                                            <!-- Reset Other Admin Password Button -->
                                            <a href="reset_user_password.php?id=<?= (int) $adminUser['id'] ?>" class="btn btn-small btn-outline" title="Reset Password">
                                                <i class="fa-solid fa-key"></i> Reset
                                            </a>

                                            <!-- Status Quick Update Form -->
                                            <form action="manage_admins.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="admin_id" value="<?= (int) $adminUser['id'] ?>">
                                                <select name="status">
                                                    <option value="active" <?= $adminUser['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="inactive" <?= $adminUser['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                </select>
                                                <button class="btn btn-small btn-primary" type="submit" title="Save Status">Save</button>
                                            </form>

                                            <!-- Delete Admin Button -->
                                            <form action="manage_admins.php" method="POST" class="inline-form" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete admin <?= htmlspecialchars(addslashes($adminUser['full_name'])) ?>? This action cannot be undone.');"><?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="admin_id" value="<?= (int) $adminUser['id'] ?>">
                                                <button type="submit" class="btn btn-small btn-danger-outline" title="Delete Admin">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
