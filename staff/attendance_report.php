<?php
session_start();
require_once("../config/db.php");

// Allow STAFF + ADMIN
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header("Location: ../staff_login.php");
    exit;
}
$role = strtolower(trim($_SESSION['role']));
if ($role !== 'staff' && $role !== 'admin') {
    header("Location: ../staff_login.php");
    exit;
}

$error   = "";
$records = [];

// Default filters
$department_id = 0;
$year          = "";
$from_date     = "";
$to_date       = "";

// Load departments for dropdown
$departments = [];
$deptSql = "SELECT id, department_name FROM departments ORDER BY department_name";
$deptRes = $conn->query($deptSql);
if ($deptRes) {
    while ($row = $deptRes->fetch_assoc()) {
        $departments[] = $row;
    }
}

// When filter form submitted
if (isset($_POST['filter'])) {

    $department_id = (int)$_POST['department_id'];
    $year          = trim($_POST['year']);
    $from_date     = trim($_POST['from_date']);
    $to_date       = trim($_POST['to_date']);

    if ($department_id === 0) {
        $error = "Please select a department.";
    } elseif ($from_date === "" || $to_date === "") {
        $error = "Please select From Date and To Date.";
    } else {

        // Build query
        $sql = "SELECT 
                    s.id AS student_id,
                    u.name,
                    s.roll_no,
                    s.register_no,
                    d.department_name,
                    s.year,
                    COUNT(a.id) AS total_days,
                    SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) AS present_days,
                    SUM(CASE WHEN a.status = 'Absent'  THEN 1 ELSE 0 END) AS absent_days
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN departments d ON s.department_id = d.id
                LEFT JOIN attendance a 
                    ON a.student_id = s.id 
                   AND a.date BETWEEN ? AND ?
                WHERE s.department_id = ?";

        $types  = "ssi";
        $params = [$from_date, $to_date, $department_id];

        if ($year !== "") {
            $sql   .= " AND s.year = ?";
            $types .= "s";
            $params[] = $year;
        }

        $sql .= " GROUP BY s.id, u.name, s.roll_no, s.register_no, d.department_name, s.year
                  ORDER BY u.name";

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                // Calculate percentage safely
                $total     = (int)$row['total_days'];
                $present   = (int)$row['present_days'];
                $percent   = $total > 0 ? round(($present / $total) * 100, 2) : 0;
                $row['attendance_percent'] = $percent;
                $records[] = $row;
            }
            if (empty($records) && $error === "") {
                $error = "No attendance records found for selected filter.";
            }
        } else {
            $error = "DB Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background-color: #f5f5f5; }
        .card { box-shadow: 0 0 8px rgba(0,0,0,0.08); }
        .table thead th { background-color: #e9ecef; }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">Attendance Report</h3>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="post" action="attendance_report.php" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select" required>
                        <option value="0">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"
                                <?php if ($department_id == $dept['id']) echo "selected"; ?>>
                                <?php echo htmlspecialchars($dept['department_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select">
                        <option value="">All Years</option>
                        <option value="1st Year" <?php if($year=="1st Year") echo "selected"; ?>>1st Year</option>
                        <option value="2nd Year" <?php if($year=="2nd Year") echo "selected"; ?>>2nd Year</option>
                        <option value="3rd Year" <?php if($year=="3rd Year") echo "selected"; ?>>3rd Year</option>
                        <option value="4th Year" <?php if($year=="4th Year") echo "selected"; ?>>4th Year</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" class="form-control"
                           value="<?php echo htmlspecialchars($from_date); ?>" required>
                </div>

                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" class="form-control"
                           value="<?php echo htmlspecialchars($to_date); ?>" required>
                </div>

                <div class="col-md-3">
                    <button type="submit" name="filter" class="btn btn-primary w-100 mt-4">
                        View Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Report Table -->
    <?php if (!empty($records)): ?>
        <div class="card">
            <div class="card-body">
                <h5 class="mb-3">
                    Report: 
                    <?php echo htmlspecialchars($from_date); ?> to 
                    <?php echo htmlspecialchars($to_date); ?>
                </h5>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Roll No</th>
                            <th>Register No</th>
                            <th>Department</th>
                            <th>Year</th>
                            <th>Total Days</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Attendance %</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['name']); ?></td>
                                <td><?php echo htmlspecialchars($r['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($r['register_no']); ?></td>
                                <td><?php echo htmlspecialchars($r['department_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['year']); ?></td>
                                <td><?php echo (int)$r['total_days']; ?></td>
                                <td><?php echo (int)$r['present_days']; ?></td>
                                <td><?php echo (int)$r['absent_days']; ?></td>
                                <td><?php echo $r['attendance_percent']; ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <a href="dashboard.php" class="btn btn-secondary mt-3">Back</a>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>