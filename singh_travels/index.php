<?php 
require_once 'config/db.php';

// --- ANNOUNCEMENT FETCH LOGIC ---
$announcement_stmt = $pdo->query("SELECT * FROM announcements ORDER BY id DESC LIMIT 1"); 
$latest_announcement = $announcement_stmt->fetch();
// --------------------------------

include 'includes/header.php'; 
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />

<style>
    /* --- Main Page Custom CSS --- */
    
    /* 1. Hero Section */
    .hero-section {
        position: relative;
        height: 90vh;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        background: linear-gradient(rgba(10, 10, 10, 0.6), rgba(10, 10, 10, 0.8)), 
                    url('https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=2070&auto=format&fit=crop') center/cover no-repeat fixed;
        color: white;
        padding: 0 20px;
    }

    .hero-content {
        max-width: 800px;
        animation: fadeInUP 1s ease-out;
    }

    .hero-content h1 {
        font-size: 4rem;
        font-weight: 800;
        margin-bottom: 20px;
        letter-spacing: 2px;
        text-transform: uppercase;
        color: #fff;
        text-shadow: 2px 4px 10px rgba(0,0,0,0.5);
    }

    .hero-content h1 span {
        color: #ff9f1c; /* Brand color */
    }

    .hero-content p {
        font-size: 1.2rem;
        color: #e0e0e0;
        margin-bottom: 40px;
        line-height: 1.6;
    }

    /* 2. Featured Trips Section */
    .trips-section {
        padding: 80px 8%;
        background-color: #f4f7f6;
    }

    .section-title {
        text-align: center;
        font-size: 2.5rem;
        color: #1a1a1a;
        margin-bottom: 10px;
        font-weight: 700;
    }

    .section-subtitle {
        text-align: center;
        color: #666;
        margin-bottom: 50px;
        font-size: 1rem;
    }

    .trips-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 30px;
        align-items: start; 
    }

    .trip-card {
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
    }

    .trip-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 40px rgba(255, 159, 28, 0.2);
    }

    .trip-img {
        height: 240px; 
        width: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .trip-card:hover .trip-img {
        transform: scale(1.05);
    }

    .trip-details {
        padding: 25px;
        position: relative;
        background: #fff;
    }

    .trip-duration {
        position: absolute;
        top: -20px;
        right: 20px;
        background: #ff9f1c;
        color: #fff;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(255, 159, 28, 0.3);
        z-index: 10;
    }

    .trip-title {
        font-size: 1.4rem;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 10px;
    }

    .trip-desc {
        color: #666;
        font-size: 0.95rem;
        margin-bottom: 20px;
        line-height: 1.5;
    }

    .card-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-top: 1px solid #eee;
        padding-top: 15px;
    }

    .trip-price {
        font-size: 1.2rem;
        font-weight: 700;
        color: #1a1a1a;
    }

    .trip-price span {
        font-size: 0.85rem;
        color: #888;
        font-weight: 400;
    }

    /* ==========================================
       NEW: GALLERY SLIDER SECTION STYLES
       ========================================== */
    .gallery-section {
        padding: 80px 8%;
        background-color: #fff;
        overflow: hidden; /* Important for slider */
    }

    /* Swiper Container adjustments */
    .myGallerySwiper {
        padding: 20px 0 60px 0; /* Extra bottom padding for dots */
    }

    .gallery-item {
        position: relative;
        height: 320px; /* Thoda height badhaya slider ke liye */
        border-radius: 16px;
        overflow: hidden;
        cursor: grab;
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    
    .gallery-item:active { cursor: grabbing; }

    .gallery-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .gallery-item:hover img {
        transform: scale(1.1);
    }

    .gallery-caption {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.95), transparent);
        color: white;
        padding: 40px 20px 20px;
        transform: translateY(100%);
        transition: transform 0.4s ease;
    }

    .gallery-item:hover .gallery-caption {
        transform: translateY(0);
    }

    .gallery-caption h4 {
        margin: 0;
        font-size: 1.3rem;
        font-weight: 700;
        color: #ff9f1c;
    }

    .gallery-caption p {
        margin: 5px 0 0;
        font-size: 0.9rem;
        color: #e0e0e0;
    }

    /* Customizing Swiper Elements to match Brand */
    .swiper-button-next, .swiper-button-prev {
        color: #ff9f1c !important;
        background: rgba(255,255,255,0.8);
        padding: 30px 20px;
        border-radius: 50%;
        transform: scale(0.6);
        transition: 0.3s;
    }
    .swiper-button-next:hover, .swiper-button-prev:hover {
        background: #ff9f1c;
        color: #fff !important;
    }
    .swiper-pagination-bullet-active {
        background-color: #ff9f1c !important;
    }

    /* 3. Features Section */
    .features-section {
        background: #1a1a1a;
        padding: 60px 8%;
        color: white;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        text-align: center;
    }

    .feature-box {
        padding: 20px;
    }

    .feature-icon {
        font-size: 3rem;
        margin-bottom: 15px;
        display: inline-block;
    }

    .feature-box h3 {
        font-size: 1.2rem;
        margin-bottom: 10px;
        color: #ff9f1c;
    }

    .feature-box p {
        color: #aaa;
        font-size: 0.9rem;
    }

    /* Animations */
    @keyframes fadeInUP {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Mobile Responsive tweaks */
    @media (max-width: 768px) {
        .hero-content h1 { font-size: 2.5rem; }
        .hero-content p { font-size: 1rem; }
        .trips-section, .gallery-section { padding: 50px 5%; }
        .swiper-button-next, .swiper-button-prev { display: none; /* Hide arrows on mobile, let them swipe */ }
    }
</style>

<main class="hero-section">
    <div class="hero-content">
        <h1>Explore The <span>Unexplored</span></h1>
        <p>Join Singh Travels for unforgettable journeys across mountains, valleys, and thrilling routes. Your next adventure starts right here.</p>
        <a href="#trips" class="btn-primary" style="font-size: 1.1rem; padding: 12px 35px; background: #ff9f1c; color: #000; border-radius: 5px; font-weight: bold; text-decoration: none;">View Upcoming Trips</a>
    </div>
</main>

<?php if ($latest_announcement): ?>
<div style="background-color: #f4f7f6; padding-top: 30px; padding-bottom: 10px;">
    <div class="bg-[#ff9f1c]/20 border-l-4 border-[#ff9f1c] p-4 rounded-r-lg shadow-sm max-w-4xl mx-auto" style="border-left: 4px solid #ff9f1c; background-color: #fff4e6; padding: 16px; border-radius: 0 8px 8px 0; display: flex; align-items: flex-start; max-width: 800px; margin: 0 auto; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <div class="flex-shrink-0" style="margin-right: 15px;">
            <svg class="h-6 w-6 text-[#ff9f1c]" fill="none" viewBox="0 0 24 24" stroke="#ff9f1c" style="width: 24px; height: 24px;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
            </svg>
        </div>
        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider" style="color: #1a1a1a; font-weight: 700; margin: 0; font-size: 1.1rem;">
                <?= htmlspecialchars($latest_announcement['subject']) ?>
            </h3>
            <div class="mt-2 text-sm" style="color: #4a4a4a; margin-top: 8px; line-height: 1.5;">
                <?= html_entity_decode($latest_announcement['message']) ?>
            </div>
            <p class="mt-2 text-xs" style="color: #888; font-size: 0.8rem; margin-top: 10px;">
                Posted on: <?= date('d M, Y h:i A', strtotime($latest_announcement['created_at'])) ?>
            </p>
        </div>
    </div>
</div>
<?php endif; ?>
<section id="trips" class="trips-section" <?php if ($latest_announcement) echo 'style="padding-top: 40px;"'; ?>>
    <h2 class="section-title">Featured Expeditions</h2>
    <p class="section-subtitle">Handpicked routes for the ultimate thrill-seekers and nature lovers.</p>

    <div class="trips-grid">
        <?php
        // Database se latest trips fetch kar rahe hain
        $stmt = $pdo->query("SELECT * FROM trips ORDER BY id DESC LIMIT 6"); 
        $active_trips = $stmt->fetchAll();

        if (count($active_trips) > 0) {
            foreach($active_trips as $trip): 
                $img_src = !empty($trip['image_path']) ? $trip['image_path'] : 'https://images.unsplash.com/photo-1626714486667-17eb4132801e?q=80&w=2070&auto=format&fit=crop';
        ?>
        <div class="trip-card">
            <img src="<?= htmlspecialchars($img_src) ?>" alt="<?= htmlspecialchars($trip['title']) ?>" class="trip-img">
            <div class="trip-details">
                <span class="trip-duration"><?= htmlspecialchars($trip['duration']) ?></span>
                <h3 class="trip-title"><?= htmlspecialchars($trip['title']) ?></h3>
                <p class="trip-desc"><?= htmlspecialchars(substr($trip['description'], 0, 90)) ?>...</p>
                <div class="card-footer">
                    <div class="trip-price">₹<?= htmlspecialchars($trip['price']) ?> <span>/ person</span></div>
                    <a href="trip_details.php?id=<?= $trip['id'] ?>" class="btn-primary" style="padding: 8px 20px; font-size: 0.9rem; background: #1a1a1a; color: white; border-radius: 5px; text-decoration: none;">Book Now</a>
                </div>
            </div>
        </div>
        <?php 
            endforeach; 
        } else {
            echo "<div style='grid-column: 1 / -1; text-align: center; color: #888; padding: 40px;'><h3>New exciting trips coming soon! Stay tuned.</h3></div>";
        }
        ?>
    </div>
</section>

<section class="gallery-section">
    <h2 class="section-title">Glimpses of Adventures</h2>
    <p class="section-subtitle">Swipe through the breathtaking views and happy faces from our past trips.</p>
    
    <div class="swiper myGallerySwiper">
        <div class="swiper-wrapper">
            
            <div class="swiper-slide">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1525962898597-a4ae6402826e?q=80&w=1000&auto=format&fit=crop" alt="Traveler Bus">
                    <div class="gallery-caption">
                        <h4>On the Road</h4>
                        <p>Comfortable traveler vans through winding mountain roads.</p>
                    </div>
                </div>
            </div>

            <div class="swiper-slide">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1605649487212-473315990886?q=80&w=1000&auto=format&fit=crop" alt="Manali Valley">
                    <div class="gallery-caption">
                        <h4>Majestic Manali</h4>
                        <p>Snow-capped peaks and stunning pine forests.</p>
                    </div>
                </div>
            </div>

            <div class="swiper-slide">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1595815771614-ade9d652a65d?q=80&w=1000&auto=format&fit=crop" alt="Kasol Parvati River">
                    <div class="gallery-caption">
                        <h4>Riverside Kasol</h4>
                        <p>Relaxing vibes by the clear waters of the Parvati River.</p>
                    </div>
                </div>
            </div>

            <div class="swiper-slide">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1551632811-561732d1e306?q=80&w=1000&auto=format&fit=crop" alt="Group Trekking">
                    <div class="gallery-caption">
                        <h4>Group Treks</h4>
                        <p>Exploring the unknown trails with like-minded travelers.</p>
                    </div>
                </div>
            </div>

            <div class="swiper-slide">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1626714486667-17eb4132801e?q=80&w=1000&auto=format&fit=crop" alt="Manikaran">
                    <div class="gallery-caption">
                        <h4>Manikaran Sahib</h4>
                        <p>Experiencing peace and spirituality in the mountain valleys.</p>
                    </div>
                </div>
            </div>

            <div class="swiper-slide">
                <div class="gallery-item">
                    <img src="https://images.unsplash.com/photo-1523987355523-c7b5b0dd90a7?q=80&w=1000&auto=format&fit=crop" alt="Camping & Friends">
                    <div class="gallery-caption">
                        <h4>Bonfire Nights</h4>
                        <p>Creating memories and enjoying cozy nights in luxury tents.</p>
                    </div>
                </div>
            </div>

        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>
</section>

<section class="features-section">
    <div class="features-grid">
        <div class="feature-box">
            <div class="feature-icon">🏔️</div>
            <h3>Expert Guides</h3>
            <p>Travel with professionals who know the mountains like the back of their hand.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">💸</div>
            <h3>Affordable Pricing</h3>
            <p>Experience premium travel and stays without breaking your bank account.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">🎒</div>
            <h3>Group & Solo Travel</h3>
            <p>Specialized itineraries carefully curated for both solo travelers and big groups.</p>
        </div>
        <div class="feature-box">
            <div class="feature-icon">🛡️</div>
            <h3>Safe & Secure</h3>
            <p>Your safety is our priority. Fully planned routes and 24/7 support.</p>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
<script>
    // Initialize Swiper
    var swiper = new Swiper(".myGallerySwiper", {
        slidesPerView: 1,
        spaceBetween: 20,
        loop: true, // Infinite scroll
        grabCursor: true, // Shows hand cursor
        autoplay: {
            delay: 3000, // Auto slide every 3 seconds
            disableOnInteraction: false, // Keep sliding even after user touches it
        },
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        breakpoints: {
            // Mobile (phones)
            640: {
                slidesPerView: 1,
                spaceBetween: 20,
            },
            // Tablets
            768: {
                slidesPerView: 2,
                spaceBetween: 30,
            },
            // Desktop
            1024: {
                slidesPerView: 3,
                spaceBetween: 30,
            },
        },
    });
</script>

<?php include 'includes/footer.php'; ?>