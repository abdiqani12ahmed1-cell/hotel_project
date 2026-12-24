<?php
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin', 'staff']);

$activePage = 'payments';

$errors = [];
$message = '';

function loadBookingOptions(PDO $pdo): array {
    return $pdo->query(
        "SELECT b.id, b.booking_code, b.total_amount, u.full_name,
                COALESCE(SUM(p.amount_paid), 0) AS total_paid,
                COALESCE((SELECT SUM(e.amount) FROM booking_extras e WHERE e.booking_id = b.id), 0) AS extras_total
         FROM bookings b
         INNER JOIN users u ON u.id = b.user_id
         LEFT JOIN payments p ON p.booking_id = b.id
         WHERE b.status IN ('Pending', 'Confirmed', 'Completed')
         GROUP BY b.id, b.booking_code, b.total_amount, u.full_name
         ORDER BY b.created_at DESC"
    )->fetchAll();
}

$bookingOptions = loadBookingOptions($pdo);

// Handle add extra service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_extra') {
    $extraBookingId = filter_input(INPUT_POST, 'extra_booking_id', FILTER_VALIDATE_INT);
    $extraDesc      = trim($_POST['extra_description'] ?? '');
    $extraAmount    = filter_input(INPUT_POST, 'extra_amount', FILTER_VALIDATE_FLOAT);
    if (!$extraBookingId) {
        $errors[] = 'Please select a booking.';
    } elseif ($extraDesc === '') {
        $errors[] = 'Please enter a service description.';
    } elseif ($extraAmount === false || $extraAmount <= 0) {
        $errors[] = 'Please enter a valid amount greater than $0.00.';
    } else {
        $pdo->prepare('INSERT INTO booking_extras (booking_id, description, amount, added_by) VALUES (:bid, :desc, :amt, :uid)')
            ->execute(['bid' => $extraBookingId, 'desc' => $extraDesc, 'amt' => $extraAmount, 'uid' => $_SESSION['user_id']]);
        $message = 'Extra service "' . htmlspecialchars($extraDesc) . '" ($' . number_format($extraAmount, 2) . ') added.';
        $bookingOptions = loadBookingOptions($pdo);
    }
}

// Handle delete extra
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_extra' && $_SESSION['role'] !== 'admin') {
    $errors[] = 'Only an admin can remove an extra charge.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_extra') {
    $delId = filter_input(INPUT_POST, 'extra_id', FILTER_VALIDATE_INT);
    if ($delId) {
        $pdo->prepare('DELETE FROM booking_extras WHERE id = :id')->execute(['id' => $delId]);
        $message = 'Extra service charge removed.';
        $bookingOptions = loadBookingOptions($pdo);
    }
}

// Handle record payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'record_payment') {
    $bookingId     = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $amountPaid    = filter_input(INPUT_POST, 'amount_paid', FILTER_VALIDATE_FLOAT);
    $paymentMethod = $_POST['payment_method'] ?? 'Cash';
    if (!$bookingId) {
        $errors[] = 'Please select a booking.';
    } elseif ($amountPaid === false || $amountPaid <= 0) {
        $errors[] = 'Please enter a valid payment amount greater than $0.00.';
    } elseif (!in_array($paymentMethod, ['Cash', 'Card', 'Mobile Money'], true)) {
        $errors[] = 'Please choose a valid payment method.';
    }
    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT b.id, b.booking_code, b.total_amount, COALESCE(SUM(p.amount_paid),0) AS total_paid, COALESCE((SELECT SUM(e.amount) FROM booking_extras e WHERE e.booking_id=b.id),0) AS extras_total FROM bookings b LEFT JOIN payments p ON p.booking_id=b.id WHERE b.id=:bid GROUP BY b.id, b.booking_code, b.total_amount LIMIT 1');
        $chk->execute(['bid' => $bookingId]);
        $bk = $chk->fetch();
        if (!$bk) {
            $errors[] = 'Booking not found.';
        } else {
            $grand     = (float)$bk['total_amount'] + (float)$bk['extras_total'];
            $prevPaid  = (float)$bk['total_paid'];
            $remaining = max(0, $grand - $prevPaid);
            if ($remaining <= 0) {
                $errors[] = 'Booking ' . htmlspecialchars($bk['booking_code']) . ' is already fully paid.';
            } elseif ($amountPaid > $remaining) {
                $errors[] = 'Amount ($' . number_format($amountPaid,2) . ') exceeds remaining balance ($' . number_format($remaining,2) . ').';
            } else {
                $newBal  = max(0, $remaining - $amountPaid);
                $pstatus = ($newBal <= 0) ? 'Paid' : 'Partial';
                $pdo->prepare('INSERT INTO payments (booking_id, amount_paid, balance, payment_method, payment_status) VALUES (:bid, :amt, :bal, :meth, :stat)')
                    ->execute(['bid' => $bookingId, 'amt' => $amountPaid, 'bal' => $newBal, 'meth' => $paymentMethod, 'stat' => $pstatus]);
                $message = 'Payment of $' . number_format($amountPaid,2) . ' recorded. Balance: $' . number_format($newBal,2);
                $bookingOptions = loadBookingOptions($pdo);
            }
        }
    }
}

