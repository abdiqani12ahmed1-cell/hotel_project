<?php
// Section: Prepare shared navigation data
$basePath = $basePath ?? '';
$isLoggedIn = !empty($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? null;
$dashboardLink = $basePath . 'customer/dashboard.php';

// Section: Choose dashboard link by user role
if ($userRole === 'admin') {
    $dashboardLink = $basePath . 'admin/dashboard.php';
} elseif ($userRole === 'staff') {
    $dashboardLink = $basePath . 'staff/dashboard.php';
}

// Section: Fetch pending bookings count for staff/admin nav badge
$navPendingCount = 0;
if ($isLoggedIn && in_array($userRole, ['admin', 'staff'], true)) {
    if (!isset($pdo)) {
        @require_once __DIR__ . '/../config/db.php';
    }
    if (isset($pdo)) {
        try {
            $navPendingQuery = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Pending'");
            $navPendingCount = (int) $navPendingQuery->fetchColumn();
        } catch (Exception $e) {
            $navPendingCount = 0;
        }
    }
}
?>

<!-- Section: Main navigation -->
<header class="site-header" id="siteHeader">
    <div class="container nav-container">
        <!-- Brand: Hotel logo -->
        <a href="<?= htmlspecialchars($basePath) ?>index.php" class="brand-logo" aria-label="Ocean View Hotel home">
            <img src="<?= htmlspecialchars($basePath) ?>assets/images/ocean-view-hotel-logo-clean.png" alt="Ocean View Hotel logo">
        </a>

        <!-- Action: Mobile menu button -->
        <button class="mobile-menu-btn" id="mobileMenuBtn" type="button" aria-label="Open navigation menu" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- Navigation: Public website links -->
        <nav class="main-nav" id="mainNav" aria-label="Main navigation">
            <a href="<?= htmlspecialchars($basePath) ?>index.php" class="nav-link">Home</a>
            <a href="<?= htmlspecialchars($basePath) ?>rooms.php" class="nav-link">Rooms</a>
            <a href="<?= htmlspecialchars($basePath) ?>about.php" class="nav-link">About</a>
            <a href="<?= htmlspecialchars($basePath) ?>location.php" class="nav-link">Location</a>
            <a href="<?= htmlspecialchars($basePath) ?>contact.php" class="nav-link">Contact</a>
        </nav>

        <!-- Action: Theme mode toggle -->
        <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" title="Switch theme">
            <i class="fa-solid fa-moon"></i>
        </button>

        <!-- Actions: Authentication links -->
        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <a href="<?= htmlspecialchars($dashboardLink) ?>" class="btn btn-outline nav-login">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span>Dashboard</span>
                    <?php if ($navPendingCount > 0): ?>
                        <span class="nav-notification-badge" title="<?= $navPendingCount ?> new pending bookings"><?= $navPendingCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= htmlspecialchars($basePath) ?>logout.php" class="btn btn-primary nav-register"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($basePath) ?>login.php" class="btn btn-outline nav-login"><i class="fa-regular fa-user"></i><span>Login</span></a>
                <a href="<?= htmlspecialchars($basePath) ?>register.php" class="btn btn-primary nav-register"><i class="fa-solid fa-user-plus"></i><span>Register</span></a>
            <?php endif; ?>
        </div>
    </div>
</header>
