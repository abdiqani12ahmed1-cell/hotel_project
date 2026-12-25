<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['customer']);

$activePage = 'my_bookings';

// Section: Load current customer bookings with phone and notes
$tableCols = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_COLUMN);
$hasPhone = in_array('phone', $tableCols, true) ? 'b.phone' : 'NULL AS phone';
$hasNotes = in_array('special_requests', $tableCols, true) ? 'b.special_requests' : (in_array('notes', $tableCols, true) ? 'b.notes AS special_requests' : (in_array('note', $tableCols, true) ? 'b.note AS special_requests' : 'NULL AS special_requests'));

$bookingQuery = $pdo->prepare(
    "SELECT b.id, b.booking_code, b.check_in, b.check_out, b.guests, b.total_amount, b.status,
            {$hasPhone}, {$hasNotes},
            r.room_number, r.room_type, r.image
     FROM bookings b
     INNER JOIN rooms r ON r.id = b.room_id
     WHERE b.user_id = :user_id
     ORDER BY b.created_at DESC"
);
$bookingQuery->execute(['user_id' => $_SESSION['user_id']]);
$bookings = $bookingQuery->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Page metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | Ocean View Hotel</title>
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
                        <h1>My Bookings</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>
            <main class="dashboard-content">
                <!-- Section: Customer booking page -->

                <?php if (isset($_GET['created'])): ?><div class="form-alert success-alert"><p>Your booking request was submitted successfully.</p></div><?php endif; ?><?php if (isset($_GET['cancelled'])): ?><div class="form-alert success-alert"><p>Your pending booking was cancelled successfully.</p></div><?php endif; ?><?php if (isset($_GET['error'])): ?><div class="form-alert error-alert"><p>This booking cannot be cancelled. Confirmed bookings can only be cancelled by hotel staff.</p></div><?php endif; ?>

                <?php if (empty($bookings)): ?>
                    <div class="empty-state"><i class="fa-regular fa-calendar-xmark"></i><h2>No bookings yet</h2><p>Choose a room and make your first reservation.</p><a href="../rooms.php" class="btn btn-primary">Explore Rooms</a></div>
                <?php else: ?>
                    <div class="booking-table-wrap"><table class="data-table"><thead><tr><th>Booking Code</th><th>Room</th><th>Dates</th><th>Guests &amp; Tel</th><th>Special Note</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($bookings as $booking): ?><tr><td><strong><?= htmlspecialchars($booking['booking_code']) ?></strong></td><td><?= htmlspecialchars($booking['room_type']) ?> <small>(<?= htmlspecialchars($booking['room_number']) ?>)</small></td><td><?= htmlspecialchars($booking['check_in']) ?><br>to <?= htmlspecialchars($booking['check_out']) ?></td><td><?= (int) $booking['guests'] ?> <?= (int)$booking['guests'] === 1 ? 'Guest' : 'Guests' ?><?php if (!empty($booking['phone'])): ?><br><small><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($booking['phone']) ?></small><?php endif; ?></td><td><?php if (!empty($booking['special_requests'])): ?><span title="<?= htmlspecialchars($booking['special_requests']) ?>" style="font-size: 0.85rem;"><i class="fa-regular fa-note-sticky"></i> <?= htmlspecialchars(mb_strimwidth($booking['special_requests'], 0, 40, '...')) ?></span><?php else: ?><span class="muted-text">—</span><?php endif; ?></td><td>$<?= number_format((float) $booking['total_amount'], 2) ?></td><td><span class="status-badge status-<?= strtolower(htmlspecialchars($booking['status'])) ?>"><?= htmlspecialchars($booking['status']) ?></span></td><td><?php if ($booking['status'] === 'Pending'): ?><form action="cancel_booking.php" method="POST" onsubmit="return confirm('Cancel this pending booking?');"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>"><button type="submit" class="btn btn-small btn-danger">Cancel</button></form><?php else: ?><span class="muted-text">No action</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
                <?php endif; ?>

            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
