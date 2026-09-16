<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['customer']);

$activePage = 'cancel_booking';

// Section: Validate booking request
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$bookingId || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_bookings.php?error=invalid_request');
    exit;
}

// Section: Cancel only the current customer's pending booking
$cancelQuery = $pdo->prepare(
    "UPDATE bookings
     SET status = 'Cancelled'
     WHERE id = :booking_id
       AND user_id = :user_id
       AND status = 'Pending'"
);
$cancelQuery->execute([
    'booking_id' => $bookingId,
    'user_id' => $_SESSION['user_id']
]);

// Section: Redirect with operation result
if ($cancelQuery->rowCount() === 1) {
    header('Location: my_bookings.php?cancelled=1');
    exit;
}

header('Location: my_bookings.php?error=not_allowed');
exit;
