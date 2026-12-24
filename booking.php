<?php
// Section: Start authentication and database connection
require_once 'includes/auth_check.php';
require_once 'includes/role_check.php';
require_once 'config/db.php';
requireRole(['customer']);

// Section: Initialize booking state
$errors = [];
$success = '';
$selectedRoomId = filter_input(INPUT_GET, 'room_id', FILTER_VALIDATE_INT);
$roomKey = strtolower(trim((string) ($_GET['room'] ?? '')));

// Section: Load selected room by ID or room type
$room = null;
if ($selectedRoomId) {
    $roomQuery = $pdo->prepare('SELECT id, room_number, room_type, description, price, capacity, image, status FROM rooms WHERE id = :room_id LIMIT 1');
    $roomQuery->execute(['room_id' => $selectedRoomId]);
    $room = $roomQuery->fetch();
    $selectedRoomId = $room['id'] ?? null;
    if ($room) {
        $roomKey = strtolower(trim((string) $room['room_type']));
    }
} elseif (in_array($roomKey, ['standard', 'deluxe', 'executive'], true)) {
    $roomType = ucfirst($roomKey);
    $roomQuery = $pdo->prepare('SELECT id, room_number, room_type, description, price, capacity, image, status FROM rooms WHERE room_type = :room_type AND status <> :status ORDER BY room_number LIMIT 1');
    $roomQuery->execute(['room_type' => $roomType, 'status' => 'Maintenance']);
    $room = $roomQuery->fetch();
    $selectedRoomId = $room['id'] ?? null;
    if ($room) {
        $roomKey = strtolower(trim((string) $room['room_type']));
    }
}

// Section: Load available rooms for the form
$roomsQuery = $pdo->query("SELECT id, room_number, room_type, price, capacity, image FROM rooms WHERE status <> 'Maintenance' ORDER BY price ASC");
$availableRooms = $roomsQuery->fetchAll();

// Section: Ensure phone and special_requests columns exist on bookings table
try {
    $existingCols = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('phone', $existingCols, true)) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN phone VARCHAR(30) NULL AFTER guests");
    }
    if (!in_array('special_requests', $existingCols, true) && !in_array('notes', $existingCols, true) && !in_array('note', $existingCols, true)) {
        $pdo->exec("ALTER TABLE bookings ADD COLUMN special_requests TEXT NULL AFTER phone");
    }
} catch (Exception $e) {
    // Continue gracefully if schema alteration is not permitted
}

// Section: Fetch current logged-in customer data to pre-fill contact details
$userQuery = $pdo->prepare('SELECT full_name, email, phone FROM users WHERE id = :user_id LIMIT 1');
$userQuery->execute(['user_id' => $_SESSION['user_id']]);
$currentUser = $userQuery->fetch() ?: [];

// Section: Initialize booking form values
$phone = trim($_POST['phone'] ?? ($currentUser['phone'] ?? ''));
$specialRequests = trim($_POST['special_requests'] ?? '');

