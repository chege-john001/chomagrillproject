<?php
include 'db_connect.php';

// Fetch all users
$result = $conn->query("SELECT Username, Password FROM `user`");

if ($result->num_rows > 0) {
    while ($user = $result->fetch_assoc()) {
        $username = $user['Username'];
        $plain = $user['Password'];

        // Skip if already hashed (starts with $2y$ for bcrypt)
        if (substr($plain, 0, 4) !== '$2y$') {
            $hashed = password_hash($plain, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE `user` SET Password=? WHERE Username=?");
            $stmt->bind_param("ss", $hashed, $username); // <-- fixed
            $stmt->execute();
        }
    }
    echo "All passwords hashed successfully!";
} else {
    echo "No users found.";
}

$conn->close();
?>

