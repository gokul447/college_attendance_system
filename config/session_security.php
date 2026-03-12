<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout in seconds (30 minutes)
$timeout = 1800;

// If last activity older than timeout → logout
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {
    session_unset();
    session_destroy();

    // Redirect to login with timeout message
    // Path: from admin/ or staff/ pages -> ../staff_login.php or ../admin_login.php
    header("Location: ../staff_login.php?timeout=1");
    exit;
}

// Update last activity time
$_SESSION['LAST_ACTIVITY'] = time();

// Optional: regenerate session ID sometimes (security)
if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} elseif (time() - $_SESSION['CREATED'] > 600) { // 10 minutes
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}