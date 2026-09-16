<?php
// Section: Include authentication and role checks
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
requireRole(['customer']);

$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Dashboard metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-customer">
    <div class="dashboard-layout">
        <?php require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                        <span class="section-label">Guest Portal</span>
                        <h1>My Dashboard</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>
            <main class="dashboard-content">
                <!-- Section: Customer dashboard -->
                <div class="dashboard-welcome"><i class="fa-solid fa-user"></i><div><h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h2><p>Manage your hotel bookings and account details.</p></div></div>
                <div class="dashboard-card-grid"><a href="../rooms.php" class="dashboard-card"><i class="fa-solid fa-bed"></i><h3>Explore Rooms</h3><p>Choose a comfortable room for your stay.</p></a><a href="my_bookings.php" class="dashboard-card"><i class="fa-solid fa-calendar-check"></i><h3>My Bookings</h3><p>View your reservations and statuses.</p></a><a href="payments.php" class="dashboard-card"><i class="fa-solid fa-receipt"></i><h3>My Payments</h3><p>View your payments and balances.</p></a><a href="profile.php" class="dashboard-card"><i class="fa-solid fa-user-pen"></i><h3>My Profile</h3><p>View and update your information.</p></a><a href="../contact.php" class="dashboard-card"><i class="fa-solid fa-headset"></i><h3>Contact Hotel</h3><p>Get help from our friendly team.</p></a></div>
            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
