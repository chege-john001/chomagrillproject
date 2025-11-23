<?php
session_start();
include 'db_connect.php';

// Protect the page
if(!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php");
    exit;
}

// Orders grouped by day
$orders_by_day = [];
$order_res = $conn->query("SELECT * FROM orders ORDER BY date_ordered DESC");
while($row = $order_res->fetch_assoc()){
    $day = date('Y-m-d', strtotime($row['date_ordered']));
    $orders_by_day[$day][] = $row;
}

// Staff list
$staff_res = $conn->query("SELECT * FROM user WHERE role IN ('staff','kitchen')");

// Financial records
$financial_res = $conn->query("SELECT * FROM orders");

// Customer comments
$comments_res = $conn->query("SELECT * FROM customer_comments ORDER BY created_at DESC");

// Handle add staff
if(isset($_POST['add_staff'])){
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $question = "What year did ChomaGrill appear?";
    $answer = "2025";

    $stmt = $conn->prepare("INSERT INTO user (Username, Password, role, security_question, security_answer) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss",$username,$password,$role,$question,$answer);
    $stmt->execute();
    header("Location: admin_dashboard.php#staff");
    exit;
}

// Handle delete staff
if(isset($_GET['delete_staff'])){
    $del_username = $_GET['delete_staff'];
    $conn->query("DELETE FROM user WHERE Username='$del_username'");
    header("Location: admin_dashboard.php#staff");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choma Grill Admin Dashboard</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body {
    background: linear-gradient(135deg,#1E0F00,#4E342E,#FFD700); /* golden-black gradient */
    color:#FFF8DC;
    font-family:Arial,sans-serif;
    padding:20px;
}
header {
    display:flex;
    justify-content: space-between;
    align-items:center;
    margin-bottom:20px;
}
header h1 {
    color:#FFD700;
    font-size:2rem;
    font-weight:bold;
}
.logout-btn {
    background:#dc3545;
    color:#fff;
    font-weight:bold;
    padding:6px 15px;
    border:none;
    border-radius:8px;
    transition:0.3s;
}
.logout-btn:hover { background:#b71c1c; }

.dashboard-nav {
    display:flex;
    justify-content: space-around;
    margin-bottom:20px;
    flex-wrap: wrap;
}
.dashboard-nav button {
    font-size:1rem;
    font-weight:bold;
    padding:8px 15px;
    margin:5px;
    border-radius:8px;
    border:none;
    cursor:pointer;
    transition:0.3s;
    color:#000;
    background:#FFD700;
}
.dashboard-nav button:hover {
    background:#FFC107;
}

.tab-content { margin-top:20px; }
.card { background-color: rgba(13,27,42,0.95); border:2px solid #FFD700; border-radius:12px; padding:15px; text-align:center; margin-bottom:20px;}
.table th { background-color:#1e90ff; color:#fff; text-align:center; }
.table td { text-align:center; }

/* Make customer comments normal over golden-black background */
#comments_table td, #comments_table th {
    background: transparent;
    color: #FFF8DC;
}
</style>
</head>
<body>

<header>
    <h1>🍖 Choma Grill Admin</h1>
    <a href="logout.php" class="logout-btn">Logout</a>
</header>

<!-- Top Navigation -->
<div class="dashboard-nav">
    <button data-bs-target="#orders">📋 Orders</button>
    <button data-bs-target="#staff">🍳 Staff</button>
    <button data-bs-target="#financial">📊 Financial Records</button>
    <button data-bs-target="#comments">💬 Customer Comments</button>
</div>

<div class="tab-content">

<!-- Orders Tab -->
<div class="tab-pane fade show active" id="orders">
  <?php foreach($orders_by_day as $day => $orders): ?>
    <h5 class="mt-3"><?=$day?></h5>
    <table class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Item</th>
          <th>Qty</th>
          <th>Price</th>
          <th>Waiter</th>
          <th>Status</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($orders as $order): ?>
          <tr>
            <td><?=$order['order_id']?></td>
            <td><?=$order['items']?></td>
            <td><?=$order['quantity']?></td>
            <td><?=$order['price']?></td>
            <td><?=$order['staff_name']?></td>
            <td><?=$order['status']?></td>
            <td><?=$order['order_time']?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endforeach; ?>
</div>

<!-- Staff Tab -->
<div class="tab-pane fade" id="staff">
  <h4>Manage Staff</h4>
  <form method="POST" class="mb-3">
    <div class="row g-2">
      <div class="col-md-3"><input type="text" name="username" placeholder="Username" class="form-control" required></div>
      <div class="col-md-3"><input type="password" name="password" placeholder="Password" class="form-control" required></div>
      <div class="col-md-3">
        <select name="role" class="form-control">
          <option value="staff">Staff</option>
          <option value="kitchen">Kitchen</option>
        </select>
      </div>
      <div class="col-md-3"><button type="submit" name="add_staff" class="btn btn-success w-100">Add Staff</button></div>
    </div>
  </form>
  <table class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Username</th>
        <th>Role</th>
        <th>Security Q/A</th>
        <th>Date Added</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php while($staff = $staff_res->fetch_assoc()): ?>
      <tr>
        <td><?=$staff['Username']?></td>
        <td><?=$staff['role']?></td>
        <td><?=$staff['security_question']?> / <?=$staff['security_answer']?></td>
        <td><?=$staff['date_added']?></td>
        <td><a href="?delete_staff=<?=$staff['Username']?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this staff?')">Delete</a></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<!-- Financial Records Tab -->
<div class="tab-pane fade" id="financial">
  <h4>Financial Records</h4>
  <button class="btn btn-warning mb-2" onclick="window.print()">Print Financial Records</button>
  <table class="table table-bordered table-striped">
    <thead>
      <tr>
        <th>Order ID</th>
        <th>Table</th>
        <th>Items</th>
        <th>Qty</th>
        <th>Price</th>
        <th>Waiter</th>
        <th>Time</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $total = 0;
      $financial_res->data_seek(0);
      while($row = $financial_res->fetch_assoc()):
        $total += $row['price'];
      ?>
      <tr>
        <td><?=$row['order_id']?></td>
        <td><?=$row['table_number']?></td>
        <td><?=$row['items']?></td>
        <td><?=$row['quantity']?></td>
        <td><?=$row['price']?></td>
        <td><?=$row['staff_name']?></td>
        <td><?=$row['order_time']?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="4">Total</th>
        <th><?=$total?></th>
        <th colspan="2"></th>
      </tr>
    </tfoot>
  </table>
</div>

<!-- Customer Comments Tab -->
<div class="tab-pane fade" id="comments">
  <h4>Customer Comments</h4>
  <table class="table table-bordered" style="background-color:#ffffff; color:#000000;">
    <thead style="background-color:#f1f1f1; color:#000000;">
      <tr>
        <th>Table Number</th>
        <th>Message</th>
        <th>Time</th>
      </tr>
    </thead>
    <tbody>
      <?php while($c = $comments_res->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($c['table_number']) ?></td>
        <td><?= htmlspecialchars($c['comment']) ?></td>
        <td><?= $c['created_at'] ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const buttons = document.querySelectorAll('.dashboard-nav button');
const tabs = document.querySelectorAll('.tab-pane');
buttons.forEach(btn => {
    btn.addEventListener('click', ()=>{
        tabs.forEach(t => t.classList.remove('show','active'));
        const target = document.querySelector(btn.getAttribute('data-bs-target'));
        target.classList.add('show','active');
    });
});
</script>
</body>
</html>


