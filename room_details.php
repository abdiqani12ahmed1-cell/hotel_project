<?php
// Section: Set current page title
$pageTitle = 'Room Details | Ocean View Hotel';

// Section: Define static room data
$rooms = [
    'standard' => [
        'name' => 'Standard Room',
        'category' => 'Affordable Comfort',
        'price' => '$60',
        'image' => 'assets/images/rooms/standard-room.jpg',
        'guests' => '2 Guests',
        'bed' => '1 King Bed',
        'description' => 'Our Standard Room is a clean and comfortable choice for guests who want a peaceful stay at an affordable price. It includes the essential facilities you need for a relaxing visit.',
        'features' => ['Free Wi-Fi', 'Private Bathroom', 'Hot Shower', 'Air Conditioning', 'Wardrobe', 'Work Desk', 'Room Service', 'Clean Towels'],
        'gallery' => [
            ['image' => 'assets/images/rooms/details/standard/bathroom.jpg', 'label' => 'Private Bathroom'],
            ['image' => 'assets/images/rooms/details/standard/tv.jpg', 'label' => 'Room TV'],
            ['image' => 'assets/images/rooms/details/standard/sofa.jpg', 'label' => 'Guest Seating']
        ]
    ],
    'deluxe' => [
        'name' => 'Deluxe Room',
        'category' => 'Extra Space',
        'price' => '$90',
        'image' => 'assets/images/rooms/deluxe-room.jpg',
        'guests' => '2 Guests',
        'bed' => '1 King Bed',
        'description' => 'The Deluxe Room gives you more space and extra comfort. It is a great choice for guests who want a beautiful view and a more enjoyable hotel experience.',
        'features' => ['Free Wi-Fi', 'Air Conditioning', 'Smart TV', 'Private Bathroom', 'Sofa Seating', 'Mini Fridge', 'Room Service', 'City View'],
        'gallery' => [
            ['image' => 'assets/images/rooms/details/deluxe/bathroom.jpg', 'label' => 'Deluxe Bathroom'],
            ['image' => 'assets/images/rooms/details/deluxe/tv.jpg', 'label' => 'Smart TV'],
            ['image' => 'assets/images/rooms/details/deluxe/sofa.jpg', 'label' => 'Sofa Seating']
        ]
    ],
    'executive' => [
        'name' => 'Executive Room',
        'category' => 'Premium Experience',
        'price' => '$120',
        'image' => 'assets/images/rooms/executive-room.jpg',
        'guests' => '3 Guests',
        'bed' => '1 King Bed',
        'description' => 'The Executive Room offers a spacious interior, elegant design and a beautiful city view. It is suitable for guests who want a premium and comfortable stay.',
        'features' => ['Free Wi-Fi', 'Air Conditioning', 'Smart TV', 'Living Area with Sofa', 'Private Bathroom', 'Mini Fridge', 'Breakfast Included', 'Premium Room Service'],
        'gallery' => [
            ['image' => 'assets/images/rooms/details/executive/bathroom.jpg', 'label' => 'Executive Bathroom'],
            ['image' => 'assets/images/rooms/details/executive/tv.jpg', 'label' => 'Entertainment Area'],
            ['image' => 'assets/images/rooms/details/executive/sofa.jpg', 'label' => 'Living Area']
        ]
    ]
];

// Section: Select room from URL parameter
$roomKey = $_GET['room'] ?? 'standard';
$room = $rooms[$roomKey] ?? $rooms['standard'];
$pageTitle = $room['name'] . ' | Ocean View Hotel';
$roomGallery = array_merge(
    [['image' => $room['image'], 'label' => $room['name'] . ' Bedroom']],
    $room['gallery']
);

// Section: Include reusable header and navigation
require_once 'includes/header.php';
require_once 'includes/navbar.php';
?>

<main>
    <!-- Section: Page hero -->
    <section class="inner-page-hero room-detail-hero">
        <div class="container inner-page-hero-content">
            <span class="eyebrow">Ocean View Hotel</span>
            <h1><?= htmlspecialchars($room['name']) ?></h1>
            <p>Find comfort, quality and a peaceful place to stay.</p>
        </div>
    </section>

    <!-- Section: Room details -->
    <section class="section-padding">
        <div class="container room-detail-layout">
            <div class="room-detail-image">
                <div class="room-photo-viewer" data-room-viewer>
                    <button class="room-photo-control room-photo-previous" type="button" data-room-previous aria-label="Show previous room photo">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <img class="room-photo-current" data-room-photo src="<?= htmlspecialchars($roomGallery[0]['image']) ?>" alt="<?= htmlspecialchars($roomGallery[0]['label']) ?>">
                    <button class="room-photo-control room-photo-next" type="button" data-room-next aria-label="Show next room photo">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                    <span class="room-photo-counter" data-room-counter>1 / <?= count($roomGallery) ?></span>
                </div>
                <span class="room-detail-price"><?= htmlspecialchars($room['price']) ?> <small>/ night</small></span>
                <p class="room-photo-caption" data-room-caption><?= htmlspecialchars($roomGallery[0]['label']) ?></p>
                <script type="application/json" data-room-slides><?= json_encode($roomGallery, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
            </div>

            <div class="room-detail-content">
                <span class="section-label"><?= htmlspecialchars($room['category']) ?></span>
                <h2><?= htmlspecialchars($room['name']) ?></h2>
                <p><?= htmlspecialchars($room['description']) ?></p>

                <!-- Details: Room summary -->
                <div class="detail-summary">
                    <div><i class="fa-solid fa-user-group"></i><strong>Guests</strong><span><?= htmlspecialchars($room['guests']) ?></span></div>
                    <div><i class="fa-solid fa-bed"></i><strong>Bed</strong><span><?= htmlspecialchars($room['bed']) ?></span></div>
                    <div><i class="fa-solid fa-wifi"></i><strong>Internet</strong><span>Free Wi-Fi</span></div>
                </div>

                <!-- Section: Room features -->
                <h3 class="features-title">Room Features</h3>
                <div class="feature-list">
                    <?php foreach ($room['features'] as $feature): ?>
                        <span><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($feature) ?></span>
                    <?php endforeach; ?>
                </div>

                <!-- Actions: Room details -->
                <div class="detail-actions">
                    <a href="booking.php?room=<?= urlencode($roomKey) ?>" class="btn btn-primary btn-large">Book This Room <i class="fa-regular fa-calendar-check"></i></a>
                    <a href="rooms.php" class="btn btn-outline btn-large">Back to Rooms</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Booking note -->
    <section class="section-padding section-soft">
        <div class="container booking-note">
            <div class="booking-note-icon"><i class="fa-solid fa-circle-info"></i></div>
            <div><h2>Need help choosing a room?</h2><p>Contact our team for more information about room availability, facilities and booking support.</p></div>
            <a href="contact.php" class="btn btn-primary">Contact Us</a>
        </div>
    </section>
</main>

<?php
// Section: Include reusable footer
require_once 'includes/footer.php';
?>
