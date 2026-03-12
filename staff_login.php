<?php
session_start();
require_once("config/db.php"); // DB connection file

$error = "";  // error message display panna

if (isset($_POST['login'])) {

    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Email empty / password empty check optional (naalu varisai)
    if ($email === "" || $password === "") {
        $error = "Please enter email and password!";
    } else {

        // Staff user details fetch pannuradhu
        $sql    = "SELECT * FROM users WHERE email='$email' LIMIT 1";
        $result = $conn->query($sql);

        // IMPORTANT: num_rows (with 's')
        if ($result && $result->num_rows == 1) {

            $row = $result->fetch_assoc();

            // Role staff dhaana nu check
            if (trim(strtolower($row['role'])) === 'staff') {

                // Hashed password verify
                if (password_verify($password, $row['password'])) {

                    // Login success - session set pannunga
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['role']    = $row['role'];
                    $_SESSION['name']    = $row['name'];

                    // Staff dashboard‑ku redirect
                    header("Location: staff/dashboard.php");
                    exit();

                } else {
                    $error = "Wrong Password!";
                }

            } else {
                $error = "This account is not Staff!";
            }

        } else {
            $error = "Email not found!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap use pannina uncomment pannalaam
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    -->

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f2f2;
        }
        .login-container {
            max-width: 400px;
            margin: 80px auto;
            background: #fff;
            padding: 25px 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 6px;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 8px 10px;
            border-radius: 4px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }
        .btn-login {
            width: 100%;
            padding: 10px;
            border: none;
            background: #007bff;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-login:hover {
            background: #0056b3;
        }
        .error-box {
            background: #f8d7da;
            color: #842029;
            padding: 10px 12px;
            border-radius: 4px;
            margin-bottom: 15px;
            border: 1px solid #f5c2c7;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Staff Login</h2>

    <!-- Error message display -->
    <?php if (!empty($error)): ?>
        <div class="error-box">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="staff_login.php">
        <div class="form-group">
            <label for="email">Email</label>
            <input
                type="email"
                name="email"
                id="email"
                placeholder="Enter staff email"
                required
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                name="password"
                id="password"
                placeholder="Enter password"
                required
            >
        </div>

        <button type="submit" name="login" class="btn-login">Login</button>
    </form>
</div>

</body>
</html>