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

$success = "";
$error   = "";

// Attendance save pannumbothu
if (isset($_POST['save_attendance'])) {

    // Date required
    if (!empty($_POST['attendance_date'])) {
        $attendance_date = $_POST['attendance_date'];
    } else {
        $attendance_date = "";
        $error = "Please select a date.";
    }

    if ($attendance_date !== "" && (!isset($_POST['attendance']) || !is_array($_POST['attendance']))) {
        $error = "Please mark attendance (Present/Absent) before saving.";
    }

    if ($attendance_date !== "" && $error === "") {

        // Prepared statements (delete old + insert new)
        $delStmt = $conn->prepare(
            "DELETE FROM attendance WHERE student_id = ? AND date = ?"
        );
        $insStmt = $conn->prepare(
            "INSERT INTO attendance (student_id, date, status) VALUES (?, ?, ?)"
        );

        if (!$delStmt || !$insStmt) {
            $error = "Database error: " . $conn->error;
        } else {
            foreach ($_POST['attendance'] as $student_id => $status) {
                $student_id = (int)$student_id;
                $status = ($status === 'Present') ? 'Present' : 'Absent';

                // same date ku old record delete
                $delStmt->bind_param("is", $student_id, $attendance_date);
                $delStmt->execute();

                // new record insert
                $insStmt->bind_param("iss", $student_id, $attendance_date, $status);
                $insStmt->execute();
            }
            if ($error === "") {
                $success = "Attendance saved for date: " . htmlspecialchars($attendance_date);
            }
        }
    }
}

// Students list load pannudhu
$students = [];
$sql = "SELECT 
            s.id AS student_id,
            u.name,
            s.roll_no
        FROM students s
        JOIN users u ON s.user_id = u.id
        ORDER BY u.name";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $students[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mark Attendance (Present / Absent)</title>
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
    <h3 class="mb-3">Mark Attendance (Present / Absent)</h3>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="mark_attendance.php">
        <!-- Date select (Day-Month-Year) -->
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Date</label>
                        <input
                            type="date"
                            name="attendance_date"
                            class="form-control"
                            value="<?php echo isset($_POST['attendance_date']) ? htmlspecialchars($_POST['attendance_date']) : date('Y-m-d'); ?>"
                            required
                        >
                        <small class="text-muted">Select required date (day / month / year).</small>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($students)): ?>
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Students List</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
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

                    <!-- ONLY ONE SUBMIT BUTTON -->
                    <button type="submit" name="save_attendance" class="btn btn-success">
                        Save Attendance
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No students found.</div>
        <?php endif; ?>
    </form>
</div>

</body>
</html>