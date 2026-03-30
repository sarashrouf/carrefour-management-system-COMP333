<?php
session_start();
if (!isset($_SESSION['admin_name']) || $_SESSION['role'] !== 'Manager') {
    header("Location: admin_login.php");
    exit();
}

require 'connect.php';
$managerName = $_SESSION['admin_name'];
$managerId   = $_SESSION['admin_id'];


$branchStmt = $conn->prepare("SELECT BraID, BLocation, MaxCapacity FROM Branch WHERE ManagerID = ?");
$branchStmt->bind_param("i", $managerId);
$branchStmt->execute();
$branch = $branchStmt->get_result()->fetch_assoc();

$braID          = $branch['BraID'];
$branchName     = $branch['BLocation'];
$branchCapacity = $branch['MaxCapacity'];


$branchInventory = $conn->query("SELECT SUM(StockLevel + 0) AS total
FROM Branch_Product
WHERE BraID = $braID;
")->fetch_assoc()['total'];

$empCount        = $conn->query("SELECT COUNT(*) AS total FROM Employee  WHERE BranchID=$braID")->fetch_assoc()['total'];
$orderCount      = $conn->query("SELECT COUNT(*) AS total FROM Orders    WHERE Br_ID=$braID")->fetch_assoc()['total'];
$suppCount = $conn->query("
        SELECT COUNT(*) AS total
        FROM Supplier
        WHERE SuppID IN (
        SELECT SuppID FROM Branch_Supplier WHERE BraID = $braID)

")->fetch_assoc()['total'];



$lowStock     = $conn->query("SELECT COUNT(*) AS c FROM Branch_Product WHERE BraID=$braID AND StockLevel<10")->fetch_assoc()['c'];
$expiringSoon = $conn->query("
      SELECT COUNT(*) AS c
      FROM Product
      WHERE PExpDate <= CURDATE() + INTERVAL 30 DAY
       AND ProID IN (
    SELECT ProID FROM Branch_Product WHERE BraID = 1
)
")->fetch_assoc()['c'];
$topProduct   = $conn->query("
SELECT PName
FROM Product
WHERE ProID IN (
    SELECT ProID 
    FROM Branch_Product 
    WHERE BraID = $braID 
      AND StockLevel = (
          SELECT MAX(StockLevel) 
          FROM Branch_Product 
          WHERE BraID = $braID
      )
)

")->fetch_assoc()['PName'] ?? 'N/A';


$catStmt = $conn->prepare("
    SELECT c.CName AS Category, COUNT(*) AS ProductCount
    FROM Branch_Product bp
    JOIN Product p  ON p.ProID  = bp.ProID
    JOIN Category c ON c.CatgID = p.CatgID
    WHERE bp.BraID = ?
    GROUP BY c.CName
");
$catStmt->bind_param("i", $braID);
$catStmt->execute();
$categoryProducts = $catStmt->get_result()->fetch_all(MYSQLI_ASSOC);


$inventoryPercent = $branchCapacity ? ($branchInventory / $branchCapacity) * 100 : 0;
$inventoryWarning = $inventoryPercent >= 90;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['request_id'])) {
    $requestId = $_POST['request_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $get = $conn->prepare("SELECT ProID, BraID, RequestedQty FROM Supply_Request WHERE RequestID = ?");
        $get->bind_param("i", $requestId);
        $get->execute();
        $row = $get->get_result()->fetch_assoc();
        $proID = $row['ProID'];
        $braID = $row['BraID'];
        $qty   = $row['RequestedQty'];

        $conn->query("UPDATE Supply_Request SET Status = 'Approved' WHERE RequestID = $requestId");

        $check = $conn->prepare("SELECT * FROM Branch_Product WHERE BraID = ? AND ProID = ?");
        $check->bind_param("ii", $braID, $proID);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();

        if ($exists) {
            $update = $conn->prepare("UPDATE Branch_Product SET StockLevel = StockLevel + ? WHERE BraID = ? AND ProID = ?");
            $update->bind_param("iii", $qty, $braID, $proID);
            $update->execute();
        } else {
            $insert = $conn->prepare("INSERT INTO Branch_Product (BraID, ProID, StockLevel) VALUES (?, ?, ?)");
            $insert->bind_param("iii", $braID, $proID, $qty);
            $insert->execute();
        }
    } elseif ($action === 'reject') {
        $conn->query("UPDATE Supply_Request SET Status = 'Rejected' WHERE RequestID = $requestId");
    }
}


$pending = $conn->prepare("
    SELECT sr.RequestID, s.SFirstName, s.SLastName, p.PName, sr.RequestedQty, sr.TotalPrice, sr.RequestDate
    FROM Supply_Request sr
    JOIN Supplier s ON sr.SuppID = s.suppID
    JOIN Product p ON sr.ProID = p.ProID
    WHERE sr.BraID = ? AND sr.InitiatedBy = 'Supplier' AND sr.Status IN ('Waiting')

    ORDER BY sr.RequestDate DESC
");
$pending->bind_param("i", $braID);
$pending->execute();
$pendingData = $pending->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manager Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --accent: #003087;
      --light-bg: #f5f8ff;
      --card-shadow: rgba(0, 0, 0, 0.1);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--light-bg);
      display: flex;
    }

    .sidebar {
      width: 240px;
      background: var(--accent);
      color: white;
      padding: 30px 20px;
      position: fixed;
      height: 100vh;
    }

    .sidebar h2 { margin-bottom: 30px; }

    .sidebar-menu {
      list-style: none;
    }

    .sidebar-menu li { margin-bottom: 20px; }

    .sidebar-menu a {
      color: white;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px;
      border-radius: 6px;
      transition: 0.3s;
    }

    .sidebar-menu a:hover {
      background: rgba(255, 255, 255, 0.1);
      color: #FFD700;
    }

    .main {
      margin-left: 240px;
      padding: 40px;
      flex: 1;
    }

    .branch-info {
      font-size: 16px;
      margin-bottom: 20px;
    }

    .alert {
      background: #ffe5e5;
      color: #a00;
      padding: 12px 20px;
      border-left: 5px solid red;
      border-radius: 6px;
      margin-bottom: 20px;
      font-weight: 600;
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    .header h1 {
      color: var(--accent);
      font-size: 28px;
    }

    .profile {
      display: flex;
      align-items: center;
      gap: 10px;
      font-weight: 600;
    }

    .profile .circle {
      width: 35px;
      height: 35px;
      border-radius: 50%;
      background: #4a4ac1;
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .kpis, .insights {
      display: flex;
      flex-wrap: wrap;
      gap: 25px;
      margin-bottom: 30px;
    }

    .card {
      background: white;
      padding: 25px;
      border-radius: 14px;
      box-shadow: 0 6px 16px var(--card-shadow);
      min-width: 200px;
      flex: 1;
      text-align: center;
    }

    .card h3 {
      font-size: 16px;
      color: var(--accent);
      margin-bottom: 10px;
    }

    .card p {
      font-size: 26px;
      font-weight: 700;
      color: #4a4ac1;
    }

    .table-box h2 {
      margin: 40px 0 15px;
      color: var(--accent);
      font-size: 24px;
      border-left: 5px solid var(--accent);
      padding-left: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
      margin-bottom: 40px;
    }

    th, td {
      padding: 14px 20px;
      text-align: center;
    }

    th {
      background: var(--accent);
      color: white;
      text-transform: uppercase;
      font-size: 15px;
    }

    tr:nth-child(even) {
      background: #f9f9f9;
    }

    tr:hover {
      background: #eef3ff;
    }

    button {
      padding: 6px 12px;
      margin: 0 2px;
      font-weight: bold;
      border-radius: 5px;
      border: none;
      cursor: pointer;
    }

    button[value="approve"] {
      background: #28a745;
      color: white;
    }

    button[value="reject"] {
      background: #dc3545;
      color: white;
    }
  </style>
</head>
<body>

<aside class="sidebar">
  <h2>Manager</h2>
  <ul class="sidebar-menu">
    <li><a href="manager_dashboard.php"><i class="fas fa-home"></i> Home</a></li>
    <li><a href="view_customers.php?view=branch"><i class="fas fa-user-friends"></i> Customers</a></li>
    <li><a href="view_employees.php?view=branch"><i class="fas fa-users"></i> Employees</a></li>
    <li><a href="view_products.php"><i class="fas fa-boxes"></i> Products</a></li>
    <li><a href="view_suppliers.php"><i class="fas fa-truck"></i> Suppliers</a></li> 
    <li><a href="report.php"><i class="fas fa-chart-line"></i> Reports</a></li>
    <li><a href="#"><i class="fas fa-lock"></i> Change Password</a></li>
    <li><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
</ul>

</aside>

<main class="main">
  <div class="branch-info">
    <strong>Branch:</strong> <?=htmlspecialchars($branchName)?> |
    <strong>Inventory:</strong> <?=$branchInventory?> / <?=$branchCapacity?> items
  </div>

  <?php if($inventoryWarning): ?>
    <div class="alert">⚠️ Inventory is at <?=round($inventoryPercent)?>% of capacity. Restock soon!</div>
  <?php endif; ?>

  <div class="header">
    <div>
      <h1>Welcome, <?=htmlspecialchars($managerName)?> 👋</h1>
      <p>Your branch at a glance</p>
    </div>
    <div class="profile">
      <span class="circle"><?=strtoupper($managerName[0])?></span>
      <span><?=htmlspecialchars($managerName)?></span>
    </div>
  </div>

  
  <section class="kpis">
    <div class="card"><h3>Employees</h3><p><?=$empCount?></p></div>
    <div class="card"><h3>Orders</h3><p><?=$orderCount?></p></div>
    <div class="card"><h3>Suppliers</h3><p><?=$suppCount?></p></div>
    <div class="card"><h3>Live Inventory</h3><p><?=$branchInventory?></p></div>
  </section>

  
  <section class="insights">
    <div class="card"><h3>Low-Stock Items</h3><p><?=$lowStock?></p></div>
    <div class="card"><h3>Expiring in 30 d</h3><p><?=$expiringSoon?></p></div>
    <div class="card"><h3>Max Stock Product</h3><p style="font-size:18px"><?=$topProduct?></p></div>
  </section>

  
  <div class="table-box">
    <h2>Products by Category</h2>
    <table>
      <thead><tr><th>Category</th><th>Product Count</th></tr></thead>
      <tbody>
        <?php foreach($categoryProducts as $cat): ?>
          <tr>
            <td><?=htmlspecialchars($cat['Category'])?></td>
            <td><?=$cat['ProductCount']?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  
  <div class="table-box">
    <h2>Pending Supply Requests</h2>
    <?php if (empty($pendingData)): ?>
      <p>No pending requests at the moment.</p>
    <?php else: ?>
      <table>
        <tr>
          <th>Request ID</th>
          <th>Supplier</th>
          <th>Product</th>
          <th>Quantity</th>
          <th>Total</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
        <?php foreach ($pendingData as $req): ?>
          <tr>
            <td><?= $req['RequestID'] ?></td>
            <td><?= $req['SFirstName'] . ' ' . $req['SLastName'] ?></td>
            <td><?= $req['PName'] ?></td>
            <td><?= $req['RequestedQty'] ?></td>
            <td>$<?= number_format($req['TotalPrice'], 2) ?></td>
            <td><?= $req['RequestDate'] ?></td>
            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="request_id" value="<?= $req['RequestID'] ?>">
                <button type="submit" name="action" value="approve"> Accept</button>
                <button type="submit" name="action" value="reject"> Reject</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
