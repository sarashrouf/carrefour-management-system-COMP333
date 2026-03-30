<?php
session_start();
require 'connect.php';

// Check if employee is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$emp_id = $_SESSION['admin_id'];

// Fetch employee name for greeting
$stmt = $conn->prepare("SELECT EFirstName, ELastName FROM Employee WHERE EmpID = ?");
$stmt->bind_param("i", $emp_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

// Fetch all COMPLETED orders (assuming status 'Completed' or similar field exists)
// Fetch all COMPLETED orders with date from Purchase_process

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Build dynamic SQL query
$query = "
    SELECT 
        o.ord_id AS order_id,
        p.date_order AS order_date,
        o.Status AS status,
        o.Full_Name AS customer_name,
        b.BLocation AS branch,
        p.totalamount AS total
    FROM orders o
    JOIN Purchase_process p ON o.ord_id = p.ID_order
    JOIN Branch b ON o.Br_ID = b.BraID
    WHERE o.Status = 'Completed'
";

if (!empty($search)) {
    $query .= " AND (
        o.ord_id LIKE '%$search%' OR
        p.date_order LIKE '%$search%' OR
        o.Full_Name LIKE '%$search%' OR
        b.BLocation LIKE '%$search%' OR
        p.totalamount LIKE '%$search%' OR
        o.Status LIKE '%$search%'
    )";
}

$query .= " ORDER BY p.date_order DESC";

$result = $conn->query($query);
$orders = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Completed Orders - O&S Carrefour</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"  rel="stylesheet">
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <img src="logo.png" alt="O&S Logo" width="30" height="30" class="d-inline-block align-text-top">
                O&S Carrefour
            </a>
        </div>
    </nav>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2 class="text-center mb-4">Welcome!</h2>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="employee_dashboard.php">Dashboard</a>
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
    <div class="content mt-5 pt-4">
        <h2>All Completed Orders</h2>

<!-- Search Form -->
<form method="GET" action="" class="mb-4">
    <div class="input-group">
        <!-- Dropdown for selecting the search attribute -->
        <select class="form-select" name="attribute" id="attribute">
            <option value="order_id">Order ID</option>
            <option value="customer_name">Customer Name</option>
            <option value="branch">Branch</option>
            <option value="total">Total</option>
            <option value="status">Status</option>
        </select>

        <!-- Input field for the search term -->
        <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">

        <!-- Search button -->
        <button class="btn btn-primary" type="submit">Search</button>
    </div>
</form>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Branch</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="6" class="text-center">No completed orders found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['order_id']) ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d', strtotime($order['order_date']))) ?></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td><?= htmlspecialchars($order['branch']) ?></td>
                                <td>$<?= number_format($order['total'], 2) ?></td>
                                <td><span class="badge bg-success"><?= htmlspecialchars($order['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .sidebar {
            position: fixed;
            top: 70px;
            bottom: 0;
            left: 0;
            width: 250px;
            padding: 20px;
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .content {
            margin-left: 250px;
            padding: 20px;
        }
    </style>
</body>
</html>