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

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['create'])) {
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $pass = "default123";

    $stmt = $conn->prepare("INSERT INTO Customer (CFirstName, CLastName, CPhoneNumber, CEmail, CAddress, CPassword) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $fname, $lname, $phone, $email, $address, $pass);
    $stmt->execute();
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update'])) {
    $stmt = $conn->prepare("UPDATE Customer SET CFirstName=?, CLastName=?, CPhoneNumber=?, CEmail=?, CAddress=? WHERE CusID=?");
    $stmt->bind_param("sssssi", $_POST['fname'], $_POST['lname'], $_POST['phone'], $_POST['email'], $_POST['address'], $_POST['id']);
    $stmt->execute();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete'])) {
    $id = intval($_POST['id']);
    if ($conn->query("DELETE FROM Customer WHERE CusID = $id") === TRUE) {
        echo "<script>console.log('Customer deleted');</script>";
    } else {
        die("Delete failed: " . $conn->error);
    }
}


$view = $_GET['view'] ?? 'branch';
if ($view == 'all_buyers') {
    $sql = "SELECT DISTINCT C.* FROM Customer C JOIN Purchase_process P ON C.CusID = P.ID_cus";
    $title = "All Customers Who Bought from Any Branch";
} elseif ($view == 'all') {
    $sql = "SELECT * FROM Customer";
    $title = "All Registered Users (Buyers or Not)";
} else {
       $sql = "SELECT *
        FROM Customer
          WHERE CusID IN (
        SELECT ID_cus
        FROM Purchase_process
          WHERE ID_order IN (
            SELECT ord_id
              FROM Orders
               WHERE Br_ID = $braID
    )
)
";
    $title = "Customers Who Bought from $branchName Branch";
}
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Customer Center</title>
  <link rel="stylesheet" href="view_customers.css?v=10">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<aside class="sidebar">
  <h2>Manager</h2>
  <ul class="sidebar-menu">
    <li><a href="manager_dashboard.php"><i class="fas fa-home"></i> Home</a></li>
    <li><a href="view_customers.php?view=branch"><i class="fas fa-users"></i> Customers from <?= $branchName ?></a></li>
    <li><a href="view_customers.php?view=all_buyers"><i class="fas fa-user-check"></i> All Buyers</a></li>
    <li><a href="view_customers.php?view=all"><i class="fas fa-user"></i> All Users</a></li>
    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</aside>

<main class="main-content">
  <h1><?= $title ?></h1>

  <?php if ($view === 'all'): ?>
  <div class="filter-bar">
    <div class="filter-group">
      <select id="filterType">
        <option value="any">All Fields</option>
        <option value="first">First Name</option>
        <option value="last">Last Name</option>
        <option value="email">Email</option>
      </select>
      <input type="text" id="searchInput" placeholder="Search...">
    </div>
    <button class="create-btn" onclick="openCreateModal()">+ Add Customer</button>
  </div>
  <?php else: ?>
  <form class="filter-form" onsubmit="return false;">
    <select id="filterType">
      <option value="any">All Fields</option>
      <option value="first">First Name</option>
      <option value="last">Last Name</option>
      <option value="email">Email</option>
    </select>
    <input type="text" id="searchInput" placeholder="Search...">
  </form>
  <?php endif; ?>

  <table id="customerTable">
    <thead>
      <tr>
        <th>ID</th><th>First Name</th><th>Last Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Edit / Delete</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $row['CusID'] ?></td>
        <td><?= htmlspecialchars($row['CFirstName']) ?></td>
        <td><?= htmlspecialchars($row['CLastName']) ?></td>
        <td><?= htmlspecialchars($row['CPhoneNumber']) ?></td>
        <td><?= htmlspecialchars($row['CEmail']) ?></td>
        <td><?= htmlspecialchars($row['CAddress']) ?></td>
        <td>
          <button class="edit-btn"
              data-id="<?= $row['CusID'] ?>"
              data-fn="<?= $row['CFirstName'] ?>"
              data-ln="<?= $row['CLastName'] ?>"
              data-phone="<?= $row['CPhoneNumber'] ?>"
              data-email="<?= $row['CEmail'] ?>"
              data-address="<?= $row['CAddress'] ?>">
              <i class="fas fa-pen"></i> Edit
          </button>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="id" value="<?= $row['CusID'] ?>">
            <button class="delete-btn" name="delete" onclick="return confirm('Are you sure?')">
              <i class="fas fa-trash"></i> Delete
            </button>
          </form>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</main>


<div class="modal" id="createModal">
  <form method="POST">
    <h2>Add Customer</h2>
    <input type="text" name="fname" placeholder="First Name" required>
    <input type="text" name="lname" placeholder="Last Name" required>
    <input type="text" name="phone" placeholder="Phone" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="address" placeholder="Address" required>
    <button type="submit" name="create">Add</button>
    <button type="button" onclick="closeCreateModal()">Cancel</button>
  </form>
</div>


<div class="modal" id="editModal">
  <form method="POST">
    <h2>Edit Customer</h2>
    <input type="hidden" name="id" id="edit-id">
    <input type="text" name="fname" id="edit-fn" required>
    <input type="text" name="lname" id="edit-ln" required>
    <input type="text" name="phone" id="edit-phone" required>
    <input type="email" name="email" id="edit-email" required>
    <input type="text" name="address" id="edit-address" required>
    <button type="submit" name="update">Save</button>
    <button type="button" onclick="closeModal()">Cancel</button>
  </form>
</div>

<script>
document.getElementById("searchInput").addEventListener("input", function () {
  const filter = this.value.toLowerCase();
  const type = document.getElementById("filterType").value;
  const rows = document.querySelectorAll("#customerTable tbody tr");

  rows.forEach(row => {
    const fn = row.children[1].textContent.toLowerCase();
    const ln = row.children[2].textContent.toLowerCase();
    const em = row.children[4].textContent.toLowerCase();
    let match = false;
    if (type === "first") match = fn.includes(filter);
    else if (type === "last") match = ln.includes(filter);
    else if (type === "email") match = em.includes(filter);
    else match = (fn + ln + em).includes(filter);
    row.style.display = match ? "" : "none";
  });
});

function openCreateModal() {
  document.getElementById("createModal").style.display = "block";
}
function closeCreateModal() {
  document.getElementById("createModal").style.display = "none";
}
function closeModal() {
  document.getElementById("editModal").style.display = "none";
}
document.querySelectorAll('.edit-btn').forEach(btn => {
  btn.addEventListener("click", () => {
    document.getElementById("edit-id").value = btn.dataset.id;
    document.getElementById("edit-fn").value = btn.dataset.fn;
    document.getElementById("edit-ln").value = btn.dataset.ln;
    document.getElementById("edit-phone").value = btn.dataset.phone;
    document.getElementById("edit-email").value = btn.dataset.email;
    document.getElementById("edit-address").value = btn.dataset.address;
    document.getElementById("editModal").style.display = "block";
  });
});
</script>
</body>
</html>
