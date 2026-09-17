<?php
// Section: Set current page title
$pageTitle = 'Our Rooms | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Page hero -->
    <section class="inner-page-hero">
        <div class="container inner-page-hero-content">
            <span class="eyebrow">Stay in comfort</span>
            <h1>Our Rooms</h1>
            <p>Choose a comfortable room that fits your needs and budget.</p>
        </div>
    </section>

    <!-- Section: Room introduction -->
    <section class="section-padding room-intro-section">
        <div class="container narrow-content centered">
            <span class="section-label">Find Your Perfect Stay</span>
            <h2>Comfortable rooms for every guest.</h2>
            <p>Whether you are travelling for business, family or relaxation, Ocean View Hotel offers clean and comfortable rooms with friendly service.</p>
        </div>
    </section>

    <!-- Section: Room listing -->
    <section class="section-padding section-soft">
        <div class="container">
            <div class="full-room-grid">
                <!-- Room card: Standard room -->
                <article class="full-room-card">
                    <div class="full-room-image-wrap">
                        <img src="assets/images/rooms/standard-room.jpg" alt="Standard Room">
                        <span class="room-tag">Popular</span>
                    </div>
                    <div class="full-room-content">
                        <div class="full-room-heading">
                            <div><span class="section-label">Affordable Comfort</span><h2>Standard Room</h2></div>
                            <div class="large-room-price">$60 <small>/ night</small></div>
                        </div>
                        <p>A clean and comfortable room for guests who want a relaxing stay at an affordable price.</p>
                        <div class="full-room-features">
                            <span><i class="fa-solid fa-user-group"></i> 2 Guests</span>
                            <span><i class="fa-solid fa-bed"></i> 1 King Bed</span>
                            <span><i class="fa-solid fa-wifi"></i> Free Wi-Fi</span>
                            <span><i class="fa-solid fa-shower"></i> Private Bathroom</span>
                            <span><i class="fa-solid fa-shirt"></i> Wardrobe</span>
                            <span><i class="fa-solid fa-briefcase"></i> Work Desk</span>
                        </div>
                        <div class="room-actions"><a href="room_details.php?room=standard" class="btn btn-outline">View Details</a><a href="booking.php?room=standard" class="btn btn-primary">Book Now <i class="fa-regular fa-calendar-check"></i></a></div>
                    </div>
                </article>

                <!-- Room card: Deluxe room -->
                <article class="full-room-card">
                    <div class="full-room-image-wrap">
                        <img src="assets/images/rooms/deluxe-room.jpg" alt="Deluxe Room">
                    </div>
                    <div class="full-room-content">
                        <div class="full-room-heading">
                            <div><span class="section-label">Extra Space</span><h2>Deluxe Room</h2></div>
                            <div class="large-room-price">$90 <small>/ night</small></div>
                        </div>
                        <p>Enjoy more space, a beautiful view and extra facilities for a comfortable hotel experience.</p>
                        <div class="full-room-features">
                            <span><i class="fa-solid fa-user-group"></i> 2 Guests</span>
                            <span><i class="fa-solid fa-bed"></i> 1 King Bed</span>
                            <span><i class="fa-solid fa-snowflake"></i> Air Conditioning</span>
                            <span><i class="fa-solid fa-tv"></i> Smart TV</span>
                            <span><i class="fa-solid fa-shower"></i> Private Bathroom</span>
                            <span><i class="fa-solid fa-couch"></i> Sofa Seating</span>
                        </div>
                        <div class="room-actions"><a href="room_details.php?room=deluxe" class="btn btn-outline">View Details</a><a href="booking.php?room=deluxe" class="btn btn-primary">Book Now <i class="fa-regular fa-calendar-check"></i></a></div>
                    </div>
                </article>

                <!-- Room card: Executive room -->
                <article class="full-room-card">
                    <div class="full-room-image-wrap">
                        <img src="assets/images/rooms/executive-room.jpg" alt="Executive Room">
                        <span class="room-tag premium-tag">Premium</span>
                    </div>
                    <div class="full-room-content">
                        <div class="full-room-heading">
                            <div><span class="section-label">Premium Experience</span><h2>Executive Room</h2></div>
                            <div class="large-room-price">$120 <small>/ night</small></div>
                        </div>
                        <p>A spacious premium room with a city view, elegant interior and extra comfort for your stay.</p>
                        <div class="full-room-features">
                            <span><i class="fa-solid fa-user-group"></i> 3 Guests</span>
                            <span><i class="fa-solid fa-bed"></i> 1 King Bed</span>
                            <span><i class="fa-solid fa-city"></i> City View</span>
                            <span><i class="fa-solid fa-tv"></i> Smart TV</span>
                            <span><i class="fa-solid fa-couch"></i> Living Area</span>
                            <span><i class="fa-solid fa-mug-hot"></i> Breakfast Included</span>
                        </div>
                        <div class="room-actions"><a href="room_details.php?room=executive" class="btn btn-outline">View Details</a><a href="booking.php?room=executive" class="btn btn-primary">Book Now <i class="fa-regular fa-calendar-check"></i></a></div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- Section: Room policy -->
    <section class="section-padding">
        <div class="container policy-strip">
            <div><i class="fa-solid fa-clock"></i><strong>Check-in</strong><span>From 2:00 PM</span></div>
            <div><i class="fa-solid fa-clock-rotate-left"></i><strong>Check-out</strong><span>Before 12:00 PM</span></div>
            <div><i class="fa-solid fa-ban"></i><strong>Cancellation</strong><span>Contact reception</span></div>
            <div><i class="fa-solid fa-headset"></i><strong>Support</strong><span>Available 24/7</span></div>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
