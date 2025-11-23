<?php
session_start(); // MUST be at the top before any output
include 'db_connect.php';

$error = '';
$show_question = false;
$username = '';
$question = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // STAFF / ADMIN LOGIN
    if (isset($_POST['login'])) {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);

        // Validate username
        if (!preg_match("/^[A-Za-z]+$/", $username)) {
            $error = "❌ Username must contain letters only!";
        } else {
            $stmt = $conn->prepare("SELECT * FROM user WHERE Username=?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $res = $stmt->get_result();

            if ($res && $res->num_rows > 0) {
                $row = $res->fetch_assoc();

                // Use password_verify if stored as hash, else plain text check
                if (password_verify($password, $row['Password'])) {
                    $_SESSION['username'] = $row['Username'];
                    $_SESSION['role'] = $row['role'];

                    // Redirect based on role
                    if ($row['Username'] === 'chief') {
                        header("Location: kitchen_dashboard.php");
                        exit();
                    } elseif ($row['role'] === 'admin') {
                        header("Location: admin_dashboard.php");
                        exit();
                    } else {
                        header("Location: staff_dashboard.php");
                        exit();
                    }
                } else {
                    $error = "❌ Invalid password!";
                }
            } else {
                $error = "❌ User not found!";
            }
            $stmt->close();
        }
    }

    // CUSTOMER LOGIN
    elseif (isset($_POST['customer'])) {
        $_SESSION['role'] = 'customer';
        header("Location: table_number.php");
        exit();
    }

    // SECURITY QUESTION FOR PASSWORD RESET
    elseif (isset($_POST['check_user'])) {
        $username = trim($_POST['username']);
        $stmt = $conn->prepare("SELECT security_question FROM user WHERE username=?");
        $stmt->bind_param("s",$username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $question = $res->fetch_assoc()['security_question'];
            $show_question = true;
        } else {
            $error = "❌ Username not found!";
        }
    }

    // PASSWORD RESET
    elseif (isset($_POST['reset_password'])) {
        $username = trim($_POST['username']);
        $answer = trim($_POST['answer']);
        $new_password = trim($_POST['new_password']);

        if (!preg_match("/^\d+$/", $new_password)) {
            $error = "❌ New password must contain numbers only!";
            $show_question = true;
        } else {
            $stmt = $conn->prepare("SELECT security_answer FROM user WHERE username=?");
            $stmt->bind_param("s",$username);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows > 0) {
                $data = $res->fetch_assoc();
                if (strtolower($answer) === strtolower($data['security_answer'])) {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt_up = $conn->prepare("UPDATE user SET password=? WHERE username=?");
                    $stmt_up->bind_param("ss",$hashed,$username);
                    $stmt_up->execute();
                    header("Location: login.php?msg=✅ Password reset successful! Please log in.");
                    exit();
                } else {
                    $error = "❌ Incorrect answer!";
                    $show_question = true;
                    $stmt_q = $conn->prepare("SELECT security_question FROM user WHERE username=?");
                    $stmt_q->bind_param("s",$username);
                    $stmt_q->execute();
                    $question = $stmt_q->get_result()->fetch_assoc()['security_question'];
                }
            } else {
                $error = "❌ User not found!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choma Grill Login</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body {
    margin:0;
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    font-family:Arial,sans-serif;
    background: linear-gradient(135deg,#4E342E,#FFD700,#000);
    overflow:hidden;
}
.card {
    background:#0D1B2A;
    color:#FFD700;
    border:2px solid #FFD700;
    border-radius:15px;
    width:400px;
    padding:25px;
    box-shadow:0 4px 15px rgba(0,0,0,0.7);
    text-align:center;
    opacity:0;
    transform: translateY(50px);
    animation: fadeSlideIn 0.8s forwards;
}
@keyframes fadeSlideIn { to { opacity:1; transform:translateY(0); } }
.card h3 { color:#FFC107; margin-bottom:20px; }
.form-control { background:#1B263B; border:1px solid #FFD700; color:#FFD700; font-weight:bold; border-radius:6px; margin-bottom:12px; padding:10px; }
.form-control::placeholder { color:#C5A880; }
.btn-primary, .btn-customer { width:100%; padding:12px; border:none; border-radius:6px; font-weight:bold; margin-top:10px; cursor:pointer; transition:0.3s; }
.btn-primary { background:#FFD700; color:#000; }
.btn-primary:hover { background:#FFC107; }
.btn-customer { background:#28a745; color:#fff; }
.btn-customer:hover { background:#218838; }
.alert { text-align:center; font-weight:bold; margin-bottom:12px; }
a { color:#FFD700; text-decoration:none; }
a:hover { color:#FFC107; text-decoration:underline; }
.forgot-link { display:block; margin-top:8px; font-size:0.9rem; }
.question-box { background-color: rgba(255, 215, 0, 0.1); border:1px solid #FFD700; border-radius:10px; padding:10px; color:#FFD700; margin-bottom:15px; text-align:center; font-size:1.1rem; }
</style>
</head>
<body>
<div class="card">
<h3>Choma Grill KDS Login</h3>

<?php if($error) echo "<div class='alert alert-danger py-2'>$error</div>"; ?>

<?php if (!$show_question): ?>
<form method="POST">
    <input type="text" name="username" class="form-control" placeholder="Username" pattern="[A-Za-z]+" title="Username must contain letters only" required>
    <input type="password" name="password" class="form-control" placeholder="Password" required>
    <button type="submit" name="login" class="btn btn-primary">Login</button>
</form>

<p class="mt-2"><a href="forgot_password.php" class="forgot-link">Forgot Password?</a></p>

<form method="POST">
    <input type="hidden" name="customer" value="1">
    <button type="submit" class="btn btn-customer mt-2">Customer Login</button>
</form>

<?php else: ?>
<form method="POST">
    <input type="hidden" name="username" value="<?php echo htmlspecialchars($username); ?>">
    <div class="question-box"><strong>Security Question:</strong><br><?php echo htmlspecialchars($question); ?></div>
    <input type="text" name="answer" class="form-control" placeholder="Your Answer" required>
    <input type="password" name="new_password" class="form-control" placeholder="New Password" pattern="\d+" title="Password must contain numbers only" required>
    <button type="submit" name="reset_password" class="btn btn-primary">Reset Password</button>
    <p class="mt-2"><a href="login.php">⬅ Back to Login</a></p>
</form>
<?php endif; ?>

</div>
</body>
</html>
