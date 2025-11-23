<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "chomagrill_newdb";
$backupFile = "C:/path/to/your/backup.sql"; // change this to your file path

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read the SQL file
$sql = file_get_contents($backupFile);
if ($sql === false) {
    die("Could not read the SQL file.");
}

// Execute SQL commands
if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
    echo "Database restored successfully!";
} else {
    echo "Error restoring database: " . $conn->error;
}

$conn->close();
?>
