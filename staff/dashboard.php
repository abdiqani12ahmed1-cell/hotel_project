<?php
// Section: Include authentication, role checks, database, and booking helper
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/booking_helper.php';
requireRole(['admin', 'staff']);

$activePage = 'dashboard';

// Section: Synchronize room statuses
syncRoomStatuses($pdo);

// Section: Fetch pending bookings count for live notification
$pendingBookingsQuery = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'");
$pendingBookingsCount = (int) $pendingBookingsQuery->fetchColumn();

// Section: Fetch checkouts due today (stays ended)
$checkoutsDueQuery = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed' AND check_out <= CURDATE()");
$checkoutsDueCount = (int) $checkoutsDueQuery->fetchColumn();

// Section: Fetch unread contact messages count
$newMessagesQuery = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'New'");
$newMessagesCount = (int) $newMessagesQuery->fetchColumn();

// Section: Fetch room counts (Available / Occupied)
$availableRoomsQuery = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'Available'");
$availableRoomsCount = (int) $availableRoomsQuery->fetchColumn();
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
    <div class="dashboard-layout">
        <!-- Reusable Dashboard Sidebar -->
        <?php require_once '../includes/sidebar.php'; ?>

        <div class="dashboard-main">
            <!-- Section: Staff Dashboard Topbar -->
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="dashboard-title-wrap">
                        <span class="section-label">Staff Area</span>
                        <h1>
                            Staff Dashboard
                            <?php if ($pendingBookingsCount > 0): ?>
                                <span class="heading-badge" title="<?= $pendingBookingsCount ?> new bookings waiting">
                                    <i class="fa-solid fa-bell"></i> <?= $pendingBookingsCount ?> New
                                </span>
                            <?php endif; ?>
                            <?php if ($checkoutsDueCount > 0): ?>
                                <span class="heading-badge" style="background: var(--gold-dark);" title="<?= $checkoutsDueCount ?> checkouts due today">
                                    <i class="fa-solid fa-door-open"></i> <?= $checkoutsDueCount ?> Check-Out Due
                                </span>
                            <?php endif; ?>
                        </h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>

            <!-- Section: Staff Dashboard Content -->
            <main class="dashboard-content">
                <!-- Checkouts Due Today Alert Banner -->
                <?php if ($checkoutsDueCount > 0): ?>
                    <div class="notification-alert-banner" style="background: linear-gradient(135deg, rgba(201, 154, 74, 0.18), rgba(63, 128, 101, 0.12)); border-left-color: var(--gold-dark);">
                        <i class="fa-solid fa-door-open" style="color: var(--gold-dark);"></i>
                        <div>
                            <strong>Check-Out Alert: <?= $checkoutsDueCount ?> <?= $checkoutsDueCount === 1 ? 'Stay' : 'Stays' ?> Ended Today!</strong>
                            <span>Guest stays have reached check-out date. Mark check-out completed to declare rooms as <strong>EMPTY &amp; Available</strong>. <a href="bookings.php">Process Check-Outs &rarr;</a></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Pending Bookings Alert Banner -->
                <?php if ($pendingBookingsCount > 0): ?>
                    <div class="notification-alert-banner">
                        <i class="fa-solid fa-bell"></i>
                        <div>
                            <strong><?= $pendingBookingsCount ?> <?= $pendingBookingsCount === 1 ? 'New Booking' : 'New Bookings' ?> Pending!</strong>
                            <span>There are <?= $pendingBookingsCount ?> guest reservation(s) awaiting review and confirmation. <a href="bookings.php">Open Bookings &rarr;</a></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Unread Messages Banner -->
                <?php if ($newMessagesCount > 0): ?>
                    <div class="notification-alert-banner" style="background: linear-gradient(135deg, rgba(201, 154, 74, 0.15), rgba(36, 79, 111, 0.12)); border-left-color: var(--gold);">
                        <i class="fa-solid fa-envelope" style="color: var(--gold-dark);"></i>
                        <div>
                            <strong><?= $newMessagesCount ?> <?= $newMessagesCount === 1 ? 'New Contact Message' : 'New Contact Messages' ?>!</strong>
                            <span>You have unread inquiry messages from customers. <a href="../admin/messages.php">Read Messages &rarr;</a></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="dashboard-welcome">
                    <i class="fa-solid fa-user-tie"></i>
                    <div>
                        <h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h2>
                        <p>
                            <?php if ($checkoutsDueCount > 0): ?>
                                <strong style="color: var(--gold);"><?= $checkoutsDueCount ?> checkout(s) due today</strong> &bull; <?= $availableRoomsCount ?> rooms currently empty/available.
                            <?php elseif ($pendingBookingsCount > 0): ?>
                                You have <strong style="color: var(--gold);"><?= $pendingBookingsCount ?> pending <?= $pendingBookingsCount === 1 ? 'reservation' : 'reservations' ?></strong> needing attention.
                            <?php else: ?>
                                Manage reservations and assist hotel guests &bull; <strong><?= $availableRoomsCount ?> rooms empty &amp; available</strong>.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <div class="dashboard-card-grid">
                    <!-- Bookings Card with Notification Badges -->
                    <a href="bookings.php" class="dashboard-card">
                        <?php if ($pendingBookingsCount > 0): ?>
                            <span class="card-notification-badge" title="<?= $pendingBookingsCount ?> pending reservations">
                                <i class="fa-solid fa-bell"></i> <?= $pendingBookingsCount ?> New
                            </span>
                        <?php elseif ($checkoutsDueCount > 0): ?>
                            <span class="card-notification-badge" style="background: var(--gold-dark);" title="<?= $checkoutsDueCount ?> checkouts due">
                                <i class="fa-solid fa-door-open"></i> <?= $checkoutsDueCount ?> Check-Out
                            </span>
                        <?php endif; ?>
                        <i class="fa-solid fa-calendar-check"></i>
                        <h3>Bookings</h3>
                        <p>Review reservations &amp; process check-outs.</p>
                    </a>

                    <a href="rooms.php" class="dashboard-card">
                        <span class="card-notification-badge" style="background: var(--success);" title="<?= $availableRoomsCount ?> empty rooms">
                            <?= $availableRoomsCount ?> Empty
                        </span>
                        <i class="fa-solid fa-bed"></i>
                        <h3>Rooms</h3>
                        <p>View empty rooms &amp; occupancy status.</p>
                    </a>

                    <a href="customers.php" class="dashboard-card">
                        <i class="fa-solid fa-users"></i>
                        <h3>Customers</h3>
                        <p>View customer information.</p>
                    </a>

                    <a href="payments.php" class="dashboard-card">
                        <i class="fa-solid fa-money-bill-wave"></i>
                        <h3>Payments</h3>
                        <p>Record customer payments.</p>
                    </a>

                    <a href="../admin/messages.php" class="dashboard-card">
                        <?php if ($newMessagesCount > 0): ?>
                            <span class="card-notification-badge" style="background: var(--gold-dark);" title="<?= $newMessagesCount ?> new messages">
                                <i class="fa-solid fa-envelope"></i> <?= $newMessagesCount ?> New
                            </span>
                        <?php endif; ?>
                        <i class="fa-solid fa-envelope"></i>
                        <h3>Messages</h3>
                        <p>View and reply to Contact Us messages.</p>
                    </a>
                </div>
            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
