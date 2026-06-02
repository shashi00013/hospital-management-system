<?php
// includes/functions.php
// Common utility functions for the Hospital Management System

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitizes input data to prevent Cross-Site Scripting (XSS)
 * @param string $data Raw input data
 * @return string Sanitized data
 */
function sanitize($data) {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generates or retrieves a secure CSRF token for forms
 * @return string CSRF token
 */
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies if the provided CSRF token matches the session token
 * @param string $token Token from request
 * @return bool True if valid, false otherwise
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sets a flash message alert in the session
 * @param string $type alert type (success, danger, warning, info)
 * @param string $message message text
 */
function set_alert($type, $message) {
    $_SESSION['alert'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Renders the pending session alerts and clears them
 */
function display_alerts() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        
        $type = sanitize($alert['type']);
        $message = sanitize($alert['message']);
        
        // Return alert html markup using Bootstrap 5 classes
        echo "
        <div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
            {$message}
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>";
    }
}

/**
 * Log activities to the database
 * @param PDO $pdo Database connection instance
 * @param int|null $user_id User ID or null
 * @param string $action Action description
 * @param string|null $details More details
 */
function log_activity($pdo, $user_id, $action, $details = null) {
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $details, $ip_address]);
    } catch (Exception $e) {
        // Fail silently or handle error appropriately in college projects
    }
}

/**
 * Formats a raw date to a more human-readable format
 * @param string $date Raw date string
 * @return string Formatted date
 */
function format_date($date) {
    if (empty($date)) return '';
    return date('d M Y', strtotime($date));
}

/**
 * Formats a raw time to 12-hour AM/PM format
 * @param string $time Raw time string
 * @return string Formatted time
 */
function format_time($time) {
    if (empty($time)) return '';
    return date('h:i A', strtotime($time));
}
?>
