<?php
// Section: Start the shared project session
require_once 'includes/session.php';

// Section: Include database connection
require_once 'config/db.php';

// Section: Initialize form state
$errors = [];
$oldData = [
    'full_name' => '',
    'email' => '',
    'phone' => ''
];

// Section: Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Section: Collect and normalize form data
    $oldData['full_name'] = trim($_POST['full_name'] ?? '');
    $oldData['email'] = strtolower(trim($_POST['email'] ?? ''));
    $oldData['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Section: Validate required fields
    if ($oldData['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }

    if (!filter_var($oldData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Section: Check whether the email already exists
    if (empty($errors)) {
        $emailQuery = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $emailQuery->execute(['email' => $oldData['email']]);

        if ($emailQuery->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    // Section: Create customer account
    if (empty($errors)) {
        // Section: Hash the password securely
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Section: Insert customer using a prepared statement
        $insertQuery = $pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password, role)
             VALUES (:full_name, :email, :phone, :password, :role)'
        );

        $insertQuery->execute([
            'full_name' => $oldData['full_name'],
            'email' => $oldData['email'],
            'phone' => $oldData['phone'],
            'password' => $hashedPassword,
            'link' => 'This email already has a password account. Please log in with your password.',
                        'role' => 'customer'
        ]);

        // Section: Redirect after successful registration
        header('Location: login.php?registered=1');
        exit;
    }
}

// Section: Set current page title
$pageTitle = 'Register | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Registration page -->
    <section class="auth-section section-padding">
        <div class="container auth-layout">
            <div class="auth-intro">
                <span class="section-label">Join Ocean View Hotel</span>
                <h1>Create your customer account.</h1>
                <p>Register once to make bookings and manage your reservations easily.</p>
                <div class="auth-benefit"><i class="fa-solid fa-calendar-check"></i><span>Book your preferred room online.</span></div>
                <div class="auth-benefit"><i class="fa-solid fa-clock-rotate-left"></i><span>View your booking history.</span></div>
                <div class="auth-benefit"><i class="fa-solid fa-shield-halved"></i><span>Keep your booking information organized.</span></div>
            </div>

            <div class="auth-card">
                <h2>Create Account</h2>
                <p class="form-note">Customer registration is free.</p>

                <!-- Section: Display validation errors -->
                <?php if (!empty($errors)): ?>
                    <div class="form-alert error-alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <!-- Section: Display Google sign-in errors -->
                <?php if (isset($_GET['google_error'])):
                    $googleErrorMessages = [
                        'role' => 'That Google account belongs to a staff or admin login. Please use the password form.',
                        'inactive' => 'This account has been deactivated. Please contact the hotel.',
                        'state' => 'Your Google sign-in session expired. Please try again.',
                        'cancelled' => 'Google sign-up was cancelled.',
                        'token' => 'Could not verify your Google account. Please try again.',
                        'profile' => 'Could not read your Google profile. Please try again.',
                        'not_configured' => 'Google Sign-Up is not configured yet. Please add your GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in the .env file.'
                    ];
                    $googleErrorKey = $_GET['google_error'];
                    $googleErrorText = $googleErrorMessages[$googleErrorKey] ?? 'Google sign-up failed. Please try again.';
                ?>
                    <div class="form-alert error-alert"><p><?= htmlspecialchars($googleErrorText) ?></p></div>
                <?php endif; ?>

                <!-- Action: Sign up with Google (creates a customer account instantly) -->
                <a href="google_login.php" class="btn btn-google btn-large"><i class="fa-brands fa-google"></i> Sign up with Google</a>
                <div class="auth-divider"><span>or register with email</span></div>

                <!-- Form: Customer registration -->
                <form action="register.php" method="POST" class="auth-form"><?= csrf_field() ?>
                    <!-- Field: Full name -->
                    <div class="form-group"><label for="full_name">Full Name</label><input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($oldData['full_name']) ?>" required></div>

                    <!-- Field: Email address -->
                    <div class="form-group"><label for="email">Email Address</label><input type="email" id="email" name="email" value="<?= htmlspecialchars($oldData['email']) ?>" required></div>

                    <!-- Field: Phone number -->
                    <div class="form-group"><label for="phone">Phone Number</label><input type="text" id="phone" name="phone" value="<?= htmlspecialchars($oldData['phone']) ?>"></div>

                    <!-- Field: Password -->
                    <div class="form-group"><label for="password">Password</label><input type="password" id="password" name="password" minlength="8" required><small class="field-hint">Use at least 8 characters.</small></div>

                    <!-- Field: Confirm password -->
                    <div class="form-group"><label for="confirm_password">Confirm Password</label><input type="password" id="confirm_password" name="confirm_password" minlength="8" required></div>

                    <!-- Action: Submit registration -->
                    <button type="submit" class="btn btn-primary btn-large">Create Account <i class="fa-solid fa-user-plus"></i></button>
                </form>

                <p class="auth-switch">Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
