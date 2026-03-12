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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cloud Integration Module</title>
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
        .box {
            max-width: 900px;
            margin: 40px auto;
            background: rgba(255,255,255,0.96);
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 14px 35px rgba(15,23,42,0.35);
        }
        .badge-tag {
            font-size: 0.75rem;
            letter-spacing: 0.06em;
        }
        .step-title {
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="box">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">
            <i class="fa-solid fa-cloud-arrow-up me-2 text-primary"></i>
            Cloud Integration Module
        </h3>
        <a href="dashboard.php" class="btn btn-sm btn-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <p class="text-muted">
        This module explains how the “Online Student Attendance and Bio‑Data Management System”
        can be deployed on a cloud server so that it can be accessed from anywhere through the internet,
        not only from the local XAMPP server.
    </p>

    <!-- Current Status -->
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title mb-2">
                <i class="fa-solid fa-circle-info me-2 text-info"></i>
                Current Deployment Status
            </h5>
            <p class="mb-1">
                <span class="badge bg-primary badge-tag">NOW</span>
                &nbsp;The application is running on a local XAMPP server:
                <code>http://localhost/college_attendance_system/</code>
            </p>
            <p class="mb-0">
                <span class="badge bg-secondary badge-tag">PLANNED</span>
                &nbsp;In the next stage, the system will be hosted on a free cloud hosting platform
                such as <strong>000webhost</strong> or <strong>InfinityFree</strong>.
            </p>
        </div>
    </div>

    <!-- Steps -->
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="fa-solid fa-list-check me-2 text-success"></i>
                Steps for Cloud Deployment
            </h5>
            <ol class="mb-0">
                <li class="mb-2">
                    <span class="step-title">Export Local Database:</span><br>
                    Using phpMyAdmin in XAMPP, export the <code>college_attendance</code> database
                    as an SQL file.
                </li>
                <li class="mb-2">
                    <span class="step-title">Create Cloud Database:</span><br>
                    In the cloud hosting control panel (e.g., 000webhost), create a new MySQL database
                    and note the database name, user name, password and host.
                </li>
                <li class="mb-2">
                    <span class="step-title">Import SQL to Cloud:</span><br>
                    Open phpMyAdmin on the cloud server and import the exported SQL file into the new
                    cloud database.
                </li>
                <li class="mb-2">
                    <span class="step-title">Upload Project Files:</span><br>
                    Upload all PHP files and folders (such as <code>admin</code>, <code>staff</code>,
                    <code>config</code>, <code>assets</code>) to the hosting space,
                    usually the <code>public_html</code> directory.
                </li>
                <li class="mb-2">
                    <span class="step-title">Update Database Configuration:</span><br>
                    Edit <code>config/db.php</code> and replace the local settings
                    (host = localhost, user = root, etc.) with the cloud database details
                    (host, user, password, database name).
                </li>
                <li>
                    <span class="step-title">Access via Public URL:</span><br>
                    Finally, open the application using the URL provided by the hosting service,
                    for example:<br>
                    <code>https://your-site-name.000webhostapp.com/college_attendance_system/</code>
                </li>
            </ol>
        </div>
    </div>

    <!-- Benefits -->
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <i class="fa-solid fa-thumbs-up me-2 text-warning"></i>
                Advantages of Cloud Integration
            </h5>
            <ul class="mb-0">
                <li>Staff and admin can access the system from any location with internet.</li>
                <li>No need to depend on a single local computer for running the project.</li>
                <li>Easy to take backups and restore the database on the cloud.</li>
                <li>Can enable HTTPS (SSL) on the hosting for secure data transmission.</li>
                <li>Application can be scaled in future if the number of users increases.</li>
            </ul>
        </div>
    </div>

    <!-- Fill after deployment -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-2">
                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i>
                Cloud Deployment Details (to be filled after hosting)
            </h5>
            <p class="mb-1"><strong>Hosting Provider:</strong> ___________________________</p>
            <p class="mb-1"><strong>Application URL:</strong> ___________________________</p>
            <p class="mb-0"><strong>Cloud Database Name:</strong> ______________________</p>
        </div>
    </div>
</div>

</body>
</html>