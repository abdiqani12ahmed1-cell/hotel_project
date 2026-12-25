<?php
// Section: Include authentication, role checks, database, and booking helper
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/booking_helper.php';
requireRole(['admin', 'staff']);

$activePage = 'bookings';

// Section: Initialize message states
$message = '';
$errors = [];

// Section: Handle booking actions (Status update & Check Out)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update_status';
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

    if (!$bookingId) {
        $errors[] = 'Invalid booking specified.';
    } elseif ($action === 'checkout') {
        // Complete checkout and mark room as empty/Available
        $res = processCheckout($pdo, $bookingId);
        if ($res['success']) {
            $message = "Check-out completed for Booking #{$res['booking_code']} (Guest: {$res['guest_name']}). Room {$res['room_number']} ({$res['room_type']}) is now EMPTY and marked as Available!";
        } else {
            $errors[] = $res['error'];
        }
    } elseif ($action === 'update_status') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['Pending', 'Confirmed', 'Cancelled', 'Completed'], true)) {
            // Find associated room
            $roomLookup = $pdo->prepare("SELECT room_id, check_in, check_out FROM bookings WHERE id = :id LIMIT 1");
            $roomLookup->execute(['id' => $bookingId]);
            $bData = $roomLookup->fetch();

            $updateQuery = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :booking_id');
            $updateQuery->execute(['status' => $status, 'booking_id' => $bookingId]);

            // Sync room status according to new booking status
            if ($bData && !empty($bData['room_id'])) {
                if ($status === 'Completed' || $status === 'Cancelled') {
                    $pdo->prepare("UPDATE rooms SET status = 'Available' WHERE id = :room_id AND status != 'Maintenance'")
                        ->execute(['room_id' => $bData['room_id']]);
                    $message = "Booking status updated to {$status}. The room is now marked as EMPTY & Available.";
                } elseif ($status === 'Confirmed') {
                    $today = date('Y-m-d');
                    if ($bData['check_in'] <= $today && $bData['check_out'] >= $today) {
                        $pdo->prepare("UPDATE rooms SET status = 'Occupied' WHERE id = :room_id AND status != 'Maintenance'")
                            ->execute(['room_id' => $bData['room_id']]);
                    }
                    $message = 'Booking confirmed. Room occupancy status updated.';
                } else {
                    $message = 'Booking status updated successfully.';
                }
            } else {
                $message = 'Booking status updated successfully.';
            }
        } else {
            $errors[] = 'Invalid status selected.';
        }
    }
}

// Section: Synchronize room statuses
syncRoomStatuses($pdo);

// Section: Load bookings with customer phone and notes
$tableCols = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_COLUMN);
$hasPhone = in_array('phone', $tableCols, true) ? 'b.phone AS booking_phone' : 'NULL AS booking_phone';
$hasNotes = in_array('special_requests', $tableCols, true) ? 'b.special_requests' : (in_array('notes', $tableCols, true) ? 'b.notes AS special_requests' : (in_array('note', $tableCols, true) ? 'b.note AS special_requests' : 'NULL AS special_requests'));

$bookings = $pdo->query(
    "SELECT b.id, b.booking_code, b.check_in, b.check_out, b.guests, b.total_amount, b.status,
            {$hasPhone}, {$hasNotes},
            u.full_name, u.email, u.phone AS user_phone, r.id AS room_id, r.room_number, r.room_type, r.status AS room_status
     FROM bookings b
     INNER JOIN users u ON u.id = b.user_id
     INNER JOIN rooms r ON r.id = b.room_id
     ORDER BY b.created_at DESC"
)->fetchAll();

// Section: Calculate live metrics
$pendingCount = 0;
$checkoutsDueList = [];
$today = date('Y-m-d');

