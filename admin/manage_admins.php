<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Handle admin status update (self-deactivation is blocked)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = filter_input(INPUT_POST, 'admin_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if ($targetId && $targetId !== (int) $_SESSION['user_id'] && in_array($status, ['active', 'inactive'], true)) {
        $updateQuery = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id AND role = 'admin'");
        $updateQuery->execute(['status' => $status, 'id' => $targetId]);
    }
}

// Section: Load admin accounts
$admins = $pdo->query("SELECT id, full_name, email, phone, status, created_at FROM users WHERE role = 'admin' ORDER BY created_at ASC")->fetchAll();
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
    <main class="dashboard-page section-padding">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div><span class="section-label">Admin Area</span><h1>Manage Admins</h1></div>
                <div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="create_admin.php" class="btn btn-primary">Create Admin</a><a href="dashboard.php" class="btn btn-outline">Dashboard</a></div>
            </div>

            <div class="booking-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $adminUser): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($adminUser['full_name']) ?>
                                    <?php if ((int) $adminUser['id'] === (int) $_SESSION['user_id']): ?>
                                        <span class="user-you-tag">You</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($adminUser['email']) ?></td>
                                <td><?= htmlspecialchars($adminUser['phone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d', strtotime($adminUser['created_at']))) ?></td>
                                <td><span class="status-badge status-<?= htmlspecialchars($adminUser['status']) ?>"><?= htmlspecialchars($adminUser['status']) ?></span></td>
                                <td>
                                    <div class="inline-form">
                                        <?php if ((int) $adminUser['id'] === (int) $_SESSION['user_id']): ?>
                                            <a href="change_password.php" class="btn btn-small btn-outline">Change My Password</a>
                                        <?php else: ?>
                                            <a href="reset_user_password.php?id=<?= (int) $adminUser['id'] ?>" class="btn btn-small btn-outline">Reset Password</a>
                                            <form action="manage_admins.php" method="POST" class="inline-form">
                                                <input type="hidden" name="admin_id" value="<?= (int) $adminUser['id'] ?>">
                                                <select name="status">
                                                    <option value="active" <?= $adminUser['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="inactive" <?= $adminUser['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                </select>
                                                <button class="btn btn-small btn-primary" type="submit">Save</button>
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
    <script src="../assets/js/script.js"></script>
</body>
</html>
