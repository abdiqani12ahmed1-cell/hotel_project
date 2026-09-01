<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['customer']);

// Section: Load customer payment records
$paymentQuery = $pdo->prepare(
    'SELECT b.booking_code, b.total_amount, p.amount_paid, p.balance, p.payment_method, p.payment_status, p.payment_date
     FROM bookings b
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.user_id = :user_id
     ORDER BY p.payment_date DESC, b.created_at DESC'
);
$paymentQuery->execute(['user_id' => $_SESSION['user_id']]);
$payments = $paymentQuery->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Page metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-customer">
    <!-- Section: Customer payments page -->
    <main class="dashboard-page section-padding">
        <div class="container dashboard-shell">
            <div class="dashboard-topbar"><div><span class="section-label">Customer Area</span><h1>My Payments</h1></div><div class="dashboard-actions"><a href="dashboard.php" class="btn btn-outline">Dashboard</a><a href="../logout.php" class="btn btn-outline">Logout</a></div></div>
            <?php if (empty($payments)): ?><div class="empty-state"><i class="fa-solid fa-receipt"></i><h2>No payment records yet</h2><p>Payment information will appear here after staff records a payment.</p></div><?php else: ?><div class="booking-table-wrap"><table class="data-table"><thead><tr><th>Booking</th><th>Total</th><th>Paid</th><th>Balance</th><th>Method</th><th>Status</th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td><?= htmlspecialchars($payment['booking_code']) ?></td><td>$<?= number_format((float) $payment['total_amount'], 2) ?></td><td>$<?= number_format((float) ($payment['amount_paid'] ?? 0), 2) ?></td><td>$<?= number_format((float) ($payment['balance'] ?? $payment['total_amount']), 2) ?></td><td><?= htmlspecialchars($payment['payment_method'] ?? 'Not recorded') ?></td><td><span class="status-badge status-<?= strtolower(htmlspecialchars($payment['payment_status'] ?? 'pending')) ?>"><?= htmlspecialchars($payment['payment_status'] ?? 'Pending') ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        </div>
    </main>
    <script>
    // Waxay si degdeg ah u hubinaysaa theme-ka kaydsan marka boggu load-garoobo
    if (localStorage.getItem('hotel-theme') === 'dark') {
        document.documentElement.classList.add('dark-mode');
        document.body && document.body.classList.add('dark-mode');
    }
</script>
</body>
</html>
