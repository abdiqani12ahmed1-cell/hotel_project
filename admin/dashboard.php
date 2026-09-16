<?php
// Section: Include authentication, role checks, database, and helpers
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/security_helper.php';
require_once '../includes/booking_helper.php';
requireRole(['admin']);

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

// Section: Fetch unread security alerts & active lockouts count
ensureSecurityTables($pdo);
$securityAlertsQuery = $pdo->query("SELECT COUNT(*) FROM security_alerts WHERE status = 'unread'");
$securityAlertsCount = (int) $securityAlertsQuery->fetchColumn();

$activeLockoutsQuery = $pdo->query("SELECT COUNT(*) FROM login_attempts WHERE locked_until > NOW()");
$activeLockoutsCount = (int) $activeLockoutsQuery->fetchColumn();

// Section: Fetch empty/available room count
$availableRoomsQuery = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'Available'");
$availableRoomsCount = (int) $availableRoomsQuery->fetchColumn();

// Section: Load dashboard chart data
$dashboardStatusRows = $pdo->query("SELECT status, COUNT(*) AS total FROM bookings GROUP BY status")->fetchAll();
$dashboardStatusLabels = [];
$dashboardStatusValues = [];
foreach ($dashboardStatusRows as $row) {
    $dashboardStatusLabels[] = $row['status'];
    $dashboardStatusValues[] = (int) $row['total'];
}

