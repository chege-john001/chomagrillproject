<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'staff') {
    exit('unauthorized');
}

$staff_username = $_SESSION['username'];

if (isset($_POST['order_id'], $_POST['action'])) {
    $order_id = intval($_POST['order_id']);
    $action = $_POST['action'];
    $valid_status = ['Pending', 'In Progress', 'Ready'];

    // Verify staff owns this order
    $check = $conn->prepare("SELECT staff_name FROM orders WHERE order_id=?");
    $check->bind_param("i", $order_id);
    $check->execute();
    $res = $check->get_result()->fetch_assoc();

    if ($res && $res['staff_name'] === $staff_username && in_array($action, $valid_status)) {
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?");
        $stmt->bind_param("si", $action, $order_id);
        $stmt->execute();

        // If ready, free staff
        if ($action === 'Ready') {
            $update_staff = $conn->prepare("UPDATE user SET status='Free' WHERE Username=?");
            $update_staff->bind_param("s", $staff_username);
            $update_staff->execute();
        }

        echo "success";
        exit;
    }
}

echo "error";
?>
