<?php
// Section: Start the shared project session
require_once 'includes/session.php';

// Section: Include database connection and security helper
require_once 'config/db.php';
require_once 'includes/security_helper.php';

// Section: Initialize login state
$errors = [];
$email = strtolower(trim($_POST['email'] ?? ''));
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Section: Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Section: Collect login credentials
    $password = $_POST['password'] ?? '';

    // Section: Validate required fields
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    // Section: Check 3-minute lockout status for this IP & email
    if (empty($errors)) {
        $lockoutStatus = checkLoginLockout($pdo, $clientIp, $email);
        if ($lockoutStatus['is_locked']) {
            $mins = $lockoutStatus['remaining_minutes'];
            $secs = $lockoutStatus['remaining_seconds'];
            $errors[] = "Too many failed login attempts (3/3). This account has been timed out for 3 minutes for security. Please try again in {$mins} minute(s) ({$secs}s).";
        }
    }

    // Section: Find user account and verify credentials
    if (empty($errors)) {
        $userQuery = $pdo->prepare(
            'SELECT id, full_name, email, password, role, status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $userQuery->execute(['email' => $email]);
        $user = $userQuery->fetch();

        // Check status before password verification so inactive accounts are not treated as wrong-password attempts
        if (!$user) {
            $roleAttempted = 'staff';
            $attemptResult = recordFailedAttempt($pdo, $clientIp, $email, $roleAttempted);

            if ($attemptResult['is_locked']) {
                $errors[] = "Too many failed login attempts (3/3). This account has been timed out for 3 minutes. The administrator has been notified.";
            } else {
                $remaining = $attemptResult['remaining_attempts'];
                $errors[] = "Email or password is incorrect. ({$remaining} " . ($remaining === 1 ? 'attempt' : 'attempts') . " remaining before a 3-minute lockout).";
            }
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'This account has been deactivated. Please contact the hotel administrator.';
        } elseif (!password_verify($password, $user['password'])) {
            $roleAttempted = $user['role'] ?? 'staff';
            $attemptResult = recordFailedAttempt($pdo, $clientIp, $email, $roleAttempted);

            if ($attemptResult['is_locked']) {
                $errors[] = "Too many failed login attempts (3/3). This account has been timed out for 3 minutes. The administrator has been notified.";
            } else {
                $remaining = $attemptResult['remaining_attempts'];
                $errors[] = "Email or password is incorrect. ({$remaining} " . ($remaining === 1 ? 'attempt' : 'attempts') . " remaining before a 3-minute lockout).";
            }
        } else {
            // Section: Successful login - clear failed attempts
            clearLoginAttempts($pdo, $clientIp, $email);

            // Section: Prevent session fixation
            session_regenerate_id(true);

            // Section: Store authenticated user data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Section: Redirect user based on role
            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role'] === 'staff') {
                header('Location: staff/dashboard.php');
            } else {
                header('Location: customer/dashboard.php');
            }
            exit;
        }
    }
}

// Section: Set current page title
$pageTitle = 'Login | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Login page -->
    <section class="auth-section section-padding">
        <div class="container auth-layout login-layout">
            <div class="auth-intro">
                <span class="section-label">Welcome Back</span>
                <h1>Login to manage your stay.</h1>
                <p>Customers can manage bookings, while hotel staff can manage rooms and reservations.</p>
                <div class="auth-benefit"><i class="fa-solid fa-lock"></i><span>Your password is stored securely.</span></div>
                <div class="auth-benefit"><i class="fa-solid fa-shield-halved"></i><span>Account lockout protection active (3 attempts / 3 min timeout).</span></div>
                <div class="auth-benefit"><i class="fa-solid fa-user-shield"></i><span>Each role has its own protected area.</span></div>
            </div>

            <div class="auth-card">
                <h2>Account Login</h2>
                <p class="form-note">Enter your account details to continue.</p>

                <!-- Section: Display registration success message -->
                <?php if (isset($_GET['registered'])): ?>
                    <div class="form-alert success-alert"><p>Registration successful. You can now login.</p></div>
                <?php endif; ?>

                <!-- Section: Display Google sign-in errors -->
                <?php if (isset($_GET['google_error'])):
                    $googleErrorMessages = [
                        'link' => 'This email already has a password account. Please log in with your password.',
                        'role' => 'That Google account belongs to a staff or admin login. Please use the password form below.',
                        'inactive' => 'This account has been deactivated. Please contact the hotel.',
                        'state' => 'Your Google sign-in session expired. Please try again.',
                        'cancelled' => 'Google sign-in was cancelled.',
                        'token' => 'Could not verify your Google account. Please try again.',
                        'profile' => 'Could not read your Google profile. Please try again.',
                        'not_configured' => 'Google Sign-In is not configured yet. Please add your GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in the .env file.'
                    ];
                    $googleErrorKey = $_GET['google_error'];
                    $googleErrorText = $googleErrorMessages[$googleErrorKey] ?? 'Google sign-in failed. Please try again.';
                ?>
                    <div class="form-alert error-alert"><p><?= htmlspecialchars($googleErrorText) ?></p></div>
                <?php endif; ?>

                <!-- Action: Google sign-in (customers only) -->
                <a href="google_login.php" class="btn btn-google btn-large"><i class="fa-brands fa-google"></i> Continue with Google</a>
                <div class="auth-divider"><span>or login with email</span></div>

                <!-- Section: Display login errors -->
                <?php if (!empty($errors)): ?>
                    <div class="form-alert error-alert">
                        <?php foreach ($errors as $error): ?>
                            <p><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Form: User login -->
                <form action="login.php" method="POST" class="auth-form"><?= csrf_field() ?>
                    <!-- Field: Email address -->
                    <div class="form-group"><label for="email">Email Address</label><input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required autocomplete="email"></div>

                    <!-- Field: Password -->
                    <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" required autocomplete="current-password"><small class="field-hint">Forgot your password? Ask your administrator to reset it for you.</small></div>

                    <!-- Action: Submit login -->
                    <button type="submit" class="btn btn-primary btn-large">Login <i class="fa-solid fa-arrow-right-to-bracket"></i></button>
                </form>

                <p class="auth-switch">Do not have an account? <a href="register.php">Register as customer</a></p>
            </div>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>