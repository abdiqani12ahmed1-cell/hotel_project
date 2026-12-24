<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin', 'staff']);

// Section: Work out where "Dashboard" should send this user back to
$dashboardLink = $_SESSION['role'] === 'staff' ? '../staff/dashboard.php' : 'dashboard.php';
$bodyRoleClass = $_SESSION['role'] === 'staff' ? 'role-staff' : 'role-admin';
$areaLabel = $_SESSION['role'] === 'staff' ? 'Staff Area' : 'Admin Area';

// Section: Handle message status update (mark as Read / Replied)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageId = filter_input(INPUT_POST, 'message_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($messageId && in_array($status, ['New', 'Read', 'Replied'], true)) {
        $updateQuery = $pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id');
        $updateQuery->execute(['status' => $status, 'id' => $messageId]);
    }
}

// Section: Load contact messages (newest first)
$messages = $pdo->query('SELECT id, full_name, email, subject, message, status, created_at FROM contact_messages ORDER BY created_at DESC')->fetchAll();
$newCount = 0;
foreach ($messages as $item) {
    if ($item['status'] === 'New') {
        $newCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="<?= htmlspecialchars($bodyRoleClass) ?>">
    <div class="dashboard-layout">
        <?php require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="dashboard-title-wrap">
                    <span class="section-label"><?= htmlspecialchars($areaLabel) ?></span>
                    <h1>
                        Contact Messages
                        <?php if ($newCount > 0): ?>
                            <span class="heading-badge" style="background: var(--gold-dark);" title="<?= $newCount ?> unread messages">
                                <i class="fa-solid fa-envelope"></i> <?= $newCount ?> New
                            </span>
                        <?php endif; ?>
                    </h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme">
                        <i class="fa-solid fa-moon"></i>
                    </button>
                    <a href="<?= htmlspecialchars($dashboardLink) ?>" class="btn btn-outline"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>

            <main class="dashboard-content">

            <?php if (empty($messages)): ?>
                <div class="empty-state">
                    <i class="fa-regular fa-envelope-open"></i>
                    <h2>No messages yet</h2>
                    <p>Messages sent through the Contact Us page will show up here.</p>
                </div>
            <?php else: ?>
                <div class="booking-table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>From</th>
                                <th>Subject &amp; Message</th>
                                <th>Received</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $item):
                                $replySubject = 'Re: ' . $item['subject'];
                                $replyBody = "Hi " . $item['full_name'] . ",\n\n"
                                    . "Thank you for contacting Ocean View Hotel.\n\n"
                                    . "Regarding your message:\n\"" . $item['message'] . "\"\n\n";
                                $mailtoLink = 'mailto:' . rawurlencode($item['email'])
                                    . '?subject=' . rawurlencode($replySubject)
                                    . '&body=' . rawurlencode($replyBody);
                            ?>
                                <tr <?= $item['status'] === 'New' ? 'style="background: rgba(201, 154, 74, 0.05); font-weight: 500;"' : '' ?>>
                                    <td>
                                        <strong><?= htmlspecialchars($item['full_name']) ?></strong><br>
                                        <a href="mailto:<?= htmlspecialchars($item['email']) ?>" style="font-size: 0.84rem; color: var(--gold-dark);">
                                            <i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($item['email']) ?>
                                        </a>
                                    </td>
                                    <td style="max-width: 420px;">
                                        <strong style="font-size: 0.95rem; color: var(--navy); display: block; margin-bottom: 4px;">
                                            <?= htmlspecialchars($item['subject']) ?>
                                        </strong>
                                        <div style="font-size: 0.88rem; line-height: 1.45; color: var(--dark-text);">
                                            <?= nl2br(htmlspecialchars($item['message'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <small style="font-size: 0.8rem;"><?= htmlspecialchars(date('Y-m-d H:i', strtotime($item['created_at']))) ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower(htmlspecialchars($item['status'])) ?>">
                                            <?= htmlspecialchars($item['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons-wrap">
                                            <a href="<?= $mailtoLink ?>" class="btn btn-small btn-primary" title="Opens email client with pre-filled reply">
                                                <i class="fa-solid fa-reply"></i> Reply
                                            </a>
                                            <form action="messages.php" method="POST" class="inline-form" style="margin: 0;"><?= csrf_field() ?>
                                                <input type="hidden" name="message_id" value="<?= (int) $item['id'] ?>">
                                                <select name="status">
                                                    <option value="New" <?= $item['status'] === 'New' ? 'selected' : '' ?>>New</option>
                                                    <option value="Read" <?= $item['status'] === 'Read' ? 'selected' : '' ?>>Read</option>
                                                    <option value="Replied" <?= $item['status'] === 'Replied' ? 'selected' : '' ?>>Replied</option>
                                                </select>
                                                <button class="btn btn-small btn-outline" type="submit">Save</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="form-note" style="margin-top: 15px;">"Reply" opens your mail application with the guest's address, subject, and quote ready to send.</p>
            <?php endif; ?>
            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>