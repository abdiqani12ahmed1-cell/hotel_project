<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Initialize room management state
$errors = [];
$message = '';

// Section: Handle room form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Section: Collect room data
    $roomNumber = trim($_POST['room_number'] ?? '');
    $roomType = $_POST['room_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);

    // Section: Validate room data
    if ($roomNumber === '' || !in_array($roomType, ['Standard', 'Deluxe', 'Executive'], true) || $price === false || $price < 0 || $capacity === false || $capacity < 1) {
        $errors[] = 'Please enter valid room details.';
    }

    // Section: Insert new room
    if (empty($errors)) {
        try {
            $insertQuery = $pdo->prepare('INSERT INTO rooms (room_number, room_type, description, price, capacity, image) VALUES (:room_number, :room_type, :description, :price, :capacity, :image)');
            $insertQuery->execute([
                'room_number' => $roomNumber,
                'room_type' => $roomType,
                'description' => $description,
                'price' => $price,
                'capacity' => $capacity,
                'image' => strtolower($roomType) . '-room.jpg'
            ]);
            $message = 'Room added successfully.';
        } catch (PDOException $exception) {
            $errors[] = 'Room number already exists or could not be saved.';
        }
    }
}

// Section: Load rooms
$rooms = $pdo->query('SELECT id, room_number, room_type, price, capacity, status FROM rooms ORDER BY room_number')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Manage Rooms | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="role-admin"><main class="dashboard-page section-padding"><div class="container dashboard-shell"><div class="dashboard-topbar"><div><span class="section-label">Admin Area</span><h1>Manage Rooms</h1></div><div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="dashboard.php" class="btn btn-outline">Dashboard</a><a href="../logout.php" class="btn btn-outline">Logout</a></div></div>
<div class="management-grid"><div class="auth-card"><h2>Add Room</h2><?php if ($message !== ''): ?><div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div><?php endif; ?><?php if (!empty($errors)): ?><div class="form-alert error-alert"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?></div><?php endif; ?><form action="manage_rooms.php" method="POST" class="auth-form"><div class="form-group"><label for="room_number">Room Number</label><input type="text" name="room_number" id="room_number" required></div><div class="form-group"><label for="room_type">Room Type</label><select name="room_type" id="room_type" required><option value="">Select type</option><option>Standard</option><option>Deluxe</option><option>Executive</option></select></div><div class="form-group"><label for="price">Price per Night</label><input type="number" name="price" id="price" min="0" step="0.01" required></div><div class="form-group"><label for="capacity">Capacity</label><input type="number" name="capacity" id="capacity" min="1" max="10" required></div><div class="form-group"><label for="description">Description</label><textarea name="description" id="description" rows="3"></textarea></div><button type="submit" class="btn btn-primary">Add Room <i class="fa-solid fa-plus"></i></button></form></div>
<div class="booking-table-wrap"><h2 class="table-title">Room List</h2><table class="data-table"><thead><tr><th>Number</th><th>Type</th><th>Price</th><th>Capacity</th><th>Status</th></tr></thead><tbody><?php foreach ($rooms as $room): ?><tr><td><?= htmlspecialchars($room['room_number']) ?></td><td><?= htmlspecialchars($room['room_type']) ?></td><td>$<?= number_format((float) $room['price'], 2) ?></td><td><?= (int) $room['capacity'] ?></td><td><span class="status-badge status-<?= strtolower(htmlspecialchars($room['status'])) ?>"><?= htmlspecialchars($room['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div></div></div></main>
<script src="../assets/js/script.js"></script>
</body></html>