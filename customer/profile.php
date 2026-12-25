<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['customer']);

$activePage = 'profile';

// Section: Initialize profile state
$errors = [];
$message = '';

// Section: Load current customer profile
$profileQuery = $pdo->prepare('SELECT id, full_name, email, phone FROM users WHERE id = :user_id LIMIT 1');
$profileQuery->execute(['user_id' => $_SESSION['user_id']]);
$profile = $profileQuery->fetch();

// Section: Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Section: Collect profile data
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');

    // Section: Validate profile data
    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Section: Check email ownership
    if (empty($errors)) {
        $emailQuery = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :user_id LIMIT 1');
        $emailQuery->execute(['email' => $email, 'user_id' => $_SESSION['user_id']]);

        if ($emailQuery->fetch()) {
            $errors[] = 'That email address is already in use.';
        }
    }

    // Section: Update customer profile
    if (empty($errors)) {
        $updateQuery = $pdo->prepare('UPDATE users SET full_name = :full_name, email = :email, phone = :phone WHERE id = :user_id');
        $updateQuery->execute([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'user_id' => $_SESSION['user_id']
        ]);

        $_SESSION['full_name'] = $fullName;
        $_SESSION['email'] = $email;
        $profile['full_name'] = $fullName;
        $profile['email'] = $email;
        $profile['phone'] = $phone;
        $message = 'Profile updated successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Section: Page metadata -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Ocean View Hotel</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="role-customer">
    <div class="dashboard-layout">
        <?php require_once '../includes/sidebar.php'; ?>
        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button>
                    <div class="dashboard-title-wrap">
                        <span class="section-label">Guest Portal</span>
                        <h1>My Profile</h1>
                    </div>
                </div>
                <div class="dashboard-actions">
                    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button>
                    <a href="../logout.php" class="btn btn-outline">Logout <i class="fa-solid fa-right-from-bracket"></i></a>
                </div>
            </header>
            <main class="dashboard-content">
                <!-- Section: Customer profile page -->
                <div class="auth-card profile-card"><h2>Personal Information</h2><p class="form-note">Keep your contact information up to date.</p><?php if ($message !== ''): ?><div class="form-alert success-alert"><p><?= htmlspecialchars($message) ?></p></div><?php endif; ?><?php if (!empty($errors)): ?><div class="form-alert error-alert"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?></div><?php endif; ?><form action="profile.php" method="POST" class="auth-form"><?= csrf_field() ?><div class="form-group"><label for="full_name">Full Name</label><input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required></div><div class="form-group"><label for="email">Email Address</label><input type="email" id="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required></div><div class="form-group"><label for="phone">Phone Number</label><input type="text" id="phone" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>"></div><button type="submit" class="btn btn-primary">Save Changes <i class="fa-solid fa-floppy-disk"></i></button></form></div>
            </main>
        </div>
    </div>
    <script src="../assets/js/script.js"></script>
</body>
</html>
