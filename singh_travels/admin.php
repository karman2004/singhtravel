<?php
session_start();
require_once 'config/db.php';

// PHPMailer includes for Broadcast
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// ==========================================
// 1. ADMIN CREDENTIALS
// ==========================================
$admin_email = "karmansach180@gmail.com"; 
$admin_password = "karmansingh12"; 

// Flash Message System
$message = '';
if (isset($_SESSION['flash_msg'])) {
    $message = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']); 
}

// ==========================================
// 2. LOGIN LOGIC
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login_admin'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($email === $admin_email && $password === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $message = "<div class='bg-red-500/20 text-red-400 p-3 rounded mb-4'>Access Denied! Invalid Email or Password.</div>";
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged_in']);
    header("Location: admin.php");
    exit;
}

if (!isset($_SESSION['admin_logged_in'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Login | Singh Travels</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style> body { background: #1a1a1a; } </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="bg-[#242424] p-8 rounded-xl shadow-2xl w-full max-w-md border border-gray-700">
        <h2 class="text-3xl text-[#ff9f1c] font-bold text-center mb-6">Admin Secure Login</h2>
        <?= $message ?>
        <form method="POST" class="space-y-4">
            <div>
                <label class="text-gray-300">Admin Email</label>
                <input type="email" name="email" required class="w-full mt-1 p-3 bg-black/50 border border-gray-600 rounded text-white focus:border-[#ff9f1c] outline-none">
            </div>
            <div>
                <label class="text-gray-300">Password</label>
                <input type="password" name="password" required class="w-full mt-1 p-3 bg-black/50 border border-gray-600 rounded text-white focus:border-[#ff9f1c] outline-none">
            </div>
            <button type="submit" name="login_admin" class="w-full bg-[#ff9f1c] text-black font-bold py-3 rounded hover:bg-orange-500 transition">Enter Dashboard</button>
        </form>
    </div>
</body>
</html>
<?php 
exit; 
endif; 

// ==========================================
// 3. ADMIN DASHBOARD LOGIC (CRUD & BROADCAST)
// ==========================================

// --- DELETE TRIP LOGIC (FIXED) ---
if (isset($_GET['delete_trip'])) {
    $id = $_GET['delete_trip'];
    try {
        // Step 1: Pehle is trip se judi saari bookings delete karo
        $pdo->prepare("DELETE FROM bookings WHERE trip_id = ?")->execute([$id]);
        
        // Step 2: Ab aaram se main trip delete ho jayegi
        $pdo->prepare("DELETE FROM trips WHERE id = ?")->execute([$id]);
        
        $_SESSION['flash_msg'] = "<script>alert('Trip and its related bookings deleted successfully!');</script>";
        $_SESSION['active_tab'] = 'trips';
    } catch(PDOException $e) {
        $_SESSION['flash_msg'] = "<script>alert('System Error: Could not delete trip. ".addslashes($e->getMessage())."');</script>";
    }
    header("Location: admin.php");
    exit;
}

// --- DELETE ANNOUNCEMENT LOGIC ---
if (isset($_GET['delete_announcement'])) {
    $id = $_GET['delete_announcement'];
    $pdo->prepare("DELETE FROM announcements WHERE id = ?")->execute([$id]);
    $_SESSION['flash_msg'] = "<script>alert('Announcement Deleted!');</script>";
    $_SESSION['active_tab'] = 'broadcast';
    header("Location: admin.php");
    exit;
}

// A. ADD NEW TRIP LOGIC
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_trip'])) {
    $title = $_POST['title'];
    $duration = $_POST['duration'];
    $price = $_POST['price'];
    $description = $_POST['description'];
    
    $image_path = '';
    if (isset($_FILES['trip_image']) && $_FILES['trip_image']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_name = time() . '_' . basename($_FILES['trip_image']['name']);
        $target_file = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['trip_image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO trips (title, duration, price, description, image_path) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $duration, $price, $description, $image_path])) {
            $_SESSION['flash_msg'] = "<script>alert('Trip Added Successfully!');</script>";
            header("Location: admin.php");
            exit;
        }
    } catch(PDOException $e) {
        $_SESSION['flash_msg'] = "<script>alert('Error adding trip: ".addslashes($e->getMessage())."');</script>";
        header("Location: admin.php");
        exit;
    }
}

// B. BROADCAST LOGIC
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_broadcast'])) {
    $subject = $_POST['b_subject'];
    $body_msg = $_POST['b_message'];

    try {
        $insert_stmt = $pdo->prepare("INSERT INTO announcements (subject, message) VALUES (?, ?)");
        $insert_stmt->execute([$subject, $body_msg]);
    } catch(PDOException $e) {
        // Handle DB error
    }

    $stmt = $pdo->query("SELECT email FROM users WHERE is_verified = 1");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($users) > 0) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'singhtravells1@gmail.com'; 
            $mail->Password   = 'mdbfcrncbxvoyuit'; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            
            $mail->SMTPOptions = array(
                'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true)
            );

            $mail->setFrom('singhtravells1@gmail.com', 'Singh Travels');
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = "<div style='font-family: Arial; padding: 20px; border:1px solid #ddd;'><h3>Hello Explorer!</h3><p>$body_msg</p><br><b>Regards, <br>Singh Travels Team</b></div>";

            foreach ($users as $u) {
                $mail->addBCC($u['email']);
            }

            $mail->send();
            $_SESSION['flash_msg'] = "<script>alert('Broadcast sent via email & saved to website successfully!');</script>";
            $_SESSION['active_tab'] = 'broadcast'; 
            header("Location: admin.php");
            exit;
        } catch (Exception $e) {
            $_SESSION['flash_msg'] = "<script>alert('Announcement saved to website successfully!\\n\\n(Note: Emails were not sent because SMTP App Password is not set up properly yet.)');</script>";
            $_SESSION['active_tab'] = 'broadcast';
            header("Location: admin.php");
            exit;
        }
    } else {
        $_SESSION['flash_msg'] = "<script>alert('Broadcast saved to website! No verified users found for email.');</script>";
        $_SESSION['active_tab'] = 'broadcast';
        header("Location: admin.php");
        exit;
    }
}

