<?php
// Session start karna zaroori hai taaki hum existing session ko access kar sakein
session_start();

// Saare session variables ko khali (unset) kar dena
$_SESSION = array();

// Agar session cookie use kar raha hai, toh use bhi delete kar dena (Extra security)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Aakhir mein session ko puri tarah destroy kar dena
session_destroy();

// Logout hone ke baad user ko wapas Home Page (index.php) par bhej dena
header("Location: index.php");
exit;
?>