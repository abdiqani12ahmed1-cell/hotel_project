<?php
// Section: Prepare sidebar state and variables
$basePath = $basePath ?? '../';
$activePage = $activePage ?? basename($_SERVER['PHP_SELF'], '.php');
$userRole = $_SESSION['role'] ?? 'customer';
$userName = $_SESSION['full_name'] ?? 'User';
$userEmail = $_SESSION['email'] ?? '';

// Section: Ensure database connection for live badge notifications if available
if (!isset($pdo)) {
    @require_once __DIR__ . '/../config/db.php';
}

$sidebarPendingBookings = 0;
$sidebarCheckoutsDue = 0;
$sidebarNewMessages = 0;
$sidebarSecurityAlerts = 0;

if (isset($pdo) && in_array($userRole, ['admin', 'staff'], true)) {
    try {
        $sbPendingQ = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'");
        $sidebarPendingBookings = (int) $sbPendingQ->fetchColumn();

        $sbCheckoutQ = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed' AND check_out <= CURDATE()");
        $sidebarCheckoutsDue = (int) $sbCheckoutQ->fetchColumn();

        $sbMsgQ = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'New'");
        $sidebarNewMessages = (int) $sbMsgQ->fetchColumn();

        if ($userRole === 'admin') {
            @require_once __DIR__ . '/security_helper.php';
            if (function_exists('ensureSecurityTables')) {
                ensureSecurityTables($pdo);
            }
            $sbSecQ = $pdo->query("SELECT COUNT(*) FROM security_alerts WHERE status = 'unread'");
            $sbSecCount = (int) $sbSecQ->fetchColumn();

            $sbLockQ = $pdo->query("SELECT COUNT(*) FROM login_attempts WHERE locked_until > NOW()");
            $sbLockCount = (int) $sbLockQ->fetchColumn();

            $sidebarSecurityAlerts = $sbSecCount + $sbLockCount;
        }
    } catch (Exception $e) {
        // Fallback gracefully if database query fails
    }
}
?>

<!-- Section: Mobile Sidebar Backdrop Overlay -->
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

