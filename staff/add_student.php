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

require_once("../config/db.php"); // DB connection

$success = "";
$error   = "";

// Load departments for dropdown
$departments = [];
$deptResult = $conn->query("SELECT id, department_name FROM departments ORDER BY department_name");
if ($deptResult) {
    while ($row = $deptResult->fetch_assoc()) {
        $departments[] = $row;
    }
}

// Form submit
if (isset($_POST['add_student'])) {

    $name          = trim($_POST['name']);
    $department_id = isset($_POST['department_id']) ? (int)$_POST['department_id'] : 0;
    $year          = trim($_POST['year']);
    $register_no   = trim($_POST['register_no']);
    $roll_no       = trim($_POST['roll_no']);
    $phone         = trim($_POST['phone']);
    $address       = trim($_POST['address']);

    // Email optional
    $input_email = trim($_POST['email']);

    // if user typed email, use that; else create dummy email from register_no
    if ($input_email === "") {
        $email = "student" . $register_no . "@example.com";  // dummy login email
        $skip_email_validation = true;
    } else {
        $email = $input_email;
        $skip_email_validation = false;
    }

    // Default password for new student
    $plain_password = "student123";

    // REQUIRED fields: name, department, year, register no, roll no
    if ($name === "" || $department_id === 0 || $year === "" || $register_no === "" || $roll_no === "") {
        $error = "Please fill Student Name, Department, Year, Register No and Roll No.";
    }
    // Email format validate only if user typed real email
    elseif (!$skip_email_validation && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {

        // If user gave real email, check duplicate in users table
        if (!$skip_email_validation) {
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            if ($checkStmt) {
                $checkStmt->bind_param("s", $email);
                $checkStmt->execute();
                $checkRes = $checkStmt->get_result();
            } else {
                $checkRes = false;
            }

            if ($checkRes && $checkRes->num_rows > 0) {
                $error = "This email is already registered!";
            }
        }

        if ($error === "") {
            // Insert into users (student user)
            $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);

            $userStmt = $conn->prepare(
                "INSERT INTO users (name, email, role, password) VALUES (?, ?, 'student', ?)"
            );

            if (!$userStmt) {
                $error = "DB Error (users): " . $conn->error;
            } else {
                $userStmt->bind_param("sss", $name, $email, $password_hash);

                if ($userStmt->execute()) {

                    $user_id = $conn->insert_id;

                    // Insert into students
                    $stuStmt = $conn->prepare(
                        "INSERT INTO students (user_id, department_id, year, register_no, roll_no, phone, address)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );

                    if (!$stuStmt) {
                        $error = "DB Error (students): " . $conn->error;
                    } else {
                        $stuStmt->bind_param(
                            "iisssss",
                            $user_id,
                            $department_id,
                            $year,
                            $register_no,
                            $roll_no,
                            $phone,
                            $address
                        );

                        if ($stuStmt->execute()) {
                            $success = "Student added successfully! Default password: " . $plain_password;

                            // Clear form values
                            $name = $input_email = $year = $register_no = $roll_no = $phone = $address = "";
                            $department_id = 0;
                        } else {
                            $error = "Failed to add student (students table).";
                        }
                    }

                } else {
                    $error = "Failed to create user (users table).";
                }
            }
        } // if no error
    } // else (validation ok)
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Student - Staff</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background-color: #f5f5f5; }
        .card { box-shadow: 0 0 10px rgba(0,0,0,0.08); }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">Add Student (Staff)</h3>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="post" action="add_student.php">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Student Name</label>
                        <input type="text" name="name" class="form-control"
                               value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>"
                               required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Student Email (optional)</label>
                        <input type="email" name="email" class="form-control"
                               value="<?php echo isset($input_email) ? htmlspecialchars($input_email) : ''; ?>">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select" required>
                            <option value="0">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"
                                    <?php if (isset($department_id) && $department_id == $dept['id']) echo "selected"; ?>>
                                    <?php echo htmlspecialchars($dept['department_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Year</label>
                        <select name="year" class="form-select" required>
                            <option value="">Select Year</option>
                            <option value="1st Year" <?php if(isset($year) && $year=="1st Year") echo "selected"; ?>>1st Year</option>
                            <option value="2nd Year" <?php if(isset($year) && $year=="2nd Year") echo "selected"; ?>>2nd Year</option>
                            <option value="3rd Year" <?php if(isset($year) && $year=="3rd Year") echo "selected"; ?>>3rd Year</option>
                            <option value="4th Year" <?php if(isset($year) && $year=="4th Year") echo "selected"; ?>>4th Year</option>
                        </select>
                    </div>
                </div>

                <!-- Register No + Roll No -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Register No</label>
                        <input type="text" name="register_no" class="form-control"
                               value="<?php echo isset($register_no) ? htmlspecialchars($register_no) : ''; ?>"
                               required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Roll No</label>
                        <input type="text" name="roll_no" class="form-control"
                               value="<?php echo isset($roll_no) ? htmlspecialchars($roll_no) : ''; ?>"
                               required>
                    </div>
                </div>

                <!-- Phone + Address (optional) -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Phone (optional)</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Address (optional)</label>
                        <input type="text" name="address" class="form-control"
                               value="<?php echo isset($address) ? htmlspecialchars($address) : ''; ?>">
                    </div>
                </div>

                <button type="submit" name="add_student" class="btn btn-success">Add Student</button>
                <a href="dashboard.php" class="btn btn-secondary ms-2">Back</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>