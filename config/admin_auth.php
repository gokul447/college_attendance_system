<?php
// Always include session security (start session + timeout)
require_once(__DIR__ . "/session_security.php");

// Only admin allowed
if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../admin_login.php");
    exit;
}