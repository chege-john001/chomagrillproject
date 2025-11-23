<?php
session_start();
include 'db_connect.php';

// Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') exit;

// Fetch latest comments
$result = $conn->query("SELECT * FROM customer_comments ORDER BY created_at DESC");

if ($result->num_rows == 0) {
    echo '<tr><td colspan="3" style="text-align:center;">No comments yet.</td></tr>';
    exit;
}

// Output each comment
while ($row = $result->fetch_assoc()) {
    // Add a CSS class for highlighting new comments
    echo '<tr class="comment-row">
        <td>'. htmlspecialchars($row['table_number']) .'</td>
        <td style="color:#00ff00; font-weight:bold;">'. htmlspecialchars($row['comment']) .'</td>
        <td>'. $row['created_at'] .'</td>
    </tr>';
}
?>

