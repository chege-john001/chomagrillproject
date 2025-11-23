<?php
session_start();
include 'db_connect.php';

// Ensure ONLY customers can access
if (!isset($_SESSION['table_number']) || $_SESSION['role'] !== 'customer') {
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}

$table_number = $_SESSION['table_number'];
$session_id = session_id();

// Fetch only orders for CURRENT customer + CURRENT session
$stmt = $conn->prepare("
    SELECT * FROM orders
    WHERE table_number = ? AND session_id = ?
    ORDER BY order_id DESC
");
$stmt->bind_param("is", $table_number, $session_id);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Output clean JSON ONLY
header('Content-Type: application/json');
echo json_encode($orders);
exit;

