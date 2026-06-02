<?php
// logout.php
// Ends user session and performs secure redirect

require_once 'includes/functions.php';
require_once 'config/db.php';

// Log logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    try {
        log_activity($pdo, $_SESSION['user_id'], "Account Logout", "User manually logged out of system");
    } catch (Exception $e) {
        // Fail silently
    }
}

// Unset all session variables
$_SESSION = [];

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Start a new session just to show the redirect flash message
session_start();
set_alert('info', 'You have been logged out successfully.');

// Redirect to login page
header("Location: login.php");
exit;
?>
