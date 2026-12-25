<?php
// Section: Include authentication, role checks, database, and booking helper
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/booking_helper.php';
requireRole(['admin']);

// Section: Initialize room management state
$errors = [];
$message = '';

// Section: Handle room actions (Add room or Update room status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add_room';

    if ($action === 'update_status') {
        $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        if ($roomId && in_array($status, ['Available', 'Occupied', 'Maintenance'], true)) {
            $updateQuery = $pdo->prepare('UPDATE rooms SET status = :status WHERE id = :room_id');
            $updateQuery->execute(['status' => $status, 'room_id' => $roomId]);
            $message = "Room status updated to {$status}.";
        } else {
            $errors[] = 'Invalid room status selected.';
        }
    } else {
        // Collect room data
        $roomNumber = trim($_POST['room_number'] ?? '');
        $roomType = $_POST['room_type'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
        $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);

        if ($roomNumber === '' || !in_array($roomType, ['Standard', 'Deluxe', 'Executive'], true) || $price === false || $price < 0 || $capacity === false || $capacity < 1) {
            $errors[] = 'Please enter valid room details.';
        }

        if (empty($errors)) {
            try {
                $insertQuery = $pdo->prepare('INSERT INTO rooms (room_number, room_type, description, price, capacity, image, status) VALUES (:room_number, :room_type, :description, :price, :capacity, :image, :status)');
                $insertQuery->execute([
                    'room_number' => $roomNumber,
                    'room_type' => $roomType,
                    'description' => $description,
                    'price' => $price,
                    'capacity' => $capacity,
                    'image' => strtolower($roomType) . '-room.jpg',
                    'status' => 'Available'
                ]);
                $message = 'Room added successfully.';
            } catch (PDOException $exception) {
                $errors[] = 'Room number already exists or could not be saved.';
            }
        }
    }
}

// Section: Synchronize room statuses
syncRoomStatuses($pdo);

// Section: Load rooms with occupancy details
$rooms = $pdo->query(
    "SELECT r.id, r.room_number, r.room_type, r.price, r.capacity, r.status,
            b.booking_code, b.check_in, b.check_out, u.full_name AS guest_name
     FROM rooms r
     LEFT JOIN bookings b ON b.room_id = r.id 
                         AND b.status = 'Confirmed' 
                         AND b.check_in <= CURDATE() 
                         AND b.check_out >= CURDATE()
     LEFT JOIN users u ON u.id = b.user_id
     ORDER BY r.room_number ASC"
)->fetchAll();

// Section: Calculate room stats
$totalRooms = count($rooms);
$availableCount = 0;
$occupiedCount = 0;
$maintenanceCount = 0;

foreach ($rooms as $r) {
    if ($r['status'] === 'Available') $availableCount++;
    elseif ($r['status'] === 'Occupied') $occupiedCount++;
    elseif ($r['status'] === 'Maintenance') $maintenanceCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-admin">
    <div class="dashboard-layout">
        <?php $activePage = 'manage_rooms'; require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
    <main class="dashboard-content">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label">Admin Area</span>
                    <h1>Manage Rooms &amp; Availability</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="manage_bookings.php" class="btn btn-outline"><i class="fa-solid fa-calendar-check"></i> Bookings</a>
                    <a href="dashboard.php" class="btn btn-outline"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </div>

            <?php if ($message !== ''): ?>
                <div class="form-alert success-alert">
                    <p><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?>
                        <p><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Room Stat Summary Cards -->
            <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-bed" style="color: var(--navy); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Total Rooms</small>
                        <strong style="font-size: 1.1rem; color: var(--navy);"><?= $totalRooms ?></strong>
                    </div>
                </div>
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-circle-check" style="color: var(--success); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Empty / Available</small>
                        <strong style="font-size: 1.1rem; color: var(--success);"><?= $availableCount ?></strong>
                    </div>
                </div>
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-user-lock" style="color: var(--deep-blue); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Occupied</small>
                        <strong style="font-size: 1.1rem; color: var(--deep-blue);"><?= $occupiedCount ?></strong>
                    </div>
                </div>
                <div style="background: var(--white); padding: 14px 20px; border-radius: 8px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 12px;">
                    <i class="fa-solid fa-wrench" style="color: var(--danger); font-size: 1.2rem;"></i>
                    <div>
                        <small style="color: var(--muted-text); display: block; font-size: 0.75rem;">Maintenance</small>
                        <strong style="font-size: 1.1rem; color: var(--danger);"><?= $maintenanceCount ?></strong>
                    </div>
                </div>
            </div>

            <div class="management-grid">
                <div class="auth-card">
                    <h2>Add Room</h2>
                    <form action="manage_rooms.php" method="POST" class="auth-form"><?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_room">
                        <div class="form-group">
                            <label for="room_number">Room Number</label>
                            <input type="text" name="room_number" id="room_number" required>
                        </div>
                        <div class="form-group">
                            <label for="room_type">Room Type</label>
                            <select name="room_type" id="room_type" required>
                                <option value="">Select type</option>
                                <option>Standard</option>
                                <option>Deluxe</option>
                                <option>Executive</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="price">Price per Night ($)</label>
                            <input type="number" name="price" id="price" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="capacity">Capacity (Guests)</label>
                            <input type="number" name="capacity" id="capacity" min="1" max="10" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" id="description" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Add Room <i class="fa-solid fa-plus"></i></button>
                    </form>
                </div>

                <div class="booking-table-wrap">
                    <h2 class="table-title">Room List &amp; Live Status</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Type &amp; Price</th>
                                <th>Occupancy &amp; Guest</th>
                                <th>Status</th>
                                <th>Update</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td><strong>Room <?= htmlspecialchars($room['room_number']) ?></strong></td>
                                    <td>
                                        <?= htmlspecialchars($room['room_type']) ?><br>
                                        <small>$<?= number_format((float) $room['price'], 2) ?>/night &bull; <?= (int)$room['capacity'] ?> Guests</small>
                                    </td>
                                    <td>
                                        <?php if ($room['status'] === 'Occupied' && !empty($room['guest_name'])): ?>
                                            <strong><i class="fa-solid fa-user"></i> <?= htmlspecialchars($room['guest_name']) ?></strong><br>
                                            <small><i class="fa-solid fa-calendar-days"></i> Stays until <?= htmlspecialchars($room['check_out']) ?></small>
                                        <?php elseif ($room['status'] === 'Available'): ?>
                                            <span style="color: var(--success); font-weight: 600;"><i class="fa-solid fa-check"></i> Empty &amp; Clean</span>
                                        <?php else: ?>
                                            <span class="muted-text">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($room['status'] === 'Available'): ?>
                                            <span class="status-badge status-available"><i class="fa-solid fa-door-open"></i> Empty</span>
                                        <?php elseif ($room['status'] === 'Occupied'): ?>
                                            <span class="status-badge status-occupied"><i class="fa-solid fa-user"></i> Occupied</span>
                                        <?php else: ?>
                                            <span class="status-badge status-maintenance"><i class="fa-solid fa-wrench"></i> Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="manage_rooms.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                                            <select name="status">
                                                <option value="Available" <?= $room['status'] === 'Available' ? 'selected' : '' ?>>Available (Empty)</option>
                                                <option value="Occupied" <?= $room['status'] === 'Occupied' ? 'selected' : '' ?>>Occupied</option>
                                                <option value="Maintenance" <?= $room['status'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                            </select>
                                            <button class="btn btn-small btn-primary" type="submit">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>