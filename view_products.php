<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['admin_name']) || $_SESSION['role'] !== 'Manager') {
    header("Location: admin_login.php");
    exit();
}

$managerId = $_SESSION['admin_id'];
$branchQuery = $conn->query("SELECT BraID, BLocation FROM Branch WHERE ManagerID = $managerId");
$branchInfo = $branchQuery->fetch_assoc();
$braID = $branchInfo['BraID'];
$branchName = $branchInfo['BLocation'];

$view = $_GET['view'] ?? 'branch';
$title = "Branch Products";
$filter = "";
$query = "";

if ($view === "branch") {
    $query = "
        SELECT p.PName, c.CName AS Category, p.Price, p.PExpDate, bp.StockLevel
        FROM Branch_Product bp
        JOIN Product p ON p.ProID = bp.ProID
        JOIN Category c ON c.CatgID = p.CatgID
        WHERE bp.BraID = $braID
    ";
} elseif ($view === "top") {
    $title = "Most Ordered Products";
    $query = "
SELECT p.PName,  c.CName AS Category, p.Price, p.PExpDate, COUNT(*) AS TimesOrdered
        FROM order_details od, Product p, Category c, Orders o
        WHERE 
  od.P_ID = p.ProID
  AND p.CatgID = c.CatgID
  AND od.O_ID = o.ord_id
  AND o.Br_ID = 1
GROUP BY 
  od.P_ID
ORDER BY 
  TimesOrdered DESC;
    ";
} elseif ($view === "expired") {
    $title = "Expired Products";
    $from = $_GET['from'] ?? date("Y-m-01");
    $to   = $_GET['to']   ?? date("Y-m-d");

    $query = "
        SELECT p.PName, c.CName AS Category, p.Price, p.PExpDate
        FROM Product p
        JOIN Category c ON c.CatgID = p.CatgID
        JOIN Branch_Product bp ON bp.ProID = p.ProID
        WHERE bp.BraID = $braID AND p.PExpDate BETWEEN '$from' AND '$to'
        ORDER BY p.PExpDate ASC
    ";
}

$products = $conn->query($query);
if (!$products) {
    die("Query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Products</title>
  <link rel="stylesheet" href="view_products.css?v=5">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<aside class="sidebar">
  <h2>Manager</h2>
  <ul class="sidebar-menu">
    <li><a href="manager_dashboard.php"><i class="fas fa-home"></i> Home</a></li>
    <li><a href="view_products.php?view=branch"><i class="fas fa-boxes"></i> Branch Products</a></li>
    <li><a href="view_products.php?view=top"><i class="fas fa-fire"></i> Top Products</a></li>
    <li><a href="view_products.php?view=expired"><i class="fas fa-exclamation-triangle"></i> Expired Products</a></li>
    <li><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</aside>

<main class="main-content">
  <h1><?= $title ?></h1>

  <div class="filter-bar">
    <div class="filter-group">
      <select id="filterType">
        <option value="any">All Fields</option>
        <option value="name">Name</option>
        <option value="category">Category</option>
      </select>
      <input type="text" id="searchInput" placeholder="Search...">
    </div>

    <?php if ($view === 'expired'): ?>
         <form method="GET" style="display:flex; gap:10px;">
      <input type="hidden" name="view" value="expired">
      <input type="date" name="from" value="<?= $from ?>">
     <input type="date" name="to" value="<?= $to ?>">
     <button type="submit" class="create-btn">Filter</button>
     </form>
<?php endif; ?>
  </div>

  <table id="productTable">
    <thead>
      <tr>
        <th>Name</th><th>Category</th><th>Price</th><th>Expiration</th>
        <?php if ($view === 'branch') echo "<th>Stock</th>"; ?>
        <?php if ($view === 'top') echo "<th>Orders</th>"; ?>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $products->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['PName']) ?></td>
          <td><?= htmlspecialchars($row['Category']) ?></td>
          <td>$<?= number_format($row['Price'], 2) ?></td>
          <td><?= $row['PExpDate'] ?></td>
          <?php if ($view === 'branch'): ?>
            <td><?= $row['StockLevel'] ?? 0 ?></td>
          <?php elseif ($view === 'top'): ?>
            <td><?= $row['TimesOrdered'] ?></td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</main>

<script>
document.getElementById("searchInput").addEventListener("input", function () {
  const filter = this.value.toLowerCase();
  const type = document.getElementById("filterType").value;
  const rows = document.querySelectorAll("#productTable tbody tr");

  rows.forEach(row => {
    const name = row.children[0].textContent.toLowerCase();
    const cat = row.children[1].textContent.toLowerCase();
    let match = false;

    if (type === "name") match = name.includes(filter);
    else if (type === "category") match = cat.includes(filter);
    else match = (name + cat).includes(filter);

    row.style.display = match ? "" : "none";
  });
});
</script>
</body>
</html>
