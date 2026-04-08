<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}

// === ADMIN CHECK LOGIC ===
$is_admin = false;
$admin_email = 'karmansach180@gmail.com'; // Aapki manual Admin ID

// Agar user logged in hai aur database connection ($pdo) available hai
if (isset($_SESSION['user_id']) && isset($pdo)) {
    // Database se user ki email nikal rahe hain
    $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $current_user_email = $stmt->fetchColumn();
    
    // Agar email match ho gayi, toh is_admin ko true kar do
    if ($current_user_email === $admin_email) {
        $is_admin = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Singh Travels - Explore the Unexplored</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* --- Base Reset --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f4f7f6; 
        }

        /* --- Modern Navbar Styling --- */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 8%;
            background: rgba(20, 20, 20, 0.85);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        /* --- Logo --- */
        .logo a {
            color: #ff9f1c; 
            font-size: 28px;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: color 0.3s ease, transform 0.3s ease;
            display: inline-block;
        }

        .logo a:hover {
            color: #ffffff;
            transform: scale(1.02);
        }

        /* --- Navigation Links --- */
        .nav-links {
            list-style: none;
            display: flex;
            align-items: center;
            gap: 40px; 
        }

        .nav-links li {
            position: relative;
        }

        .nav-links a.nav-item {
            color: #e0e0e0;
            text-decoration: none;
            font-size: 16px;
            font-weight: 500;
            padding: 5px 0;
            transition: color 0.3s ease;
        }

        /* Smooth Center-Out Underline Animation */
        .nav-links a.nav-item::after {
            content: '';
            position: absolute;
            width: 100%;
            transform: scaleX(0);
            height: 2px;
            bottom: -2px;
            left: 0;
            background-color: #ff9f1c;
            transform-origin: bottom right;
            transition: transform 0.3s ease-out;
        }

        .nav-links a.nav-item:hover {
            color: #ff9f1c;
        }

        .nav-links a.nav-item:hover::after {
            transform: scaleX(1);
            transform-origin: bottom left;
        }

        /* --- Modern Buttons --- */
        .btn-primary {
            background: linear-gradient(135deg, #ff9f1c, #f77f00);
            color: #ffffff !important;
            padding: 10px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 15px rgba(255, 159, 28, 0.4);
            display: inline-block;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 159, 28, 0.6);
            color: #fff !important;
        }

        /* --- User Profile Dropdown --- */
        .user-dropdown-container {
            position: relative;
            cursor: pointer;
        }

        .user-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #fff;
            font-weight: 500;
            padding: 8px 15px;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            user-select: none;
        }

        .user-toggle:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: #ff9f1c;
        }

        .arrow-icon {
            font-size: 12px;
            transition: transform 0.3s ease;
        }

        .user-dropdown-container.active .arrow-icon {
            transform: rotate(180deg);
        }

        /* Dropdown Menu Styling */
        .dropdown-menu {
            position: absolute;
            top: 130%;
            right: 0;
            width: 200px;
            background: rgba(25, 25, 25, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 10px 0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            
            opacity: 0;
            visibility: hidden;
            transform: translateY(15px);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .user-dropdown-container.active .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: block;
            padding: 12px 20px;
            color: #d1d1d1;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .dropdown-menu a:hover {
            background: rgba(255, 159, 28, 0.1);
            color: #ff9f1c;
            padding-left: 25px; 
        }

        .dropdown-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 5px 0;
        }

        .text-danger:hover {
            color: #ff4757 !important;
            background: rgba(255, 71, 87, 0.1) !important;
        }

        /* --- Mobile Responsiveness --- */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                padding: 15px 5%;
                gap: 20px;
            }
            .nav-links {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
            .dropdown-menu {
                right: 50%;
                transform: translateX(50%) translateY(15px);
            }
            .user-dropdown-container.active .dropdown-menu {
                transform: translateX(50%) translateY(0);
            }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="logo">
        <a href="index.php">Singh Travels</a>
    </div>
    
    <ul class="nav-links">
        <li><a href="index.php" class="nav-item">Home</a></li>
        <li><a href="index.php#trips" class="nav-item">Explore Trips</a></li>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <li class="user-dropdown-container" onclick="toggleDropdown(event)">
                <div class="user-toggle">
                    <span>Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <span class="arrow-icon">&#9660;</span>
                </div>
                
                <div class="dropdown-menu" id="profileDropdown">
                    <a href="dashboard.php">Dashboard</a>
                    <a href="my_bookings.php">My Bookings</a>
                    <a href="settings.php">Settings</a>
                    
                    <?php if($is_admin): ?>
                        <div class="dropdown-divider"></div>
                        <a href="admin.php" style="color: #ff9f1c; font-weight: 600;">👑 Admin Panel</a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="text-danger">Logout</a>
                </div>
            </li>
        <?php else: ?>
            <li><a href="login.php" class="btn-primary">Sign In / Sign Up</a></li>
        <?php endif; ?>
    </ul>
</nav>

<script>
    function toggleDropdown(event) {
        event.stopPropagation(); 
        const container = event.currentTarget;
        container.classList.toggle('active');
    }

    // Close dropdown if clicked anywhere else on the screen
    window.onclick = function(event) {
        const containers = document.getElementsByClassName('user-dropdown-container');
        for (let i = 0; i < containers.length; i++) {
            if (containers[i].classList.contains('active')) {
                containers[i].classList.remove('active');
            }
        }
    }
</script>

</body>
</html>