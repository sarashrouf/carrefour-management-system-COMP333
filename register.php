<?php
require 'connect.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fname   = $_POST['fname'];
    $lname   = $_POST['lname'];
    $email   = $_POST['email'];
    $phone   = $_POST['phone'];
    $address = $_POST['address'];
    $pass = $_POST['password'];  

    $stmt = $conn->prepare("INSERT INTO Customer (CFirstName, CLastName, CPhoneNumber, CAddress, CEmail, CPassword) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssssss", $fname, $lname, $phone, $address, $email, $pass);
        if ($stmt->execute()) {
            $success = "✅ Account created successfully. <a href='login.php'>Login now</a>";
        } else {
            $error = "❌ Email already exists.";
        }
    } else {
        $error = "❌ Server error.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<div class="auth-box">
    <h2>Register</h2>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
        <input name="fname" placeholder="First Name" required>
        <input name="lname" placeholder="Last Name" required>
        <input name="email" placeholder="Email" type="email" required>
        <input name="phone" placeholder="Phone Number" required>
        <input name="address" placeholder="Address">
        <input name="password" placeholder="Password" type="password" required>
        <button type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Login</a></p>
</div>
</body>
</html>
