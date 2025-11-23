<?php
session_start();
include 'db_connect.php';
if(!isset($_SESSION['table_number']) || $_SESSION['role']!=='customer') exit;
$table_number = $_SESSION['table_number'];

$result = $conn->query("SELECT * FROM orders WHERE table_number='$table_number' ORDER BY order_time DESC");
if($result->num_rows==0){
    echo '<tr><td colspan="6">No orders yet.</td></tr>';
    exit;
}

while($row=$result->fetch_assoc()){
    echo '<tr>
    <td>'.$row['order_id'].'</td>
    <td>'.htmlspecialchars($row['items']).'</td>
    <td>'.$row['quantity'].'</td>
    <td>'.$row['staff_name'].'</td>
    <td>'.$row['status'].'</td>
    <td>'.$row['order_time'].'</td>
    </tr>';
}
