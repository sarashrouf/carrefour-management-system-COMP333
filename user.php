<?php
require 'connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Portal</title>
  <link rel="stylesheet" href="auth.css"> <!-- your auth.css file -->
</head>
<body>
  <div class="auth-container">
    <h2>Welcome to Your Account</h2>
    <p>Please choose an option:</p>
    <a href="login.php"><button class="auth-button">Login</button></a>
    <a href="register.php"><button class="auth-button">Register</button></a>
  </div>
</body>
</html>
