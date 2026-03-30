<?php
session_start();
require 'connect.php';

// Check if user is logged in
if (!isset($_SESSION['CusID'])) {
    header("Location: login.php");
    exit();
}
$customer_id = $_SESSION['CusID'];

// Get all branches for selection
$branches = [];
$stmt = $conn->prepare("SELECT BraID, BLocation FROM Branch");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $branches[] = $row;
}

// Handle adding to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = max(1, intval($_POST['quantity'] ?? 1));
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    header("Location: cart.php");
    exit();
}

// Handle remove from cart
if (isset($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    header("Location: cart.php");
    exit();
}

// Get cart products details
$cart_products = [];
$cart_total = 0;
if (!empty($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $count = count($product_ids);
    $placeholders = implode(',', array_fill(0, $count, '?'));
    $types = str_repeat('i', $count);
    $stmt = $conn->prepare("SELECT ProID, PName, Price FROM Product WHERE ProID IN ($placeholders)");
    $stmt->bind_param($types, ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($product = $result->fetch_assoc()) {
        $quantity = $_SESSION['cart'][$product['ProID']];
        $subtotal = $product['Price'] * $quantity;
        $cart_total += $subtotal;
        $cart_products[] = [
            'id' => $product['ProID'],
            'name' => $product['PName'],
            'price' => $product['Price'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}

// Get customer's order history
$stmt = $conn->prepare("
    SELECT pp.*, o.Br_ID, b.BLocation 
    FROM Purchase_process pp
    JOIN orders o ON pp.ID_order = o.ord_id
    JOIN Branch b ON o.Br_ID = b.BraID
    WHERE pp.ID_cus = ?
    ORDER BY pp.date_order DESC
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$order_history = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - O&S Carrefour</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .cart-container {
            display: flex;
            gap: 20px;
            margin: 20px;
        }
        .cart-items, .order-history {
            flex: 1;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;  
        }
        th {
            background-color: #f8f9fa;
        }
        .checkout-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        .checkout-btn:hover {
            background-color: #218838;
        }
        .remove-btn {
            color: #dc3545;
            text-decoration: none;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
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
        .branch-selection {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .branch-selection select {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ddd;
            margin-left: 10px;
            font-size: 16px;
            width: 200px;
        }
        .branch-selection label {
            font-weight: 600;
        }
        .discount-info {
            margin: 15px 0;
            padding: 10px;
            background: #e7f5ff;
            border-radius: 5px;
            border-left: 4px solid #4dabf7;
        }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar">
    <div class="nav-container">
        <div class="logo"><img src="logo.png" alt="Logo"></div>
        <div class="nav-links">
            <a href="index.php">🏠 Home</a>
            <a href="aboutus.html">🕘 About</a>
            <a href="contact.php">📞 Contact</a>
            <a href="cart.php">🛒 Cart (<?= !empty($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?>)</a>
            <a href="logout.php">👤 Logout</a>
        </div>
    </div>
</nav>

<div class="cart-container">
    <div class="cart-items">
        <h2>Your Shopping Cart</h2>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="message success"><?= $_SESSION['message'] ?></div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="message error"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (empty($cart_products)): ?>
            <p>Your cart is empty.</p>
        <?php else: ?>
            <div class="discount-info">
                <strong>Discount Information:</strong><br>
                - Orders $2001+ get 50% discount<br>
                - Orders $100+ get 15% discount<br>
                - Orders $70+ get 10% discount
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_products as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['name']) ?></td>
                            <td>$<?= number_format($item['price'], 2) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>$<?= number_format($item['subtotal'], 2) ?></td>
                            <td><a href="cart.php?remove=<?= $item['id'] ?>" class="remove-btn">Remove</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                        <td><strong>$<?= number_format($cart_total, 2) ?></strong></td>
                        <td></td>
                    </tr>
                    <?php
                    $discount_rate = 0;
                    if ($cart_total >= 2001) {
                        $discount_rate = 0.50;
                    } elseif ($cart_total >= 100) {
                        $discount_rate = 0.15;
                    } elseif ($cart_total >= 70) {
                        $discount_rate = 0.10;
                    }
                    if ($discount_rate > 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: right;"><strong>Discount (<?= ($discount_rate * 100) ?>%):</strong></td>
                            <td><strong>-$<?= number_format($cart_total * $discount_rate, 2) ?></strong></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="3" style="text-align: right;"><strong>Final Total:</strong></td>
                            <td><strong>$<?= number_format($cart_total * (1 - $discount_rate), 2) ?></strong></td>
                            <td></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Redirect to checkout.php -->
            <a href="checkout.php" class="checkout-btn">Proceed to Checkout</a>

        <?php endif; ?>
    </div>

    <div class="order-history">
        <h2>Your Order History</h2>
        <?php if (empty($order_history)): ?>
            <p>You haven't placed any orders yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Branch</th>
                        <th>Items</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_history as $order): ?>
                        <tr>
                            <td><?= $order['ID_order'] ?></td>
                            <td><?= $order['date_order'] ?></td>
                            <td><?= htmlspecialchars($order['BLocation']) ?></td>
                            <td><?= $order['quntity'] ?></td>
                            <td>$<?= number_format($order['totalamount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-logo"><span>🌃 O&S</span></div>
        <div class="footer-links">
            <a href="#">About Us</a>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Contact</a>
        </div>
        <div class="footer-bottom">
            <p>© 2025 O&S Carrefour. All rights reserved.</p>
        </div>
    </div>
</footer>

</body>
</html>