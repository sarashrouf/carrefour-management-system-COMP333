<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['admin_name']) || $_SESSION['role'] !== 'Manager') {
    header("Location: admin_login.php");
    exit();
}

$managerId = $_SESSION['admin_id'];


$branch = $conn->query("SELECT BraID, BLocation FROM Branch WHERE ManagerID=$managerId")->fetch_assoc();
if (!$branch) die("Manager not linked to a branch.");
$braID      = $branch['BraID'];
$branchName = $branch['BLocation'];


function one($sql) { global $conn; return $conn->query($sql)->fetch_assoc()['val'] ?? 0; }


$todaySales  = one("SELECT COALESCE(SUM(totalamount),0) AS val FROM Purchase_process WHERE date_order=CURDATE()");
$weekSales   = one("SELECT COALESCE(SUM(totalamount),0) AS val FROM Purchase_process WHERE WEEK(date_order)=WEEK(CURDATE())");
$monthSales  = one("SELECT COALESCE(SUM(totalamount),0) AS val FROM Purchase_process WHERE MONTH(date_order)=MONTH(CURDATE())");
$allSales    = one("SELECT COALESCE(SUM(totalamount),0) AS val FROM Purchase_process");
$customerCnt = one("SELECT COUNT(*) AS val FROM Customer");


