<?php
session_start();

// Staff/Admin credentials
$users = [
    'admin' => '1234',
    'Paul' => '9876',
    'Mary' => '9876',
    'Ben' => '9876',
    'Sara' => '9876',
    'James' => '9876',
    'Sharon' => '9876'
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (isset($users[$username]) && $users[$username] === $password) {
        $_SESSION['username'] = $username;
        $_SESSION['role'] = ($username === 'admin') ? 'admin' : 'staff';

        if ($_SESSION['role'] === 'admin') {
            header('Location: admin_dashboard.php');
            exit;
        } else {
            header('Location: staff_dashboard.php');
            exit;
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choma Grill Login</title>
<style>
    body {
        margin: 0;
        padding: 0;
        font-family: Arial, sans-serif;
        background: url('image3.jpg') no-repeat center center fixed;
        background-size: cover;
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    .login-container {
        background: rgba(0,0,0,0.6);
        padding: 40px;
        border-radius: 12px;
        box-shadow: 0 8px 16px rgba(0,0,0,0.3);
        width: 350px;
        color: #fff;
        text-align: center;
        margin-bottom: 20px;
    }
    .login-container h2 {
        margin-bottom: 30px;
        font-size: 28px;
    }
    .login-container input[type="text"],
    .login-container input[type="password"] {
        width: 100%;
        padding: 12px;
        margin: 10px 0;
        border: none;
        border-radius: 6px;
    }
    .login-container button {
        width: 100%;
        padding: 12px;
        margin-top: 20px;
        border: none;
        border-radius: 6px;
        background-color: #ff6600;
        color: #fff;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
    }
    .login-container button:hover {
        background-color: #e65c00;
    }
    .login-container .error {
        color: #ff6666;
        margin-top: 10px;
    }
    .btn-group {
        text-align: center;
        margin-top: 15px;
    }
    .btn-group a {
        display: inline-block;
        text-decoration: none;
        color: #fff;
        padding: 12px 25px;
        border-radius: 8px;
        font-size: 16px;
        margin: 5px;
    }
    .btn-customer { background-color: #28a745; }
    .btn-forgot { background-color: #007bff; }
    .btn-group a:hover { opacity: 0.85; }
</style>
</head>
<body>

<div class="login-container">
    <h2>Staff/Admin Login</h2>
    <form method="post" action="">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    <?php if($error) echo "<div class='error'>$error</div>"; ?>
</div>

<div class="btn-group">
    <a href="customer_dashboard.php" class="btn-customer">Customer Login</a>
    <a href="forgot_password.php" class="btn-forgot">Forgot Password</a>
</div>

</body>
</html>
