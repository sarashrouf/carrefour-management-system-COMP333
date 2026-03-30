<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['admin_name']) || $_SESSION['role'] !== 'Manager') {
    header("Location: admin_login.php");
    exit();
}

$managerId = $_SESSION['admin_id'];
$managerName = $_SESSION['admin_name'];


$stmt = $conn->prepare("SELECT BraID FROM Branch WHERE ManagerID = ?");
$stmt->bind_param("i", $managerId);
$stmt->execute();
$braID = $stmt->get_result()->fetch_assoc()['BraID'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_request'])) {
    $productId = $_POST['product_id'];
    $supplierId = $_POST['supplier_id'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $total = $price * $quantity;

    $insert = $conn->prepare("INSERT INTO Supply_Request (SuppID, BraID, ProID, RequestedQty, TotalPrice, Status, InitiatedBy)
                          VALUES (?, ?, ?, ?, ?, 'Pending', 'Manager')");
    $insert->bind_param("iiiid", $supplierId, $braID, $productId, $quantity, $total);
    $insert->execute();
}


$products = $conn->query("SELECT p.ProID, p.PName, c.CName, bp.StockLevel, s.suppID, s.SFirstName, s.SLastName
                          FROM Product p
                          JOIN Category c ON p.CatgID = c.CatgID
                          LEFT JOIN Branch_Product bp ON bp.ProID = p.ProID AND bp.BraID = $braID
                          JOIN Supplier s ON s.suppID = p.SuppID
                          ORDER BY c.CName, p.PName")->fetch_all(MYSQLI_ASSOC);

$grouped = [];
foreach ($products as $row) {
    $grouped[$row['CName']][] = $row;
}


$requests = $conn->query("SELECT sr.RequestID, p.PName, sr.RequestedQty, sr.TotalPrice, sr.Status, sr.RequestDate, s.SFirstName, s.SLastName
                          FROM Supply_Request sr
                          JOIN Product p ON sr.ProID = p.ProID
                          JOIN Supplier s ON sr.SuppID = s.suppID
                          WHERE sr.BraID = $braID AND sr.InitiatedBy = 'Manager'
                          ORDER BY sr.RequestDate DESC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
  <title>View Suppliers</title>
  <style>
    body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; padding: 30px; }
    h1, h2 { color: #003087; }
    .category { margin-bottom: 40px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #003087; color: #fff; text-transform: uppercase; font-size: 14px; }
    td { font-size: 14px; }
    form { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; align-items: center; }
    input[type=number] { width: 80px; padding: 6px; border: 1px solid #ccc; border-radius: 4px; }
    input[type=submit] {
      padding: 6px 14px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer;
      font-weight: 600;
    }
    .requests { margin-top: 50px; }
    .requests table th { background: #444; }
    .btn-green { background: #4CAF50; color: white; padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; }
    .btn-red { background: #dc3545; color: white; padding: 6px 10px; border: none; border-radius: 4px; cursor: pointer; }
    .header-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
    }
    .header-bar h1 { font-size: 26px; }
    .header-bar a {
      text-decoration: none;
      background: #dc3545;
      color: white;
      padding: 8px 14px;
      border-radius: 6px;
      font-weight: 600;
    }
  </style>
</head>
<body>

<div class="header-bar">
  <h1>Supplier Products & Requests</h1>
  <a href="manager_dashboard.php">⬅ Back to Dashboard</a>
</div>

<?php foreach ($grouped as $category => $items): ?>
  <div class="category">
    <h2><?= htmlspecialchars($category) ?></h2>
    <table>
      <tr>
        <th>Product</th>
        <th>Stock</th>
        <th>Supplier</th>
        <th>Action</th>
      </tr>
      <?php foreach ($items as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['PName']) ?></td>
          <td><?= is_null($p['StockLevel']) ? 0 : $p['StockLevel'] ?></td>
          <td><?= htmlspecialchars($p['SFirstName'] . ' ' . $p['SLastName']) ?></td>
          <td>
            <form method="POST">
              <input type="hidden" name="product_id" value="<?= $p['ProID'] ?>">
              <input type="hidden" name="supplier_id" value="<?= $p['suppID'] ?>">
              Qty: <input type="number" name="quantity" min="1" required>
              Price: <input type="number" name="price" min="0" step="0.01" required>
              <input type="submit" name="make_request" value="Make Request">
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endforeach; ?>

<div class="requests">
  <h2>My Supply Requests</h2>
  <?php if (empty($requests)): ?>
    <p>No requests made yet.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>ID</th>
        <th>Product</th>
        <th>Qty</th>
        <th>Total</th>
        <th>Supplier</th>
        <th>Status</th>
        <th>Date</th>
      </tr>
      <?php foreach ($requests as $r): ?>
        <tr>
          <td><?= $r['RequestID'] ?></td>
          <td><?= $r['PName'] ?></td>
          <td><?= $r['RequestedQty'] ?></td>
          <td>$<?= number_format($r['TotalPrice'], 2) ?></td>
          <td><?= $r['SFirstName'] . ' ' . $r['SLastName'] ?></td>
          <td><?= $r['Status'] ?></td>
          <td><?= $r['RequestDate'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

</body>
</html>