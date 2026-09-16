<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin', 'staff']);

$activePage = 'customers';

// Section: Load customer records
$customers = $pdo->query("SELECT u.id, u.full_name, u.email, u.phone, u.status, COUNT(b.id) AS booking_count FROM users u LEFT JOIN bookings b ON b.user_id = u.id WHERE u.role = 'customer' GROUP BY u.id, u.full_name, u.email, u.phone, u.status ORDER BY u.full_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-staff">
    <div class="dashboard-layout">
        <?php require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                        <span class="section-label">Staff Area</span>
                        <h1>Customers</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>
            <main class="dashboard-content">

                <div class="booking-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Bookings</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?= htmlspecialchars($customer['full_name']) ?></td>
                                    <td><?= htmlspecialchars($customer['email']) ?></td>
                                    <td><?= htmlspecialchars($customer['phone'] ?? '-') ?></td>
                                    <td><?= (int) $customer['booking_count'] ?></td>
                                    <td><span class="status-badge status-<?= htmlspecialchars($customer['status']) ?>"><?= htmlspecialchars($customer['status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>