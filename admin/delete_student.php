<?php
session_start();

// Only admin
if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../admin_login.php");
    exit;
}

require_once("../config/db.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_students.php");
    exit;
}

$student_id = (int)$_GET['id'];

// Find user_id for this student
$stmt = $conn->prepare("SELECT user_id FROM students WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header("Location: manage_students.php");
    exit;
}

$row    = $res->fetch_assoc();
$user_id = (int)$row['user_id'];

// Delete attendance records first (because of foreign key)
$delAtt = $conn->prepare("DELETE FROM attendance WHERE student_id = ?");
$delAtt->bind_param("i", $student_id);
$delAtt->execute();

// Delete from students table
$delStu = $conn->prepare("DELETE FROM students WHERE id = ?");
$delStu->bind_param("i", $student_id);
$delStu->execute();

// Delete from users table
$delUser = $conn->prepare("DELETE FROM users WHERE id = ?");
$delUser->bind_param("i", $user_id);
$delUser->execute();

header("Location: manage_students.php?msg=deleted");
exit;