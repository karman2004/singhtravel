<?php
session_start();
require_once 'config/db.php';

// PHPMailer classes ko include karna
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- ACTION 1: SEND OTP (Email Only) ---
    if ($action === 'send_otp') {
        $contact = trim($_POST['contact']); 
        
        if (empty($contact)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter Email']);
            exit;
        }

        if (!filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid Email address.']);
            exit;
        }

        // Generate 6-digit OTP
        $otp = rand(100000, 999999);
        
        // Session mein save karein
        $_SESSION['temp_contact'] = $contact;
        $_SESSION['temp_otp'] = $otp;

        require 'PHPMailer/Exception.php';
        require 'PHPMailer/PHPMailer.php';
        require 'PHPMailer/SMTP.php';

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'singhtravells1@gmail.com'; 
            $mail->Password   = 'mdbfcrncbxvoyuit'; // Apna App Password yahan rakhein
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $mail->setFrom('singhtravells1@gmail.com', 'Singh Travels'); 
            $mail->addAddress($contact);

            $mail->isHTML(true);
            $mail->Subject = 'Your Verification OTP - Singh Travels';
            $mail->Body    = "
            <div style='font-family: Arial, sans-serif; padding: 20px; background-color: #f4f7f6; text-align: center;'>
                <h2 style='color: #ff9f1c;'>Singh Travels</h2>
                <p style='color: #333; font-size: 16px;'>Hello,</p>
                <p style='color: #333; font-size: 16px;'>Your One Time Password (OTP) for account verification is:</p>
                <div style='background-color: #1a1a1a; color: #ff9f1c; padding: 15px; font-size: 24px; font-weight: bold; display: inline-block; border-radius: 8px; margin: 20px 0; letter-spacing: 2px;'>
                    $otp
                </div>
                <p style='color: #777; font-size: 14px;'>Please do not share this OTP with anyone.</p>
            </div>";

            $mail->send();
            echo json_encode(['status' => 'success', 'message' => 'OTP sent to your email successfully!']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => "OTP sending failed. Error: {$mail->ErrorInfo}"]);
        }
        exit;
    }

    // --- ACTION 2: VERIFY OTP ---
    if ($action === 'verify_otp') {
        $entered_otp = trim($_POST['otp']);

        if (isset($_SESSION['temp_otp']) && $entered_otp == $_SESSION['temp_otp']) {
            $contact = $_SESSION['temp_contact'];
            
            // Check if user already exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$contact]);
            $user = $stmt->fetch();

            if ($user) {
                // User already exists
                echo json_encode(['status' => 'logged_in', 'message' => 'User already exists. You can login directly.']);
            } else {
                // Proceed to registration
                echo json_encode(['status' => 'need_username', 'message' => 'OTP verified.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid OTP. Try again.']);
        }
        exit;
    }

    // --- ACTION 3: LOGIN WITH PASSWORD (NEW) ---
    if ($action === 'login_with_password') {
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Check if user exists aur password match karta hai
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            echo json_encode(['status' => 'success', 'message' => 'Login successful!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Email or Password.']);
        }
        exit;
    }

    // --- ACTION 4: REGISTER WITH PASSWORD (UPDATED) ---
    if ($action === 'register_with_password') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = trim($_POST['password']);

        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Username already taken. Choose another.']);
            exit;
        }

        // Password ko encrypt karna bohot zaroori hai
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user into Database
        $stmt = $pdo->prepare("INSERT INTO users (username, email, phone, password, is_verified) VALUES (?, ?, ?, ?, 1)");
        
        try {
            if ($stmt->execute([$username, $email, $phone, $hashed_password])) {
                $user_id = $pdo->lastInsertId();
                
                // Auto Login
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                unset($_SESSION['temp_otp']); // Clear OTP session

                echo json_encode(['status' => 'success', 'message' => 'Account created successfully!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Database execution failed.']);
            }
        } catch (PDOException $e) {
            // Agar table mein password column nahi hoga toh yahan error aayega
            echo json_encode(['status' => 'error', 'message' => 'DB Error: ' . $e->getMessage()]);
        }
        exit;
    }
}
?>