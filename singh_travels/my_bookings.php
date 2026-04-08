<?php
session_start();
require_once 'config/db.php';

// Agar user logged in nahi hai, toh login page par bhej do
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// User ki bookings fetch kar rahe hain 'trips' table ke saath JOIN karke
$stmt = $pdo->prepare("SELECT b.*, t.title AS trip_title, t.image_path, t.duration 
                       FROM bookings b 
                       JOIN trips t ON b.trip_id = t.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.id DESC");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();

include 'includes/header.php';
?>

<style>
    body {
        background-color: #f4f7f6;
    }
    .page-header {
        background: #1a1a1a;
        color: white;
        padding: 60px 20px;
        text-align: center;
        margin-bottom: 40px;
    }
    .page-header h1 {
        font-size: 2.5rem;
        font-weight: 800;
        color: #ff9f1c;
        margin-bottom: 10px;
    }
    .page-header p {
        color: #aaa;
        font-size: 1.1rem;
    }
    
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px 80px 20px;
    }

    .booking-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
        gap: 30px;
    }

    .booking-card {
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        transition: transform 0.3s ease;
        position: relative;
    }

    .booking-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 40px rgba(255, 159, 28, 0.15);
    }

    .booking-img {
        height: 200px;
        width: 100%;
        object-fit: cover;
    }

    .status-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        padding: 6px 15px;
        border-radius: 30px;
        font-size: 0.85rem;
        font-weight: 700;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .status-paid { background: #2ed573; color: white; }
    .status-unpaid { background: #ff4757; color: white; }
    .status-pending { background: #ffa502; color: white; }

    .booking-details {
        padding: 25px;
    }

    .trip-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 15px;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        font-size: 0.95rem;
        color: #555;
    }

    .info-row span {
        font-weight: 600;
        color: #1a1a1a;
    }

    .divider {
        height: 1px;
        background: #eee;
        margin: 15px 0;
    }

    .total-paid {
        font-size: 1.2rem;
        font-weight: 800;
        color: #ff9f1c;
        text-align: right;
    }

    .empty-state {
        text-align: center;
        padding: 80px 20px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }
    .empty-state h2 { font-size: 2rem; color: #1a1a1a; margin-bottom: 15px; }
    .empty-state p { color: #666; margin-bottom: 25px; }
    .btn-explore { background: #ff9f1c; color: #1a1a1a; padding: 12px 30px; border-radius: 30px; font-weight: bold; text-decoration: none; display: inline-block; transition: 0.3s; }
    .btn-explore:hover { background: #1a1a1a; color: #ff9f1c; }

</style>

<div class="page-header">
    <h1>My Expeditions</h1>
    <p>Manage and view all your upcoming and past adventures.</p>
</div>

<div class="container">
    <?php if(count($bookings) > 0): ?>
        <div class="booking-grid">
            <?php 
            foreach($bookings as $b): 
                // Default image if admin didn't upload one
                $img_src = !empty($b['image_path']) ? $b['image_path'] : 'https://images.unsplash.com/photo-1626714486667-17eb4132801e?q=80&w=2070';
                
                // Status Badge Color Logic
                $badge_class = 'status-pending';
                if ($b['payment_status'] == 'Paid') $badge_class = 'status-paid';
                elseif ($b['payment_status'] == 'Unpaid') $badge_class = 'status-unpaid';
            ?>
            <div class="booking-card">
                <div class="status-badge <?= $badge_class ?>"><?= strtoupper($b['payment_status']) ?></div>
                <img src="<?= htmlspecialchars($img_src) ?>" alt="Trip Image" class="booking-img">
                
                <div class="booking-details">
                    <h3 class="trip-title"><?= htmlspecialchars($b['trip_title']) ?></h3>
                    
                    <div class="info-row">
                        <label>Booking ID:</label>
                        <span>#<?= $b['id'] ?></span>
                    </div>
                    <div class="info-row">
                        <label>Booking Date:</label>
                        <span><?= date('d M Y', strtotime($b['booked_at'])) ?></span>
                    </div>
                    <div class="info-row">
                        <label>Travel Mode:</label>
                        <span><?= htmlspecialchars($b['travel_mode'] ?? 'Standard') ?> (<?= $b['total_persons'] ?? 1 ?> Pax)</span>
                    </div>
                    <div class="info-row">
                        <label>Payment Type:</label>
                        <span><?= htmlspecialchars($b['payment_type'] ?? 'N/A') ?></span>
                    </div>

                    <div class="divider"></div>
                    
                    <div class="total-paid">
                        Amount: ₹<?= number_format($b['amount_paid'] ?? 0) ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h2>No Trips Booked Yet! 🏔️</h2>
            <p>Looks like you haven't started your adventure with us. The mountains are calling!</p>
            <a href="index.php#trips" class="btn-explore">Explore Trips</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>