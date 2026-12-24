<?php
// Section: Include authentication, role checks, and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/security_helper.php';
requireRole(['admin']);

// Section: Initialize message states
$message = '';
$errors = [];

// Section: Handle Alert Actions (Mark as Read, Mark All Read, or Unlock Account)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_read') {
        $alertId = filter_input(INPUT_POST, 'alert_id', FILTER_VALIDATE_INT);
        if ($alertId && markSecurityAlertAsRead($pdo, $alertId)) {
            $message = 'Security alert marked as resolved.';
        }
    } elseif ($action === 'mark_all_read') {
        if (markAllSecurityAlertsAsRead($pdo)) {
            $message = 'All security alerts marked as resolved.';
        }
    } elseif ($action === 'unlock_account') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if ($email !== '') {
            $unlockStmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = :email");
            $unlockStmt->execute(['email' => $email]);
            $message = "Account ({$email}) has been manually unlocked.";
        }
    }
}

// Section: Fetch all security alerts
ensureSecurityTables($pdo);
$alerts = $pdo->query("SELECT id, alert_type, ip_address, email, user_role, details, status, created_at FROM security_alerts ORDER BY created_at DESC LIMIT 50")->fetchAll();

// Section: Fetch currently active lockouts
$activeLockouts = $pdo->query("SELECT id, ip_address, email, role_attempted, attempts_count, locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS remaining_seconds FROM login_attempts WHERE locked_until > NOW() ORDER BY locked_until DESC")->fetchAll();

$unreadCount = 0;
foreach ($alerts as $a) {
    if ($a['status'] === 'unread') {
        $unreadCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Alerts | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'security_alerts'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-content">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label">Admin Security</span>
                    <h1>
                        Security &amp; Login Alerts
                        <?php if ($unreadCount > 0): ?>
                            <span class="heading-badge" title="<?= $unreadCount ?> unread alerts">
                                <i class="fa-solid fa-triangle-exclamation"></i> <?= $unreadCount ?> New
                            </span>
                        <?php endif; ?>
                    </h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <?php if ($unreadCount > 0): ?>
                        <form action="security_alerts.php" method="POST" style="margin: 0;"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_all_read">
                            <button type="submit" class="btn btn-outline"><i class="fa-solid fa-check-double"></i> Mark All as Read</button>
                        </form>
                    <?php endif; ?>
                    <a href="dashboard.php" class="btn btn-outline"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                </div>
            </div>

            <?php if ($message !== ''): ?>
                <div class="form-alert success-alert">
                    <p><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <!-- Section: Active Lockouts Card -->
            <?php if (!empty($activeLockouts)): ?>
                <div style="background: rgba(184, 84, 80, 0.1); border: 1px solid var(--danger); border-radius: 10px; padding: 22px; margin-bottom: 30px;">
                    <h2 style="color: var(--danger); font-size: 1.25rem; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-lock"></i> Currently Locked Out Accounts (3-Min Timeout Active)
                    </h2>
                    <table class="data-table" style="background: transparent;">
                        <thead>
                            <tr>
                                <th>Account Email</th>
                                <th>Role</th>
                                <th>IP Address</th>
                                <th>Attempts</th>
                                <th>Remaining Timeout</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeLockouts as $lockout): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($lockout['email']) ?></strong></td>
                                    <td><span class="status-badge status-pending"><?= htmlspecialchars(ucfirst($lockout['role_attempted'] ?? 'Staff')) ?></span></td>
                                    <td><code><?= htmlspecialchars($lockout['ip_address']) ?></code></td>
                                    <td><strong style="color: var(--danger);"><?= (int)$lockout['attempts_count'] ?> / 3</strong></td>
                                    <td>
                                        <span style="color: var(--danger); font-weight: 700;">
                                            <?= ceil((int)$lockout['remaining_seconds'] / 60) ?> min (<?= (int)$lockout['remaining_seconds'] ?>s)
                                        </span>
                                    </td>
                                    <td>
                                        <form action="security_alerts.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                            <input type="hidden" name="action" value="unlock_account">
                                            <input type="hidden" name="email" value="<?= htmlspecialchars($lockout['email']) ?>">
                                            <button type="submit" class="btn btn-small btn-primary" title="Unlock account immediately">
                                                <i class="fa-solid fa-lock-open"></i> Unlock Now
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Section: Security Log Table -->
            <div class="booking-table-wrap">
                <h2 class="table-title">Login Failure &amp; Lockout Log</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Alert / Event</th>
                            <th>Target Account</th>
                            <th>Role</th>
                            <th>Source IP</th>
                            <th>Date &amp; Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($alerts)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px;">
                                    <i class="fa-solid fa-shield-check" style="font-size: 2.2rem; color: var(--success); margin-bottom: 10px; display: block;"></i>
                                    No security incidents recorded. System is secure!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($alerts as $item): ?>
                                <tr <?= $item['status'] === 'unread' ? 'style="background: rgba(184, 84, 80, 0.06); font-weight: 600;"' : '' ?>>
                                    <td>
                                        <i class="fa-solid fa-shield-halved" style="color: var(--danger); margin-right: 6px;"></i>
                                        <?= htmlspecialchars($item['details']) ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($item['email']) ?></strong></td>
                                    <td><span class="status-badge status-<?= $item['user_role'] === 'staff' ? 'occupied' : 'pending' ?>"><?= htmlspecialchars(ucfirst($item['user_role'] ?? 'User')) ?></span></td>
                                    <td><code><?= htmlspecialchars($item['ip_address']) ?></code></td>
                                    <td><small><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($item['created_at']))) ?></small></td>
                                    <td>
                                        <span class="status-badge status-<?= $item['status'] === 'unread' ? 'cancelled' : 'confirmed' ?>">
                                            <?= htmlspecialchars(ucfirst($item['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($item['status'] === 'unread'): ?>
                                            <form action="security_alerts.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                <input type="hidden" name="action" value="mark_read">
                                                <input type="hidden" name="alert_id" value="<?= (int)$item['id'] ?>">
                                                <button type="submit" class="btn btn-small btn-outline" title="Mark as Read">
                                                    <i class="fa-solid fa-check"></i> Dismiss
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="muted-text">—</span>
                                        <?php endif; ?>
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

