<?php
// Section: Include authentication, role checks, database, and booking helper
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
require_once '../includes/booking_helper.php';
requireRole(['admin', 'staff']);

$activePage = 'rooms';

$message = '';
$errors = [];

// Section: Handle room status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($roomId && in_array($status, ['Available', 'Occupied', 'Maintenance'], true)) {
        $updateQuery = $pdo->prepare('UPDATE rooms SET status = :status WHERE id = :room_id');
        $updateQuery->execute(['status' => $status, 'room_id' => $roomId]);
        $message = "Room status successfully updated to {$status}.";
    } else {
        $errors[] = 'Invalid room status selected.';
    }
}

// Section: Synchronize room statuses
syncRoomStatuses($pdo);

// Section: Load rooms with active guest occupancy details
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
    <title>Staff Room Status | Ocean View Hotel</title>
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
                        <h1>Rooms &amp; Status</h1>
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

                <div class="booking-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Room Number</th>
                                <th>Room Type</th>
                                <th>Capacity</th>
                                <th>Price / Night</th>
                                <th>Occupancy &amp; Guest Status</th>
                                <th>Room Status</th>
                                <th>Update Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td><strong>Room <?= htmlspecialchars($room['room_number']) ?></strong></td>
                                    <td><?= htmlspecialchars($room['room_type']) ?></td>
                                    <td><?= (int) $room['capacity'] ?> Guests</td>
                                    <td>$<?= number_format((float) $room['price'], 2) ?></td>
                                    <td>
                                        <?php if ($room['status'] === 'Occupied' && !empty($room['guest_name'])): ?>
                                            <strong><i class="fa-solid fa-user"></i> <?= htmlspecialchars($room['guest_name']) ?></strong><br>
                                            <small><i class="fa-solid fa-calendar-days"></i> Stays until <?= htmlspecialchars($room['check_out']) ?></small>
                                        <?php elseif ($room['status'] === 'Available'): ?>
                                            <span style="color: var(--success); font-weight: 600;"><i class="fa-solid fa-check"></i> Room is Empty &amp; Clean</span>
                                        <?php else: ?>
                                            <span class="muted-text">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($room['status'] === 'Available'): ?>
                                            <span class="status-badge status-available"><i class="fa-solid fa-door-open"></i> Empty (Available)</span>
                                        <?php elseif ($room['status'] === 'Occupied'): ?>
                                            <span class="status-badge status-occupied"><i class="fa-solid fa-user"></i> Occupied</span>
                                        <?php else: ?>
                                            <span class="status-badge status-maintenance"><i class="fa-solid fa-wrench"></i> Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="rooms.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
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

            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>