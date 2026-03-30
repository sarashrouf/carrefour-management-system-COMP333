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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $conn->autocommit(FALSE); // Start transaction

        // Validate inputs
        $full_name = trim(filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING));
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $address = trim(filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING));
        $selected_branch = intval($_POST['selected_branch']);
        $payment_method = trim(filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING));
        $order_date = $_POST['order_date'];

        if (empty($full_name) || empty($email) || empty($address) || $selected_branch <= 0 || 
            empty($payment_method) || empty($order_date)) {
            throw new Exception("Please fill out all required fields.");
        }

        // Validate date is not in the past
        $today = date('Y-m-d');
        if ($order_date < $today) {
            throw new Exception("Order date cannot be in the past.");
        }

        // Check stock availability before processing order
        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            $stmt = $conn->prepare("SELECT StockLevel FROM Branch_Product WHERE BraID = ? AND ProID = ?");
            $stmt->bind_param("ii", $selected_branch, $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $stock = $result->fetch_assoc();
            
            if (!$stock) {
                $product_name = $conn->query("SELECT PName FROM Product WHERE ProID = $product_id")->fetch_assoc()['PName'];
                throw new Exception("Product '$product_name' is not available at the selected branch");
            }
            
            if ($stock['StockLevel'] < $quantity) {
                $product_name = $conn->query("SELECT PName FROM Product WHERE ProID = $product_id")->fetch_assoc()['PName'];
                throw new Exception("Insufficient stock for product '$product_name' at selected branch (Available: {$stock['StockLevel']}, Requested: $quantity)");
            }
        }

        // Create order
        $stmt = $conn->prepare("INSERT INTO orders (Br_ID, Full_Name, Email, Address, Payment_Method) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $selected_branch, $full_name, $email, $address, $payment_method);
        $stmt->execute();
        $order_id = $conn->insert_id;

        $total_amount = 0;
        $products = [];

        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            $stmt = $conn->prepare("SELECT Price, PName FROM Product WHERE ProID = ?");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            if ($row) {
                $products[] = [
                    'id' => $product_id,
                    'name' => $row['PName'],
                    'price' => $row['Price']
                ];
                $total_amount += $row['Price'] * $quantity;
            }
        }

        // Apply discount
        $discount_rate = 0;
        if ($total_amount >= 2001) {
            $discount_rate = 0.50;
        } elseif ($total_amount >= 100) {
            $discount_rate = 0.15;
        } elseif ($total_amount >= 70) {
            $discount_rate = 0.10;
        }

        // Insert into order_details
        foreach ($products as $item) {
            $original_price = $item['price'];
            $quantity = $_SESSION['cart'][$item['id']];
            $discount_per_item = $original_price * $discount_rate;
            $final_price = $original_price - $discount_per_item;
            $stmt = $conn->prepare("INSERT INTO order_details (O_ID, P_ID, quantity, Discount, price) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $order_id, $item['id'], $quantity, $discount_per_item, $original_price);
            $stmt->execute();
        }

        $total_with_discount = $total_amount * (1 - $discount_rate);
        $total_quantity = array_sum($_SESSION['cart']);

        // Insert into Purchase_process with customer-selected date
        $stmt = $conn->prepare("INSERT INTO Purchase_process (ID_order, ID_cus, quntity, totalamount, date_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiids", $order_id, $customer_id, $total_quantity, $total_with_discount, $order_date);
        $stmt->execute();

        // Update stock levels in Branch_Product
        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            $stmt = $conn->prepare("UPDATE Branch_Product SET StockLevel = StockLevel - ? WHERE BraID = ? AND ProID = ?");
            $stmt->bind_param("iii", $quantity, $selected_branch, $product_id);
            $stmt->execute();
            
            if ($stmt->affected_rows === 0) {
                throw new Exception("Failed to update stock levels for product ID $product_id");
            }
        }

        // Update Customer_Branch visit
        $stmt = $conn->prepare("INSERT IGNORE INTO Customer_Branch (CustomerID, BranchID, VisitDate) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $customer_id, $selected_branch, $order_date);
        $stmt->execute();

        $conn->commit();

        unset($_SESSION['cart']);
        $_SESSION['message'] = "Order placed successfully for date " . htmlspecialchars($order_date) . 
                              " at branch " . htmlspecialchars($branches[array_search($selected_branch, array_column($branches, 'BraID'))]['BLocation']) .
                              "! Total after discount: $" . number_format($total_with_discount, 2);

        header("Location: cart.php");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error processing order: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - O&S Carrefour</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; margin: 0; padding: 0; background: #f4f4f4; } 
        .checkout-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input[type="text"], input[type="email"], input[type="date"], select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }
        input[type="radio"] {
            margin-right: 10px;
        }
        button {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 12px 20px;
            margin-top: 20px;
            font-size: 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #218838;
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
    </style>
</head>
<body>

<div class="checkout-container">
    <h2>Checkout</h2>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="message error"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <form method="post">
        <label for="full_name">Full Name:</label>
        <input type="text" id="full_name" name="full_name" required>

        <label for="email">Email Address:</label>
        <input type="email" id="email" name="email" required>

        <label for="address">Address:</label>
        <input type="text" id="address" name="address" required>

        <label>Select Branch:</label>
        <select name="selected_branch" id="branch" required>
            <option value="">-- Choose a branch --</option>
            <?php foreach ($branches as $branch): ?>
                <option value="<?= $branch['BraID'] ?>">
                    <?= htmlspecialchars($branch['BLocation']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="order_date">Preferred Order Date:</label>
        <input type="date" id="order_date" name="order_date" required min="<?= date('Y-m-d') ?>">

        <label>Payment Method:</label><br>
        <label><input type="radio" name="payment_method" value="credit_card" required> Credit Card</label><br>
        <label><input type="radio" name="payment_method" value="cash_on_delivery"> Cash on Delivery</label><br>

        <button type="submit">Place Order</button>
    </form>
</div>

</body>
</html>