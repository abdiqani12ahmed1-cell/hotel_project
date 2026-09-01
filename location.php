<?php
// Section: Set current page title
$pageTitle = 'Location | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Page hero -->
    <section class="inner-page-hero">
        <div class="container inner-page-hero-content">
            <span class="eyebrow">Find your way to us</span>
            <h1>Our Location</h1>
            <p>Visit Ocean View Hotel in the heart of Berbera, Somaliland.</p>
        </div>
    </section>

    <!-- Section: Location details -->
    <section class="section-padding">
        <div class="container split-layout location-layout">
            <div class="location-content">
                <span class="section-label">Find Us</span>
                <h2>Located in the heart of Berbera.</h2>
                <p>Ocean View Hotel is conveniently located in Berbera, Somaliland, close to important city locations, restaurants and transport services.</p>

                <!-- Details: Hotel address and contact -->
                <div class="location-detail"><i class="fa-solid fa-location-dot"></i><span>Berbera, Somaliland</span></div>
                <div class="location-detail"><i class="fa-solid fa-phone"></i><span>+252 61 1234567</span></div>
                <div class="location-detail"><i class="fa-regular fa-envelope"></i><span>info@oceanviewhotel.com</span></div>

                <a href="contact.php" class="btn btn-primary">Contact Our Team <i class="fa-solid fa-arrow-right"></i></a>
            </div>

            <!-- Visual: Location map placeholder -->
            <div class="map-placeholder large-map" aria-label="Ocean View Hotel location map">
                <div class="map-pattern"></div>
                <div class="map-road road-one"></div>
                <div class="map-road road-two"></div>
                <div class="map-pin"><i class="fa-solid fa-location-dot"></i></div>
                <div class="map-label">Ocean View Hotel<br><small>Berbera, Somaliland</small></div>
            </div>
        </div>
    </section>

    <!-- Section: Nearby places -->
    <section class="section-padding section-soft">
        <div class="container">
            <div class="section-heading centered">
                <span class="section-label">Around The Hotel</span>
                <h2>Everything is within reach.</h2>
                <p>Our location makes it easy for guests to access useful services around Berbera.</p>
            </div>

            <div class="nearby-grid">
                <div class="nearby-card"><i class="fa-solid fa-utensils"></i><h3>Restaurants</h3><p>Enjoy local food and refreshments close to the hotel.</p></div>
                <div class="nearby-card"><i class="fa-solid fa-car"></i><h3>Transport</h3><p>Easy access to transport services around the city.</p></div>
                <div class="nearby-card"><i class="fa-solid fa-city"></i><h3>City Centre</h3><p>Stay close to important places and city activities.</p></div>
                <div class="nearby-card"><i class="fa-solid fa-shield-halved"></i><h3>Safe Stay</h3><p>A comfortable environment for visitors and families.</p></div>
            </div>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
