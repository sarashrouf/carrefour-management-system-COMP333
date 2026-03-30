<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['admin_name']) || $_SESSION['role'] !== 'Supplier') {
    header("Location: admin_login.php");
    exit();
}

$supplierId   = $_SESSION['admin_id'];
$supplierName = $_SESSION['admin_name'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action'])) {
    $requestId = $_POST['request_id'];
    $action    = $_POST['action'];

    
    $res = $conn->query("SELECT InitiatedBy FROM Supply_Request WHERE RequestID = $requestId");
    $initiatedBy = $res->fetch_assoc()['InitiatedBy'] ?? '';

    
    if (in_array($action, ['approve', 'reject']) && $initiatedBy === 'Manager') {
        if ($action === 'approve') {
            
            $conn->query("UPDATE Supply_Request SET Status = 'Approved' WHERE RequestID = $requestId");

            
            $get = $conn->query("SELECT BraID, ProID, RequestedQty FROM Supply_Request WHERE RequestID = $requestId");
            $data = $get->fetch_assoc();

            if ($data) {
                $braID = $data['BraID'];
                $proID = $data['ProID'];
                $qty   = $data['RequestedQty'];

                
                $check = $conn->query("SELECT * FROM Branch_Product WHERE BraID = $braID AND ProID = $proID");
                if ($check->num_rows > 0) {
                    $conn->query("UPDATE Branch_Product SET StockLevel = StockLevel + $qty WHERE BraID = $braID AND ProID = $proID");
                } else {
                    $conn->query("INSERT INTO Branch_Product (BraID, ProID, StockLevel) VALUES ($braID, $proID, $qty)");
                }
            }
        } elseif ($action === 'reject') {
            
            $conn->query("UPDATE Supply_Request SET Status = 'Rejected' WHERE RequestID = $requestId");
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_supply'])) {
    $proID = $_POST['product'];
    $braID = $_POST['branch'];
    $qty   = $_POST['quantity'];
    $price = $_POST['price'];

    if ($qty > 0 && $price >= 0) {
        $total = $qty * $price;
        $insert = $conn->prepare("
            INSERT INTO Supply_Request (SuppID, BraID, ProID, RequestedQty, TotalPrice, Status, InitiatedBy)
            VALUES (?, ?, ?, ?, ?, 'Waiting', 'Supplier')
        ");
        $insert->bind_param("iiiid", $supplierId, $braID, $proID, $qty, $total);
        $insert->execute();
        $successMsg = " Request sent successfully.";
    } else {
        $errorMsg = " Invalid quantity or price.";
    }
}


$stmt = $conn->prepare("
    SELECT GROUP_CONCAT(b.BLocation SEPARATOR ', ') AS Locations
    FROM Branch_Supplier bs
    JOIN Branch b ON bs.BraID = b.BraID
    WHERE bs.SuppID = ?
");
$stmt->bind_param("i", $supplierId);
$stmt->execute();
$branch = $stmt->get_result()->fetch_assoc()['Locations'] ?? 'Unassigned';


$products = $conn->prepare("
    SELECT p.ProID, p.PName, c.CatgID, c.CName, p.Price, p.PExpDate
    FROM Product p
    JOIN Category c ON p.CatgID = c.CatgID
    WHERE p.SuppID = ?
");
$products->bind_param("i", $supplierId);
$products->execute();
$productData = $products->get_result()->fetch_all(MYSQLI_ASSOC);

$grouped = [];
foreach ($productData as $p) {
    $grouped[$p['CName']][] = $p;
}

$branches = $conn->query("SELECT BraID, BLocation FROM Branch")->fetch_all(MYSQLI_ASSOC);


$requests = $conn->prepare("
    SELECT sr.RequestID, b.BLocation, p.PName, sr.RequestedQty, sr.TotalPrice, sr.Status, sr.RequestDate, sr.InitiatedBy
    FROM Supply_Request sr
    JOIN Branch b ON sr.BraID = b.BraID
    JOIN Product p ON sr.ProID = p.ProID
    WHERE sr.SuppID = ?
    ORDER BY sr.RequestDate DESC
");
$requests->bind_param("i", $supplierId);
$requests->execute();
$requestData = $requests->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Supplier Dashboard</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f0f2f5;
      padding: 40px;
      color: #333;
    }
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    .logout {
      background: #dc3545;
      color: white;
      padding: 10px 16px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: bold;
    }
    .section {
      background: white;
      padding: 25px;
      margin-bottom: 30px;
      border-radius: 10px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
      font-size: 15px;
    }
    th {
      background: #4a4ac1;
      color: white;
      padding: 10px;
    }
    td {
      padding: 10px;
      background: #f9f9f9;
      border-bottom: 1px solid #ddd;
      text-align: center;
    }
    .form-row {
      margin: 10px 0;
    }
    input, select {
      padding: 8px;
      width: 100%;
      border: 1px solid #ccc;
      border-radius: 6px;
      margin-top: 5px;
    }
    button {
      padding: 6px 12px;
      border: none;
      font-weight: bold;
      border-radius: 5px;
      cursor: pointer;
    }
    button[value="approve"] { background: #28a745; color: white; }
    button[value="reject"]  { background: #dc3545; color: white; }
    h1, h2 { color: #003087; }
  </style>
</head>
<body>

<div class="header">
  <h1>Welcome, <?= htmlspecialchars($supplierName) ?> 👋</h1>
  <a href="admin_login.php" class="logout">Logout</a>
</div>

<p>Supplying Branch(es): <strong><?= htmlspecialchars($branch) ?></strong></p>

<div class="section">
  <h2>Products You Supply</h2>
  <?php foreach ($grouped as $category => $products): ?>
    <h3><?= htmlspecialchars($category) ?></h3>
    <table>
      <tr><th>Product</th><th>Price</th><th>Expiry</th></tr>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?= $p['PName'] ?></td>
          <td>$<?= number_format($p['Price'], 2) ?></td>
          <td><?= $p['PExpDate'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endforeach; ?>
</div>

<div class="section">
  <h2>Submit Supply Request to Branch</h2>
  <?php if (isset($successMsg)): ?><p style="color: green;"><?= $successMsg ?></p><?php endif; ?>
  <?php if (isset($errorMsg)): ?><p style="color: red;"><?= $errorMsg ?></p><?php endif; ?>
  <form method="POST">
    <div class="form-row">
      <label>Product:</label>
      <select name="product" required>
        <option disabled selected>-- Choose --</option>
        <?php foreach ($productData as $p): ?>
          <option value="<?= $p['ProID'] ?>"><?= $p['PName'] ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <label>Branch:</label>
      <select name="branch" required>
        <option disabled selected>-- Choose --</option>
        <?php foreach ($branches as $b): ?>
          <option value="<?= $b['BraID'] ?>"><?= $b['BLocation'] ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <label>Quantity:</label>
      <input type="number" name="quantity" min="1" required>
    </div>
    <div class="form-row">
      <label>Unit Price:</label>
      <input type="number" name="price" step="0.01" min="0" required>
    </div>
    <button type="submit" name="submit_supply">Submit</button>
  </form>
</div>

<div class="section">
  <h2>All Requests (Manager & Supplier)</h2>
  <table>
    <tr><th>ID</th><th>Branch</th><th>Product</th><th>Qty</th><th>Total</th><th>Status</th><th>Date</th><th>Action</th></tr>
    <?php foreach ($requestData as $r): ?>
      <tr>
        <td><?= $r['RequestID'] ?></td>
        <td><?= $r['BLocation'] ?></td>
        <td><?= $r['PName'] ?></td>
        <td><?= $r['RequestedQty'] ?></td>
        <td>$<?= number_format($r['TotalPrice'], 2) ?></td>
        <td><?= $r['Status'] ?></td>
        <td><?= $r['RequestDate'] ?></td>
        <td>
          <?php if ($r['InitiatedBy'] === 'Manager' && $r['Status'] === 'Pending'): ?>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="request_id" value="<?= $r['RequestID'] ?>">
              <button type="submit" name="action" value="approve"> Approve</button>
              <button type="submit" name="action" value="reject"> Reject</button>
            </form>
          <?php else: ?>
            <em><?= $r['Status'] ?></em>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

</body>
</html>
