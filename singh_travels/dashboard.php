<?php
session_start();
require_once 'config/db.php';

// Agar user logged in nahi hai, toh login page par bhej do
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. Fetch User Details
$u_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$u_stmt->execute([$user_id]);
$user = $u_stmt->fetch();

// 2. Fetch Quick Stats (Total Trips & Total Amount Spent)
$stat_stmt = $pdo->prepare("SELECT COUNT(*) as total_trips, SUM(amount_paid) as total_spent FROM bookings WHERE user_id = ?");
$stat_stmt->execute([$user_id]);
$stats = $stat_stmt->fetch();

// 3. Fetch Recent Bookings (Only Last 3)
$rec_stmt = $pdo->prepare("SELECT b.*, t.title AS trip_title, t.image_path 
                           FROM bookings b 
                           JOIN trips t ON b.trip_id = t.id 
                           WHERE b.user_id = ? 
                           ORDER BY b.id DESC LIMIT 3");
$rec_stmt->execute([$user_id]);
$recent_bookings = $rec_stmt->fetchAll();

include 'includes/header.php';
?>

<style>
    body { background-color: #f4f7f6; }
    
    .dashboard-header {
        background: linear-gradient(135deg, #1a1a1a, #2d3436);
        color: white;
        padding: 50px 8%;
        position: relative;
        overflow: hidden;
    }
    
    .dashboard-header::after {
        content: '🏔️';
        font-size: 150px;
        position: absolute;
        right: 10%;
        top: -20px;
        opacity: 0.1;
        transform: rotate(15deg);
    }

    .welcome-text { font-size: 2.5rem; font-weight: 800; margin-bottom: 5px; }
    .welcome-text span { color: #ff9f1c; }
    .user-email { color: #aaa; font-size: 1rem; }

    .container {
        max-width: 1200px;
        margin: -40px auto 50px auto;
        padding: 0 20px;
        position: relative;
        z-index: 10;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: #fff;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: transform 0.3s;
    }
    
    .stat-card:hover { transform: translateY(-5px); }
    .stat-icon { font-size: 2.5rem; background: rgba(255, 159, 28, 0.1); padding: 15px; border-radius: 12px; }
    .stat-info h3 { font-size: 1.8rem; font-weight: 800; color: #1a1a1a; margin-bottom: 0; }
    .stat-info p { color: #888; font-size: 0.9rem; margin: 0; font-weight: 600; text-transform: uppercase; }

    /* Layout Grid (Main Content & Sidebar) */
    .layout-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 30px;
    }

    @media (max-width: 768px) {
        .layout-grid { grid-template-columns: 1fr; }
    }

    /* Section Styles */
    .section-title { font-size: 1.5rem; font-weight: 700; color: #1a1a1a; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
    .view-all-link { font-size: 0.9rem; color: #ff9f1c; text-decoration: none; font-weight: 600; }
    .view-all-link:hover { text-decoration: underline; }

    .content-box {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    /* Mini Booking List */
    .mini-booking {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid #eee;
    }
    .mini-booking:last-child { border-bottom: none; padding-bottom: 0; }
    .mini-img { width: 80px; height: 80px; border-radius: 8px; object-fit: cover; }
    .mini-details flex-1 { flex: 1; }
    .mini-title { font-weight: 700; color: #1a1a1a; font-size: 1.1rem; margin-bottom: 3px; }
    .mini-meta { color: #666; font-size: 0.85rem; }
    
    .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; }
    .bg-green { background: #2ed573; color: white; }
    .bg-red { background: #ff4757; color: white; }
    .bg-orange { background: #ffa502; color: white; }

    /* Action Buttons */
    .action-btn { display: flex; align-items: center; gap: 10px; background: #f8f9fa; padding: 15px; border-radius: 8px; color: #333; text-decoration: none; font-weight: 600; transition: 0.3s; margin-bottom: 10px; border: 1px solid #eee; }
    .action-btn:hover { background: #ff9f1c; color: white; border-color: #ff9f1c; }
    .action-btn i { font-size: 1.2rem; }
</style>

<div class="dashboard-header">
    <h1 class="welcome-text">Welcome back, <span><?= htmlspecialchars($user['username']) ?></span>!</h1>
    <div class="user-email">✉️ <?= htmlspecialchars($user['email']) ?> | 📱 <?= htmlspecialchars($user['phone'] ?? 'Not provided') ?></div>
</div>

<div class="container">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🎒</div>
            <div class="stat-info">
                <h3><?= $stats['total_trips'] ?? 0 ?></h3>
                <p>Total Trips Booked</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💳</div>
            <div class="stat-info">
                <h3>₹<?= number_format($stats['total_spent'] ?? 0) ?></h3>
                <p>Amount Spent</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🌟</div>
            <div class="stat-info">
                <h3>Explorer</h3>
                <p>User Status</p>
            </div>
        </div>
    </div>

    <div class="layout-grid">
        <div>
            <div class="section-title">
                Recent Bookings
                <a href="my_bookings.php" class="view-all-link">View All</a>
            </div>
            
            <div class="content-box">
                <?php if(count($recent_bookings) > 0): ?>
                    <?php foreach($recent_bookings as $b): 
                        $img = !empty($b['image_path']) ? $b['image_path'] : 'https://images.unsplash.com/photo-1626714486667-17eb4132801e?q=80&w=150';
                        $status_class = ($b['payment_status'] == 'Paid') ? 'bg-green' : (($b['payment_status'] == 'Unpaid') ? 'bg-red' : 'bg-orange');
                    ?>
                        <div class="mini-booking">
                            <img src="<?= htmlspecialchars($img) ?>" class="mini-img" alt="Trip">
                            <div class="mini-details flex-1">
                                <div class="mini-title"><?= htmlspecialchars($b['trip_title'] ?? 'Trip #'.$b['trip_id']) ?></div>
                                <div class="mini-meta">Booked on: <?= date('d M, Y', strtotime($b['booked_at'])) ?></div>
                                <div class="mini-meta">Pax: <?= $b['total_persons'] ?> (<?= $b['travel_mode'] ?>)</div>
                            </div>
                            <div>
                                <span class="status-badge <?= $status_class ?>"><?= strtoupper($b['payment_status']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 30px 0; color: #888;">
                        <span style="font-size: 3rem; display: block; margin-bottom: 10px;">🗺️</span>
                        No recent bookings found.<br>
                        <a href="index.php#trips" style="color: #ff9f1c; font-weight: bold; text-decoration: none; margin-top: 10px; display: inline-block;">Start your first adventure!</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="section-title">Quick Actions</div>
            <div class="content-box" style="padding: 20px;">
                <a href="index.php#trips" class="action-btn">
                    <i>🧭</i> Explore New Trips
                </a>
                <a href="my_bookings.php" class="action-btn">
                    <i>🎟️</i> Manage My Bookings
                </a>
                <a href="settings.php" class="action-btn" ">
                    <i>⚙️</i> Profile Settings
                </a>
                <a href="logout.php" class="action-btn" style="color: #ff4757;">
                    <i>🚪</i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>