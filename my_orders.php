<?php
session_start();
require 'connect.php';

// Check if employee is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$emp_id = $_SESSION['admin_id'];

// Handle Complete Order
if (isset($_POST['complete_order'])) {
    $order_id = intval($_POST['order_id']);

    // Ensure the order belongs to this employee
    $stmt = $conn->prepare("SELECT ord_id FROM orders WHERE ord_id = ? AND EmpID = ?");
    $stmt->bind_param("ii", $order_id, $emp_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // Update order status
        $update_stmt = $conn->prepare("UPDATE orders SET Status = 'Completed' WHERE ord_id = ?");
        $update_stmt->bind_param("i", $order_id);
        $update_stmt->execute();
    } else {
        echo "<script>alert('You do not have permission to complete this order.');</script>";
    }

    // Refresh the page
    header("Location: my_orders.php");
    exit();
}

// Search logic
$filter_by = $_GET['filter_by'] ?? 'ord_id';
$search = $_GET['search'] ?? '';

$sql = "SELECT ord_id, Full_Name, Address, Payment_Method, Status FROM orders WHERE EmpID = ?";
$params = [$emp_id];
$types = "i";

if (!empty($search)) {
    $allowed_columns = ['ord_id', 'Full_Name', 'Address', 'Payment_Method', 'Status'];
    if (in_array($filter_by, $allowed_columns)) {
        $sql .= " AND `$filter_by` LIKE ?";
        $params[] = "%$search%";
        $types .= "s";
    }
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$my_orders = [];
while ($row = $result->fetch_assoc()) {
    $my_orders[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - O&S Carrefour</title>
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
            overflow-y: auto;
        }
        .content {
            margin-left: 250px;
            padding: 20px;
        }
        .card {
            border: 1px solid #ddd;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #007BFF;
            color: white;
            padding: 10px;
        }
        .card-body {
            padding: 15px;
        }
        table th {
            background-color: #f2f2f2;
        }
        .status-completed {
            color: green;
            font-weight: bold;
        }
        .status-pending {
            color: orange;
            font-weight: bold;
        }
        .btn-primary {
            background-color: #007BFF;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-primary:hover {
            background-color: #0056b3;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
        }
        .btn-secondary:hover {
            background-color: #5a6268;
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
    <h2>My Orders</h2>

    <!-- Search Section -->
    <div class="mb-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-auto">
                <select name="filter_by" class="form-select">
                    <option value="ord_id" <?= ($filter_by === 'ord_id') ? 'selected' : '' ?>>Order ID</option>
                    <option value="Full_Name" <?= ($filter_by === 'Full_Name') ? 'selected' : '' ?>>Customer Name</option>
                    <option value="Address" <?= ($filter_by === 'Address') ? 'selected' : '' ?>>Address</option>
                    <option value="Payment_Method" <?= ($filter_by === 'Payment_Method') ? 'selected' : '' ?>>Payment Method</option>
                    <option value="Status" <?= ($filter_by === 'Status') ? 'selected' : '' ?>>Status</option>
                </select>
            </div>
            <div class="col-auto">
                <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
            <?php if (!empty($search)): ?>
                <div class="col-auto">
                    <a href="my_orders.php" class="btn btn-secondary">Clear</a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($my_orders)): ?>
        <p>You have no assigned orders.</p>
    <?php else: ?>
        <table class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Address</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($my_orders as $order): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['ord_id']) ?></td>
                        <td><?= htmlspecialchars($order['Full_Name']) ?></td>
                        <td><?= htmlspecialchars($order['Address']) ?></td>
                        <td><?= htmlspecialchars($order['Payment_Method']) ?></td>
                        <td>
                            <?php if ($order['Status'] === 'Completed'): ?>
                                <span class="status-completed">✅ Completed</span>
                            <?php else: ?>
                                <span class="status-pending">🕒 Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($order['Status'] !== 'Completed'): ?>
                                <form method="post">
                                    <input type="hidden" name="order_id" value="<?= $order['ord_id'] ?>">
                                    <button class="btn btn-primary btn-sm" type="submit" name="complete_order">Mark as Completed</button>
                                </form>
                            <?php else: ?>
                                <span class="text-success">Completed</span>
                            <?php endif; ?>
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