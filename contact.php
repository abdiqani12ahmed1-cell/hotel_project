<?php
// Section: Start the shared project session and database connection
require_once 'includes/session.php';
require_once 'config/db.php';

// Section: Initialize contact form state
$errors = [];
$messageSent = false;

// Section: Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Section: Collect submitted contact data
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Section: Validate submitted contact data
    if ($fullName === '' || mb_strlen($fullName) > 100) {
        $errors[] = 'Please enter your full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($subject === '' || mb_strlen($subject) > 180) {
        $errors[] = 'Please enter a message subject.';
    }

    if ($message === '' || mb_strlen($message) < 5) {
        $errors[] = 'Please write a message of at least 5 characters.';
    }

    // Section: Save the contact message
    if (empty($errors)) {
        $insertQuery = $pdo->prepare(
            'INSERT INTO contact_messages (user_id, full_name, email, subject, message)
             VALUES (:user_id, :full_name, :email, :subject, :message)'
        );
        $insertQuery->execute([
            'user_id' => $_SESSION['user_id'] ?? null,
            'full_name' => $fullName,
            'email' => $email,
            'subject' => $subject,
            'message' => $message
        ]);
        $messageSent = true;
    }
}

// Section: Set current page title and public path
$pageTitle = 'Contact Us | Ocean View Hotel';
$basePath = '';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Page hero -->
    <section class="inner-page-hero"><div class="container inner-page-hero-content"><span class="eyebrow">We are here to help</span><h1>Contact Us</h1><p>Have a question? Our friendly team is ready to assist you.</p></div></section>

    <!-- Section: Contact information and form -->
    <section class="section-padding">
        <div class="container contact-layout">
            <div class="contact-information">
                <span class="section-label">Get In Touch</span><h2>We would love to hear from you.</h2><p>Contact us for room information, booking support or any question about your stay at Ocean View Hotel.</p>
                <div class="contact-item"><div class="contact-icon"><i class="fa-solid fa-phone"></i></div><div><h3>Phone</h3><a href="tel:+252672185506">+252 67 2185506</a></div></div>
                <div class="contact-item"><div class="contact-icon"><i class="fa-regular fa-envelope"></i></div><div><h3>Email</h3><a href="mailto:info@oceanviewhotel.com">info@oceanviewhotel.com</a></div></div>
                <div class="contact-item"><div class="contact-icon"><i class="fa-solid fa-location-dot"></i></div><div><h3>Address</h3><span>Berbera, Somaliland</span></div></div>
                <div class="contact-item"><div class="contact-icon"><i class="fa-regular fa-clock"></i></div><div><h3>Opening Hours</h3><span>Available 24 hours, 7 days a week</span></div></div>
            </div>

            <!-- Section: Display contact form status -->
            <div class="contact-form-card"><h2>Send us a message</h2><p class="form-note">Your message will be received by the hotel team.</p><?php if ($messageSent): ?><div class="form-alert success-alert"><p>Your message was sent successfully. Our team will contact you soon.</p></div><?php endif; ?><?php if (!empty($errors)): ?><div class="form-alert error-alert"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error) ?></p><?php endforeach; ?></div><?php endif; ?>
                <!-- Form: Contact message -->
                <form action="contact.php" method="POST" class="contact-form" id="contactForm"><?= csrf_field() ?><div class="form-group"><label for="full_name">Full Name</label><input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? ($_SESSION['full_name'] ?? '')) ?>" placeholder="Enter your full name" required></div><div class="form-group"><label for="email">Email Address</label><input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? ($_SESSION['email'] ?? '')) ?>" placeholder="Enter your email address" required></div><div class="form-group"><label for="subject">Subject</label><input type="text" id="subject" name="subject" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" placeholder="What would you like to ask?" required></div><div class="form-group"><label for="message">Message</label><textarea id="message" name="message" rows="5" placeholder="Write your message here..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea></div><button type="submit" class="btn btn-primary">Send Message <i class="fa-solid fa-paper-plane"></i></button></form>
            </div>
        </div>
    </section>

    <!-- Section: Contact CTA -->
    <section class="booking-cta section-padding"><div class="container booking-cta-inner"><div><span class="section-label light-label">Need a room?</span><h2>Browse our comfortable rooms.</h2></div><a href="rooms.php" class="btn btn-gold btn-large">Explore Rooms <i class="fa-solid fa-bed"></i></a></div></section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
