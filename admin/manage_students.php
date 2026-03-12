<?php
session_start();

// Only admin allowed
if (
    !isset($_SESSION['user_id'], $_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../admin_login.php");
    exit;
}

require_once("../config/db.php");

// Filters
$search        = isset($_GET['search']) ? trim($_GET['search']) : "";
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$year          = isset($_GET['year']) ? trim($_GET['year']) : "";

// Load departments
$departments = [];
$deptRes = $conn->query("SELECT id, department_name FROM departments ORDER BY department_name");
if ($deptRes) {
    while ($row = $deptRes->fetch_assoc()) {
        $departments[] = $row;
    }
}

// Build query
$sql = "SELECT 
            s.id AS student_id,
            u.name,
            u.email,
            s.register_no,
            s.roll_no,
            d.department_name,
            s.year,
            s.phone
        FROM students s
        JOIN users u ON s.user_id = u.id
        JOIN departments d ON s.department_id = d.id
        WHERE 1=1";

$params = [];
$types  = "";

// Search by name / roll / register / email
if ($search !== "") {
    $sql   .= " AND (u.name LIKE ? OR s.roll_no LIKE ? OR s.register_no LIKE ? OR u.email LIKE ?)";
    $like  = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= "ssss";
}

// Department filter
if ($department_id > 0) {
    $sql .= " AND s.department_id = ?";
    $params[] = $department_id;
    $types   .= "i";
}

// Year filter
if ($year !== "") {
    $sql .= " AND s.year = ?";
    $params[] = $year;
    $types   .= "s";
}

$sql .= " ORDER BY u.name ASC";

$stmt = $conn->prepare($sql);
if ($stmt && $types !== "") {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql); // no filters -> simple query
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Students - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background-color: #f5f5f5; }
        .table thead th { background-color: #e9ecef; }
    </style>
</head>
<body>

<div class="container mt-4">
    <h3 class="mb-3">Manage Students</h3>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-success">Student deleted successfully.</div>
    <?php endif; ?>
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
        <div class="alert alert-success">Student updated successfully.</div>
    <?php endif; ?>

    <div class="mb-3">
        <a href="add_student.php" class="btn btn-success">Add New Student</a>
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>

    <!-- Search / Filter Form -->
    <form method="get" action="manage_students.php" class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search (Name / Roll / Reg / Email)</label>
                    <input type="text" name="search" class="form-control"
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" class="form-select">
                        <option value="0">All Departments</option>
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
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Register No</th>
                <th>Roll No</th>
                <th>Department</th>
                <th>Year</th>
                <th>Phone</th>
                <th style="width: 140px;">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['register_no']); ?></td>
                        <td><?php echo htmlspecialchars($row['roll_no']); ?></td>
                        <td><?php echo htmlspecialchars($row['department_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['year']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td>
                            <a href="edit_student.php?id=<?php echo $row['student_id']; ?>"
                               class="btn btn-sm btn-warning">Edit</a>
                            <a href="delete_student.php?id=<?php echo $row['student_id']; ?>"
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Are you sure you want to delete this student?');">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center">No students found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>