$dashboardMonthlyRows = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
     FROM bookings
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym
     ORDER BY ym"
)->fetchAll();
$dashboardMonthMap = [];
foreach ($dashboardMonthlyRows as $row) {
    $dashboardMonthMap[$row['ym']] = (int) $row['total'];
}
$dashboardMonthLabels = [];
$dashboardMonthValues = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-{$i} months"));
    $dashboardMonthLabels[] = date('M Y', strtotime($key . '-01'));
    $dashboardMonthValues[] = $dashboardMonthMap[$key] ?? 0;
}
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
    <script src="../assets/js/chart.umd.min.js"></script>
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <!-- Reusable Dashboard Sidebar -->
        <?php require_once '../includes/sidebar.php'; ?>

        <div class="dashboard-main">
            <!-- Section: Dashboard Topbar -->
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="dashboard-title-wrap">
                        <span class="section-label">Admin Area</span>
                        <h1>
                            Admin Dashboard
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
                            <?php if ($securityAlertsCount > 0 || $activeLockoutsCount > 0): ?>
                                <span class="heading-badge" style="background: var(--danger);" title="Security login lockout alerts active">
                                    <i class="fa-solid fa-shield-halved"></i> <?= ($securityAlertsCount + $activeLockoutsCount) ?> Security Alert<?= ($securityAlertsCount + $activeLockoutsCount) === 1 ? '' : 's' ?>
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

            <!-- Section: Dashboard Main Content -->
            <main class="dashboard-content">
                <!-- Check-Out Alert Banner -->
                <?php if ($checkoutsDueCount > 0): ?>
                    <div class="notification-alert-banner" style="background: linear-gradient(135deg, rgba(201, 154, 74, 0.18), rgba(63, 128, 101, 0.12)); border-left-color: var(--gold-dark);">
                        <i class="fa-solid fa-door-open" style="color: var(--gold-dark);"></i>
                        <div>
                            <strong>Check-Out Alert: <?= $checkoutsDueCount ?> Guest Stay(s) Ended Today!</strong>
                            <span>Guest stays have reached check-out date. Mark check-out completed to confirm departure and set rooms to <strong>EMPTY &amp; Available</strong>. <a href="manage_bookings.php">Process Check-Outs &rarr;</a></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Security Alert Banner for Admin -->
                <?php if ($securityAlertsCount > 0 || $activeLockoutsCount > 0): ?>
                    <div class="notification-alert-banner" style="background: linear-gradient(135deg, rgba(184, 84, 80, 0.18), rgba(201, 154, 74, 0.12)); border-left-color: var(--danger);">
                        <i class="fa-solid fa-triangle-exclamation" style="color: var(--danger);"></i>
                        <div>
                            <strong style="color: var(--danger);">Security Alert: Failed Staff / User Login Lockout Detected!</strong>
                            <span>
                                <?php if ($activeLockoutsCount > 0): ?>
                                    <strong><?= $activeLockoutsCount ?> account(s) currently locked out for 3 minutes</strong> due to 3 consecutive wrong password attempts.
                                <?php endif; ?>
                                You have <?= $securityAlertsCount ?> unread security alert(s).
                                <a href="security_alerts.php" style="color: var(--danger); font-weight: 700;">Review Security Log &amp; Unlock Accounts &rarr;</a>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Pending Bookings Banner -->
                <?php if ($pendingBookingsCount > 0): ?>
                    <div class="notification-alert-banner">
                        <i class="fa-solid fa-bell"></i>
                        <div>
                            <strong><?= $pendingBookingsCount ?> <?= $pendingBookingsCount === 1 ? 'New Booking' : 'New Bookings' ?> Pending!</strong>
                            <span>There are <?= $pendingBookingsCount ?> reservation(s) waiting for confirmation. <a href="manage_bookings.php">Manage Bookings &rarr;</a></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Unread Messages Banner -->
                <?php if ($newMessagesCount > 0): ?>
                    <div class="notification-alert-banner" style="background: linear-gradient(135deg, rgba(201, 154, 74, 0.15), rgba(36, 79, 111, 0.12)); border-left-color: var(--gold);">
                        <i class="fa-solid fa-envelope" style="color: var(--gold-dark);"></i>
                        <div>
                            <strong><?= $newMessagesCount ?> <?= $newMessagesCount === 1 ? 'New Contact Message' : 'New Contact Messages' ?>!</strong>
                            <span>You have unread inquiry messages from customers. <a href="messages.php">Read Messages &rarr;</a></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="dashboard-welcome">
                    <i class="fa-solid fa-user-shield"></i>
                    <div>
                        <h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h2>
                        <p>
                            <?php if ($checkoutsDueCount > 0): ?>
                                <strong style="color: var(--gold);"><?= $checkoutsDueCount ?> checkout(s) due today</strong> &bull; <?= $availableRoomsCount ?> rooms currently empty/available.
                            <?php elseif ($activeLockoutsCount > 0): ?>
                                <strong style="color: #ff9999;">Notice: <?= $activeLockoutsCount ?> account(s) currently in 3-minute timeout lockout.</strong>
                            <?php elseif ($pendingBookingsCount > 0): ?>
                                You have <strong style="color: var(--gold);"><?= $pendingBookingsCount ?> pending <?= $pendingBookingsCount === 1 ? 'reservation' : 'reservations' ?></strong> needing attention.
                            <?php else: ?>
                                You have full access to manage the hotel system &bull; <strong><?= $availableRoomsCount ?> rooms empty &amp; available</strong>.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <div class="chart-grid dashboard-chart-grid">
                    <div class="chart-card chart-card-wide">
                        <h3>Booking Trend</h3>
                        <p class="chart-note">Bookings created during the last six months.</p>
                        <div class="chart-canvas-wrap"><canvas id="dashboardMonthlyChart"></canvas></div>
                    </div>
                    <div class="chart-card">
                        <h3>Booking Status</h3>
                        <p class="chart-note">Current reservation status breakdown.</p>
                        <div class="chart-canvas-wrap"><canvas id="dashboardStatusChart"></canvas></div>
                    </div>
                </div>

                <div class="dashboard-card-grid">
                    <a href="manage_rooms.php" class="dashboard-card">
                        <span class="card-notification-badge" style="background: var(--success);" title="<?= $availableRoomsCount ?> empty rooms">
                            <?= $availableRoomsCount ?> Empty
                        </span>
                        <i class="fa-solid fa-bed"></i>
                        <h3>Manage Rooms</h3>
                        <p>View empty rooms &amp; add/edit rooms.</p>
                    </a>

                    <a href="manage_bookings.php" class="dashboard-card">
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
                        <h3>Manage Bookings</h3>
                        <p>Review reservations &amp; process check-outs.</p>
                    </a>

                    <a href="manage_customers.php" class="dashboard-card">
                        <i class="fa-solid fa-users"></i>
                        <h3>Customers</h3>
                        <p>View customer records and bookings.</p>
                    </a>

                    <a href="messages.php" class="dashboard-card">
                        <?php if ($newMessagesCount > 0): ?>
                            <span class="card-notification-badge" style="background: var(--gold-dark);" title="<?= $newMessagesCount ?> new messages">
                                <i class="fa-solid fa-envelope"></i> <?= $newMessagesCount ?> New
                            </span>
                        <?php endif; ?>
                        <i class="fa-solid fa-envelope"></i>
                        <h3>Messages</h3>
                        <p>View messages sent from the Contact page.</p>
                    </a>

                    <a href="security_alerts.php" class="dashboard-card">
                        <?php if ($securityAlertsCount > 0 || $activeLockoutsCount > 0): ?>
                            <span class="card-notification-badge" style="background: var(--danger);" title="Security alerts">
                                <i class="fa-solid fa-shield-halved"></i> <?= ($securityAlertsCount + $activeLockoutsCount) ?> Alert<?= ($securityAlertsCount + $activeLockoutsCount) === 1 ? '' : 's' ?>
                            </span>
                        <?php endif; ?>
                        <i class="fa-solid fa-shield-halved" style="color: <?= ($securityAlertsCount > 0 || $activeLockoutsCount > 0) ? 'var(--danger)' : 'var(--gold-dark)' ?>;"></i>
                        <h3>Security &amp; Lockouts</h3>
                        <p>Track failed login attempts &amp; 3-min timeouts.</p>
                    </a>

                    <a href="add_staff.php" class="dashboard-card">
                        <i class="fa-solid fa-user-plus"></i>
                        <h3>Add Staff</h3>
                        <p>Create staff accounts securely.</p>
                    </a>

                    <a href="manage_staff.php" class="dashboard-card">
                        <i class="fa-solid fa-user-gear"></i>
                        <h3>Manage Staff</h3>
                        <p>Activate, edit, or timeout staff accounts.</p>
                    </a>

                    <a href="payments.php" class="dashboard-card">
                        <i class="fa-solid fa-money-bill-wave"></i>
                        <h3>Payments</h3>
                        <p>Record and review payments.</p>
                    </a>

                    <a href="reports.php" class="dashboard-card">
                        <i class="fa-solid fa-chart-column"></i>
                        <h3>Reports</h3>
                        <p>View hotel activity and charts.</p>
                    </a>

                    <a href="create_admin.php" class="dashboard-card">
                        <i class="fa-solid fa-user-shield"></i>
                        <h3>Create Admin</h3>
                        <p>Add another admin account.</p>
                    </a>

                    <a href="manage_admins.php" class="dashboard-card">
                        <i class="fa-solid fa-users-gear"></i>
                        <h3>Manage Admins</h3>
                        <p>View admins and reset their passwords.</p>
                    </a>

                    <a href="change_password.php" class="dashboard-card">
                        <i class="fa-solid fa-key"></i>
                        <h3>Change Password</h3>
                        <p>Update your own login password.</p>
                    </a>
                </div>
            </main>
        </div>
    </div>
    <script>
        function renderDashboardCharts() {
            if (typeof Chart === 'undefined') return;

            const isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
            const textColor = isDark ? '#cbd5e1' : '#4b5563';
            const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)';
            const goldColor = isDark ? '#d6a85b' : '#c99a4a';
            const chartCardBg = isDark ? '#1f2937' : '#ffffff';
            const chartColors = ['#d6a85b', '#14b8a6', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6'];

            if (window.dashboardMonthlyChartInstance) window.dashboardMonthlyChartInstance.destroy();
            if (window.dashboardStatusChartInstance) window.dashboardStatusChartInstance.destroy();

            window.dashboardMonthlyChartInstance = new Chart(document.getElementById('dashboardMonthlyChart'), {
                type: 'line',
                data: {
                    labels: <?= json_encode($dashboardMonthLabels) ?>,
                    datasets: [{
                        label: 'Bookings',
                        data: <?= json_encode($dashboardMonthValues) ?>,
                        borderColor: goldColor,
                        backgroundColor: isDark ? 'rgba(214, 168, 91, 0.15)' : 'rgba(201, 154, 74, 0.15)',
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: goldColor,
                        pointBorderColor: chartCardBg,
                        pointBorderWidth: 2,
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: textColor }, grid: { color: gridColor } },
                        y: { beginAtZero: true, ticks: { color: textColor, precision: 0 }, grid: { color: gridColor } }
                    }
                }
            });

            window.dashboardStatusChartInstance = new Chart(document.getElementById('dashboardStatusChart'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($dashboardStatusLabels) ?>,
                    datasets: [{ data: <?= json_encode($dashboardStatusValues) ?>, backgroundColor: chartColors, borderWidth: 2, borderColor: chartCardBg }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12, padding: 12 } } }
                }
            });
        }

        document.addEventListener('DOMContentLoaded', renderDashboardCharts);
    </script>
    <script src="../assets/js/script.js"></script>
</body>
</html>
