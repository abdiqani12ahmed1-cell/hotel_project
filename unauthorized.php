<?php
// Section: Set current page title
$pageTitle = 'Access Denied | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Access denied message -->
    <section class="auth-section section-padding">
        <div class="container narrow-content centered">
            <div class="access-denied-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <span class="section-label">Access Restricted</span>
            <h1>You do not have permission to view this page.</h1>
            <p>Please return to your dashboard or login with an authorized account.</p>
            <a href="index.php" class="btn btn-primary">Back to Home</a>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
