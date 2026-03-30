<?php
session_start();
require 'connect.php';

// Check if employee is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get order ID from URL
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    die("Invalid order ID.");
}
$order_id = intval($_GET['order_id']);

// Fetch order details
$stmt = $conn->prepare("
    SELECT 
        o.ord_id,
        o.Full_Name,
        o.Address,
        o.Payment_Method,
        o.Status,
        o.Br_ID,
        b.BLocation AS Branch,
        pp.date_order,
        pp.totalamount
    FROM orders o
    JOIN Branch b ON o.Br_ID = b.BraID
    JOIN Purchase_process pp ON o.ord_id = pp.ID_order
    WHERE o.ord_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows !== 1) {
    die("Order not found or access denied.");
}

$order = $order_result->fetch_assoc();

// Fetch products in this order
$product_stmt = $conn->prepare("
    SELECT 
        od.P_ID,
        p.PName,
        od.quantity,
        od.price,
        od.Discount,
        (od.price * od.quantity) AS subtotal,
        ((od.price - od.Discount) * od.quantity) AS final_subtotal
    FROM order_details od
    JOIN Product p ON od.P_ID = p.ProID
    WHERE od.O_ID = ?
");
$product_stmt->bind_param("i", $order_id);
$product_stmt->execute();
$product_result = $product_stmt->get_result();
$products = [];
while ($row = $product_result->fetch_assoc()) {
    $products[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Details - O&S Carrefour</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa; 
            padding: 40px;
        }
        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
        }
        .order-info {
            margin-bottom: 20px;
        }
        .order-info div {
            margin-bottom: 10px;
        }
        .order-info strong {
            display: inline-block;
            width: 150px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .total-section {
            margin-top: 20px;
            text-align: right;
        }
        .btn-back {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007BFF;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .btn-back:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Order Details</h2>

    <!-- Order Info -->
    <div class="order-info">
        <div><strong>Order ID:</strong> <?= htmlspecialchars($order['ord_id']) ?></div>
        <div><strong>Customer Name:</strong> <?= htmlspecialchars($order['Full_Name']) ?></div>
        <div><strong>Branch:</strong> <?= htmlspecialchars($order['Branch']) ?></div>
        <div><strong>Address:</strong> <?= htmlspecialchars($order['Address']) ?></div>
        <div><strong>Payment Method:</strong> <?= htmlspecialchars($order['Payment_Method']) ?></div>
        <div><strong>Status:</strong>
            <?php if ($order['Status'] === 'Completed'): ?>
                <span style="color: green;">✅ Completed</span>
            <?php else: ?>
                <span style="color: orange;">🕒 Pending</span>
            <?php endif; ?>
        </div>
        <div><strong>Date:</strong> <?= htmlspecialchars($order['date_order']) ?></div>
    </div>

    <!-- Products Table -->
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Unit Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th>Discount</th>
                <th>Total After Discount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['PName']) ?></td>
                    <td>$<?= number_format($p['price'], 2) ?></td>
                    <td><?= htmlspecialchars($p['quantity']) ?></td>
                    <td>$<?= number_format($p['subtotal'], 2) ?></td>
                    <td>$<?= number_format($p['Discount'], 2) ?></td>
                    <td>$<?= number_format($p['final_subtotal'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Total Section -->
    <div class="total-section">
        <h5>Total Amount: $<?= number_format($order['totalamount'], 2) ?></h5>
    </div>

    <!-- Back Button -->
    <a href="pending_orders.php" class="btn-back">⬅️ Back to My Orders</a>
</div>

</body>
</html>