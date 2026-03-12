<?php
// Always include session security
require_once(__DIR__ . "/session_security.php");

// Only staff allowed
if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'staff'
) {
    header("Location: ../staff_login.php");
    exit;
}