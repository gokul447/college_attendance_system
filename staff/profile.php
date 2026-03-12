<?php
session_start();

// Only staff allowed
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'staff'
) {
    header("Location: ../staff_login.php");
    exit();
}

require_once("../config/db.php");

// Current staff user id
$user_id = (int)$_SESSION['user_id'];

// Fetch staff details from users table
$stmt = $conn->prepare("SELECT name, email, role FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows === 1) {
    $user = $result->fetch_assoc();
} else {
    // fallback
    $user = [
        'name'  => $_SESSION['name'] ?? 'Staff',
        'email' => '',
        'role'  => $_SESSION['role'] ?? 'staff'
    ];
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Staff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap (optional) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background-color: #f5f5f5; }
        .box {
            max-width: 500px;
            margin: 40px auto;
            background: #fff;
            padding: 20px 25px;
            border-radius: 8px;
            box-shadow: 0 0 8px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>

<div class="box">
    <h3 class="mb-3">My Profile</h3>

    <div class="mb-2">
        <strong>Name:</strong><br>
        <?php echo htmlspecialchars($user['name']); ?>
    </div>

    <div class="mb-2">
        <strong>Email:</strong><br>
        <?php echo htmlspecialchars($user['email']); ?>
    </div>

    <div class="mb-3">
        <strong>Role:</strong><br>
        <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
    </div>

    <p class="text-muted small mb-3">
        (Future enhancement: Staff can edit profile and change password here.)
    </p>

    <a href="dashboard.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
</div>

</body>
</html>