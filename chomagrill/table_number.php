<?php
session_start();
include 'db_connect.php';

// Ensure only customers can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

// Create tables table if it does not exist
$conn->query("CREATE TABLE IF NOT EXISTS `tables` (
    `table_number` INT PRIMARY KEY,
    `status` VARCHAR(10) DEFAULT 'available'
)");

// Insert 20 tables if they don't exist
for ($i = 1; $i <= 20; $i++) {
    $conn->query("INSERT IGNORE INTO `tables` (table_number) VALUES ($i)");
}

// Handle table selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_table = (int)($_POST['table_number'] ?? 0);

    $stmt = $conn->prepare("SELECT status FROM `tables` WHERE table_number=?");
    $stmt->bind_param("i", $selected_table);
    $stmt->execute();
    $status = $stmt->get_result()->fetch_assoc()['status'];

    if ($status === 'available') {
        // Update to occupied
        $stmt_up = $conn->prepare("UPDATE `tables` SET status='occupied' WHERE table_number=?");
        $stmt_up->bind_param("i", $selected_table);
        $stmt_up->execute();

        // Store table in session
        $_SESSION['table_number'] = $selected_table;

        // Redirect to ordering page
        header("Location: customer_order.php");
        exit;
    } else {
        $error = "❌ Table $selected_table is currently occupied. Please choose another table.";
    }
}

// Fetch table statuses
$tables = $conn->query("SELECT * FROM `tables` ORDER BY table_number ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ChomaGrill Table Selection</title>
<style>
body { font-family: Arial, sans-serif; text-align: center; background: linear-gradient(135deg,#4E342E,#FFD700,#000); color: #fff; }
h2 { margin-top: 30px; }
.tables { display: flex; flex-wrap: wrap; justify-content: center; margin-top: 30px; }
.table-btn { width: 120px; height: 120px; margin: 12px; font-size: 28px; border-radius: 15px; border: none; cursor: pointer; transition: transform 0.2s; font-weight: bold; }
.table-btn:hover { transform: scale(1.05); }
.available { background-color: #28a745; color: #fff; }
.available:hover { background-color: #218838; }
.occupied { background-color: #dc3545; color: #fff; cursor: not-allowed; }
.error { color: #ffcc00; margin-top: 20px; font-weight: bold; }
</style>
</head>
<body>

<h2>Welcome to ChomaGrill</h2>
<p>Please select your table:</p>

<?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

<div class="tables">
<?php while($row = $tables->fetch_assoc()): ?>
    <form method="POST" style="display:inline;">
        <input type="hidden" name="table_number" value="<?php echo $row['table_number']; ?>">
        <button type="submit" 
                class="table-btn <?php echo $row['status'] === 'available' ? 'available' : 'occupied'; ?>"
                <?php echo $row['status'] === 'occupied' ? 'disabled' : ''; ?>>
            <?php echo $row['table_number']; ?>
        </button>
    </form>
<?php endwhile; ?>
</div>

</body>
</html>





