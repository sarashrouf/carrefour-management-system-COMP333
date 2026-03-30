<?php
session_start();
require 'connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    if ($role === 'Manager') {

        $stmt = $conn->prepare("SELECT * FROM Manager WHERE MEmail = ? AND CPassword = ?");
    } elseif ($role === 'Employee') {

        $stmt = $conn->prepare("SELECT * FROM Employee WHERE EEmail = ? AND CPassword = ?");
    } elseif ($role === 'Supplier') {

        $stmt = $conn->prepare("SELECT * FROM Supplier WHERE SEmail = ? AND CPassword = ?");
    } else {

        $error = "Invalid role selected.";
    }

    if (isset($stmt)) {

        $stmt->bind_param("ss", $email, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        $user = $result->fetch_assoc();

        if ($user) {
            $_SESSION['admin_id'] = $user['ManID'] ?? $user['EmpID'] ?? $user['suppID'];

            $_SESSION['admin_name'] = ($user['MFirstName'] ?? $user['EFirstName'] ?? $user['SFirstName']) . ' ' . 
                                      ($user['MLastName'] ?? $user['ELastName'] ?? $user['SLastName']);
            $_SESSION['role'] = $role;

            if ($role === 'Manager') header("Location: manager_dashboard.php");
            elseif ($role === 'Employee') header("Location: employee_dashboard.php");

            elseif ($role === 'Supplier') header("Location: supplier_dashboard.php");
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Admin Login</title>
  <link rel="stylesheet" href="auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .top-nav {
      position: absolute;
      top: 20px;
      right: 20px;
    }

    .home-btn {
      background-color: #003087;
      color: white;
      padding: 10px 18px;
      border-radius: 6px;
      
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;

      box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
      transition: background 0.3s ease;
    }

    .home-btn:hover {
      background-color: #002060;
    }
  </style>
</head>
<body>


<div class="top-nav">
    <a href="index.php"><i class="fas fa-home"></i> Home</a>
</div>

<div class="auth-box">
  <h2>Admin Login</h2>

  <?php if ($error): ?>
    <div class="error"><?= $error ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="text" name="email" placeholder="Email" required />
    <input type="password" name="password" placeholder="Password" required />

    <div class="role-selection">
      <div class="role-toggle">
        <input type="radio" name="role" id="manager" value="Manager" required>
        <label for="manager">Manager</label>
      </div>
      <div class="role-toggle">
        <input type="radio" name="role" id="employee" value="Employee">

        <label for="employee">Employee</label>
      </div>
      <div class="role-toggle">
        <input type="radio" name="role" id="supplier" value="Supplier">

        <label for="supplier">Supplier</label>

      </div>
    </div>

    <button type="submit">Login</button>

  </form>
</div>
</body>

</html>