<!-- Section: Dashboard Sidebar Navigation -->
<aside class="dashboard-sidebar" id="dashboardSidebar" aria-label="Dashboard Navigation">
    <div class="sidebar-header">
        <a href="<?= htmlspecialchars($basePath) ?>index.php" class="sidebar-brand" aria-label="Ocean View Hotel">
            <img src="<?= htmlspecialchars($basePath) ?>assets/images/ocean-view-hotel-logo-clean.png" alt="Ocean View Hotel Logo" class="sidebar-logo">
        </a>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Close sidebar">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <!-- Section: User Profile Card -->
    <div class="sidebar-user-card">
        <div class="sidebar-user-avatar">
            <?php if ($userRole === 'admin'): ?>
                <i class="fa-solid fa-user-shield"></i>
            <?php elseif ($userRole === 'staff'): ?>
                <i class="fa-solid fa-user-tie"></i>
            <?php else: ?>
                <i class="fa-solid fa-user"></i>
            <?php endif; ?>
        </div>
        <div class="sidebar-user-info">
            <strong class="sidebar-user-name" title="<?= htmlspecialchars($userName) ?>"><?= htmlspecialchars($userName) ?></strong>
            <span class="sidebar-user-role role-tag">
                <?php
                if ($userRole === 'admin') echo 'Administrator';
                elseif ($userRole === 'staff') echo 'Staff Member';
                else echo 'Guest Customer';
                ?>
            </span>
        </div>
    </div>

    <!-- Section: Sidebar Navigation Menu -->
    <nav class="sidebar-nav" aria-label="Sidebar Menu">
        <?php if ($userRole === 'admin'): ?>
            <div class="sidebar-section-label">Main Menu</div>
            <a href="<?= htmlspecialchars($basePath) ?>admin/dashboard.php" class="sidebar-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/manage_rooms.php" class="sidebar-link <?= in_array($activePage, ['manage_rooms', 'rooms'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-bed"></i>
                <span>Rooms &amp; Availability</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/manage_bookings.php" class="sidebar-link <?= in_array($activePage, ['manage_bookings', 'bookings'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Bookings</span>
                <?php if ($sidebarPendingBookings > 0): ?>
                    <span class="sidebar-badge badge-pending" title="<?= $sidebarPendingBookings ?> pending bookings"><?= $sidebarPendingBookings ?></span>
                <?php elseif ($sidebarCheckoutsDue > 0): ?>
                    <span class="sidebar-badge badge-checkout" title="<?= $sidebarCheckoutsDue ?> checkouts due"><?= $sidebarCheckoutsDue ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/manage_customers.php" class="sidebar-link <?= ($activePage === 'manage_customers') ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>Customers</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/payments.php" class="sidebar-link <?= ($activePage === 'payments') ? 'active' : '' ?>">
                <i class="fa-solid fa-money-bill-wave"></i>
                <span>Payments</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/messages.php" class="sidebar-link <?= ($activePage === 'messages') ? 'active' : '' ?>">
                <i class="fa-solid fa-envelope"></i>
                <span>Inquiries &amp; Messages</span>
                <?php if ($sidebarNewMessages > 0): ?>
                    <span class="sidebar-badge badge-new" title="<?= $sidebarNewMessages ?> unread messages"><?= $sidebarNewMessages ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/reports.php" class="sidebar-link <?= ($activePage === 'reports') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-column"></i>
                <span>Reports &amp; Analytics</span>
            </a>

            <div class="sidebar-section-label">Management &amp; Security</div>
            <a href="<?= htmlspecialchars($basePath) ?>admin/manage_staff.php" class="sidebar-link <?= in_array($activePage, ['manage_staff', 'add_staff', 'edit_staff'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-user-gear"></i>
                <span>Staff Management</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/manage_admins.php" class="sidebar-link <?= in_array($activePage, ['manage_admins', 'create_admin', 'edit_admin', 'reset_user_password'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-users-gear"></i>
                <span>Admin Accounts</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/security_alerts.php" class="sidebar-link <?= ($activePage === 'security_alerts') ? 'active' : '' ?>">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Security &amp; Lockouts</span>
                <?php if ($sidebarSecurityAlerts > 0): ?>
                    <span class="sidebar-badge badge-danger" title="<?= $sidebarSecurityAlerts ?> security alerts"><?= $sidebarSecurityAlerts ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/change_password.php" class="sidebar-link <?= ($activePage === 'change_password') ? 'active' : '' ?>">
                <i class="fa-solid fa-key"></i>
                <span>Change Password</span>
            </a>

        <?php elseif ($userRole === 'staff'): ?>
            <div class="sidebar-section-label">Staff Menu</div>
            <a href="<?= htmlspecialchars($basePath) ?>staff/dashboard.php" class="sidebar-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>staff/bookings.php" class="sidebar-link <?= in_array($activePage, ['bookings', 'manage_bookings'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-check"></i>
                <span>Bookings</span>
                <?php if ($sidebarPendingBookings > 0): ?>
                    <span class="sidebar-badge badge-pending" title="<?= $sidebarPendingBookings ?> pending bookings"><?= $sidebarPendingBookings ?></span>
                <?php elseif ($sidebarCheckoutsDue > 0): ?>
                    <span class="sidebar-badge badge-checkout" title="<?= $sidebarCheckoutsDue ?> checkouts due"><?= $sidebarCheckoutsDue ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>staff/rooms.php" class="sidebar-link <?= in_array($activePage, ['rooms', 'manage_rooms'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-bed"></i>
                <span>Rooms &amp; Status</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>staff/customers.php" class="sidebar-link <?= ($activePage === 'customers') ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>Customers</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>staff/payments.php" class="sidebar-link <?= ($activePage === 'payments') ? 'active' : '' ?>">
                <i class="fa-solid fa-money-bill-wave"></i>
                <span>Payments</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>admin/messages.php" class="sidebar-link <?= ($activePage === 'messages') ? 'active' : '' ?>">
                <i class="fa-solid fa-envelope"></i>
                <span>Messages</span>
                <?php if ($sidebarNewMessages > 0): ?>
                    <span class="sidebar-badge badge-new" title="<?= $sidebarNewMessages ?> unread messages"><?= $sidebarNewMessages ?></span>
                <?php endif; ?>
            </a>

        <?php else: ?>
            <div class="sidebar-section-label">Guest Portal</div>
            <a href="<?= htmlspecialchars($basePath) ?>customer/dashboard.php" class="sidebar-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>My Dashboard</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>rooms.php" class="sidebar-link <?= ($activePage === 'rooms') ? 'active' : '' ?>">
                <i class="fa-solid fa-bed"></i>
                <span>Explore Rooms</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>customer/my_bookings.php" class="sidebar-link <?= in_array($activePage, ['my_bookings', 'cancel_booking'], true) ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-check"></i>
                <span>My Bookings</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>customer/payments.php" class="sidebar-link <?= ($activePage === 'payments') ? 'active' : '' ?>">
                <i class="fa-solid fa-receipt"></i>
                <span>My Payments</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>customer/profile.php" class="sidebar-link <?= ($activePage === 'profile') ? 'active' : '' ?>">
                <i class="fa-solid fa-user-pen"></i>
                <span>My Profile</span>
            </a>
            <a href="<?= htmlspecialchars($basePath) ?>contact.php" class="sidebar-link <?= ($activePage === 'contact') ? 'active' : '' ?>">
                <i class="fa-solid fa-headset"></i>
                <span>Contact Hotel</span>
            </a>
        <?php endif; ?>

        <div class="sidebar-section-label">Website &amp; Exit</div>
        <a href="<?= htmlspecialchars($basePath) ?>index.php" class="sidebar-link" target="_blank" rel="noopener">
            <i class="fa-solid fa-arrow-up-right-from-square"></i>
            <span>View Public Website</span>
        </a>
    </nav>

    <!-- Section: Sidebar Footer with Theme Switcher & Logout -->
    <div class="sidebar-footer">
        <button type="button" class="sidebar-action-btn theme-toggle" id="sidebarThemeToggle" aria-label="Switch theme" title="Toggle Light / Dark theme">
            <i class="fa-solid fa-moon"></i>
            <span class="theme-label-text">Theme Mode</span>
        </button>
        <a href="<?= htmlspecialchars($basePath) ?>logout.php" class="sidebar-action-btn sidebar-logout-btn" title="Sign out of account">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>
