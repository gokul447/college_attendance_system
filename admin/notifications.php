<?php
session_start();

// Only admin allowed
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../admin_login.php");
    exit();
}

require_once("../config/db.php");

$success = "";
$error   = "";

// Generate low attendance notifications when form submitted
if (isset($_POST['generate_low_attendance'])) {

    $threshold = 75; // percentage

    // Clear old low_attendance notifications (optional, to avoid duplicates)
    $conn->query("DELETE FROM notifications WHERE type = 'low_attendance'");

    // Find students with attendance < threshold
    $sql = "
        SELECT 
            s.user_id,
            u.name,
            s.register_no,
            COUNT(a.id) AS total_days,
            SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_days
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN attendance a ON a.student_id = s.id
        GROUP BY s.id, s.user_id, u.name, s.register_no
        HAVING total_days > 0 AND (present_days / total_days) * 100 < $threshold
    ";

    $res = $conn->query($sql);
    if ($res === false) {
        $error = "Error generating notifications: " . $conn->error;
    } else {
        if ($res->num_rows > 0) {
            $stmt = $conn->prepare(
                "INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'low_attendance')"
            );
            if (!$stmt) {
                $error = "DB Error (prepare insert): " . $conn->error;
            } else {
                while ($row = $res->fetch_assoc()) {
                    $user_id      = (int)$row['user_id'];
                    $name         = $row['name'];
                    $register_no  = $row['register_no'];
                    $total        = (int)$row['total_days'];
                    $present      = (int)$row['present_days'];
                    $percent      = $total > 0 ? round(($present / $total) * 100, 2) : 0;

                    $msg = "Low attendance: $name (Reg: $register_no) - $percent%";

                    $stmt->bind_param("is", $user_id, $msg);
                    $stmt->execute();
                }
                $stmt->close();
                $success = "Low attendance notifications generated successfully.";
            }
        } else {
            $success = "No students found below $threshold% attendance.";
        }
    }
}

// Fetch all notifications
$notifSql = "
    SELECT 
        n.id,
        n.message,
        n.type,
        n.is_read,
        n.created_at,
        u.name,
        u.email
    FROM notifications n
    JOIN users u ON n.user_id = u.id
    ORDER BY n.created_at DESC
";
$notifRes = $conn->query($notifSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          integrity="sha512-p1CmS8GZPwQaxn4mjqBLnBxGZqFqTty1X5s7oZ4wNG0Ax7Anxr1j7rwhhtjfiPgk41IrT9jpJ1u3tQDXp2v0rQ=="
          crossorigin="anonymous"
          referrerpolicy="no-referrer" />

    <style>
        body { background-color: #f5f5f5; }
        .card { box-shadow: 0 0 8px rgba(0,0,0,0.08); }
        .badge-unread { background-color: #0d6efd; }
        .badge-read { background-color: #6c757d; }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">
        <i class="fa-solid fa-bell me-2"></i>Notifications
    </h3>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="mb-3">
        <a href="dashboard.php" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title mb-3">Generate Low Attendance Notifications</h5>
            <p class="text-muted small">
                This will calculate attendance percentage for all students and create notifications
                for those below 75% attendance.
            </p>
            <form method="post" action="notifications.php">
                <button type="submit" name="generate_low_attendance" class="btn btn-warning">
                    <i class="fa-solid fa-bell-exclamation me-1"></i>
                    Generate Low Attendance Notifications
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-3">All Notifications</h5>
            <?php if ($notifRes && $notifRes->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Message</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th style="width: 90px;">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php while ($n = $notifRes->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($n['name']); ?></td>
                                <td><?php echo htmlspecialchars($n['email']); ?></td>
                                <td><?php echo htmlspecialchars($n['message']); ?></td>
                                <td><?php echo htmlspecialchars($n['type']); ?></td>
                                <td>
                                    <?php if ($n['is_read'] == 0): ?>
                                        <span class="badge badge-unread">Unread</span>
                                    <?php else: ?>
                                        <span class="badge badge-read">Read</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($n['created_at']); ?></td>
                                <td>
                                    <?php if ($n['is_read'] == 0): ?>
                                        <a href="mark_notification_read.php?id=<?php echo $n['id']; ?>"
                                           class="btn btn-sm btn-success">
                                            Mark Read
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No notifications found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>