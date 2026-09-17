<?php
// Section: Set current page title
$pageTitle = 'Home | Ocean View Hotel';

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Hero banner -->
    <section class="hero-section">
        <div class="hero-slideshow" data-hero-slideshow aria-hidden="true">
            <img class="hero-slide is-active" src="assets/images/hero-lobby.jpg" alt="">
            <img class="hero-slide" src="assets/images/rooms/standard-room.jpg" alt="">
            <img class="hero-slide" src="assets/images/rooms/deluxe-room.jpg" alt="">
            <img class="hero-slide" src="assets/images/rooms/executive-room.jpg" alt="">
        </div>
        <div class="hero-overlay"></div>
        <div class="container hero-content">
            <div class="hero-text">
                <span class="eyebrow"><i class="fa-solid fa-star"></i> A comfortable stay awaits</span>
                <h1>Welcome to<br><span>Ocean View Hotel</span></h1>
                <p>Comfortable rooms and excellent service in the heart of the city.</p>

                <!-- Actions: Hero buttons -->
                <div class="hero-actions">
                    <a href="rooms.php" class="btn btn-primary btn-large">
                        <i class="fa-solid fa-bed"></i>
                        Explore Rooms
                    </a>
                    <a href="booking.php" class="btn btn-light-outline btn-large">
                        <i class="fa-regular fa-calendar-check"></i>
                        Book Now
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Hotel introduction -->
    <section class="about-preview section-padding">
        <div class="container split-layout">
            <div class="about-image-card">
                <img src="assets/images/hero-lobby.jpg" alt="Ocean View Hotel lobby">
                <div class="experience-badge">
                    <strong>24/7</strong>
                    <span>Guest Service</span>
                </div>
            </div>

            <div class="about-content">
                <span class="section-label">About Our Hotel</span>
                <h2>A peaceful stay with a beautiful view.</h2>
                <p>Ocean View Hotel provides a comfortable and welcoming environment for business trips, family stays and memorable visits to the city.</p>
                <p>Our team is ready to help you find the right room and enjoy a smooth hotel experience from booking to check-out.</p>
                <a href="about.php" class="text-link">Discover more about us <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>
    </section>

    <!-- Section: Featured rooms -->
    <section class="rooms-section section-padding section-soft">
        <div class="container">
            <div class="section-heading centered">
                <span class="section-label">Stay With Us</span>
                <h2>Our Rooms</h2>
                <p>Choose a comfortable room that fits your needs and budget.</p>
            </div>

            <div class="room-grid">
                <!-- Room card: Standard room -->
                <article class="room-card">
                    <div class="room-image-wrap">
                        <img src="assets/images/rooms/standard-room.jpg" alt="Standard Room">
                        <span class="room-tag">Popular</span>
                    </div>
                    <div class="room-card-body">
                        <div class="room-card-heading">
                            <h3>Standard Room</h3>
                            <span class="room-price">$60 <small>/ night</small></span>
                        </div>
                        <p>Comfortable room for a relaxing and affordable stay.</p>
                        <div class="room-meta">
                            <span><i class="fa-solid fa-user-group"></i> 2 Guests</span>
                            <span><i class="fa-solid fa-shower"></i> Bathroom</span>
                            <span><i class="fa-solid fa-briefcase"></i> Work Desk</span>
                        </div>
                        <div class="room-actions">
                            <a href="room_details.php?room=standard" class="btn btn-small btn-outline">View Details</a>
                            <a href="booking.php?room=standard" class="btn btn-small btn-primary">Book Now</a>
                        </div>
                    </div>
                </article>

                <!-- Room card: Deluxe room -->
                <article class="room-card">
                    <div class="room-image-wrap">
                        <img src="assets/images/rooms/deluxe-room.jpg" alt="Deluxe Room">
                    </div>
                    <div class="room-card-body">
                        <div class="room-card-heading">
                            <h3>Deluxe Room</h3>
                            <span class="room-price">$90 <small>/ night</small></span>
                        </div>
                        <p>More space, a beautiful view and extra comfort for your stay.</p>
                        <div class="room-meta">
                            <span><i class="fa-solid fa-user-group"></i> 2 Guests</span>
                            <span><i class="fa-solid fa-couch"></i> Sofa</span>
                            <span><i class="fa-solid fa-tv"></i> Smart TV</span>
                        </div>
                        <div class="room-actions">
                            <a href="room_details.php?room=deluxe" class="btn btn-small btn-outline">View Details</a>
                            <a href="booking.php?room=deluxe" class="btn btn-small btn-primary">Book Now</a>
                        </div>
                    </div>
                </article>

                <!-- Room card: Executive room -->
                <article class="room-card">
                    <div class="room-image-wrap">
                        <img src="assets/images/rooms/executive-room.jpg" alt="Executive Room">
                        <span class="room-tag premium-tag">Premium</span>
                    </div>
                    <div class="room-card-body">
                        <div class="room-card-heading">
                            <h3>Executive Room</h3>
                            <span class="room-price">$120 <small>/ night</small></span>
                        </div>
                        <p>A premium room with a spacious interior and city view.</p>
                        <div class="room-meta">
                            <span><i class="fa-solid fa-user-group"></i> 3 Guests</span>
                            <span><i class="fa-solid fa-couch"></i> Living Area</span>
                            <span><i class="fa-solid fa-mug-hot"></i> Breakfast</span>
                        </div>
                        <div class="room-actions">
                            <a href="room_details.php?room=executive" class="btn btn-small btn-outline">View Details</a>
                            <a href="booking.php?room=executive" class="btn btn-small btn-primary">Book Now</a>
                        </div>
                    </div>
                </article>
            </div>

            <div class="center-action">
                <a href="rooms.php" class="btn btn-outline">View All Rooms <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>
    </section>

    <!-- Section: Hotel facilities -->
    <section class="facilities-section section-padding">
        <div class="container">
            <div class="section-heading centered">
                <span class="section-label">Hotel Facilities</span>
                <h2>Why Choose Us</h2>
                <p>Everything you need for a comfortable and enjoyable stay.</p>
            </div>

            <div class="facility-grid">
                <div class="facility-item">
                    <div class="facility-icon"><i class="fa-solid fa-wifi"></i></div>
                    <h3>Free Wi-Fi</h3>
                    <p>Stay connected with reliable high-speed internet.</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon"><i class="fa-solid fa-utensils"></i></div>
                    <h3>Restaurant</h3>
                    <p>Enjoy delicious meals and refreshing drinks.</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon"><i class="fa-solid fa-square-parking"></i></div>
                    <h3>Secure Parking</h3>
                    <p>Convenient and secure parking for our guests.</p>
                </div>
                <div class="facility-item">
                    <div class="facility-icon"><i class="fa-solid fa-headset"></i></div>
                    <h3>24/7 Service</h3>
                    <p>Our friendly staff is ready to help you anytime.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Location and booking call-to-action -->
    <section class="location-section section-padding section-soft">
        <div class="container split-layout location-layout">
            <div class="location-content">
                <span class="section-label">Find Us</span>
                <h2>Located in the heart of berbera.</h2>
                <p>Our hotel is close to important city locations, restaurants and transport services. Plan your stay with confidence.</p>
                <div class="location-detail"><i class="fa-solid fa-location-dot"></i><span>berbera, Somaliland</span></div>
                <div class="location-detail"><i class="fa-solid fa-phone"></i><span>+252 67 2185506</span></div>
                <a href="location.php" class="btn btn-primary">View Location <i class="fa-solid fa-arrow-right"></i></a>
            </div>

            <div class="map-placeholder" aria-label="Hotel location map placeholder">
                <div class="map-pattern"></div>
                <div class="map-pin"><i class="fa-solid fa-location-dot"></i></div>
                <div class="map-label">Ocean View Hotel</div>
            </div>
        </div>
    </section>

    <!-- Section: Final booking call-to-action -->
    <section class="booking-cta section-padding">
        <div class="container booking-cta-inner">
            <div>
                <span class="section-label light-label">Ready to stay with us?</span>
                <h2>Make your reservation today.</h2>
            </div>
            <a href="booking.php" class="btn btn-gold btn-large">Book Your Room <i class="fa-regular fa-calendar-check"></i></a>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
