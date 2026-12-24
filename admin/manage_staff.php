<?php
// Section: Include authentication, database connection, and security helper
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/security_helper.php';
requireRole(['admin']);

// Section: Initialize page state
$message = '';
$errors = [];

// Section: Handle staff actions (Status Update, Delete, and Unlock)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_status';
    $staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);

    if ($action === 'unlock' && !empty($_POST['email'])) {
        $unlockEmail = strtolower(trim($_POST['email']));
        $unlockStmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = :email");
        $unlockStmt->execute(['email' => $unlockEmail]);
        $message = "Login lockout cleared for staff ({$unlockEmail}).";
    } elseif (!$staffId) {
        $errors[] = 'Invalid staff member specified.';
    } else {
        if ($action === 'delete') {
            try {
                $deleteQuery = $pdo->prepare("DELETE FROM users WHERE id = :staff_id AND role = 'staff'");
                $deleteQuery->execute(['staff_id' => $staffId]);
                if ($deleteQuery->rowCount() > 0) {
                    $message = 'Staff member deleted successfully.';
                } else {
                    $errors[] = 'Staff member not found or already deleted.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Cannot delete this staff member because they are linked to existing system records. You can set their status to Inactive instead.';
            }
        } elseif ($action === 'update_status') {
            $status = $_POST['status'] ?? '';
            if (in_array($status, ['active', 'inactive'], true)) {
                $updateQuery = $pdo->prepare("UPDATE users SET status = :status WHERE id = :staff_id AND role = 'staff'");
                $updateQuery->execute(['status' => $status, 'staff_id' => $staffId]);
                $message = 'Staff status updated successfully.';
            } else {
                $errors[] = 'Invalid status selected.';
            }
        }
    }
}

// Section: Load staff accounts
$staff = $pdo->query("SELECT id, full_name, email, phone, status, created_at FROM users WHERE role = 'staff' ORDER BY created_at DESC")->fetchAll();

// Section: Load active lockouts map
ensureSecurityTables($pdo);
$lockoutsQuery = $pdo->query("SELECT email, locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS remaining_seconds FROM login_attempts WHERE locked_until > NOW()");
$lockoutsMap = [];
while ($row = $lockoutsQuery->fetch()) {
    $lockoutsMap[strtolower($row['email'])] = (int)$row['remaining_seconds'];
}

// Section: Calculate metrics
$totalStaff = count($staff);
$activeStaff = 0;
$inactiveStaff = 0;
$lockedStaff = 0;
foreach ($staff as $m) {
    if ($m['status'] === 'active') {
        $activeStaff++;
    } else {
        $inactiveStaff++;
    }
    if (isset($lockoutsMap[strtolower($m['email'])])) {
        $lockedStaff++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'manage_staff'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-content">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label">Admin Area</span>
                    <h1>Manage Staff</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="security_alerts.php" class="btn btn-outline"><i class="fa-solid fa-shield-halved"></i> Security Alerts</a>
                    <a href="add_staff.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Add Staff</a>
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
                    <i class="fa-solid fa-users" style="color: var(--gold-dark); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Total Staff</small>
                        <strong style="font-size: 1.1rem; color: var(--navy);"><?= $totalStaff ?></strong>
                    </div>
                </div>
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-circle-check" style="color: var(--success); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Active Staff</small>
                        <strong style="font-size: 1.1rem; color: var(--navy);"><?= $activeStaff ?></strong>
                    </div>
                </div>
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-circle-xmark" style="color: var(--danger); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Inactive Staff</small>
                        <strong style="font-size: 1.1rem; color: var(--navy);"><?= $inactiveStaff ?></strong>
                    </div>
                </div>
                <?php if ($lockedStaff > 0): ?>
                    <div style="background: rgba(184, 84, 80, 0.12); border: 1px solid var(--danger); padding: 14px 20px; border-radius: 8px; display: flex; align-items: center; gap: 12px;">
                        <i class="fa-solid fa-lock" style="color: var(--danger); font-size: 1.2rem;"></i>
                        <div>
                            <small style="color: var(--danger); display: block; font-size: 0.75rem;">Timed Out (3-min)</small>
                            <strong style="font-size: 1.1rem; color: var(--danger);"><?= $lockedStaff ?> Locked</strong>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="booking-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Joined</th>
                            <th>Status &amp; Security</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($staff)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px;">
                                    <i class="fa-solid fa-user-slash" style="font-size: 2rem; color: var(--muted-text); margin-bottom: 10px; display: block;"></i>
                                    No staff members found. <a href="add_staff.php" style="color: var(--gold-dark); font-weight: 700;">Add a staff member</a> to get started.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($staff as $member): ?>
                                <?php 
                                    $emailLower = strtolower($member['email']);
                                    $isLocked = isset($lockoutsMap[$emailLower]);
                                    $remainingSecs = $isLocked ? $lockoutsMap[$emailLower] : 0;
                                ?>
                                <tr <?= $isLocked ? 'style="background: rgba(184, 84, 80, 0.05);"' : '' ?>>
                                    <td><strong><?= htmlspecialchars($member['full_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($member['email']) ?></td>
                                    <td><?= htmlspecialchars($member['phone'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars(date('Y-m-d', strtotime($member['created_at']))) ?></td>
                                    <td>
                                        <span class="status-badge status-<?= htmlspecialchars($member['status']) ?>">
                                            <?= htmlspecialchars(ucfirst($member['status'])) ?>
                                        </span>
                                        <?php if ($isLocked): ?>
                                            <span class="status-badge status-inactive" title="Timed out for 3 minutes due to 3 failed attempts">
                                                <i class="fa-solid fa-lock"></i> Locked (<?= ceil($remainingSecs / 60) ?>m left)
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons-wrap">
                                            <!-- Edit Button -->
                                            <a href="edit_staff.php?id=<?= (int)$member['id'] ?>" class="btn btn-small btn-outline" title="Edit Staff Member">
                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                            </a>

                                            <!-- Reset Password Button -->
                                            <a href="reset_user_password.php?id=<?= (int)$member['id'] ?>" class="btn btn-small btn-outline" title="Reset Password">
                                                <i class="fa-solid fa-key"></i> Reset
                                            </a>

                                            <?php if ($isLocked): ?>
                                                <!-- Quick Unlock Button -->
                                                <form action="manage_staff.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="unlock">
                                                    <input type="hidden" name="email" value="<?= htmlspecialchars($member['email']) ?>">
                                                    <button class="btn btn-small btn-primary" type="submit" title="Unlock Account Now">
                                                        <i class="fa-solid fa-lock-open"></i> Unlock
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Status Quick Update Form -->
                                            <form action="manage_staff.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="staff_id" value="<?= (int)$member['id'] ?>">
                                                <select name="status">
                                                    <option value="active" <?= $member['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="inactive" <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                </select>
                                                <button class="btn btn-small btn-primary" type="submit" title="Save Status">Save</button>
                                            </form>

                                            <!-- Delete Button -->
                                            <form action="manage_staff.php" method="POST" class="inline-form" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete staff member <?= htmlspecialchars(addslashes($member['full_name'])) ?>? This action cannot be undone.');"><?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="staff_id" value="<?= (int)$member['id'] ?>">
                                                <button type="submit" class="btn btn-small btn-danger-outline" title="Delete Staff Member">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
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