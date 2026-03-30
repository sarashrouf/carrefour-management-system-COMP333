<?php
session_start();
require 'connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $pass  = $_POST['password'];

    $stmt = $conn->prepare("SELECT CusID, CPassword FROM Customer WHERE CEmail = ?");
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($cusID, $hashed);
            $stmt->fetch();

            if ($pass === $hashed) {
                $_SESSION['CusID'] = $cusID;

                
                if (isset($_SESSION['redirect_to'])) {
                    $go = $_SESSION['redirect_to'];
                    unset($_SESSION['redirect_to']);
                    header("Location: $go");
                } else {
                    header("Location: index.php"); 
                }
                exit;
            } else {
                $error = "❌ Incorrect email or password.";
            }
        } else {
            $error = "❌ Incorrect email or password.";
        }
    } else {
        $error = "❌ Server error. Please try again later.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<div class="auth-box">
    <h2>Login</h2>
    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>
    <form method="POST">
        <input name="email" placeholder="Email" required>
        <input name="password" type="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <a href="register.php">Sign up</a></p>
</div>
</body>
</html>
