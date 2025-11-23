<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_connect.php';

// List of staff and their new plain passwords
$staff_passwords = [
    'ben' => '9876',
    'james' => '9876',
    'mary' => '9876',
    'paul' => '9876',
    'sara' => '9876',
    'sharon' => '9876'
];

echo "<h2>Updating staff passwords...</h2>";

foreach ($staff_passwords as $user => $plain) {
    $hashed = password_hash($plain, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE `user` SET Password=? WHERE Username=?");
    if (!$stmt) {
        echo "❌ Prepare failed for $user: " . $conn->error . "<br>";
        continue;
    }

    $stmt->bind_param("ss", $hashed, $user);
    if (!$stmt->execute()) {
        echo "❌ Execute failed for $user: " . $stmt->error . "<br>";
    } else {
        echo "✅ Password updated for $user<br>";
    }
}

echo "<h3>All staff passwords processed!</h3>";

$conn->close();
?>