$active_tab = $_SESSION['active_tab'] ?? 'trips';
unset($_SESSION['active_tab']); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Singh Travels</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: { colors: { brand: '#ff9f1c', dark: '#141414', panel: '#1e1e1e' } } } }
    </script>
    <style> body { font-family: 'Poppins', sans-serif; background: #0a0a0a; color: white; } </style>
</head>
<body class="flex h-screen overflow-hidden">
    <?= $message ?>

    <aside class="w-64 bg-dark border-r border-gray-800 flex flex-col justify-between">
        <div>
            <div class="p-6 border-b border-gray-800">
                <h1 class="text-2xl font-bold text-brand">Admin Panel</h1>
                <p class="text-xs text-gray-500 mt-1">Singh Travels Server</p>
            </div>
            <nav class="mt-6">
                <button onclick="showTab('trips')" class="w-full text-left px-6 py-3 text-gray-300 hover:bg-gray-800 hover:text-brand transition focus:bg-gray-800 border-l-4 border-transparent focus:border-brand">🗺️ Manage Trips</button>
                <button onclick="showTab('bookings')" class="w-full text-left px-6 py-3 text-gray-300 hover:bg-gray-800 hover:text-brand transition focus:bg-gray-800 border-l-4 border-transparent focus:border-brand">📝 View Bookings</button>
                <button onclick="showTab('broadcast')" class="w-full text-left px-6 py-3 text-gray-300 hover:bg-gray-800 hover:text-brand transition focus:bg-gray-800 border-l-4 border-transparent focus:border-brand">📢 Broadcast</button>
            </nav>
        </div>
        <div class="p-4 border-t border-gray-800">
            <a href="?logout=true" class="block text-center text-red-500 hover:bg-red-500 hover:text-white border border-red-500 py-2 rounded transition">Logout</a>
        </div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto">
        
        <div id="tab-trips" class="tab-content hidden">
            <h2 class="text-3xl font-bold mb-6">Add New Trip</h2>
            <div class="bg-panel p-6 rounded-xl border border-gray-800">
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm text-gray-400">Trip Title</label>
                            <input type="text" name="title" required class="w-full mt-1 p-3 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none">
                        </div>
                        <div>
                            <label class="text-sm text-gray-400">Duration</label>
                            <input type="text" name="duration" required class="w-full mt-1 p-3 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none">
                        </div>
                        <div>
                            <label class="text-sm text-gray-400">Price (in ₹)</label>
                            <input type="number" name="price" required class="w-full mt-1 p-3 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none">
                        </div>
                        <div>
                            <label class="text-sm text-gray-400">Upload Trip Image</label>
                            <input type="file" name="trip_image" accept="image/*" required class="w-full mt-1 p-2 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="text-sm text-gray-400">Description</label>
                        <textarea name="description" rows="4" required class="w-full mt-1 p-3 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none"></textarea>
                    </div>
                    <button type="submit" name="add_trip" class="bg-brand text-black font-bold px-6 py-3 rounded hover:bg-orange-500">Publish Trip</button>
                </form>
            </div>
            
            <h3 class="text-xl font-bold mt-10 mb-4">Active Trips</h3>
            <div class="bg-panel border border-gray-800 rounded-xl overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-gray-800">
                        <tr>
                            <th class="p-4">ID</th>
                            <th class="p-4">Title</th>
                            <th class="p-4">Price</th>
                            <th class="p-4">Date Added</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-800">
                        <?php
                        $trips = $pdo->query("SELECT * FROM trips ORDER BY id DESC")->fetchAll();
                        foreach($trips as $t): ?>
                        <tr class="hover:bg-gray-800/50">
                            <td class="p-4">#<?= $t['id'] ?></td>
                            <td class="p-4 font-bold text-brand"><?= htmlspecialchars($t['title']) ?></td>
                            <td class="p-4">₹<?= $t['price'] ?></td>
                            <td class="p-4 text-gray-500 text-sm">
                                <?= (!empty($t['created_at'])) ? date('d M Y', strtotime($t['created_at'])) : 'N/A' ?>
                            </td>
                            <td class="p-4 text-right">
                                <a href="?delete_trip=<?= $t['id'] ?>" onclick="return confirm('DHYAN DEIN: Kya aap wakai is trip ko delete karna chahte hain? Is se judi hui saari bookings bhi delete ho jayengi!')" class="text-red-500 hover:text-red-400 text-sm border border-red-500/50 px-3 py-1 rounded hover:bg-red-500/10">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

      <div id="tab-bookings" class="tab-content hidden">
    <h2 class="text-3xl font-bold mb-6">Recent Bookings</h2>
    <div class="bg-panel border border-gray-800 rounded-xl overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-800">
                <tr>
                    <th class="p-4">Booking ID</th>
                    <th class="p-4">User Details</th>
                    <th class="p-4">Trip Info</th>
                    <th class="p-4">Payment</th>
                    <th class="p-4">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-800">
                <?php
                $b_stmt = $pdo->query("SELECT b.*, u.username, u.email, u.phone, t.title AS trip_title FROM bookings b JOIN users u ON b.user_id = u.id JOIN trips t ON b.trip_id = t.id ORDER BY b.id DESC");
                while($b = $b_stmt->fetch()): 
                    $statusColor = $b['payment_status'] == 'Paid' ? 'text-green-400 bg-green-400/10' : 'text-red-400 bg-red-400/10';
                ?>
                <tr class="hover:bg-gray-800/50">
                    <td class="p-4">#<?= $b['id'] ?></td>
                    <td class="p-4">
                        <div class="font-bold"><?= htmlspecialchars($b['username']) ?></div>
                        <div class="text-xs text-gray-400"><?= htmlspecialchars($b['email']) ?> | <?= htmlspecialchars($b['phone']) ?></div>
                        <?php if(isset($b['travel_mode'])): ?>
                            <div class="text-xs text-brand mt-1"><?= $b['travel_mode'] ?> (<?= $b['total_persons'] ?> Pax)</div>
                        <?php endif; ?>
                    </td>
                    <td class="p-4 font-bold text-gray-200"><?= htmlspecialchars($b['trip_title'] ?? 'Trip #'.$b['trip_id']) ?></td>
                    <td class="p-4">
                        <span class="px-3 py-1 rounded-full text-xs font-bold <?= $statusColor ?>"><?= $b['payment_status'] ?></span>
                        <?php if(isset($b['payment_type'])): ?>
                            <div class="text-xs text-gray-400 mt-1"><?= $b['payment_type'] ?> (₹<?= $b['amount_paid'] ?>)</div>
                        <?php endif; ?>
                    </td>
                    <td class="p-4 text-gray-500 text-sm">
                        <?= (!empty($b['booked_at'])) ? date('d M, h:i A', strtotime($b['booked_at'])) : 'N/A' ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

        <div id="tab-broadcast" class="tab-content hidden">
            <div class="max-w-4xl">
                <h2 class="text-3xl font-bold mb-2">Announcement Broadcast</h2>
                <p class="text-gray-400 mb-6">Post announcements to the main page and email all verified users.</p>
                
                <div class="bg-panel p-6 rounded-xl border border-gray-800 mb-10">
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="text-sm text-gray-400">Subject / Headline</label>
                            <input type="text" name="b_subject" placeholder="e.g. 🎒 New Spiti Valley Trip Announced!" required class="w-full mt-1 p-3 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none">
                        </div>
                        <div>
                            <label class="text-sm text-gray-400">Message Content (HTML Allowed)</label>
                            <textarea name="b_message" rows="6" placeholder="Write your announcement here..." required class="w-full mt-1 p-3 bg-black border border-gray-700 rounded text-white focus:border-brand outline-none"></textarea>
                        </div>
                        <button type="submit" name="send_broadcast" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded flex justify-center items-center gap-2 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            Post Announcement
                        </button>
                    </form>
                </div>

                <h3 class="text-xl font-bold mb-4">Past Announcements</h3>
                <div class="bg-panel border border-gray-800 rounded-xl overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-gray-800">
                            <tr>
                                <th class="p-4">Subject</th>
                                <th class="p-4">Message Preview</th>
                                <th class="p-4">Date Posted</th>
                                <th class="p-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-800">
                            <?php
                            $announcements = $pdo->query("SELECT * FROM announcements ORDER BY id DESC")->fetchAll();
                            
                            if (count($announcements) > 0):
                                foreach($announcements as $a): 
                            ?>
                            <tr class="hover:bg-gray-800/50">
                                <td class="p-4 font-bold text-brand"><?= htmlspecialchars($a['subject']) ?></td>
                                <td class="p-4 text-gray-400 text-sm">
                                    <?= htmlspecialchars(substr(strip_tags($a['message']), 0, 60)) ?>...
                                </td>
                                <td class="p-4 text-gray-500 text-sm">
                                    <?= (!empty($a['created_at'])) ? date('d M Y, h:i A', strtotime($a['created_at'])) : 'N/A' ?>
                                </td>
                                <td class="p-4 text-right">
                                    <a href="?delete_announcement=<?= $a['id'] ?>" onclick="return confirm('Delete this announcement? It will be removed from the main page too.')" class="text-red-500 hover:text-red-400 text-sm border border-red-500/50 px-3 py-1 rounded hover:bg-red-500/10">Delete</a>
                                </td>
                            </tr>
                            <?php 
                                endforeach; 
                            else: 
                            ?>
                            <tr>
                                <td colspan="4" class="p-4 text-center text-gray-500">No past announcements found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>

    <script>
        function showTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.getElementById('tab-' + tabId).classList.remove('hidden');
        }
        
        showTab('<?= $active_tab ?>');
    </script>
</body>
</html>