<?php
// For local XAMPP testing
$host = "localhost";
$db   = "chomagrill_newdb";
$user = "root";      // default XAMPP user
$pass = "";          // default XAMPP password is empty

// When deployed to Railway, you can switch to:
// $host = getenv('DB_HOST');
// $db   = getenv('DB_NAME');
// $user = getenv('DB_USER');
// $pass = getenv('DB_PASS');

$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>

