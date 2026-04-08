<?php
session_start();
require_once 'config/db.php';

// Agar user logged in nahi hai, toh login page par bhej do
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// ==========================================
// HANDLE PROFILE UPDATE
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_username = trim($_POST['username']);
    $new_phone = trim($_POST['phone']);

    // Check karein ki naya username pehle se kisi aur ne toh nahi le rakha
    $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $check_stmt->execute([$new_username, $user_id]);
    
    if ($check_stmt->fetch()) {
        $message = "<div class='alert-error'>❌ This username is already taken. Please choose another.</div>";
    } else {
        // Profile update karein
        $update_stmt = $pdo->prepare("UPDATE users SET username = ?, phone = ? WHERE id = ?");
        if ($update_stmt->execute([$new_username, $new_phone, $user_id])) {
            
            // Session me bhi naam update kar do taaki Navbar me turant change ho jaye
            $_SESSION['username'] = $new_username; 
            
            $message = "<div class='alert-success'>✅ Profile updated successfully!</div>";
        } else {
            $message = "<div class='alert-error'>❌ Failed to update profile. Please try again.</div>";
        }
    }
}

// Fetch Latest User Data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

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
    
    .settings-container {
        max-width: 700px;
        margin: 0 auto;
        padding: 0 20px 80px 20px;
    }

    .settings-card {
        background: #fff;
        padding: 40px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    .form-group {
        margin-bottom: 25px;
    }
    
    .form-group label {
        display: block;
        font-weight: 700;
        margin-bottom: 8px;
        color: #1a1a1a;
    }

    .form-group input {
        width: 100%;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
        background: #fcfcfc;
    }

    .form-group input:focus {
        border-color: #ff9f1c;
        box-shadow: 0 0 0 3px rgba(255, 159, 28, 0.2);
        outline: none;
        background: #fff;
    }

    /* Readonly Email Styling */
    .form-group input[readonly] {
        background-color: #f0f0f0;
        color: #888;
        cursor: not-allowed;
        border-color: #eee;
    }
    
    .email-badge {
        font-size: 0.8rem;
        background: #2ed573;
        color: white;
        padding: 3px 8px;
        border-radius: 12px;
        margin-left: 10px;
        font-weight: normal;
    }

    .btn-save {
        background: #ff9f1c;
        color: #1a1a1a;
        padding: 16px 30px;
        border: none;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: 800;
        cursor: pointer;
        transition: 0.3s;
        width: 100%;
        margin-top: 10px;
    }

    .btn-save:hover {
        background: #1a1a1a;
        color: #ff9f1c;
    }

    .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 25px; text-align: center; border: 1px solid #c3e6cb; font-weight: bold;}
    .alert-error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 25px; text-align: center; border: 1px solid #f5c6cb; font-weight: bold;}

    @media (max-width: 768px) {
        .settings-card { padding: 25px; }
    }
</style>

<div class="page-header">
    <h1>Account Settings</h1>
    <p>Manage your personal information and contact details.</p>
</div>

<div class="settings-container">
    <div class="settings-card">
        
        <?= $message ?> <form method="POST">
            <div class="form-group">
                <label>Display Name (Username)</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>

            <div class="form-group">
                <label>Email Address <span class="email-badge">Verified via OTP</span></label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly title="Email cannot be changed as it is used for secure login.">
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" pattern="[0-9]{10}" placeholder="10-digit mobile number" required>
            </div>

            <button type="submit" name="update_profile" class="btn-save">
                💾 Save Changes
            </button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>