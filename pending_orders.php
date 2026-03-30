<?php
session_start();
require 'connect.php';

// Check if employee is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$emp_id = $_SESSION['admin_id'];

// Get employee's branch
$stmt = $conn->prepare("SELECT BranchID FROM Employee WHERE EmpID = ?");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$result_branch = $stmt->get_result();
$employee = $result_branch->fetch_assoc();

if (!$employee) {
    die("Employee not found.");
}

$branch_id = $employee['BranchID'];

// Handle Assign Order
if (isset($_POST['assign_order'])) {
    $order_id = intval($_POST['order_id']);
    $stmt = $conn->prepare("UPDATE orders SET EmpID = ? WHERE ord_id = ?");
    $stmt->bind_param("ii", $emp_id, $order_id);
    $stmt->execute();
    header("Location: pending_orders.php");
    exit();
}

// Get Pending Orders from same branch
$pending_orders = [];
$stmt = $conn->prepare("
    SELECT ord_id, Full_Name, Address, Payment_Method 
    FROM orders 
    WHERE EmpID IS NULL AND Br_ID = ? AND Status != 'Completed'
");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $pending_orders[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Orders - O&S Carrefour</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa; 
        }
        .sidebar {
            position: fixed;
            top: 70px;
            bottom: 0;
            left: 0;
            width: 250px;
            padding: 20px;
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .content {
            margin-left: 250px;
            padding: 20px;
        }
        .table th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-light bg-light fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">
            <img src="logo.png" alt="O&S Logo" width="30" height="30" class="d-inline-block align-text-top">
            O&S Carrefour
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">🏠 Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2 class="text-center mb-4">Welcome!</h2>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link active" href="employee_dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="pending_orders.php">Pending Orders</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="my_orders.php">My Orders</a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link" href="all_completed_orders.php">All Completed Orders</a>
       </li>
    </ul>
</div>

<!-- CONTENT -->
<div class="content">
    <h2>Pending Orders</h2>
    <?php if (empty($pending_orders)): ?>
        <p>No pending orders in your branch.</p>
    <?php else: ?>
        <table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Address</th>
                    <th>Payment Method</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending_orders as $order): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['ord_id']) ?></td>
                        <td><?= htmlspecialchars($order['Full_Name']) ?></td>
                        <td><?= htmlspecialchars($order['Address']) ?></td>
                        <td><?= htmlspecialchars($order['Payment_Method']) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="order_id" value="<?= $order['ord_id'] ?>">
                                <button class="btn btn-primary btn-sm me-2" type="submit" name="assign_order">Assign to Me</button>
                                <a href="order_details.php?order_id=<?= $order['ord_id'] ?>" class="btn btn-info btn-sm">View Details</a>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<footer class="bg-light py-3 mt-5">
    <div class="container text-center">
        <p class="mb-0">© 2025 O&S Carrefour. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> 
</body>
</html>