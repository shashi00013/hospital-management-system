<?php
// includes/auth.php
// Authentication guard and role validation checks

// Ensure session and helper functions are available
require_once __DIR__ . '/functions.php';

/**
 * Checks if the user is logged in. If not, redirects to the login page.
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        set_alert('danger', 'Please log in to access this page.');
        header("Location: ../login.php");
        exit;
    }
}

/**
 * Validates if the logged-in user belongs to any of the allowed roles.
 * If not, redirects to their authorized dashboard or index page.
 * @param array $allowed_roles Array of strings containing roles (e.g. ['admin', 'doctor'])
 */
function check_role($allowed_roles) {
    // 1. Check if logged in first
    check_login();

    // 2. Validate role
    $user_role = $_SESSION['user_role'] ?? '';
    
    if (!in_array($user_role, $allowed_roles)) {
        set_alert('warning', 'Unauthorized access! You do not have permissions to view that page.');
        
        // Redirect to their default dashboard
        if ($user_role === 'admin') {
            header("Location: ../admin/dashboard.php");
        } elseif ($user_role === 'doctor') {
            header("Location: ../doctor/dashboard.php");
        } elseif ($user_role === 'patient') {
            header("Location: ../patient/dashboard.php");
        } else {
            header("Location: ../login.php");
        }
        exit;
    }
}

/**
 * Helper to check if a user is already logged in (e.g., on login/register pages)
 * Redirects them directly to their dashboard.
 */
function redirect_if_logged_in() {
    if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
        $role = $_SESSION['user_role'];
        if ($role === 'admin') {
            header("Location: admin/dashboard.php");
        } elseif ($role === 'doctor') {
            header("Location: doctor/dashboard.php");
        } elseif ($role === 'patient') {
            header("Location: patient/dashboard.php");
        }
        exit;
    }
}
?>
