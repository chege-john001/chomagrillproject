<?php
session_start();
include 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

// ✅ Handle status update (if user clicks action button)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);

    $new_status = '';
    if ($action == 'progress') $new_status = 'In Progress';
    elseif ($action == 'ready') $new_status = 'Ready';
    elseif ($action == 'served') $new_status = 'Served';

    if ($new_status != '') {
        $update = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
        $update->bind_param("si", $new_status, $id);
        $update->execute();
    }

    header("Location: orders.php"); // Refresh the page
    exit;
}

// ✅ Fetch all orders
$result = $conn->query("SELECT * FROM orders ORDER BY order_time DESC");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Orders - Choma Grill KDS</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body {
    background: linear-gradient(135deg, #4E342E, #FFD700, #000000);
    color: #FFD700;
    font-family: Arial, sans-serif;
    padding: 20px;
}
.card {
    background-color: #0D1B2A;
    border: 1px solid #FFD700;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0px 4px 15px rgba(0,0,0,0.7);
}
.table {
    color: #FFD700;
}
.table th {
    color: #C5A880;
}
.btn {
    font-weight: bold;
    border: none;
}
.btn-status {
    background-color: #FFD700;
    color: #000;
}
.btn-status:hover {
    background-color: #e6c200;
}
.navbar {
    background-color: #0D1B2A;
    border-bottom: 1px solid #FFD700;
}
.navbar a {
    color: #FFD700;
    text-decoration: none;
    margin-right: 15px;
}
.navbar a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<!-- ✅ Top Navigation -->
<nav class="navbar p-3">
  <div>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="orders.php">📋 Orders</a>
    <a href="kitchen.php">🍳 Kitchen</a>
    <a href="reports.php">📊 Reports</a>
  </div>
  <div>
    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?');">🚪 Logout</a>
  </div>
</nav>

<div class="container mt-4">
  <div class="card">
    <h3 class="text-center mb-4">📋 Active Orders</h3>

    <table class="table table-bordered table-hover text-center align-middle">
      <thead>
        <tr>
          <th>Order ID</th>
          <th>Item Name</th>
          <th>Quantity</th>
          <th>Status</th>
          <th>Time</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php
      if ($result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
              echo "<tr>
                      <td>{$row['order_id']}</td>
                      <td>{$row['item_name']}</td>
                      <td>{$row['quantity']}</td>
                      <td>{$row['status']}</td>
                      <td>{$row['order_time']}</td>
                      <td>";
              
              // ✅ Action buttons
              if ($row['status'] == 'Pending') {
                  echo "<a href='orders.php?action=progress&id={$row['order_id']}' class='btn btn-status btn-sm'>Start</a>";
              } elseif ($row['status'] == 'In Progress') {
                  echo "<a href='orders.php?action=ready&id={$row['order_id']}' class='btn btn-status btn-sm'>Mark Ready</a>";
              } elseif ($row['status'] == 'Ready') {
                  echo "<a href='orders.php?action=served&id={$row['order_id']}' class='btn btn-status btn-sm'>Mark Served</a>";
              } else {
                  echo "<span class='text-success fw-bold'>✔ Served</span>";
              }

              echo "</td></tr>";
          }
      } else {
          echo "<tr><td colspan='6'>No orders found.</td></tr>";
      }
      ?>
      </tbody>
    </table>
  </div>
</div>

</body>
</html>