$allBookings = $pdo->query("SELECT b.id, b.booking_code, b.check_in, b.check_out, b.total_amount, b.status, u.full_name, r.room_type, r.room_number, COALESCE((SELECT SUM(e.amount) FROM booking_extras e WHERE e.booking_id=b.id),0) AS extras_total, COALESCE(SUM(p.amount_paid),0) AS total_paid FROM bookings b INNER JOIN users u ON u.id=b.user_id INNER JOIN rooms r ON r.id=b.room_id LEFT JOIN payments p ON p.booking_id=b.id WHERE b.status IN ('Pending','Confirmed','Completed') GROUP BY b.id,b.booking_code,b.check_in,b.check_out,b.total_amount,b.status,u.full_name,r.room_type,r.room_number ORDER BY b.created_at DESC")->fetchAll();
$payments    = $pdo->query("SELECT p.id,p.amount_paid,p.balance,p.payment_method,p.payment_status,p.payment_date,b.booking_code,u.full_name FROM payments p INNER JOIN bookings b ON b.id=p.booking_id INNER JOIN users u ON u.id=b.user_id ORDER BY p.payment_date DESC")->fetchAll();
$allExtras   = $pdo->query("SELECT e.id,e.description,e.amount,e.added_at,b.booking_code,u.full_name FROM booking_extras e INNER JOIN bookings b ON b.id=e.booking_id INNER JOIN users u ON u.id=b.user_id ORDER BY e.added_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payments | Ocean View Hotel</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
.billing-breakdown{background:var(--card-bg,#f3f4f6);border:1px solid var(--border,#e5e7eb);border-radius:10px;padding:1rem 1.25rem;margin:1rem 0}
.billing-breakdown table{width:100%;border-collapse:collapse;font-size:.93rem}
.billing-breakdown td{padding:.3rem .5rem}
.billing-breakdown td:last-child{text-align:right;font-weight:600}
.billing-total-row td{border-top:2px solid var(--border,#e5e7eb);padding-top:.6rem;font-weight:700;font-size:1rem;color:var(--gold,#c99a4a)}
.billing-paid-row td{color:#16a34a}
.billing-due-row td{color:#dc2626;font-size:1.05rem}
.extra-badge{display:inline-block;background:rgba(201,154,74,.12);color:var(--gold,#c99a4a);border:1px solid rgba(201,154,74,.3);border-radius:5px;padding:.1rem .5rem;font-size:.8rem;font-weight:600}
.del-btn{background:none;border:none;color:#dc2626;cursor:pointer;padding:0 .25rem;font-size:.85rem}
.del-btn:hover{color:#991b1b}
.section-div{border:none;border-top:1px solid var(--border,#e5e7eb);margin:1.5rem 0}
body.dark-mode .billing-breakdown{background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.08)}
</style>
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
                        <h1>Payments</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>
            <main class="dashboard-content">

<?php if ($message !== ''): ?><div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div><?php endif; ?>
<?php if (!empty($errors)): ?><div class="form-alert error-alert"><?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?></div><?php endif; ?>

<h2 style="font-size:1.15rem;font-weight:700;margin-bottom:.75rem;"><i class="fa-solid fa-file-invoice-dollar" style="color:var(--gold,#c99a4a);margin-right:.5rem;"></i>Billing Overview</h2>
<div class="booking-table-wrap" style="margin-bottom:2rem;">
<table class="data-table"><thead><tr><th>Booking</th><th>Customer</th><th>Room</th><th>Room Cost</th><th>Extras</th><th>Grand Total</th><th>Paid</th><th>Balance Due</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($allBookings as $bk):
    $rc=$bk['total_amount'];$es=$bk['extras_total'];$gt=$rc+$es;$pd=$bk['total_paid'];$du=max(0,$gt-$pd);
?>
<tr>
  <td><strong><?= htmlspecialchars($bk['booking_code']) ?></strong></td>
  <td><?= htmlspecialchars($bk['full_name']) ?></td>
  <td><?= htmlspecialchars($bk['room_type']) ?> (<?= htmlspecialchars($bk['room_number']) ?>)</td>
  <td>$<?= number_format($rc,2) ?></td>
  <td><?= $es>0?'<span class="extra-badge">+$'.number_format($es,2).'</span>':'<span style="opacity:.4">—</span>' ?></td>
  <td><strong>$<?= number_format($gt,2) ?></strong></td>
  <td style="color:#16a34a;">$<?= number_format($pd,2) ?></td>
  <td style="color:<?= $du>0?'#dc2626':'#16a34a' ?>;font-weight:700;">$<?= number_format($du,2) ?></td>
  <td><span class="status-badge status-<?= strtolower($bk['status']) ?>"><?= htmlspecialchars($bk['status']) ?></span></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>

<div class="management-grid">
<div class="auth-card">

  <h2><i class="fa-solid fa-concierge-bell" style="color:var(--gold,#c99a4a);margin-right:.5rem;font-size:1rem;"></i>Add Extra Service</h2>
  <p class="form-note">Add charges like room service, laundry, meals, or transport to a booking.</p>
  <form action="payments.php" method="POST" class="auth-form"><?= csrf_field() ?>
    <input type="hidden" name="action" value="add_extra">
    <div class="form-group"><label for="extra_booking_id">Booking</label>
    <select name="extra_booking_id" id="extra_booking_id" required>
      <option value="">Select booking</option>
      <?php foreach ($bookingOptions as $opt): $ot=(float)$opt['total_amount']+(float)$opt['extras_total']; ?>
      <option value="<?= (int)$opt['id'] ?>"><?= htmlspecialchars($opt['booking_code']) ?> &mdash; <?= htmlspecialchars($opt['full_name']) ?> (Total: $<?= number_format($ot,2) ?>)</option>
      <?php endforeach; ?>
    </select></div>
    <div class="form-group"><label for="extra_description">Service Description</label>
    <input type="text" name="extra_description" id="extra_description" placeholder="e.g. Room Service, Laundry, Breakfast" required maxlength="200"></div>
    <div class="form-group"><label for="extra_amount">Service Amount ($)</label>
    <input type="number" name="extra_amount" id="extra_amount" min="0.01" step="0.01" placeholder="0.00" required></div>
    <button type="submit" class="btn btn-outline">Add Service Charge <i class="fa-solid fa-plus"></i></button>
  </form>

  <hr class="section-div">

  <h2><i class="fa-solid fa-money-bill-wave" style="color:var(--gold,#c99a4a);margin-right:.5rem;font-size:1rem;"></i>Record Payment</h2>
  <form action="payments.php" method="POST" class="auth-form"><?= csrf_field() ?>
    <input type="hidden" name="action" value="record_payment">
    <div class="form-group"><label for="booking_id">Booking</label>
    <select name="booking_id" id="booking_id" required>
      <option value="">Select booking</option>
      <?php foreach ($bookingOptions as $opt):
        $or=(float)$opt['total_amount'];$oe=(float)$opt['extras_total'];$ot=$or+$oe;$op=(float)$opt['total_paid'];$oR=max(0,$ot-$op);$ofp=($oR<=0&&$op>0);
      ?>
      <option value="<?= (int)$opt['id'] ?>" data-room="<?= number_format($or,2,'.','')  ?>" data-extras="<?= number_format($oe,2,'.','') ?>" data-total="<?= number_format($ot,2,'.','') ?>" data-paid="<?= number_format($op,2,'.','') ?>" data-remaining="<?= number_format($oR,2,'.','') ?>" <?= $ofp?'disabled':'' ?>>
        <?= htmlspecialchars($opt['booking_code']) ?> &mdash; <?= htmlspecialchars($opt['full_name']) ?>
        <?php if($ofp):?>(Fully Paid)<?php elseif($op>0):?>(Due: $<?= number_format($oR,2)?>)<?php else:?>(Total: $<?= number_format($ot,2)?>)<?php endif;?>
      </option>
      <?php endforeach; ?>
    </select></div>

    <div class="billing-breakdown" id="billingBreakdown" style="display:none;">
      <table>
        <tr><td><i class="fa-solid fa-bed" style="color:var(--gold,#c99a4a);margin-right:.4rem;"></i>Room Charges</td><td id="bb_room">$0.00</td></tr>
        <tr><td><i class="fa-solid fa-concierge-bell" style="color:var(--gold,#c99a4a);margin-right:.4rem;"></i>Extra Services</td><td id="bb_extras">$0.00</td></tr>
        <tr class="billing-total-row"><td>Grand Total</td><td id="bb_total">$0.00</td></tr>
        <tr class="billing-paid-row"><td>Already Paid</td><td id="bb_paid">$0.00</td></tr>
        <tr class="billing-due-row"><td><strong>Balance Due</strong></td><td><strong id="bb_due">$0.00</strong></td></tr>
      </table>
    </div>

    <div class="form-group" style="margin-top:1rem;"><label for="amount_paid">Amount Paid ($)</label>
    <input type="number" name="amount_paid" id="amount_paid" min="0.01" step="0.01" placeholder="0.00" required></div>
    <div class="form-group"><label for="payment_method">Payment Method</label>
    <select name="payment_method" id="payment_method"><option>Cash</option><option>Card</option><option>Mobile Money</option></select></div>
    <button type="submit" class="btn btn-primary">Save Payment <i class="fa-solid fa-money-bill-wave"></i></button>
  </form>
</div>

<div class="booking-table-wrap">
  <h2 class="table-title">Payment History</h2>
  <table class="data-table"><thead><tr><th>Booking</th><th>Customer</th><th>Paid</th><th>Balance</th><th>Method</th><th>Status</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($payments as $p): ?>
  <tr><td><?= htmlspecialchars($p['booking_code']) ?></td><td><?= htmlspecialchars($p['full_name']) ?></td>
  <td>$<?= number_format((float)$p['amount_paid'],2) ?></td><td>$<?= number_format((float)$p['balance'],2) ?></td>
  <td><?= htmlspecialchars($p['payment_method']) ?></td>
  <td><span class="status-badge status-<?= strtolower($p['payment_status']) ?>"><?= htmlspecialchars($p['payment_status']) ?></span></td>
  <td><?= date('M j, Y',strtotime($p['payment_date'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>

  <h2 class="table-title" style="margin-top:2rem;">Extra Services</h2>
  <?php if(empty($allExtras)): ?>
  <p style="color:var(--muted-text,#9ca3af);padding:1rem 0;">No extra services recorded yet.</p>
  <?php else: ?>
  <table class="data-table"><thead><tr><th>Booking</th><th>Customer</th><th>Service</th><th>Amount</th><th>Date</th><th>Remove</th></tr></thead>
  <tbody>
  <?php foreach($allExtras as $ex): ?>
  <tr><td><?= htmlspecialchars($ex['booking_code']) ?></td><td><?= htmlspecialchars($ex['full_name']) ?></td>
  <td><?= htmlspecialchars($ex['description']) ?></td>
  <td><span class="extra-badge">$<?= number_format((float)$ex['amount'],2) ?></span></td>
  <td><?= date('M j, Y',strtotime($ex['added_at'])) ?></td>
  <td><?php if ($_SESSION['role'] === 'admin'): ?><form action="payments.php" method="POST" onsubmit="return confirm('Remove this extra charge?');" style="display:inline;"><?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_extra">
    <input type="hidden" name="extra_id" value="<?= (int)$ex['id'] ?>">
    <button type="submit" class="del-btn" title="Remove"><i class="fa-solid fa-trash"></i></button>
  </form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</div>
</div>

            </main>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
    const sel=document.getElementById('booking_id'),amt=document.getElementById('amount_paid'),bd=document.getElementById('billingBreakdown');
    const fmt=v=>'$'+Number(v).toFixed(2);
    function upd(){
        const o=sel.options[sel.selectedIndex];
        if(!o||!o.value){bd.style.display='none';amt.value='';return;}
        const rm=parseFloat(o.dataset.room)||0,ex=parseFloat(o.dataset.extras)||0,tot=parseFloat(o.dataset.total)||0,pd=parseFloat(o.dataset.paid)||0,re=parseFloat(o.dataset.remaining)||0;
        document.getElementById('bb_room').textContent=fmt(rm);
        document.getElementById('bb_extras').textContent=fmt(ex);
        document.getElementById('bb_total').textContent=fmt(tot);
        document.getElementById('bb_paid').textContent=fmt(pd);
        document.getElementById('bb_due').textContent=fmt(re);
        amt.value=re>0?re.toFixed(2):'';
        amt.max=re>0?re.toFixed(2):'';
        bd.style.display='block';
    }
    if(sel) sel.addEventListener('change',upd);
});
</script>
    <script src="../assets/js/script.js"></script>
</body></html>