foreach ($bookings as $b) {
    if ($b['status'] === 'Pending') {
        $pendingCount++;
    }
    if ($b['status'] === 'Confirmed' && $b['check_out'] <= $today) {
        $checkoutsDueList[] = $b;
    }
}
$checkoutsDueCount = count($checkoutsDueList);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Bookings | Ocean View Hotel</title>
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
                        <h1>
                            Bookings
                            <?php if ($pendingCount > 0): ?>
                                <span class="heading-badge" title="<?= $pendingCount ?> pending reservations">
                                    <i class="fa-solid fa-bell"></i> <?= $pendingCount ?> New
                                </span>
                            <?php endif; ?>
                            <?php if ($checkoutsDueCount > 0): ?>
                                <span class="heading-badge" style="background: var(--gold-dark);" title="<?= $checkoutsDueCount ?> checkouts due today">
                                    <i class="fa-solid fa-door-open"></i> <?= $checkoutsDueCount ?> Check-out Due
                                </span>
                            <?php endif; ?>
                        </h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>
            <main class="dashboard-content">

                <?php if ($message !== ''): ?>
                    <div class="form-alert success-alert">
                        <p><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($message) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="form-alert error-alert">
                        <p><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($errors[0]) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Checkouts Due Today Notification Banner -->
                <?php if ($checkoutsDueCount > 0): ?>
                    <div class="notification-alert-banner" style="background: linear-gradient(135deg, rgba(201, 154, 74, 0.16), rgba(63, 128, 101, 0.12)); border-left-color: var(--gold);">
                        <i class="fa-solid fa-door-open" style="color: var(--gold-dark);"></i>
                        <div>
                            <strong>Check-Out Alert: <?= $checkoutsDueCount ?> Guest Stay(s) Ended Today!</strong>
                            <span>The following rooms have reached their check-out date. Click <strong>"Check Out"</strong> below to confirm departure and mark the rooms as <strong>EMPTY &amp; Available</strong>.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="booking-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Booking</th>
                                <th>Customer &amp; Tel</th>
                                <th>Room</th>
                                <th>Dates &amp; Stay Status</th>
                                <th>Note / Requests</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions / Check Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bookings)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 40px;">
                                        <i class="fa-regular fa-calendar-xmark" style="font-size: 2rem; color: var(--muted-text); margin-bottom: 10px; display: block;"></i>
                                        No reservations found yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($bookings as $booking): ?>
                                    <?php 
                                        $customerTel = $booking['booking_phone'] ?: $booking['user_phone']; 
                                        $isCheckoutDue = ($booking['status'] === 'Confirmed' && $booking['check_out'] <= $today);
                                        $isCompleted = ($booking['status'] === 'Completed');
                                    ?>
                                    <tr <?= $isCheckoutDue ? 'style="background: rgba(201, 154, 74, 0.08); font-weight: 500;"' : ($booking['status'] === 'Pending' ? 'style="background: rgba(201, 154, 74, 0.04);"' : '') ?>>
                                        <td><strong><?= htmlspecialchars($booking['booking_code']) ?></strong></td>
                                        <td>
                                            <strong><?= htmlspecialchars($booking['full_name']) ?></strong><br>
                                            <small><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($booking['email']) ?></small>
                                            <?php if ($customerTel): ?>
                                                <br><small><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($customerTel) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong>Room <?= htmlspecialchars($booking['room_number']) ?></strong><br>
                                            <small><?= htmlspecialchars($booking['room_type']) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($booking['check_in']) ?><br>
                                            to <?= htmlspecialchars($booking['check_out']) ?>
                                            <?php if ($isCheckoutDue): ?>
                                                <br><span class="status-badge status-pending" style="margin-top: 3px; font-size: 0.68rem;"><i class="fa-solid fa-clock"></i> Checkout Due Today</span>
                                            <?php elseif ($isCompleted): ?>
                                                <br><span class="status-badge status-available" style="margin-top: 3px; font-size: 0.68rem;"><i class="fa-solid fa-check"></i> Room Empty</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($booking['special_requests'])): ?>
                                                <div style="max-width: 200px; font-size: 0.85rem; line-height: 1.3;">
                                                    <i class="fa-regular fa-note-sticky text-gold"></i> <?= htmlspecialchars($booking['special_requests']) ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="muted-text">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>$<?= number_format((float) $booking['total_amount'], 2) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= strtolower(htmlspecialchars($booking['status'])) ?>">
                                                <?= htmlspecialchars($booking['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons-wrap">
                                                <?php if ($isCheckoutDue): ?>
                                                    <!-- One-Click Check Out & Empty Room Button -->
                                                    <form action="bookings.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="checkout">
                                                        <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                                        <button class="btn btn-small btn-primary" type="submit" title="Mark Check-Out Done & Free Room">
                                                            <i class="fa-solid fa-door-open"></i> Check Out &amp; Free Room
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <!-- Status Update Selector -->
                                                <form action="bookings.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                                    <select name="status">
                                                        <option <?= $booking['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                        <option <?= $booking['status'] === 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                        <option <?= $booking['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                        <option <?= $booking['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                    </select>
                                                    <button class="btn btn-small btn-outline" type="submit" title="Save Status">Save</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>