<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin', 'staff']);

// Section: Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($bookingId && in_array($status, ['Pending', 'Confirmed', 'Cancelled', 'Completed'], true)) {
        $updateQuery = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :booking_id');
        $updateQuery->execute(['status' => $status, 'booking_id' => $bookingId]);
    }
}

// Section: Load bookings with customer phone and notes
$tableCols = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_COLUMN);
$hasPhone = in_array('phone', $tableCols, true) ? 'b.phone AS booking_phone' : 'NULL AS booking_phone';
$hasNotes = in_array('special_requests', $tableCols, true) ? 'b.special_requests' : (in_array('notes', $tableCols, true) ? 'b.notes AS special_requests' : (in_array('note', $tableCols, true) ? 'b.note AS special_requests' : 'NULL AS special_requests'));

$bookings = $pdo->query(
    "SELECT b.id, b.booking_code, b.check_in, b.check_out, b.guests, b.total_amount, b.status,
            {$hasPhone}, {$hasNotes},
            u.full_name, u.email, u.phone AS user_phone, r.room_number, r.room_type
     FROM bookings b
     INNER JOIN users u ON u.id = b.user_id
     INNER JOIN rooms r ON r.id = b.room_id
     ORDER BY b.created_at DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Staff Bookings | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="role-staff"><main class="dashboard-page section-padding"><div class="container dashboard-shell"><div class="dashboard-topbar"><div><span class="section-label">Staff Area</span><h1>Bookings</h1></div><div class="dashboard-actions"><a href="dashboard.php" class="btn btn-outline">Dashboard</a><a href="../logout.php" class="btn btn-outline">Logout</a></div></div><div class="booking-table-wrap"><table class="data-table"><thead><tr><th>Booking</th><th>Customer & Tel</th><th>Room</th><th>Dates & Guests</th><th>Note / Requests</th><th>Total</th><th>Status</th><th>Update</th></tr></thead><tbody><?php foreach ($bookings as $booking): ?><?php $customerTel = $booking['booking_phone'] ?: $booking['user_phone']; ?><tr><td><strong><?= htmlspecialchars($booking['booking_code']) ?></strong></td><td><strong><?= htmlspecialchars($booking['full_name']) ?></strong><br><small><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($booking['email']) ?></small><?php if ($customerTel): ?><br><small><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($customerTel) ?></small><?php endif; ?></td><td><?= htmlspecialchars($booking['room_type']) ?><br><small>Room <?= htmlspecialchars($booking['room_number']) ?></small></td><td><?= htmlspecialchars($booking['check_in']) ?><br>to <?= htmlspecialchars($booking['check_out']) ?><br><small><?= (int) $booking['guests'] ?> <?= (int)$booking['guests'] === 1 ? 'Guest' : 'Guests' ?></small></td><td><?php if (!empty($booking['special_requests'])): ?><div style="max-width: 200px; font-size: 0.85rem; line-height: 1.3;"><i class="fa-regular fa-note-sticky text-gold"></i> <?= htmlspecialchars($booking['special_requests']) ?></div><?php else: ?><span class="muted-text">—</span><?php endif; ?></td><td>$<?= number_format((float) $booking['total_amount'], 2) ?></td><td><span class="status-badge status-<?= strtolower(htmlspecialchars($booking['status'])) ?>"><?= htmlspecialchars($booking['status']) ?></span></td><td><form action="bookings.php" method="POST" class="inline-form"><input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>"><select name="status"><option <?= $booking['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option><option <?= $booking['status'] === 'Confirmed' ? 'selected' : '' ?>>Confirmed</option><option <?= $booking['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option><option <?= $booking['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option></select><button class="btn btn-small btn-primary" type="submit">Save</button></form></td></tr><?php endforeach; ?></tbody></table></div></div></main></body></html>
<script>
    // Waxay si degdeg ah u hubinaysaa theme-ka kaydsan marka boggu load-garoobo
    if (localStorage.getItem('hotel-theme') === 'dark') {
        document.documentElement.classList.add('dark-mode');
        document.body && document.body.classList.add('dark-mode');
    }
</script>