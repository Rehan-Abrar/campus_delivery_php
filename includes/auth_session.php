"<?php
// Session authentication checker
// Validates if user is logged in and redirects to login if not

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user session exists
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    // Store the current page to redirect back after login
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    
    // Redirect to login page
    header("Location: /campus_delivery_php/auth/login.php");
    exit();
}

// Optional: Check if session has expired (30 minutes of inactivity)
$session_timeout = 1800; // 30 minutes in seconds

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $session_timeout) {
    // Session expired
    session_unset();
    session_destroy();
    header("Location: /campus_delivery_php/auth/login.php?error=session_expired");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Set user variables for easy access
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Function to check if user has specific role
function check_role($required_role) {
    if ($_SESSION['user_role'] !== $required_role) {
        header("Location: /campus_delivery_php/index.php?error=unauthorized");
        exit();
    }
}

// Function to check if user has one of multiple roles
function check_roles($required_roles) {
    if (!in_array($_SESSION['user_role'], $required_roles)) {
        header("Location: /campus_delivery_php/index.php?error=unauthorized");
        exit();
    }
}
?>
" 
