<?php
// Section: Helper functions for booking and room checkout management

/**
 * Synchronize room status based on current active confirmed bookings.
 */
function syncRoomStatuses(PDO $pdo): void
{
    try {
        // Find rooms with active confirmed bookings for today
        $activeRoomIds = $pdo->query(
            "SELECT DISTINCT room_id FROM bookings 
             WHERE status = 'Confirmed' 
               AND check_in <= CURDATE() 
               AND check_out > CURDATE()"
        )->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($activeRoomIds)) {
            $inClause = implode(',', array_map('intval', $activeRoomIds));
            $pdo->exec("UPDATE rooms SET status = 'Occupied' WHERE id IN ($inClause) AND status != 'Maintenance'");
        }
    } catch (Exception $e) {
        // Continue gracefully
    }
}

/**
 * Fetch bookings that have reached their checkout date and are ready for checkout.
 */
function getCheckoutsDue(PDO $pdo): array
{
    try {
        $stmt = $pdo->query(
            "SELECT b.id, b.booking_code, b.check_in, b.check_out, b.guests, b.total_amount, b.status,
                    u.full_name, u.email, u.phone AS user_phone,
                    r.id AS room_id, r.room_number, r.room_type
             FROM bookings b
             INNER JOIN users u ON u.id = b.user_id
             INNER JOIN rooms r ON r.id = b.room_id
             WHERE b.status = 'Confirmed' 
               AND b.check_out <= CURDATE()
             ORDER BY b.check_out ASC"
        );
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Process guest checkout: Marks booking as 'Completed' and sets the room to 'Available' (empty).
 * Returns array with success status, room_number, booking_code, or error message.
 */
function processCheckout(PDO $pdo, int $bookingId): array
{
    try {
        $stmt = $pdo->prepare(
            "SELECT b.id, b.booking_code, b.room_id, r.room_number, r.room_type, u.full_name 
             FROM bookings b
             INNER JOIN rooms r ON r.id = b.room_id
             INNER JOIN users u ON u.id = b.user_id
             WHERE b.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $bookingId]);
        $booking = $stmt->fetch();

        if (!$booking) {
            return ['success' => false, 'error' => 'Booking record not found.'];
        }

        // 1. Mark booking as Completed
        $updateBooking = $pdo->prepare("UPDATE bookings SET status = 'Completed' WHERE id = :id");
        $updateBooking->execute(['id' => $bookingId]);

        // 2. Set the Room back to Available (empty)
        $updateRoom = $pdo->prepare("UPDATE rooms SET status = 'Available' WHERE id = :room_id AND status != 'Maintenance'");
        $updateRoom->execute(['room_id' => $booking['room_id']]);

        return [
            'success' => true,
            'booking_code' => $booking['booking_code'],
            'room_number' => $booking['room_number'],
            'room_type' => $booking['room_type'],
            'guest_name' => $booking['full_name']
        ];
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Database error during checkout: ' . $e->getMessage()];
    }
}

