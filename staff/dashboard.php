<?php
session_start();

// Only STAFF allowed
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'staff'
) {
    header("Location: ../staff_login.php");
    exit();
}

require_once("../config/db.php");

// ---------- STATS ----------

// Total students
$total_students = 0;
$res = $conn->query("SELECT COUNT(*) AS c FROM students");
if ($res) {
    $row = $res->fetch_assoc();
    $total_students = (int)$row['c'];
}

// Today's attendance summary
$today         = date('Y-m-d');
$today_total   = 0;
$today_present = 0;
$today_absent  = 0;

$res = $conn->query("
    SELECT 
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present
    FROM attendance
    WHERE date = '$today'
");
if ($res) {
    $row = $res->fetch_assoc();
    $today_total   = (int)$row['total'];
    $today_present = (int)$row['present'];
    $today_absent  = $today_total - $today_present;
}

// Last 7 days summary
$last7 = [];
$last7Sql = "
    SELECT 
        date,
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present
    FROM attendance
    WHERE date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY date
    ORDER BY date ASC
";
$res = $conn->query($last7Sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $row['absent'] = (int)$row['total'] - (int)$row['present'];
        $last7[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
          crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        body {
            min-height: 100vh;
            margin: 0;
            background: radial-gradient(circle at top left, #0ea5e9, #1e293b);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .card, .card-stat {
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.95);
            box-shadow: 0 12px 30px rgba(15,23,42,0.35);
        }
        .navbar {
            backdrop-filter: blur(10px);
            background: rgba(15,23,42,0.95) !important;
        }
        .sidebar {
            position: fixed;
            top: 56px;
            left: 0;
            bottom: 0;
            width: 230px;
            background-color: rgba(15,23,42,0.97);
            border-right: 1px solid #111827;
            box-shadow: 2px 0 8px rgba(0,0,0,0.35);
            transform: translateX(-100%);
            transition: transform 0.3s ease;
            z-index: 1040;
            padding-top: 1rem;
            color: #e5e7eb;
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .sidebar .nav-link {
            color: #e5e7eb;
        }
        .sidebar .nav-link.active {
            background-color: #0ea5e9;
            color: #0f172a;
        }
        .sidebar .nav-link i {
            width: 20px;
        }
        .sidebar .section-title {
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            color: #9ca3af;
        }
    </style>
</head>
<body>

<!-- Top Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <button class="btn btn-outline-light me-2" id="sidebarToggle">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php">
                <i class="fa-solid fa-chalkboard-user me-2"></i>
                Staff Panel
            </a>
        </div>
        <div class="d-flex align-items-center">
            <span class="navbar-text me-3">
                <?php echo htmlspecialchars($_SESSION['name'] ?? 'Staff'); ?>
            </span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">
                <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- Sidebar overlay -->
<aside id="sidebar" class="sidebar">
    <div class="px-3 mb-3">
        <div class="section-title text-uppercase">Navigation</div>
    </div>
    <ul class="nav flex-column px-2">
        <li class="nav-item">
            <a class="nav-link active" href="dashboard.php">
                <i class="fa-solid fa-house"></i> Dashboard
            </a>
        </li>

        <li class="nav-item mt-3 px-2 section-title">Attendance</li>
        <li class="nav-item">
            <a class="nav-link" href="mark_attendance.php">
                <i class="fa-solid fa-clipboard-check"></i> Check-In / Check-Out
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="attendance_report.php">
                <i class="fa-solid fa-chart-column"></i> Attendance Reports
            </a>
        </li>

        <li class="nav-item mt-3 px-2 section-title">Others</li>
        <li class="nav-item">
            <a class="nav-link disabled" href="#">
                <i class="fa-solid fa-user"></i> My Profile (coming soon)
            </a>
        </li>
    </ul>

    <hr class="mt-3 mb-2">

    <div class="px-3 mb-2">
        <div class="section-title text-uppercase">Modules</div>
    </div>
    <ul class="nav flex-column px-3 mb-3 small">
        <li class="nav-item text-muted mb-1">• User Authentication</li>
        <li class="nav-item text-muted mb-1">• Check-In / Check-Out</li>
        <li class="nav-item text-muted mb-1">• Attendance Reports</li>
        <li class="nav-item text-muted mb-1">• Staff Dashboard</li>
    </ul>
</aside>

<div class="container-fluid p-4">
    <!-- Top Stats -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-4">
            <div class="card card-stat shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase">Total Students</p>
                    <h3 class="mb-0"><?php echo $total_students; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card card-stat shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase">Today's Attendance</p>
                    <h4 class="mb-1"><?php echo $today_present; ?> / <?php echo $today_total; ?> Present</h4>
                    <div class="progress" style="height: 6px;">
                        <?php
                        $today_percent = $today_total > 0 ? ($today_present / $today_total) * 100 : 0;
                        ?>
                        <div class="progress-bar bg-success" role="progressbar"
                             style="width: <?php echo $today_percent; ?>%;"></div>
                    </div>
                    <small class="text-muted">
                        Absent: <?php echo $today_absent; ?> |
                        Date: <?php echo htmlspecialchars($today); ?>
                    </small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card card-stat shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1 small text-uppercase">Quick Actions</p>
                    <a href="mark_attendance.php" class="btn btn-sm btn-primary me-2 mb-2">
                        <i class="fa-solid fa-clipboard-check me-1"></i> Mark Attendance
                    </a>
                    <a href="attendance_report.php" class="btn btn-sm btn-outline-primary mb-2">
                        <i class="fa-solid fa-chart-line me-1"></i> View Reports
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Last 7 days + Modules info -->
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Last 7 Days Summary</h5>
                    <?php if (!empty($last7)): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($last7 as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['date']); ?></td>
                                        <td><?php echo (int)$row['total']; ?></td>
                                        <td><?php echo (int)$row['present']; ?></td>
                                        <td><?php echo (int)$row['absent']; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">No attendance records in last 7 days.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3">Modules for Staff</h5>
                    <ul class="mb-0">
                        <li><strong>User Authentication</strong> – secure staff login.</li>
                        <li><strong>Check-In / Check-Out</strong> – mark daily attendance.</li>
                        <li><strong>Attendance Reports</strong> – view attendance by department/year/date.</li>
                        <li><strong>Staff Dashboard</strong> – this page shows stats and shortcuts.</li>
                        <li><strong>Upcoming</strong> – My profile page, detailed student reports, etc.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS for sidebar toggle -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    var sidebar    = document.getElementById('sidebar');
    var sidebarTgl = document.getElementById('sidebarToggle');

    if (sidebar && sidebarTgl) {
        sidebarTgl.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
    }
});
</script>

</body>
</html>