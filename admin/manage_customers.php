<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Load customer records and booking counts
$customerQuery = $pdo->query(
    "SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at,
            COUNT(b.id) AS booking_count
     FROM users u
     LEFT JOIN bookings b ON b.user_id = u.id
     WHERE u.role = 'customer'
     GROUP BY u.id, u.full_name, u.email, u.phone, u.status, u.created_at
     ORDER BY u.created_at DESC"
);
$customers = $customerQuery->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Manage Customers | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="role-admin"><div class="dashboard-layout"><?php $activePage = 'manage_customers'; require_once '../includes/sidebar.php'; ?><div class="dashboard-main"><main class="dashboard-content"><div class="container dashboard-shell"><div class="dashboard-topbar"><div class="dashboard-topbar-left"><button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button><div class="dashboard-title-wrap"><span class="section-label">Admin Area</span><h1>Customers</h1></div></div><div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="../logout.php" class="btn btn-outline">Logout</a></div></div><div class="booking-table-wrap"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Bookings</th><th>Status</th><th>Registered</th></tr></thead><tbody><?php foreach ($customers as $customer): ?><tr><td><?= htmlspecialchars($customer['full_name']) ?></td><td><?= htmlspecialchars($customer['email']) ?></td><td><?= htmlspecialchars($customer['phone'] ?? '-') ?></td><td><?= (int) $customer['booking_count'] ?></td><td><span class="status-badge status-<?= htmlspecialchars($customer['status']) ?>"><?= htmlspecialchars($customer['status']) ?></span></td><td><?= htmlspecialchars(date('Y-m-d', strtotime($customer['created_at']))) ?></td></tr><?php endforeach; ?></tbody></table></div></div></main></div></div>
<script src="../assets/js/script.js"></script>
</body></html>