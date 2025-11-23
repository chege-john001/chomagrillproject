<?php
include 'db_connect.php';
if (!isset($conn)) {
    die("Database connection not found. Make sure db_connect.php sets \$conn.");
}

$users = [
    'john'   => ['1234', 'admin'],
    'paul'   => ['9876', 'staff'],
    'mary'   => ['9876', 'staff'],
    'ben'    => ['9876', 'staff'],
    'sara'   => ['9876', 'staff'],
    'James'  => ['9876', 'staff'],
    'sharon' => ['9876', 'staff'],
];

$insertStmt = $conn->prepare("INSERT INTO `user` (Username, Password, role) VALUES (?, ?, ?)");
$updateStmt = $conn->prepare("UPDATE `user` SET Password = ?, role = ? WHERE Username = ?");

if (!$insertStmt || !$updateStmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$report = [];

foreach ($users as $username => $info) {
    $plain = $info[0];
    $role  = $info[1];

    $hashed = password_hash($plain, PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT Username FROM `user` WHERE Username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $res = $check->get_result();

    if ($res && $res->num_rows > 0) {
        $updateStmt->bind_param("sss", $hashed, $role, $username);
        if ($updateStmt->execute()) {
            $report[] = "Updated user: {$username} (role: {$role})";
        } else {
            $report[] = "Failed to update {$username}: " . $updateStmt->error;
        }
    } else {
        $insertStmt->bind_param("sss", $username, $hashed, $role);
        if ($insertStmt->execute()) {
            $report[] = "Inserted user: {$username} (role: {$role})";
        } else {
            $report[] = "Failed to insert {$username}: " . $insertStmt->error;
        }
    }
    $check->close();
}

$insertStmt->close();
$updateStmt->close();
$conn->close();

echo "<pre>Operation complete:\n\n";
foreach ($report as $r) {
    echo "- {$r}\n";
}
echo "\nYou can now login with:\n  john / 1234  (admin)\n  paul,mary,ben,sara,James,sharon / 9876 (staff)\n</pre>";
