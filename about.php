<?php
// Section: Set current page title
$pageTitle = 'About Us | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Page hero -->
    <section class="inner-page-hero">
        <div class="container inner-page-hero-content">
            <span class="eyebrow">Get to know us</span>
            <h1>About Ocean View Hotel</h1>
            <p>A peaceful place to stay, relax and enjoy excellent hospitality.</p>
        </div>
    </section>

    <!-- Section: Hotel story -->
    <section class="section-padding">
        <div class="container split-layout">
            <div class="about-image-card">
                <img src="assets/images/hero-lobby.jpg" alt="Ocean View Hotel lobby">
                <div class="experience-badge">
                    <strong>24/7</strong>
                    <span>Guest Service</span>
                </div>
            </div>

            <div class="about-content">
                <span class="section-label">Our Story</span>
                <h2>Comfort, care and a memorable stay.</h2>
                <p>Ocean View Hotel is a welcoming hotel located in Berbera, Somaliland. We provide comfortable rooms and friendly service for families, business travellers and visitors to the city.</p>
                <p>Our goal is to make every guest feel safe, respected and comfortable from the moment they arrive until the time they check out.</p>

                <div class="about-points">
                    <div class="about-point"><i class="fa-solid fa-circle-check"></i><span>Clean and comfortable rooms</span></div>
                    <div class="about-point"><i class="fa-solid fa-circle-check"></i><span>Friendly and helpful staff</span></div>
                    <div class="about-point"><i class="fa-solid fa-circle-check"></i><span>Easy online booking experience</span></div>
                    <div class="about-point"><i class="fa-solid fa-circle-check"></i><span>Convenient location in Berbera</span></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Mission and vision -->
    <section class="section-padding section-soft">
        <div class="container info-card-grid">
            <article class="info-card">
                <div class="info-card-icon"><i class="fa-solid fa-bullseye"></i></div>
                <h2>Our Mission</h2>
                <p>To provide a comfortable, reliable and welcoming hotel experience through quality rooms, helpful staff and simple services.</p>
            </article>

            <article class="info-card">
                <div class="info-card-icon"><i class="fa-solid fa-eye"></i></div>
                <h2>Our Vision</h2>
                <p>To become a trusted hotel choice for guests visiting Berbera by delivering excellent hospitality and consistent service.</p>
            </article>

            <article class="info-card">
                <div class="info-card-icon"><i class="fa-solid fa-heart"></i></div>
                <h2>Our Values</h2>
                <p>We value cleanliness, honesty, respect, guest satisfaction and teamwork in everything we do.</p>
            </article>
        </div>
    </section>

    <!-- Section: Facilities summary -->
    <section class="section-padding">
        <div class="container">
            <div class="section-heading centered">
                <span class="section-label">What We Offer</span>
                <h2>Designed around your comfort.</h2>
                <p>Our main facilities help make your stay simple and enjoyable.</p>
            </div>

            <div class="facility-grid">
                <div class="facility-item"><div class="facility-icon"><i class="fa-solid fa-wifi"></i></div><h3>Free Wi-Fi</h3><p>Stay connected during your visit.</p></div>
                <div class="facility-item"><div class="facility-icon"><i class="fa-solid fa-utensils"></i></div><h3>Restaurant</h3><p>Enjoy delicious meals and drinks.</p></div>
                <div class="facility-item"><div class="facility-icon"><i class="fa-solid fa-square-parking"></i></div><h3>Secure Parking</h3><p>Convenient parking for guests.</p></div>
                <div class="facility-item"><div class="facility-icon"><i class="fa-solid fa-headset"></i></div><h3>24/7 Service</h3><p>Our team is ready to assist you.</p></div>
            </div>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
