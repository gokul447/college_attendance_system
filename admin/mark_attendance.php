<?php
session_start();
require_once("../config/db.php");

// OPTIONAL: staff login check
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'staff'
) {
    header("Location: ../staff_login.php");
    exit();
}

$success = "";
$error   = "";
$department_id = "";
$year = "";
$students = [];

// Departments dropdown data
$departments = [];
$deptRes = $conn->query("SELECT id, department_name FROM departments ORDER BY department_name");
if ($deptRes) {
    while ($row = $deptRes->fetch_assoc()) {
        $departments[] = $row;
    }
}

// Filter button pressed -> load students
if (isset($_POST['filter'])) {
    $department_id = (int)$_POST['department_id'];
    $year = isset($_POST['year']) ? trim($_POST['year']) : "";

    if ($department_id === 0) {
        $error = "Please select a department.";
    } else {
        $sql = "SELECT 
                    s.id AS student_id,
                    u.name,
                    u.email,
                    s.register_no,
                    s.roll_no
                FROM students s
                JOIN users u ON s.user_id = u.id
                WHERE s.department_id = ?";
        $params = [$department_id];
        $types  = "i";

        if ($year !== "") {
            $sql .= " AND s.year = ?";
            $params[] = $year;
            $types .= "s";
        }

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $students[] = $row;
            }
        } else {
            $error = "DB Error: " . $conn->error;
        }
    }
}

// Save attendance
if (isset($_POST['save_attendance'])) {

    $department_id = (int)$_POST['department_id'];
    $year          = isset($_POST['year']) ? trim($_POST['year']) : "";
    $attendance_date = !empty($_POST['attendance_date'])
        ? $_POST['attendance_date']
        : date('Y-m-d');

    if (!isset($_POST['attendance']) || !is_array($_POST['attendance'])) {
        $error = "Please mark attendance before saving.";
    } else {

        foreach ($_POST['attendance'] as $student_id => $status) {
            $student_id = (int)$student_id;
            $status = ($status === 'Present') ? 'Present' : 'Absent';

            $stmt = $conn->prepare(
                "INSERT INTO attendance (student_id, date, status) 
                 VALUES (?, ?, ?)"
            );
            if ($stmt) {
                $stmt->bind_param("iss", $student_id, $attendance_date, $status);
                $stmt->execute();
            }
        }

        $success = "Attendance saved for date: " . htmlspecialchars($attendance_date);
    }

    // After save, reload students for same filter (so table stays)
    if ($department_id !== 0) {
        $sql = "SELECT 
                    s.id AS student_id,
                    u.name,
                    u.email,
                    s.register_no,
                    s.roll_no
                FROM students s
                JOIN users u ON s.user_id = u.id
                WHERE s.department_id = ?";
        $params = [$department_id];
        $types  = "i";

        if ($year !== "") {
            $sql .= " AND s.year = ?";
            $params[] = $year;
            $types .= "s";
        }

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                $students[] = $row;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mark Attendance - Staff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background-color: #f5f5f5; }
        .card { box-shadow: 0 0 8px rgba(0,0,0,0.08); }
        .table thead th { background-color: #e9ecef; }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">Mark Attendance</h3>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-body">
            <!-- Filter form -->
            <form method="post" action="mark_attendance.php" class="row g-3 align-items-end">
                <div class="col-md-4">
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

                <div class="col-md-3">
                    <label class="form-label">Year</label>
                    <select name="year" class="form-select">
                        <option value="">All Years</option>
                        <option value="1st Year" <?php if($year=="1st Year") echo "selected"; ?>>1st Year</option>
                        <option value="2nd Year" <?php if($year=="2nd Year") echo "selected"; ?>>2nd Year</option>
                        <option value="3rd Year" <?php if($year=="3rd Year") echo "selected"; ?>>3rd Year</option>
                        <option value="4th Year" <?php if($year=="4th Year") echo "selected"; ?>>4th Year</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="attendance_date" class="form-control"
                           value="<?php echo isset($_POST['attendance_date']) ? htmlspecialchars($_POST['attendance_date']) : date('Y-m-d'); ?>">
                </div>

                <div class="col-md-2">
                    <button type="submit" name="filter" class="btn btn-primary w-100 mt-4">Load Students</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($students)): ?>
        <form method="post" action="mark_attendance.php">
            <!-- keep filter values when saving -->
            <input type="hidden" name="department_id" value="<?php echo $department_id; ?>">
            <input type="hidden" name="year" value="<?php echo htmlspecialchars($year); ?>">
            <input type="hidden" name="attendance_date"
                   value="<?php echo isset($_POST['attendance_date']) ? htmlspecialchars($_POST['attendance_date']) : date('Y-m-d'); ?>">

            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Students List</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Register No</th>
                                <th>Roll No</th>
                                <th>Present</th>
                                <th>Absent</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php $i = 1; foreach ($students as $stu): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($stu['name']); ?></td>
                                    <td><?php echo htmlspecialchars($stu['register_no']); ?></td>
                                    <td><?php echo htmlspecialchars($stu['roll_no']); ?></td>
                                    <td>
                                        <input type="radio"
                                               name="attendance[<?php echo $stu['student_id']; ?>]"
                                               value="Present" checked>
                                    </td>
                                    <td>
                                        <input type="radio"
                                               name="attendance[<?php echo $stu['student_id']; ?>]"
                                               value="Absent">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" name="save_attendance" class="btn btn-success">Save Attendance</button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

</body>
</html>