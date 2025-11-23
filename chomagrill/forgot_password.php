<?php
session_start();
include 'db_connect.php';

$error = '';
$message = '';
$show_question = false;
$username = '';
$question = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['check_user'])) {
        // Step 1: Get security question
        $username = trim($_POST['username']);
        $stmt = $conn->prepare("SELECT security_question FROM `user` WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $data = $res->fetch_assoc();
            $question = $data['security_question'];
            $show_question = true;
        } else {
            $error = "❌ Username not found!";
        }

    } elseif (isset($_POST['reset_password'])) {
        // Step 2: Reset password
        $username = trim($_POST['username']);
        $answer = trim($_POST['answer']);
        $new_password = trim($_POST['new_password']);

        $stmt = $conn->prepare("SELECT security_answer FROM `user` WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $data = $res->fetch_assoc();
            if (strtolower($answer) === strtolower($data['security_answer'])) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE `user` SET password=? WHERE username=?");
                $stmt_update->bind_param("ss", $hashed, $username);
                $stmt_update->execute();
                header("Location: login.php?msg=✅ Password reset successful! Please log in.");
                exit;
            } else {
                $error = "❌ Incorrect answer!";
                $show_question = true;
                $stmt_q = $conn->prepare("SELECT security_question FROM `user` WHERE username=?");
                $stmt_q->bind_param("s", $username);
                $stmt_q->execute();
                $q_res = $stmt_q->get_result();
                $question = $q_res->fetch_assoc()['security_question'];
            }
        } else {
            $error = "❌ User not found!";
        }
    }
}
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password - Choma Grill</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { margin:0; height:100vh; display:flex; justify-content:center; align-items:center; background: linear-gradient(135deg,#4E342E,#FFD700,#000); font-family:Arial,sans-serif; }
.card { background-color:#0D1B2A; color:#FFD700; border:1px solid #FFD700; border-radius:15px; width:400px; padding:25px; box-shadow:0 4px 15px rgba(0,0,0,0.7); }
h3 { color:#C5A880; text-align:center; }
.form-control { background-color:#1B263B; border:1px solid #FFD700; color:#FFD700; }
.form-control::placeholder { color:#C5A880; }
.btn-primary { background-color:#FFD700; border:none; color:#000; font-weight:bold; width:100%; margin-top:10px; }
.btn-primary:hover { background-color:#C5A880; color:#000; }
.alert { text-align:center; font-weight:bold; margin-bottom:15px; }
.question-box { background-color: rgba(255, 215, 0, 0.1); border:1px solid #FFD700; border-radius:10px; padding:10px; color:#FFD700; margin-bottom:15px; text-align:center; font-size:1.1rem; }
a { color:#FFD700; text-decoration:none; }
a:hover { color:#C5A880; }
</style>
</head>
<body>
<div class="card">
<h3>Forgot Password?</h3>
<p class="text-center">Reset your Choma Grill KDS password</p>

<?php if ($error) echo "<div class='alert alert-danger py-2'>$error</div>"; ?>

<?php if ($message) echo "<div class='alert alert-success py-2'>$message</div>"; ?>

<?php if (!$show_question): ?>

<form method="POST">
    <div class="mb-3 text-start">
        <label>Enter your Username</label>
        <input type="text" name="username" class="form-control" placeholder="Username" required>
    </div>
    <button type="submit" name="check_user" class="btn btn-primary">Next</button>
</form>
<?php else: ?>
<form method="POST">
    <input type="hidden" name="username" value="<?php echo htmlspecialchars($username); ?>">
    <div class="question-box">
        <strong>Security Question:</strong><br>
        <?php echo htmlspecialchars($question); ?>
    </div>
    <div class="mb-3 text-start">
        <label>Your Answer</label>
        <input type="text" name="answer" class="form-control" placeholder="Enter your answer" required>
    </div>
    <div class="mb-3 text-start">
        <label>New Password</label>
        <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
    </div>
    <button type="submit" name="reset_password" class="btn btn-primary">Reset Password</button>
</form>
<?php endif; ?>

<p class="text-center mt-3"><a href="login.php">⬅ Back to Login</a></p>
</div>
</body>
</html>