// Section: Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Section: Collect and validate booking data
    $selectedRoomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $checkIn = $_POST['check_in'] ?? '';
    $checkOut = $_POST['check_out'] ?? '';
    $guests = filter_input(INPUT_POST, 'guests', FILTER_VALIDATE_INT);
    $phone = trim($_POST['phone'] ?? '');
    $specialRequests = trim($_POST['special_requests'] ?? '');

    $checkInDate = DateTime::createFromFormat('Y-m-d', $checkIn);
    $checkOutDate = DateTime::createFromFormat('Y-m-d', $checkOut);

    if (!$selectedRoomId) {
        $errors[] = 'Please select a room.';
    }

    if (!$checkInDate || !$checkOutDate || $checkInDate->format('Y-m-d') !== $checkIn || $checkOutDate->format('Y-m-d') !== $checkOut) {
        $errors[] = 'Please select valid check-in and check-out dates.';
    } elseif ($checkIn < date('Y-m-d')) {
        $errors[] = 'Check-in date cannot be in the past.';
    } elseif ($checkOutDate <= $checkInDate) {
        $errors[] = 'Check-out date must be after check-in date.';
    }

    if (!$guests || $guests < 1) {
        $errors[] = 'Please enter a valid number of guests.';
    }

    // Section: Load and validate selected room
    if (empty($errors)) {
        $roomQuery = $pdo->prepare("SELECT id, room_number, room_type, price, capacity, status FROM rooms WHERE id = :room_id LIMIT 1");
        $roomQuery->execute(['room_id' => $selectedRoomId]);
        $room = $roomQuery->fetch();

        if (!$room) {
            $errors[] = 'The selected room could not be found.';
        } elseif ($room['status'] === 'Maintenance') {
            $errors[] = 'This room is currently ' . strtolower($room['status']) . ' and not available for booking.';
        } elseif ($guests > (int) $room['capacity']) {
            $errors[] = 'The selected room cannot accommodate that many guests.';
        }
    }

    // Section: Check date overlap to prevent double booking
    if (empty($errors)) {
        $overlapQuery = $pdo->prepare(
            "SELECT b.id, b.status, r.room_number
             FROM bookings b
             INNER JOIN rooms r ON r.id = b.room_id
             WHERE b.room_id = :room_id
             AND b.status IN ('Confirmed', 'Pending')
             AND b.check_in < :check_out
             AND b.check_out > :check_in
             ORDER BY CASE WHEN b.status = 'Confirmed' THEN 1 ELSE 2 END
             LIMIT 1"
        );
        $overlapQuery->execute([
            'room_id' => $selectedRoomId,
            'check_in' => $checkIn,
            'check_out' => $checkOut
        ]);
        $existingBooking = $overlapQuery->fetch();

        if ($existingBooking) {
            if ($existingBooking['status'] === 'Confirmed') {
                $errors[] = 'This room is already booked and confirmed for the selected dates. Please choose another room or different dates.';
            } else {
                $errors[] = 'This room already has a booking request for the selected dates. Please choose another room or different dates.';
            }
        }
    }

    // Section: Save booking
    if (empty($errors)) {
        $nights = (int) $checkInDate->diff($checkOutDate)->days;
        $totalAmount = $nights * (float) $room['price'];
        $bookingCode = 'OV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        // Section: Sync customer phone in users table if previously empty
        if ($phone !== '' && empty($currentUser['phone'])) {
            $updatePhoneStmt = $pdo->prepare('UPDATE users SET phone = :phone WHERE id = :user_id');
            $updatePhoneStmt->execute(['phone' => $phone, 'user_id' => $_SESSION['user_id']]);
        }

        // Section: Dynamically match schema columns
        $tableCols = $pdo->query("SHOW COLUMNS FROM bookings")->fetchAll(PDO::FETCH_COLUMN);
        $hasPhoneCol = in_array('phone', $tableCols, true);
        $notesColumn = in_array('special_requests', $tableCols, true) ? 'special_requests' : (in_array('notes', $tableCols, true) ? 'notes' : (in_array('note', $tableCols, true) ? 'note' : null));

        $fields = ['booking_code', 'user_id', 'room_id', 'check_in', 'check_out', 'guests', 'total_amount', 'status'];
        $placeholders = [':booking_code', ':user_id', ':room_id', ':check_in', ':check_out', ':guests', ':total_amount', ':status'];
        $params = [
            'booking_code' => $bookingCode,
            'user_id' => $_SESSION['user_id'],
            'room_id' => $selectedRoomId,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'guests' => $guests,
            'total_amount' => $totalAmount,
            'status' => 'Pending'
        ];

        if ($hasPhoneCol) {
            $fields[] = 'phone';
            $placeholders[] = ':phone';
            $params['phone'] = $phone ?: null;
        }

        if ($notesColumn) {
            $fields[] = $notesColumn;
            $placeholders[] = ':' . $notesColumn;
            $params[$notesColumn] = $specialRequests ?: null;
        }

        $insertQuery = $pdo->prepare('INSERT INTO bookings (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')');
        $insertQuery->execute($params);

        // Section: Redirect after successful booking
        header('Location: customer/my_bookings.php?created=1');
        exit;
    }
}