$revenueData = $conn->query("
  SELECT date_order AS day, SUM(totalamount) AS total
  FROM Purchase_process
  WHERE date_order >= CURDATE()-INTERVAL 7 DAY
  GROUP BY date_order
")->fetch_all(MYSQLI_ASSOC);


$topProducts = $conn->query("
  SELECT p.PName, SUM(od.quantity) AS total
  FROM order_details od
  JOIN Product p ON p.ProID = od.P_ID
  GROUP BY p.PName
  ORDER BY total DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);


$lowStock = $conn->query("
  SELECT p.PName, bp.StockLevel
  FROM Branch_Product bp
  JOIN Product p ON p.ProID = bp.ProID
  WHERE bp.BraID = $braID AND bp.StockLevel < 10
")->fetch_all(MYSQLI_ASSOC);

$outOfStock = $conn->query("
  SELECT p.PName
  FROM Branch_Product bp
  JOIN Product p ON p.ProID = bp.ProID
  WHERE bp.BraID = $braID AND bp.StockLevel = 0
")->fetch_all(MYSQLI_ASSOC);


$categoryDist = $conn->query("
  SELECT c.CName AS Category, SUM(bp.StockLevel) AS TotalStock
  FROM Branch_Product bp
  JOIN Product   p ON p.ProID  = bp.ProID
  JOIN Category  c ON c.CatgID = p.CatgID
  WHERE bp.BraID = $braID
  GROUP BY c.CName
")->fetch_all(MYSQLI_ASSOC);


$managers      = $conn->query("SELECT MFirstName,MLastName,MEmail,MPhoneNumber,BLocation FROM Manager m JOIN Branch b ON b.ManagerID=m.ManID")->fetch_all(MYSQLI_ASSOC);
$branchCompare = $conn->query("SELECT b.BLocation AS Branch,COALESCE(SUM(pp.totalamount),0) AS Total FROM Branch b LEFT JOIN Orders o ON o.Br_ID=b.BraID LEFT JOIN Purchase_process pp ON pp.ID_order=o.ord_id GROUP BY b.BraID")->fetch_all(MYSQLI_ASSOC);
$byPayment     = $conn->query("SELECT Payment_Method,COUNT(*) AS Orders FROM Orders GROUP BY Payment_Method")->fetch_all(MYSQLI_ASSOC);


$orderSQL = "
  SELECT o.ord_id, c.CFirstName, p.PName, od.quantity, od.price,
         pp.totalamount, pp.date_order
  FROM Orders o
  JOIN order_details   od ON od.O_ID      = o.ord_id
  JOIN Product         p  ON p.ProID      = od.P_ID
  JOIN Purchase_process pp ON pp.ID_order = o.ord_id
  JOIN Customer        c  ON c.CusID      = pp.ID_cus
  WHERE o.Br_ID = $braID
  ORDER BY pp.date_order DESC
";
$branchOrders = $conn->query($orderSQL)->fetch_all(MYSQLI_ASSOC);


$profitRows = $conn->query("
  SELECT p.PName,
         od.price                               AS SellingPrice,
         (sr.TotalPrice/sr.RequestedQty)        AS SuppliedPrice,
         (od.price-(sr.TotalPrice/sr.RequestedQty)) AS ProfitPerUnit,
         od.quantity,
         (od.price-(sr.TotalPrice/sr.RequestedQty))*od.quantity AS TotalProfit
  FROM order_details od
  JOIN Product        p  ON p.ProID = od.P_ID
  JOIN Supply_Request sr ON sr.ProID = p.ProID AND sr.Status='Approved'
")->fetch_all(MYSQLI_ASSOC);


$plRows = $conn->query("
  SELECT p.PName,
         (sr.TotalPrice/sr.RequestedQty) AS UnitPrice,
         p.Price                          AS ActualPrice,
         sr.RequestedQty,
         (p.Price-(sr.TotalPrice/sr.RequestedQty))                AS ProfitPerUnit,
         (p.Price-(sr.TotalPrice/sr.RequestedQty))*sr.RequestedQty AS TotalProfit
  FROM Supply_Request sr
  JOIN Product p ON sr.ProID=p.ProID
  WHERE sr.Status='Approved'
  ORDER BY TotalProfit DESC
")->fetch_all(MYSQLI_ASSOC);
$salaryReport = $conn->query("
    (
        SELECT
            EFirstName AS FirstName,
            ELastName AS LastName,
            'Employee' AS Role,
            ESalary AS Salary
        FROM Employee WHERE
            BranchID = $braID
    )
    UNION ALL
    (
        SELECT MFirstName AS FirstName,
             MLastName AS LastName,
            'Manager' AS Role,
            MSalary AS Salary
        FROM Manager
        WHERE
            ManID = $managerId
    )
    ORDER BY Salary DESC
")->fetch_all(MYSQLI_ASSOC);


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manager Report</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="report.css?v=9">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<aside class="sidebar">
  <h2><i class="fas fa-chart-bar"></i> Manager</h2>
  <ul class="sidebar-menu">
    <li><a href="manager_dashboard.php"><i class="fas fa-home"></i> Home</a></li>
    <li><a href="view_customers.php?view=branch"><i class="fas fa-user-friends"></i> Customers</a></li>
    <li><a href="view_employees.php?view=branch"><i class="fas fa-users"></i> Employees</a></li>
    <li><a href="view_products.php"><i class="fas fa-boxes"></i> Products</a></li>
    <li><a href="view_suppliers.php"><i class="fas fa-truck"></i> Suppliers</a></li>
    <li class="active"><a href="#"><i class="fas fa-chart-line"></i> Reports</a></li>
    <li><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</aside>


<main class="main-content">
  <h1><i class="fas fa-store"></i> <?= $branchName ?> Branch Report</h1>


  <section class="grid kpis">
    <div class="card"><h3>Today</h3><p>$<?= number_format($todaySales,2) ?></p></div>
    <div class="card"><h3>This Week</h3><p>$<?= number_format($weekSales,2) ?></p></div>
    <div class="card"><h3>This Month</h3><p>$<?= number_format($monthSales,2) ?></p></div>
    <div class="card"><h3>All Time</h3><p>$<?= number_format($allSales,2) ?></p></div>
    <div class="card"><h3>Total Customers</h3><p><?= $customerCnt ?></p></div>
  </section>


  <section><h2><i class="fas fa-chart-line"></i> Revenue (7 Days)</h2><canvas id="revenueChart"></canvas></section>


  <section><h2><i class="fas fa-crown"></i> Top Products</h2>
    <table><tr><th>Name</th><th>Units</th></tr>
      <?php foreach($topProducts as $p):?>
        <tr><td><?= $p['PName']?></td><td><?= $p['total']?></td></tr>
      <?php endforeach;?>
    </table>
  </section>


  <section><h2><i class="fas fa-exclamation-triangle"></i> Stock Alerts</h2>
    <table><tr><th>Product</th><th>Status</th></tr>
      <?php foreach($lowStock as $r):?>
        <tr><td><?= $r['PName']?></td><td><?= $r['StockLevel']?></td></tr>
      <?php endforeach;?>
      <?php foreach($outOfStock as $r):?>
        <tr style="color:red"><td><?= $r['PName']?></td><td>Out</td></tr>
      <?php endforeach;?>
    </table>
  </section>

  
  <section><h2><i class="fas fa-boxes-stacked"></i> Inventory by Category</h2><canvas id="inventoryChart"></canvas></section>

  
  <section><h2><i class="fas fa-id-badge"></i> Manager Contacts</h2>
    <table><tr><th>Name</th><th>Email</th><th>Phone</th><th>Branch</th></tr>
      <?php foreach($managers as $m):?>
        <tr><td><?= $m['MFirstName'].' '.$m['MLastName']?></td><td><?= $m['MEmail']?></td><td><?= $m['MPhoneNumber']?></td><td><?= $m['BLocation']?></td></tr>
      <?php endforeach;?>
    </table>
  </section>

  
  <section><h2><i class="fas fa-chart-bar"></i> Branch Comparison</h2>
    <table><tr><th>Branch</th><th>Total Sales</th></tr>
      <?php foreach($branchCompare as $r):?>
        <tr><td><?= $r['Branch']?></td><td>$<?= number_format($r['Total'],2)?></td></tr>
      <?php endforeach;?>
    </table>
  </section>

 
  <section><h2><i class="fas fa-credit-card"></i> Payment Breakdown</h2>
    <table><tr><th>Method</th><th>Orders</th></tr>
      <?php foreach($byPayment as $p):?>
        <tr><td><?= $p['Payment_Method']?></td><td><?= $p['Orders']?></td></tr>
      <?php endforeach;?>
    </table>
  </section>

  
  <section><h2><i class="fas fa-receipt"></i> Orders (Branch)</h2>
    <table><tr><th>ID</th><th>Customer</th><th>Product</th><th>Qty</th><th>Price</th><th>Total</th><th>Date</th></tr>
      <?php foreach($branchOrders as $o):?>
        <tr>
          <td><?= $o['ord_id']?></td><td><?= $o['CFirstName']?></td><td><?= $o['PName']?></td>
          <td><?= $o['quantity']?></td><td>$<?= number_format($o['price'],2)?></td>
          <td>$<?= number_format($o['totalamount'],2)?></td><td><?= $o['date_order']?></td>
        </tr>
      <?php endforeach;?>
    </table>
  </section>

  
  <section><h2><i class="fas fa-money-bill-wave"></i> Profit From Sales</h2>
    <table>
      <tr><th>Product</th><th>Selling</th><th>Supplied</th><th>Profit/Unit</th><th>Qty</th><th>Total</th></tr>
      <?php foreach($profitRows as $p):?>
        <tr>
          <td><?= $p['PName']?></td>
          <td>$<?= number_format($p['SellingPrice'],2)?></td>
          <td>$<?= number_format($p['SuppliedPrice'],2)?></td>
          <td>$<?= number_format($p['ProfitPerUnit'],2)?></td>
          <td><?= $p['quantity']?></td>
          <td>$<?= number_format($p['TotalProfit'],2)?></td>
        </tr>
      <?php endforeach;?>
    </table>
  </section>

  
  <section><h2><i class="fas fa-balance-scale"></i> Profit & Loss (Supplies)</h2>
    <table>
      <tr><th>Product</th><th>Unit Supplied</th><th>Actual</th><th>Qty</th><th>Profit/Unit</th><th>Total</th><th>Status</th></tr>
      <?php foreach($plRows as $row):
        $state = $row['TotalProfit']>0?'Profit':($row['TotalProfit']<0?'Loss':'Neutral'); ?>
        <tr>
          <td><?= $row['PName']?></td>
          <td>$<?= number_format($row['UnitPrice'],2)?></td>
          <td>$<?= number_format($row['ActualPrice'],2)?></td>
          <td><?= $row['RequestedQty']?></td>
          <td>$<?= number_format($row['ProfitPerUnit'],2)?></td>
          <td>$<?= number_format($row['TotalProfit'],2)?></td>
          <td style="color:<?= $state=='Profit'?'green':($state=='Loss'?'red':'#555')?>;font-weight:bold"><?= $state?></td>
        </tr>
      <?php endforeach;?>
    </table>
  </section>

   <section>
      <h2><i class="fas fa-money-check-alt"></i> Salary Report (Branch)</h2>
        <table>
           <tr>
              <th>Name</th>
              <th>Role</th>
              <th>Salary</th>
                </tr>
                <?php foreach($salaryReport as $person): ?>
                    <tr>
                        <td><?= $person['FirstName'] . ' ' . $person['LastName'] ?></td>
                        <td><span><?= $person['Role'] ?></span></td>
                        <td>$<?= number_format($person['Salary'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>






  
</main>


<script>

new Chart(document.getElementById('revenueChart'),{
  type:'line',
  data:{
    labels:<?= json_encode(array_column($revenueData,'day')) ?>,
    datasets:[{label:'Revenue',data:<?= json_encode(array_map('floatval',array_column($revenueData,'total'))) ?>,borderColor:'#007bff',tension:.3,fill:false}]
  }
});


new Chart(document.getElementById('inventoryChart'),{
  type:'bar',
  data:{
    labels:<?= json_encode(array_column($categoryDist,'Category')) ?>,
    datasets:[{label:'Stock',data:<?= json_encode(array_column($categoryDist,'TotalStock')) ?>,backgroundColor:'#28a745'}]
  }
});
</script>
</body>
</html>
