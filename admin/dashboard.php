<?php
// Section: Include authentication and role checks
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
requireRole(['admin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Dashboard metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <!-- Section: Admin dashboard -->
    <main class="dashboard-page section-padding">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div><span class="section-label">Admin Area</span><h1>Admin Dashboard</h1></div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
            <div class="dashboard-welcome"><i class="fa-solid fa-user-shield"></i><div><h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h2><p>You have full access to manage the hotel system.</p></div></div>
            <div class="dashboard-card-grid"><a href="manage_rooms.php" class="dashboard-card"><i class="fa-solid fa-bed"></i><h3>Manage Rooms</h3><p>Add and update hotel rooms.</p></a><a href="manage_bookings.php" class="dashboard-card"><i class="fa-solid fa-calendar-check"></i><h3>Manage Bookings</h3><p>Review and confirm reservations.</p></a><a href="manage_customers.php" class="dashboard-card"><i class="fa-solid fa-users"></i><h3>Customers</h3><p>View customer records and bookings.</p></a><a href="messages.php" class="dashboard-card"><i class="fa-solid fa-envelope"></i><h3>Messages</h3><p>View messages sent from the Contact page.</p></a><a href="add_staff.php" class="dashboard-card"><i class="fa-solid fa-user-plus"></i><h3>Add Staff</h3><p>Create staff accounts securely.</p></a><a href="manage_staff.php" class="dashboard-card"><i class="fa-solid fa-user-gear"></i><h3>Manage Staff</h3><p>Activate or deactivate staff accounts.</p></a><a href="payments.php" class="dashboard-card"><i class="fa-solid fa-money-bill-wave"></i><h3>Payments</h3><p>Record and review payments.</p></a><a href="reports.php" class="dashboard-card"><i class="fa-solid fa-chart-column"></i><h3>Reports</h3><p>View hotel activity and charts.</p></a><a href="create_admin.php" class="dashboard-card"><i class="fa-solid fa-user-shield"></i><h3>Create Admin</h3><p>Add another admin account.</p></a><a href="manage_admins.php" class="dashboard-card"><i class="fa-solid fa-users-gear"></i><h3>Manage Admins</h3><p>View admins and reset their passwords.</p></a><a href="change_password.php" class="dashboard-card"><i class="fa-solid fa-key"></i><h3>Change Password</h3><p>Update your own login password.</p></a></div>
        </div>
    </main>
    <script src="../assets/js/script.js"></script>
</body>
</html>
