<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['CusID'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $branch_id = intval($_POST['branch_id']);   // Branch id must be submitted in the form!
    $product_id = intval($_POST['product_id']);
    $quantity = max(1, intval($_POST['quantity'] ?? 1));

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (!isset($_SESSION['cart'][$branch_id])) {
        $_SESSION['cart'][$branch_id] = [];
    }
    if (isset($_SESSION['cart'][$branch_id][$product_id])) {
        $_SESSION['cart'][$branch_id][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$branch_id][$product_id] = $quantity;
    }

    header("Location: cart.php");
    exit();
}
?>
