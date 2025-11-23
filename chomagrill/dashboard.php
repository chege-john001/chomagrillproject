<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1"> <!-- ✅ Mobile responsive -->
<title>Dashboard - Choma Grill</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

<style>
body {
    margin: 0;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: linear-gradient(135deg, #4E342E, #FFD700, #000000);
    font-family: Arial, sans-serif;
}
.card {
    background-color: #0D1B2A;
    color: #FFD700;
    border: 1px solid #FFD700;
    border-radius: 15px;
    width: 400px;
    padding: 30px;
    box-shadow: 0px 4px 15px rgba(0, 0, 0, 0.7);
    text-align: center;
}
.btn-warning {
    color: #000;
    background-color: #FFD700;
    border: none;
    font-weight: bold;
}
.btn-warning:hover {
    background-color: #e6c200;
}
.mt-4 a {
    margin: 5px;
}
</style>
</head>

<body>
<div class="card">
    <h3>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h3>
    <p>You have successfully logged into the Choma Grill KDS system.</p>

    <!-- ✅ Navigation Buttons -->
    <div class="mt-4">
        <a href="orders.php" class="btn btn-warning me-2">Orders</a>
        <a href="kitchen.php" class="btn btn-warning me-2">Kitchen</a>
        <a href="reports.php" class="btn btn-warning">Reports</a>
    </div>

    <hr style="border-color:#FFD700; margin:20px 0;">

    <!-- ✅ Logout with Confirmation -->
    <a href="logout.php" class="btn btn-warning" onclick="return confirm('Are you sure you want to logout?');">Logout</a>
</div>
</body>
</html>
