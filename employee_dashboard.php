<?php
session_start();
require 'connect.php';

// Check if employee is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$emp_id = $_SESSION['admin_id'];  // Changed from EmpID

// Fetch current employee data
$stmt = $conn->prepare("
    SELECT 
        e.EmpID,
        e.EFirstName,
        e.ELastName,
        e.EEmail,
        e.EPhoneNumber,
        e.ESalary,
        e.EWorkTime,
        e.BranchID,
        e.MangID,
        b.BLocation AS BranchName,
        m.MFirstName AS ManagerFirstName,
        m.MLastName AS ManagerLastName
    FROM Employee e
    JOIN Branch b ON e.BranchID = b.BraID
    JOIN Manager m ON e.MangID = m.ManID
    WHERE e.EmpID = ?
");

$stmt->bind_param("i", $emp_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

// Initialize message variables
$success = "";
$error = "";

// Handle form submission for employee info update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    // Sanitize input
    $first_name = filter_input(INPUT_POST, 'first_name', FILTER_SANITIZE_STRING);
    $last_name = filter_input(INPUT_POST, 'last_name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $phone = preg_replace('/[^0-9]/', '', $_POST['phone']);
    $salary = floatval($_POST['salary']);
    $work_time = intval($_POST['work_time']);

    // Validate input
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone)) {
        $error = "All required fields must be filled.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";
    } elseif (strlen($phone) < 10) {
        $error = "Phone number must be at least 10 digits.";
    } else {
        // Prepare the update statement
        $update_stmt = $conn->prepare("
            UPDATE Employee 
            SET EFirstName = ?, 
                ELastName = ?, 
                EEmail = ?, 
                EPhoneNumber = ?, 
                ESalary = ?, 
                EWorkTime = ?
            WHERE EmpID = ?
        ");
        
        // Bind parameters
        $update_stmt->bind_param("ssssdii", 
            $first_name, 
            $last_name, 
            $email, 
            $phone, 
            $salary,
            $work_time,
            $emp_id
        );

        if ($update_stmt->execute()) {
            $success = "Your information has been updated successfully!";
            // Refresh data after update
            $stmt->execute(); // Re-execute the original query to get updated data
            $result = $stmt->get_result();
            $employee = $result->fetch_assoc();
        } else {
            $error = "Failed to update your information.";
        }
        
        $update_stmt->close();
    }
}

// Get all sales data for the employee's branch (no date filtering)
$stmt = $conn->prepare("
    SELECT 
        DATE(pp.date_order) AS sale_date,
        SUM(pp.totalamount) AS daily_total,
        SUM(pp.quntity) AS daily_quantity
    FROM Purchase_process pp
    JOIN orders o ON pp.ID_order = o.ord_id
    WHERE o.Br_ID = ?
    GROUP BY sale_date
    ORDER BY sale_date DESC
");
$stmt->bind_param("i", $employee['BranchID']);
$stmt->execute();
$sales_result = $stmt->get_result();
$sales_data = $sales_result->fetch_all(MYSQLI_ASSOC);

// Get monthly summary for the employee's branch
$stmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(pp.date_order, '%Y-%m') AS month,
        SUM(pp.totalamount) AS monthly_total,
        SUM(pp.quntity) AS monthly_quantity
    FROM Purchase_process pp
    JOIN orders o ON pp.ID_order = o.ord_id
    WHERE o.Br_ID = ?
    GROUP BY month
    ORDER BY month DESC
");
$stmt->bind_param("i", $employee['BranchID']);
$stmt->execute();
$monthly_result = $stmt->get_result();
$monthly_data = $monthly_result->fetch_all(MYSQLI_ASSOC);

// Get top products for the employee's branch
$stmt = $conn->prepare("
    SELECT 
        p.PName AS product_name,
        SUM(od.quantity) AS total_quantity,
        SUM(od.price * od.quantity - od.Discount) AS total_sales
    FROM order_details od
    JOIN Product p ON od.P_ID = p.ProID
    JOIN orders o ON od.O_ID = o.ord_id
    JOIN Purchase_process pp ON o.ord_id = pp.ID_order
    WHERE o.Br_ID = ?
    GROUP BY p.PName
    ORDER BY total_sales DESC
");
$stmt->bind_param("i", $employee['BranchID']);
$stmt->execute();
$top_products_result = $stmt->get_result();
$top_products = $top_products_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Dashboard - O&S Carrefour</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .content {
            margin-left: 250px;
            padding: 20px;
        }

        .card {
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .card-header {
            background-color: #007BFF;
            color: white;
            padding: 10px 15px;
            font-weight: 600;
        }

        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .chart-container {
            height: 300px;
            margin-bottom: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .nav-link {
            color: #333;
            padding: 8px 0;
            border-radius: 4px;
        }

        .nav-link:hover {
            background-color: #f0f0f0;
        }

        .nav-link.active {
            color: #007BFF;
            font-weight: 600;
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
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">🏠 Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin_login.php">Logout</a>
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
            <a class="nav-link" href="#sales-report">Sales Report</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="all_completed_orders.php">All Completed Orders</a>
       </li>
    </ul>
</div>

<!-- CONTENT -->
<div class="content">
    <!-- Employee Info Section -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Current Info</div>
                <div class="card-body">
                    <p><strong>Name:</strong> <?= htmlspecialchars($employee['EFirstName'] . ' ' . $employee['ELastName']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($employee['EEmail']) ?></p>
                    <p><strong>Phone:</strong> <?= htmlspecialchars($employee['EPhoneNumber']) ?></p>
                    <p><strong>Salary:</strong> $<?= htmlspecialchars(number_format($employee['ESalary'], 2)) ?></p>
                    <p><strong>Work Time:</strong> <?= htmlspecialchars($employee['EWorkTime']) ?> hours/week</p>
                    <p><strong>Branch:</strong> <?= htmlspecialchars($employee['BranchName']) ?></p>
                    <p><strong>Manager:</strong> <?= htmlspecialchars($employee['ManagerFirstName'] . ' ' . $employee['ManagerLastName']) ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Edit My Information</div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="message success"><?= $success ?></div>
                    <?php elseif ($error): ?>
                        <div class="message error"><?= $error ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <input type="hidden" name="update_info" value="1">
                        <div class="mb-3">
                            <label class="form-label">First Name:</label>
                            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($employee['EFirstName']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Last Name:</label>
                            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($employee['ELastName']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email:</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($employee['EEmail']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number:</label>
                            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($employee['EPhoneNumber']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Salary:</label>
                            <input type="number" step="0.01" name="salary" class="form-control" value="<?= htmlspecialchars($employee['ESalary']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Work Time (hours/week):</label>
                            <input type="number" name="work_time" class="form-control" value="<?= htmlspecialchars($employee['EWorkTime']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Information</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Sales Report Section -->
    <div class="card mt-4" id="sales-report">
        <div class="card-header">Sales Report - <?= htmlspecialchars($employee['BranchName']) ?></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Recent Daily Sales (Last 30 Days)</div>
                        <div class="card-body chart-container">
                            <canvas id="dailySalesChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Monthly Sales (Last 12 Months)</div>
                        <div class="card-body chart-container">
                            <canvas id="monthlySalesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Top Selling Products</div>
                        <div class="card-body table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Quantity Sold</th>
                                        <th>Total Sales</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($top_products)): ?>
                                        <tr><td colspan="3">No sales data found</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($top_products as $product): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($product['product_name']) ?></td>
                                                <td><?= number_format($product['total_quantity']) ?></td>
                                                <td>$<?= number_format($product['total_sales'], 2) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Recent Sales</div>
                        <div class="card-body table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Total Sales ($)</th>
                                        <th>Quantity Sold</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($sales_data)): ?>
                                        <tr><td colspan="3">No sales data found</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($sales_data as $sale): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($sale['sale_date']) ?></td>
                                                <td>$<?= number_format($sale['daily_total'], 2) ?></td>
                                                <td><?= number_format($sale['daily_quantity']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="bg-light py-3 mt-5">
    <div class="container text-center">
        <p class="mb-0">© 2025 O&S Carrefour. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> 
<script>
    // Prepare data for charts
    const dailyLabels = <?= json_encode(array_column($sales_data, 'sale_date')) ?>;
    const dailySales = <?= json_encode(array_column($sales_data, 'daily_total')) ?>;
    const monthlyLabels = <?= json_encode(array_column($monthly_data, 'month')) ?>;
    const monthlySales = <?= json_encode(array_column($monthly_data, 'monthly_total')) ?>;

    // Daily Sales Chart
    new Chart(document.getElementById('dailySalesChart'), {
        type: 'bar',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Daily Sales ($)',
                data: dailySales,
                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: { display: true, text: 'Daily Sales Trend' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Sales Amount ($)' }
                }
            }
        }
    });

    // Monthly Sales Chart
    new Chart(document.getElementById('monthlySalesChart'), {
        type: 'line',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'Monthly Sales ($)',
                data: monthlySales,
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 2,
                tension: 0.1,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: { display: true, text: 'Monthly Sales Trend' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Sales Amount ($)' }
                }
            }
        }
    });
</script>

</body>
</html>