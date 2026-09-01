<?php
// Section: Include authentication and role checks
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
requireRole(['admin', 'staff']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Dashboard metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-staff">
    <!-- Section: Staff dashboard -->
    <main class="dashboard-page section-padding">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div><span class="section-label">Staff Area</span><h1>Staff Dashboard</h1></div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>
            <div class="dashboard-welcome"><i class="fa-solid fa-user-tie"></i><div><h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h2><p>Manage reservations and assist hotel guests.</p></div></div>
            <div class="dashboard-card-grid"><a href="bookings.php" class="dashboard-card"><i class="fa-solid fa-calendar-check"></i><h3>Bookings</h3><p>Review and update reservations.</p></a><a href="rooms.php" class="dashboard-card"><i class="fa-solid fa-bed"></i><h3>Rooms</h3><p>View room availability and status.</p></a><a href="customers.php" class="dashboard-card"><i class="fa-solid fa-users"></i><h3>Customers</h3><p>View customer information.</p></a><a href="payments.php" class="dashboard-card"><i class="fa-solid fa-money-bill-wave"></i><h3>Payments</h3><p>Record customer payments.</p></a><a href="../admin/messages.php" class="dashboard-card"><i class="fa-solid fa-envelope"></i><h3>Messages</h3><p>View and reply to Contact Us messages.</p></a></div>
        </div>
    </main>
    <script src="../assets/js/script.js"></script>
</body>
</html>
