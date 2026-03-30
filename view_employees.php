<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['admin_name']) || $_SESSION['role'] !== 'Manager') {
    header("Location: admin_login.php");
    exit();
}

$managerId = $_SESSION['admin_id'];
$managerName = $_SESSION['admin_name'];

// Get manager's branch
$branchQuery = $conn->query("SELECT BraID, BLocation FROM Branch WHERE ManagerID = $managerId");
$branchInfo = $branchQuery->fetch_assoc();
$braID = $branchInfo['BraID'];
$branchName = $branchInfo['BLocation'];

// Add employee
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['create'])) {
    $stmt = $conn->prepare("INSERT INTO Employee (EFirstName, ELastName, EEmail, EPhoneNumber, ESalary, EWorkTime, BranchID, CPassword)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $pass = "emp123";
    $stmt->bind_param("ssssdiis",
        $_POST['fname'], $_POST['lname'], $_POST['email'], $_POST['phone'],
        $_POST['salary'], $_POST['worktime'], $braID, $pass);
    $stmt->execute();
}

// Update employee
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update'])) {
    $stmt = $conn->prepare("UPDATE Employee SET EFirstName=?, ELastName=?, EEmail=?, EPhoneNumber=?, ESalary=?, EWorkTime=? WHERE EmpID=?");
    $stmt->bind_param("ssssdii",
        $_POST['fname'], $_POST['lname'], $_POST['email'], $_POST['phone'],
        $_POST['salary'], $_POST['worktime'], $_POST['id']);
    $stmt->execute();
}

// Delete employee
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete'])) {
    $id = intval($_POST['id']);
    if (!$conn->query("DELETE FROM Employee WHERE EmpID = $id")) {
        die("Delete failed: " . $conn->error);
    }
}

// View logic
$view = $_GET['view'] ?? 'branch';

if ($view === 'all') {
    $sql = "SELECT * FROM Employee";
    $title = "All Employees from All Branches";
} elseif ($view === 'dual') {
    $sql = "SELECT E.* FROM Employee E
            JOIN Customer C ON E.EEmail = C.CEmail";
    $title = "Employees Who Are Also Customers";
} else {
    $sql = "SELECT * FROM Employee WHERE BranchID = $braID";
    $title = "Employees from $branchName Branch";
}

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Employee Center</title>
  <link rel="stylesheet" href="view_customers.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<aside class="sidebar">
  <h2>Manager</h2>
  <ul class="sidebar-menu">
    <li><a href="manager_dashboard.php"><i class="fas fa-home"></i> Home</a></li>
    <li><a href="view_employees.php?view=branch"><i class="fas fa-users"></i> Branch Employees</a></li>
    <li><a href="view_employees.php?view=all"><i class="fas fa-user-tie"></i> All Employees</a></li>
    <li><a href="view_employees.php?view=dual"><i class="fas fa-user-check"></i> Also Customers</a></li>
    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</aside>

<main class="main-content">
  <h1><?= $title ?></h1>

  <?php if ($view !== 'dual'): ?>
  <div class="actions-bar">
    <button class="create-btn" onclick="openCreateModal()">+ Add Employee</button>
  </div>
  <?php endif; ?>

  <form class="filter-form" onsubmit="return false;">
    <select id="filterType">
      <option value="any">All Fields</option>
      <option value="first">First Name</option>
      <option value="last">Last Name</option>
      <option value="email">Email</option>
    </select>
    <input type="text" id="searchInput" placeholder="Search...">
  </form>

  <table id="employeeTable">
    <thead>
      <tr>
        <th>ID</th><th>First Name</th><th>Last Name</th><th>Phone</th><th>Email</th><th>Salary</th><th>Work Time</th><th>Edit / Delete</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['EmpID'] ?></td>
          <td><?= htmlspecialchars($row['EFirstName']) ?></td>
          <td><?= htmlspecialchars($row['ELastName']) ?></td>
          <td><?= htmlspecialchars($row['EPhoneNumber']) ?></td>
          <td><?= htmlspecialchars($row['EEmail']) ?></td>
          <td><?= $row['ESalary'] ?></td>
          <td><?= $row['EWorkTime'] ?></td>
          <td>
            <button class="edit-btn"
              data-id="<?= $row['EmpID'] ?>"
              data-fn="<?= $row['EFirstName'] ?>"
              data-ln="<?= $row['ELastName'] ?>"
              data-phone="<?= $row['EPhoneNumber'] ?>"
              data-email="<?= $row['EEmail'] ?>"
              data-salary="<?= $row['ESalary'] ?>"
              data-work="<?= $row['EWorkTime'] ?>">
              <i class="fas fa-pen"></i> Edit
            </button>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="id" value="<?= $row['EmpID'] ?>">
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

<!-- Modal Create -->
<div class="modal" id="createModal">
  <form method="POST">
    <h2>Add Employee</h2>
    <input type="text" name="fname" placeholder="First Name" required>
    <input type="text" name="lname" placeholder="Last Name" required>
    <input type="text" name="email" placeholder="Email" required>
    <input type="text" name="phone" placeholder="Phone" required>
    <input type="number" name="salary" placeholder="Salary" required>
    <input type="number" name="worktime" placeholder="Work Time" required>
    <button type="submit" name="create">Add</button>
    <button type="button" onclick="closeCreateModal()">Cancel</button>
  </form>
</div>

<!-- Modal Edit -->
<div class="modal" id="editModal">
  <form method="POST">
    <h2>Edit Employee</h2>
    <input type="hidden" name="id" id="edit-id">
    <input type="text" name="fname" id="edit-fn" required>
    <input type="text" name="lname" id="edit-ln" required>
    <input type="text" name="email" id="edit-email" required>
    <input type="text" name="phone" id="edit-phone" required>
    <input type="number" name="salary" id="edit-salary" required>
    <input type="number" name="worktime" id="edit-worktime" required>
    <button type="submit" name="update">Save</button>
    <button type="button" onclick="closeModal()">Cancel</button>
  </form>
</div>

<script>
document.getElementById("searchInput").addEventListener("input", function () {
  const filter = this.value.toLowerCase();
  const type = document.getElementById("filterType").value;
  const rows = document.querySelectorAll("#employeeTable tbody tr");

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
    document.getElementById("edit-salary").value = btn.dataset.salary;
    document.getElementById("edit-worktime").value = btn.dataset.work;
    document.getElementById("editModal").style.display = "block";
  });
});
</script>
</body>
</html>
