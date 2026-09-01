<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin', 'staff']);

// Section: Handle room status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($roomId && in_array($status, ['Available', 'Occupied', 'Maintenance'], true)) {
        $updateQuery = $pdo->prepare('UPDATE rooms SET status = :status WHERE id = :room_id');
        $updateQuery->execute(['status' => $status, 'room_id' => $roomId]);
    }
}

// Section: Load rooms
$rooms = $pdo->query('SELECT id, room_number, room_type, price, capacity, status FROM rooms ORDER BY room_number')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Staff Rooms | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"></head>
<body class="role-staff"><main class="dashboard-page section-padding"><div class="container dashboard-shell"><div class="dashboard-topbar"><div><span class="section-label">Staff Area</span><h1>Room Status</h1></div><div class="dashboard-actions"><a href="dashboard.php" class="btn btn-outline">Dashboard</a><a href="../logout.php" class="btn btn-outline">Logout</a></div></div><div class="booking-table-wrap"><table class="data-table"><thead><tr><th>Number</th><th>Type</th><th>Capacity</th><th>Price</th><th>Status</th><th>Update</th></tr></thead><tbody><?php foreach ($rooms as $room): ?><tr><td><?= htmlspecialchars($room['room_number']) ?></td><td><?= htmlspecialchars($room['room_type']) ?></td><td><?= (int) $room['capacity'] ?></td><td>$<?= number_format((float) $room['price'], 2) ?></td><td><span class="status-badge status-<?= strtolower(htmlspecialchars($room['status'])) ?>"><?= htmlspecialchars($room['status']) ?></span></td><td><form action="rooms.php" method="POST" class="inline-form"><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>"><select name="status"><option>Available</option><option>Occupied</option><option>Maintenance</option></select><button class="btn btn-small btn-primary" type="submit">Save</button></form></td></tr><?php endforeach; ?></tbody></table></div></div></main></body></html>
<script>
    // Waxay si degdeg ah u hubinaysaa theme-ka kaydsan marka boggu load-garoobo
    if (localStorage.getItem('hotel-theme') === 'dark') {
        document.documentElement.classList.add('dark-mode');
        document.body && document.body.classList.add('dark-mode');
    }
</script>