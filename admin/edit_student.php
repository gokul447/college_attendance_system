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
$error  = "";
$success = "";

// Load departments
$departments = [];
$deptRes = $conn->query("SELECT id, department_name FROM departments ORDER BY department_name");
if ($deptRes) {
    while ($row = $deptRes->fetch_assoc()) {
        $departments[] = $row;
    }
}

// Load existing student+user data
$sql = "SELECT 
            s.id AS student_id,
            s.user_id,
            s.department_id,
            s.year,
            s.register_no,
            s.roll_no,
            s.phone,
            s.address,
            u.name,
            u.email
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header("Location: manage_students.php");
    exit;
}

$data = $res->fetch_assoc();

// Initialize variables
$user_id       = $data['user_id'];
$name          = $data['name'];
$email         = $data['email'];
$department_id = $data['department_id'];
$year          = $data['year'];
$register_no   = $data['register_no'];
$roll_no       = $data['roll_no'];
$phone         = $data['phone'];
$address       = $data['address'];

// On form submit
if (isset($_POST['update_student'])) {
    $name          = trim($_POST['name']);
    $email         = trim($_POST['email']);
    $department_id = (int)$_POST['department_id'];
    $year          = trim($_POST['year']);
    $register_no   = trim($_POST['register_no']);
    $roll_no       = trim($_POST['roll_no']);
    $phone         = trim($_POST['phone']);
    $address       = trim($_POST['address']);

    if ($name === "" || $email === "" || $department_id === 0 || $register_no === "" || $roll_no === "") {
        $error = "Please fill all required fields.";
    } else {
        // Check email uniqueness (exclude current user)
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
        $check->bind_param("si", $email, $user_id);
        $check->execute();
        $cres = $check->get_result();
        if ($cres && $cres->num_rows > 0) {
            $error = "This email is already used by another user.";
        } else {
            // Update users table
            $uStmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $uStmt->bind_param("ssi", $name, $email, $user_id);
            $ok1 = $uStmt->execute();

            // Update students table
            $sStmt = $conn->prepare(
                "UPDATE students 
                 SET department_id = ?, year = ?, register_no = ?, roll_no = ?, phone = ?, address = ?
                 WHERE id = ?"
            );
            $sStmt->bind_param("isssssi",
                $department_id,
                $year,
                $register_no,
                $roll_no,
                $phone,
                $address,
                $student_id
            );
            $ok2 = $sStmt->execute();

            if ($ok1 && $ok2) {
                header("Location: manage_students.php?msg=updated");
                exit;
            } else {
                $error = "Failed to update student details.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background-color: #f5f5f5; }
        .card { box-shadow: 0 0 8px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">Edit Student</h3>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="post" action="edit_student.php?id=<?php echo $student_id; ?>">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Student Name</label>
                        <input type="text" name="name" class="form-control"
                               value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Student Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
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
                    <div class="col-md-6">
                        <label class="form-label">Year</label>
                        <select name="year" class="form-select">
                            <option value="">Select Year</option>
                            <option value="1st Year" <?php if($year=="1st Year") echo "selected"; ?>>1st Year</option>
                            <option value="2nd Year" <?php if($year=="2nd Year") echo "selected"; ?>>2nd Year</option>
                            <option value="3rd Year" <?php if($year=="3rd Year") echo "selected"; ?>>3rd Year</option>
                            <option value="4th Year" <?php if($year=="4th Year") echo "selected"; ?>>4th Year</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Register No</label>
                        <input type="text" name="register_no" class="form-control"
                               value="<?php echo htmlspecialchars($register_no); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Roll No</label>
                        <input type="text" name="roll_no" class="form-control"
                               value="<?php echo htmlspecialchars($roll_no); ?>" required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?php echo htmlspecialchars($phone); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" class="form-control"
                               value="<?php echo htmlspecialchars($address); ?>">
                    </div>
                </div>

                <button type="submit" name="update_student" class="btn btn-primary">Update</button>
                <a href="manage_students.php" class="btn btn-secondary ms-2">Back</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>