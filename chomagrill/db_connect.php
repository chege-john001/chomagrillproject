<?php
$servername = "localhost";
$username = "root"; 
$password = "";     
$database = "chomagrill_newdb"; // <-- must match your current DB name

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>




