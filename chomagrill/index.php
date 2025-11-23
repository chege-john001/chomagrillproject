<?php
include __DIR__ . '/config.php'; // ensures correct path
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Choma Grill Tables</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background-color: #fff8f0; }
        h1 { color: #d35400; }
        table { border-collapse: collapse; width: 50%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        th { background-color: #f2c894; }
        tr:nth-child(even) { background-color: #f9f3f0; }
        .available { color: green; font-weight: bold; }
        .occupied { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Choma Grill Table Status</h1>

    <?php
    $sql = "SELECT * FROM tables ORDER BY table_number ASC"; // assuming your table is named 'tables'
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        echo "<table>";
        echo "<tr><th>Table Number</th><th>Status</th></tr>";

        while ($row = $result->fetch_assoc()) {
            $statusClass = $row['status'] === 'available' ? 'available' : 'occupied';
            echo "<tr>";
            echo "<td>" . $row['table_number'] . "</td>";
            echo "<td class='$statusClass'>" . ucfirst($row['status']) . "</td>";
            echo "</tr>";
        }

        echo "</table>";
    } else {
        echo "<p>No tables found.</p>";
    }

    $conn->close();
    ?>

</body>
</html>

