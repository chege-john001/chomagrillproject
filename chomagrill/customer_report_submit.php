<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['table_number'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['message']) || empty($data['type'])) {
    echo json_encode(['success' => false, 'message' => 'Missing type or message.']);
    exit;
}

$table = $_SESSION['table_number'];
$type = $data['type'];
$message = trim($data['message']);

$stmt = $conn->prepare("INSERT INTO reports (table_number, type, message) VALUES (?, ?, ?)");
$stmt->bind_param("iss", $table, $type, $message);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Message sent successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save message.']);
}
?>