// Section: Set current page title
$pageTitle = 'Book a Room | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Booking page hero -->
    <section class="inner-page-hero"><div class="container inner-page-hero-content"><span class="eyebrow">Reserve your stay</span><h1>Book Your Room</h1><p>Choose your room and dates to send a reservation request.</p></div></section>

    <!-- Section: Booking form -->
    <section class="section-padding">
        <div class="container booking-layout">
            <div class="booking-form-card">
                <span class="section-label">Reservation Form</span>
                <h2>Enter your stay details.</h2>
                <p class="form-note">Your booking will be marked Pending until hotel staff confirms it.</p>

                <!-- Section: Display booking errors -->
                <?php if (!empty($errors)): ?><div class="form-alert error-alert"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?></div><?php endif; ?>

                <!-- Form: Room reservation -->
                <form action="booking.php" method="POST" class="auth-form"><?= csrf_field() ?>
                    <!-- Field: Room selection -->
                    <div class="form-group"><label for="room_id">Choose Room</label><select name="room_id" id="room_id" required><option value="">Select a room</option><?php foreach ($availableRooms as $availableRoom): $availableRoomType = strtolower(trim((string) $availableRoom['room_type'])); $isSelected = ((int) ($selectedRoomId ?? 0) === (int) $availableRoom['id']) || (!empty($roomKey) && $availableRoomType === $roomKey); ?><option value="<?= (int) $availableRoom['id'] ?>" <?= $isSelected ? 'selected' : '' ?>><?= htmlspecialchars($availableRoom['room_type']) ?> - Room <?= htmlspecialchars($availableRoom['room_number']) ?> - $<?= number_format((float) $availableRoom['price'], 2) ?>/night</option><?php endforeach; ?></select></div>

                    <div class="form-two-columns">
                        <!-- Field: Check-in date -->
                        <div class="form-group"><label for="check_in">Check-in Date</label><input type="date" name="check_in" id="check_in" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($checkIn ?? '') ?>" required></div>
                        <!-- Field: Check-out date -->
                        <div class="form-group"><label for="check_out">Check-out Date</label><input type="date" name="check_out" id="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= htmlspecialchars($checkOut ?? '') ?>" required></div>
                    </div>

                    <div class="form-two-columns">
                        <!-- Field: Number of guests -->
                        <div class="form-group"><label for="guests">Number of Guests</label><input type="number" name="guests" id="guests" min="1" max="10" value="<?= htmlspecialchars((string)($guests ?? 1)) ?>" required></div>
                        <!-- Field: Contact Phone / Tel -->
                        <div class="form-group"><label for="phone">Phone Number / Tel</label><input type="tel" name="phone" id="phone" placeholder="e.g. +252 61 2345678" value="<?= htmlspecialchars($phone ?? '') ?>"><small class="field-hint">Phone number for booking updates.</small></div>
                    </div>

                    <!-- Field: Special Request / Notes -->
                    <div class="form-group"><label for="special_requests">Special Requests / Notes (Optional)</label><textarea name="special_requests" id="special_requests" rows="3" placeholder="e.g. Early check-in, late checkout, airport pickup, quiet room preference..."><?= htmlspecialchars($specialRequests ?? '') ?></textarea><small class="field-hint">Let us know if you have any special requirements.</small></div>

                    <!-- Action: Submit booking -->
                    <button type="submit" class="btn btn-primary btn-large">Submit Booking Request <i class="fa-regular fa-calendar-check"></i></button>
                </form>
            </div>

            <!-- Section: Booking information -->
            <aside class="booking-side-card"><div class="booking-side-icon"><i class="fa-solid fa-circle-info"></i></div><h2>Before you book</h2><p>Make sure your check-in and check-out dates are correct. The hotel team will review your request and update its status.</p><div class="booking-side-point"><i class="fa-solid fa-check"></i><span>Free Wi-Fi in all rooms</span></div><div class="booking-side-point"><i class="fa-solid fa-check"></i><span>Customer booking history</span></div><div class="booking-side-point"><i class="fa-solid fa-check"></i><span>Staff confirmation required</span></div><a href="customer/my_bookings.php" class="text-link">View my bookings <i class="fa-solid fa-arrow-right"></i></a></aside>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
