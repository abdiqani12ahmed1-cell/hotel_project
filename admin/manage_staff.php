<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Handle staff status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($staffId && in_array($status, ['active', 'inactive'], true)) {
        $updateQuery = $pdo->prepare("UPDATE users SET status = :status WHERE id = :staff_id AND role = 'staff'");
        $updateQuery->execute(['status' => $status, 'staff_id' => $staffId]);
    }
}

// Section: Load staff accounts
$staff = $pdo->query("SELECT id, full_name, email, phone, status, created_at FROM users WHERE role = 'staff' ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Manage Staff | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="role-admin"><main class="dashboard-page section-padding"><div class="container dashboard-shell"><div class="dashboard-topbar"><div><span class="section-label">Admin Area</span><h1>Manage Staff</h1></div><div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="add_staff.php" class="btn btn-primary">Add Staff</a><a href="dashboard.php" class="btn btn-outline">Dashboard</a></div></div><div class="booking-table-wrap"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($staff as $member): ?><tr><td><?= htmlspecialchars($member['full_name']) ?></td><td><?= htmlspecialchars($member['email']) ?></td><td><?= htmlspecialchars($member['phone'] ?? '-') ?></td><td><?= htmlspecialchars(date('Y-m-d', strtotime($member['created_at']))) ?></td><td><span class="status-badge status-<?= htmlspecialchars($member['status']) ?>"><?= htmlspecialchars($member['status']) ?></span></td><td><div class="inline-form"><a href="reset_user_password.php?id=<?= (int) $member['id'] ?>" class="btn btn-small btn-outline">Reset Password</a><form action="manage_staff.php" method="POST" class="inline-form"><input type="hidden" name="staff_id" value="<?= (int) $member['id'] ?>"><select name="status"><option value="active" <?= $member['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select><button class="btn btn-small btn-primary" type="submit">Save</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></div></main>
<script src="../assets/js/script.js"></script>
</body></html>