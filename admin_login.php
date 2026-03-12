<?php
session_start();
require_once("config/db.php");  // DB connection

$error = "";

if (isset($_POST['login'])) {

    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email === "" || $password === "") {
        $error = "Please enter email and password!";
    } else {

        // 1) email match aagudha nu check
        $sql    = "SELECT * FROM users WHERE email='$email' LIMIT 1";
        $result = $conn->query($sql);

        if (!$result) {
            // Temporary debug – SQL error na direct-a show pannum
            die("SQL Error: " . $conn->error);
        }

        if ($result->num_rows == 0) {
            $error = "Email not found in users table!";
        } else {

            $user = $result->fetch_assoc();

            // 2) role admin dhaan-aa?
            if (trim(strtolower($user['role'])) !== 'admin') {
                $error = "This account is not Admin! (role = " . $user['role'] . ")";
            } else {

                // 3) password hash verify
                if (!password_verify($password, $user['password'])) {
                    $error = "Wrong Password for this admin email!";
                } else {
                    // SUCCESS
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role']    = $user['role'];
                    $_SESSION['name']    = $user['name'];

                    header("Location: admin/dashboard.php");
                    exit();
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        .login-container {
            max-width: 400px;
            margin: 80px auto;
            background: #fff;
            padding: 25px 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h2 {
            margin-bottom: 25px;
            color: #d9534f;
        }
        .form-group {
            margin-bottom: 15px;
            text-align: left;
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
            background: #d9534f;
            color: #fff;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
        }
        .btn-login:hover {
            background: #c9302c;
        }
        .error-box {
            background: #f8d7da;
            color: #842029;
            padding: 10px 12px;
            border-radius: 4px;
            margin-bottom: 15px;
            border: 1px solid #f5c2c7;
            text-align: left;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Admin Login</h2>

    <?php if (!empty($error)): ?>
        <div class="error-box">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="admin_login.php">
        <div class="form-group">
            <label for="email">Email</label>
            <input
                type="email"
                name="email"
                id="email"
                placeholder="Enter admin email"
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