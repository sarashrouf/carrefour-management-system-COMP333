-- ============================================================
--  Carrefour Database
--  Fixed & Organized SQL Script
-- ============================================================

DROP DATABASE IF EXISTS Carrefour;
CREATE DATABASE Carrefour;
USE Carrefour;


-- ============================================================
--  SECTION 1: TABLE DEFINITIONS (in dependency order)
-- ============================================================

-- 1. Manager
CREATE TABLE Manager (
    ManID       INT          AUTO_INCREMENT PRIMARY KEY,
    MFirstName  VARCHAR(32)  NOT NULL,
    MLastName   VARCHAR(32)  NOT NULL,
    MEmail      VARCHAR(32)  NOT NULL UNIQUE,          -- added UNIQUE (email should be unique)
    MPhoneNumber VARCHAR(10) NOT NULL,
    MSalary     REAL         NOT NULL,
    CPassword   VARCHAR(32)  NOT NULL DEFAULT 'admin123'
) AUTO_INCREMENT = 1;


-- 2. Branch  (depends on Manager)
CREATE TABLE Branch (
    BraID       INT          AUTO_INCREMENT PRIMARY KEY,
    BLocation   VARCHAR(32)  NOT NULL,
    ManagerID   INT,
    Contactinfo VARCHAR(32)  NOT NULL,
    inventory   INT          NOT NULL,
    MaxCapacity INT          NOT NULL DEFAULT 300,
    FOREIGN KEY (ManagerID) REFERENCES Manager(ManID)
) AUTO_INCREMENT = 1;


-- 3. Category
CREATE TABLE Category (
    CatgID  INT         AUTO_INCREMENT PRIMARY KEY,
    CName   VARCHAR(32) NOT NULL UNIQUE
) AUTO_INCREMENT = 1;


-- 4. Supplier
CREATE TABLE Supplier (
    SuppID       INT          AUTO_INCREMENT PRIMARY KEY,
    SFirstName   VARCHAR(32)  NOT NULL,
    SLastName    VARCHAR(32)  NOT NULL,
    SEmail       VARCHAR(32)  NOT NULL UNIQUE,         -- added UNIQUE
    SPhoneNumber VARCHAR(10)  NOT NULL,
    SAddress     VARCHAR(64),
    CPassword    VARCHAR(32)  NOT NULL DEFAULT 'supp123'
) AUTO_INCREMENT = 1;


-- 5. Product  (depends on Category, Supplier)
CREATE TABLE Product (
    ProID    INT          AUTO_INCREMENT PRIMARY KEY,
    CatgID   INT,
    PName    VARCHAR(32)  NOT NULL,
    Price    REAL         NOT NULL,
    PExpDate DATE         NOT NULL,
    SuppID   INT,
    FOREIGN KEY (CatgID) REFERENCES Category(CatgID),
    FOREIGN KEY (SuppID) REFERENCES Supplier(SuppID)
) AUTO_INCREMENT = 1;


-- 6. Employee  (depends on Branch, Manager)
CREATE TABLE Employee (
    EmpID        INT          AUTO_INCREMENT PRIMARY KEY,
    EFirstName   VARCHAR(32)  NOT NULL,
    ELastName    VARCHAR(32)  NOT NULL,
    EEmail       VARCHAR(32)  NOT NULL UNIQUE,         -- added UNIQUE
    EPhoneNumber VARCHAR(10)  NOT NULL,
    ESalary      REAL         NOT NULL,
    BranchID     INT,
    MangID       INT,
    EWorkTime    INT          NOT NULL,
    CPassword    VARCHAR(32)  NOT NULL DEFAULT 'emp123',
    FOREIGN KEY (BranchID) REFERENCES Branch(BraID),
    FOREIGN KEY (MangID)   REFERENCES Manager(ManID)
) AUTO_INCREMENT = 1;


-- 7. Customer
CREATE TABLE Customer (
    CusID        INT          AUTO_INCREMENT PRIMARY KEY,
    CFirstName   VARCHAR(32)  NOT NULL,
    CLastName    VARCHAR(32)  NOT NULL,
    CPhoneNumber VARCHAR(10)  NOT NULL,
    CAddress     VARCHAR(32)  DEFAULT 'Unknown',
    CEmail       VARCHAR(32)  NOT NULL UNIQUE,
    CPassword    VARCHAR(32)  NOT NULL
) AUTO_INCREMENT = 1;


-- 8. Orders  (depends on Branch, Employee)
CREATE TABLE Orders (
    ord_id         INT          AUTO_INCREMENT PRIMARY KEY,
    Br_ID          INT          NOT NULL,
    Full_Name      VARCHAR(32)  NOT NULL,
    Email          VARCHAR(60)  NOT NULL,
    Address        VARCHAR(60)  NOT NULL,
    Payment_Method VARCHAR(50),
    EmpID          INT          NULL DEFAULT NULL,
    Status         VARCHAR(20)  DEFAULT 'Pending',
    FOREIGN KEY (Br_ID) REFERENCES Branch(BraID),
    FOREIGN KEY (EmpID) REFERENCES Employee(EmpID)
);


-- 9. Purchase_process  (depends on Customer, Orders)
CREATE TABLE Purchase_process (
    ID_order    INT  NOT NULL,
    ID_cus      INT  NOT NULL,
    quntity     REAL NOT NULL,                         -- kept original spelling to avoid breaking app code
    totalamount REAL NOT NULL,
    date_order  DATE NOT NULL,
    PRIMARY KEY (ID_order, ID_cus),
    FOREIGN KEY (ID_cus)   REFERENCES Customer(CusID)  ON DELETE CASCADE,
    FOREIGN KEY (ID_order) REFERENCES Orders(ord_id)   ON DELETE CASCADE
) ENGINE = InnoDB;


-- 10. Order_details  (depends on Product, Orders)
CREATE TABLE Order_details (
    O_ID     INT  NOT NULL,
    P_ID     INT  NOT NULL,
    quantity INT,
    Discount REAL NOT NULL,
    price    REAL NOT NULL,
    PRIMARY KEY (P_ID, O_ID),
    FOREIGN KEY (P_ID) REFERENCES Product(ProID),
    FOREIGN KEY (O_ID) REFERENCES Orders(ord_id)
);


-- 11. Customer_Branch  (depends on Customer, Branch)
CREATE TABLE Customer_Branch (
    CustomerID INT  NOT NULL,
    BranchID   INT  NOT NULL,
    VisitDate  DATE,
    PRIMARY KEY (CustomerID, BranchID),
    FOREIGN KEY (CustomerID) REFERENCES Customer(CusID) ON DELETE CASCADE,
    FOREIGN KEY (BranchID)   REFERENCES Branch(BraID)   ON DELETE CASCADE
) ENGINE = InnoDB;


-- 12. Branch_Category  (depends on Category, Branch)
CREATE TABLE Branch_Category (
    CatgID INT NOT NULL,
    BraID  INT NOT NULL,
    PRIMARY KEY (CatgID, BraID),
    FOREIGN KEY (CatgID) REFERENCES Category(CatgID),
    FOREIGN KEY (BraID)  REFERENCES Branch(BraID)
);


-- 13. Branch_Product  (depends on Branch, Product)
CREATE TABLE Branch_Product (
    BraID      INT NOT NULL,
    ProID      INT NOT NULL,
    StockLevel INT NOT NULL DEFAULT 0,
    PRIMARY KEY (BraID, ProID),
    FOREIGN KEY (BraID) REFERENCES Branch(BraID)   ON DELETE CASCADE,
    FOREIGN KEY (ProID) REFERENCES Product(ProID)  ON DELETE CASCADE
);


-- 14. Branch_Supplier  (depends on Branch, Supplier)
CREATE TABLE Branch_Supplier (
    BraID  INT NOT NULL,
    SuppID INT NOT NULL,
    PRIMARY KEY (BraID, SuppID),
    FOREIGN KEY (BraID)  REFERENCES Branch(BraID),
    FOREIGN KEY (SuppID) REFERENCES Supplier(SuppID)
);


-- 15. Supply_Request  (depends on Supplier, Branch, Product)
CREATE TABLE Supply_Request (
    RequestID    INT AUTO_INCREMENT PRIMARY KEY,
    SuppID       INT            NOT NULL,
    BraID        INT            NOT NULL,
    ProID        INT            NOT NULL,
    RequestedQty INT            NOT NULL,
    TotalPrice   DECIMAL(10, 2) NOT NULL,
    RequestDate  DATE           DEFAULT (CURDATE()),
    Status       ENUM('Pending', 'Approved', 'Rejected', 'Waiting') DEFAULT 'Pending',
    InitiatedBy  ENUM('Manager', 'Supplier')                        NOT NULL DEFAULT 'Supplier',
    FOREIGN KEY (SuppID) REFERENCES Supplier(SuppID),
    FOREIGN KEY (BraID)  REFERENCES Branch(BraID),
    FOREIGN KEY (ProID)  REFERENCES Product(ProID)
);


-- ============================================================
--  SECTION 2: SEED DATA
-- ============================================================

-- Managers
INSERT INTO Manager (MFirstName, MLastName, MEmail, MPhoneNumber, MSalary) VALUES
('Khaled', 'Odeh',   'khaled.odeh@carrefour.com', '0599000011', 5000.00),
('Lina',   'Najjar', 'lina.najjar@carrefour.com', '0599000012', 5200.00),
('Iyad',   'Sharif', 'iyad.sharif@carrefour.com', '0599000013', 5100.00);

-- Branches
INSERT INTO Branch (BLocation, ManagerID, Contactinfo, inventory) VALUES
('Ramallah', 1, 'ramallah@carrefour.com', 900),
('Nablus',   2, 'nablus@carrefour.com',   30),
('Hebron',   3, 'hebron@carrefour.com',   10);

-- Suppliers
INSERT INTO Supplier (SFirstName, SLastName, SEmail, SPhoneNumber, SAddress) VALUES
('Hani',  'Abu Saif', 'hani@carrefour.com',  '0599000021', 'Jericho'),
('Nour',  'Issa',     'nour@carrefour.com',  '0599000022', 'Hebron'),
('Dalia', 'Haddad',   'dalia@carrefour.com', '0599000023', 'Tulkarem');

-- Branch ↔ Supplier links
INSERT INTO Branch_Supplier (BraID, SuppID) VALUES
(1, 1),   -- Hani  → Ramallah
(2, 1),   -- Hani  → Nablus
(2, 2),   -- Nour  → Nablus
(3, 3);   -- Dalia → Hebron

-- Employees
INSERT INTO Employee (EFirstName, ELastName, EEmail, EPhoneNumber, ESalary, MangID, EWorkTime, BranchID, CPassword) VALUES
('Ahmad', 'Khalid', 'ahmad.k@carrefour.com', '0599123456', 2800.0, 1, 40, 1, 'emp123'),
('Lina',  'Yousef', 'lina.y@carrefour.com',  '0599345678', 2900.0, 2, 30, 3, 'emp123'),
('Hana',  'Majed',  'hana.m@carrefour.com',  '0599456789', 2700.0, 3, 45, 2, 'emp123'),
('Tariq', 'Fahad',  'tariq.f@carrefour.com', '0599567890', 3000.0, 1, 40, 1, 'emp123'),
('Nour',  'Samir',  'nour.s@carrefour.com',  '0599678901', 2950.0, 2, 38, 3, 'emp123');

-- Customers
INSERT INTO Customer (CFirstName, CLastName, CPhoneNumber, CAddress, CEmail, CPassword) VALUES
('Sara',     'Shrouf', '0599455001', 'Ramallah', 'sara@gmail.com', 'test123'),
('Mohammad', 'Omar',   '0564879455', 'Nablus',   'omar@gmail.com', 'test456');

-- Categories
INSERT INTO Category (CName) VALUES
('Electronics'),
('Clothing'),
('Perfumes'),
('Home Appliances'),
('Beauty Health');

-- Products
INSERT INTO Product (CatgID, PName, Price, PExpDate, SuppID) VALUES
(1, 'iPhone 16 Pro Max 256GB',  1000.0, '2025-04-01', 2),
(1, 'Gaming Laptop',            1299.0, '2028-01-01', 1),
(2, 'Casual Shirt',               49.0, '2026-06-15', 2),
(1, '10.9" iPad Air',            700.0, '2026-08-15', 1),
(2, 'Pants',                      59.0, '2026-09-01', 1),
(1, 'Smartwatch Series 9',       399.0, '2027-06-15', 2),
(2, 'Winter Jacket',              89.0, '2026-12-01', 3),
(2, 'Sneakers',                   69.0, '2026-08-15', 1),
(3, 'Chanel Perfume',            150.0, '2026-06-30', 1),
(3, 'Dior Perfume',              180.0, '2026-08-31', 1),
(3, 'Armani Perfume',            130.0, '2026-06-30', 1),
(3, 'Versace Perfume',           100.0, '2026-08-31', 1),
(4, 'Cookware Set',              200.0, '2026-06-30', 1),
(4, 'Blender',                   100.0, '2026-08-31', 1),
(4, 'Microwave',                 250.0, '2026-06-30', 1),
(4, 'Coffee Maker',              400.0, '2026-08-31', 2),
(5, 'Skin Care Kit',             250.0, '2026-06-30', 3),
(5, 'Hair Dryer',                300.0, '2026-08-31', 2),
(5, 'Massage Gun',               600.0, '2026-06-30', 3),
(5, 'Electric Toothbrush',        70.0, '2026-08-31', 1);

-- Branch ↔ Product stock levels
INSERT INTO Branch_Product (BraID, ProID, StockLevel) VALUES
-- Ramallah (BraID 1)
(1,  1, 15), (1,  2, 10), (1,  3, 50), (1,  4, 40),
(1,  5, 25), (1,  6, 30), (1,  7, 35), (1,  8, 20),
-- Nablus (BraID 2)
(2,  1, 20), (2,  2, 15), (2,  3, 60), (2,  4, 45),
(2,  5, 30), (2,  6, 40), (2,  7, 50), (2,  8, 15),
-- Hebron (BraID 3)
(3,  1, 10), (3,  2,  5), (3,  3, 30), (3,  4, 25),
(3,  5, 20), (3,  6, 35), (3,  7, 40), (3,  8, 10);

-- Branch ↔ Category links
INSERT INTO Branch_Category (CatgID, BraID) VALUES
-- Ramallah gets all 5 categories
(1, 1), (2, 1), (3, 1), (4, 1), (5, 1),
-- Nablus gets all 5 categories
(1, 2), (2, 2), (3, 2), (4, 2), (5, 2),
-- Hebron gets all 5 categories
(1, 3), (2, 3), (3, 3), (4, 3), (5, 3);

-- Orders
INSERT INTO Orders (Br_ID, Full_Name, Email, Address, Payment_Method, EmpID, Status) VALUES
(1, 'Sara Shrouf',   'sara@gmail.com', 'Ramallah', 'Cash',  1, 'Completed'),
(2, 'Mohammad Omar', 'omar@gmail.com', 'Nablus',   'Card',  3, 'Completed');

-- Purchase_process
INSERT INTO Purchase_process (ID_order, ID_cus, quntity, totalamount, date_order) VALUES
(1, 1, 2, 3000.00, '2025-04-01'),
(2, 2, 5,   50.00, '2025-04-03');

-- Order_details
INSERT INTO Order_details (O_ID, P_ID, quantity, Discount, price) VALUES
(1, 1, 2, 0, 1500.00),
(2, 2, 5, 0,   10.00);

-- Customer_Branch visit log
INSERT INTO Customer_Branch (CustomerID, BranchID, VisitDate) VALUES
(1, 1, '2025-03-15'),
(2, 2, '2025-03-20');


-- ============================================================
--  SECTION 3: REFERENCE QUERIES
-- ============================================================

-- 3.1  Authenticate a user (manager) by email + password
SELECT * FROM Manager
WHERE MEmail = 'khaled.odeh@carrefour.com' AND CPassword = 'admin123';

-- 3.2  Get branch info for the logged-in manager
SELECT BraID, BLocation, MaxCapacity FROM Branch WHERE ManagerID = 1;

-- 3.3  Total stock for a branch
SELECT SUM(StockLevel) AS total FROM Branch_Product WHERE BraID = 3;

-- 3.4  Count orders placed at a branch
SELECT COUNT(*) AS total FROM Orders WHERE Br_ID = 1;

-- 3.5  Count unique suppliers linked to a branch
SELECT COUNT(*) AS total
FROM Supplier
WHERE SuppID IN (SELECT SuppID FROM Branch_Supplier WHERE BraID = 2);

-- 3.6  Count products with stock below 10
SELECT COUNT(*) AS low_stock_count FROM Branch_Product WHERE BraID = 1 AND StockLevel < 10;

-- 3.7  Count products expiring within the next 30 days
SELECT COUNT(*) AS expiring_soon
FROM Product
WHERE PExpDate <= CURDATE() + INTERVAL 30 DAY
  AND ProID IN (SELECT ProID FROM Branch_Product WHERE BraID = 2);

-- 3.8  Product with the highest stock level in a branch
SELECT PName
FROM Product
WHERE ProID IN (
    SELECT ProID FROM Branch_Product
    WHERE BraID = 1
      AND StockLevel = (SELECT MAX(StockLevel) FROM Branch_Product WHERE BraID = 1)
);

-- 3.9  Product count per category in a branch
SELECT c.CName AS Category, COUNT(*) AS ProductCount
FROM Branch_Product bp
JOIN Product  p ON p.ProID  = bp.ProID
JOIN Category c ON c.CatgID = p.CatgID
WHERE bp.BraID = 1
GROUP BY c.CName;

-- 3.10  Pending supply requests from suppliers (awaiting manager approval)
SELECT sr.RequestID, s.SFirstName, s.SLastName, p.PName,
       sr.RequestedQty, sr.TotalPrice, sr.RequestDate
FROM Supply_Request sr
JOIN Supplier s ON sr.SuppID  = s.SuppID
JOIN Product  p ON sr.ProID   = p.ProID
WHERE sr.BraID = 1
  AND sr.InitiatedBy = 'Supplier'
  AND sr.Status = 'Waiting'
ORDER BY sr.RequestDate DESC;

-- 3.11  Customers who bought from a specific branch
SELECT DISTINCT c.*
FROM Customer c
JOIN Purchase_process pp ON c.CusID  = pp.ID_cus
JOIN Orders           o  ON pp.ID_order = o.ord_id
WHERE o.Br_ID = 1;

-- 3.12  All customers who ever purchased (any branch)
SELECT DISTINCT c.*
FROM Customer c
JOIN Purchase_process pp ON c.CusID = pp.ID_cus;

-- 3.13  Employees who are also customers (matched by email)
SELECT e.* FROM Employee e
JOIN Customer c ON e.EEmail = c.CEmail;

-- 3.14  All products in a branch with category, price, expiry, stock
SELECT p.PName, c.CName AS Category, p.Price, p.PExpDate, bp.StockLevel
FROM Branch_Product bp
JOIN Product  p ON bp.ProID  = p.ProID
JOIN Category c ON p.CatgID  = c.CatgID
WHERE bp.BraID = 1;

-- 3.15  Most frequently ordered products in a branch
SELECT p.PName, c.CName AS Category, p.Price, p.PExpDate, COUNT(*) AS TimesOrdered
FROM Order_details od
JOIN Product  p ON od.P_ID   = p.ProID
JOIN Category c ON p.CatgID  = c.CatgID
JOIN Orders   o ON od.O_ID   = o.ord_id
WHERE o.Br_ID = 1
GROUP BY od.P_ID, p.PName, c.CName, p.Price, p.PExpDate
ORDER BY TimesOrdered DESC;

-- 3.16  Products expiring within a date range (replace placeholders at runtime)
SELECT p.PName, c.CName AS Category, p.Price, p.PExpDate
FROM Product p
JOIN Category      c  ON c.CatgID = p.CatgID
JOIN Branch_Product bp ON bp.ProID = p.ProID
WHERE bp.BraID = 1
  AND p.PExpDate BETWEEN '2025-01-01' AND '2026-12-31'   -- replace dates at runtime
ORDER BY p.PExpDate ASC;

-- 3.17  All products grouped by category with stock and supplier info
SELECT p.ProID, p.PName, c.CName AS Category, bp.StockLevel,
       s.SuppID, s.SFirstName, s.SLastName
FROM Product p
JOIN Category       c  ON p.CatgID  = c.CatgID
LEFT JOIN Branch_Product bp ON bp.ProID = p.ProID AND bp.BraID = 1   -- replace BraID at runtime
JOIN Supplier       s  ON s.SuppID  = p.SuppID
ORDER BY c.CName, p.PName;

-- 3.18  Branches assigned to a supplier (comma-separated)
SELECT GROUP_CONCAT(b.BLocation SEPARATOR ', ') AS Locations
FROM Branch_Supplier bs
JOIN Branch b ON bs.BraID = b.BraID
WHERE bs.SuppID = 2;

-- 3.19  Products supplied by a specific supplier, grouped by category
SELECT p.ProID, p.PName, c.CatgID, c.CName, p.Price, p.PExpDate
FROM Product  p
JOIN Category c ON p.CatgID = c.CatgID
WHERE p.SuppID = 1;

-- 3.20  All supply requests for a supplier (initiated by either side)
SELECT sr.RequestID, b.BLocation, p.PName,
       sr.RequestedQty, sr.TotalPrice, sr.Status, sr.RequestDate, sr.InitiatedBy
FROM Supply_Request sr
JOIN Branch  b ON sr.BraID = b.BraID
JOIN Product p ON sr.ProID = p.ProID
WHERE sr.SuppID = 1
ORDER BY sr.RequestDate DESC;

-- 3.21  Stock levels across all branches (full cross-reference)
SELECT p.PName, b.BLocation, bp.StockLevel
FROM Branch_Product bp
JOIN Product p ON bp.ProID = p.ProID
JOIN Branch  b ON bp.BraID = b.BraID;

-- 3.22  Full employee details (with branch and manager names)
SELECT e.EmpID, e.EFirstName, e.ELastName, e.EEmail, e.EPhoneNumber,
       e.ESalary, e.EWorkTime, e.BranchID, e.MangID,
       b.BLocation    AS BranchName,
       m.MFirstName   AS ManagerFirstName,
       m.MLastName    AS ManagerLastName
FROM Employee e
JOIN Branch  b ON e.BranchID = b.BraID
JOIN Manager m ON e.MangID   = m.ManID
WHERE e.EmpID = 1;

-- 3.23  Daily sales totals for a branch
SELECT DATE(pp.date_order) AS sale_date,
       SUM(pp.totalamount) AS daily_total,
       SUM(pp.quntity)     AS daily_quantity
FROM Purchase_process pp
JOIN Orders o ON pp.ID_order = o.ord_id
WHERE o.Br_ID = 1
GROUP BY sale_date
ORDER BY sale_date DESC;

-- 3.24  Monthly sales totals for a branch
SELECT DATE_FORMAT(pp.date_order, '%Y-%m') AS month,
       SUM(pp.totalamount) AS monthly_total,
       SUM(pp.quntity)     AS monthly_quantity
FROM Purchase_process pp
JOIN Orders o ON pp.ID_order = o.ord_id
WHERE o.Br_ID = 3
GROUP BY month
ORDER BY month DESC;

-- 3.25  Staff salary list for a branch (employees + manager), highest first
SELECT EFirstName AS FirstName, ELastName AS LastName, 'Employee' AS Role, ESalary AS Salary
FROM Employee WHERE BranchID = 1
UNION ALL
SELECT MFirstName, MLastName, 'Manager', MSalary FROM Manager WHERE ManID = 1
ORDER BY Salary DESC;

-- 3.26  Top-selling products at a branch
SELECT p.PName AS product_name,
       SUM(od.quantity)                            AS total_quantity,
       SUM(od.price * od.quantity - od.Discount)   AS total_sales
FROM Order_details od
JOIN Product          p  ON od.P_ID    = p.ProID
JOIN Orders           o  ON od.O_ID    = o.ord_id
JOIN Purchase_process pp ON o.ord_id   = pp.ID_order
WHERE o.Br_ID = 2
GROUP BY p.PName
ORDER BY total_sales DESC;

-- 3.27  All completed orders across all branches
SELECT o.ord_id    AS order_id,
       pp.date_order AS order_date,
       o.Status    AS status,
       o.Full_Name AS customer_name,
       b.BLocation AS branch,
       pp.totalamount AS total
FROM Orders           o
JOIN Purchase_process pp ON o.ord_id  = pp.ID_order
JOIN Branch           b  ON o.Br_ID   = b.BraID
WHERE o.Status = 'Completed';

-- 3.28  Daily revenue for the last 7 days
SELECT date_order AS day, SUM(totalamount) AS total
FROM Purchase_process
WHERE date_order >= CURDATE() - INTERVAL 7 DAY
GROUP BY date_order;

-- 3.29  Products with stock below 10 in a branch (replace BraID at runtime)
SELECT p.PName, bp.StockLevel
FROM Branch_Product bp
JOIN Product p ON p.ProID = bp.ProID
WHERE bp.BraID = 1 AND bp.StockLevel < 10;

-- 3.30  Products completely out of stock in a branch
SELECT p.PName
FROM Branch_Product bp
JOIN Product p ON p.ProID = bp.ProID
WHERE bp.BraID = 1 AND bp.StockLevel = 0;

-- 3.31  Total stock per category in a branch
SELECT c.CName AS Category, SUM(bp.StockLevel) AS TotalStock
FROM Branch_Product bp
JOIN Product  p ON p.ProID  = bp.ProID
JOIN Category c ON c.CatgID = p.CatgID
WHERE bp.BraID = 1
GROUP BY c.CName;

-- 3.32  Detailed order history for a branch
SELECT o.ord_id, c.CFirstName, p.PName, od.quantity,
       od.price, pp.totalamount, pp.date_order
FROM Orders           o
JOIN Order_details    od ON od.O_ID    = o.ord_id
JOIN Product          p  ON p.ProID    = od.P_ID
JOIN Purchase_process pp ON pp.ID_order = o.ord_id
JOIN Customer         c  ON c.CusID    = pp.ID_cus
WHERE o.Br_ID = 1
ORDER BY pp.date_order DESC;

-- 3.33  Profit per unit for sold products vs. supplied cost
SELECT p.PName,
       od.price                              AS SellingPrice,
       (sr.TotalPrice / sr.RequestedQty)     AS SuppliedUnitPrice,
       (od.price - sr.TotalPrice / sr.RequestedQty) AS ProfitPerUnit,
       od.quantity,
       (od.price - sr.TotalPrice / sr.RequestedQty) * od.quantity AS TotalProfit
FROM Order_details od
JOIN Product        p  ON p.ProID   = od.P_ID
JOIN Supply_Request sr ON sr.ProID  = p.ProID AND sr.Status = 'Approved';

-- 3.34  Profit/loss from approved supply requests vs. actual product price
SELECT p.PName,
       (sr.TotalPrice / sr.RequestedQty)                          AS UnitCost,
       p.Price                                                     AS SellingPrice,
       sr.RequestedQty,
       (p.Price - sr.TotalPrice / sr.RequestedQty)                AS ProfitPerUnit,
       (p.Price - sr.TotalPrice / sr.RequestedQty) * sr.RequestedQty AS TotalProfit
FROM Supply_Request sr
JOIN Product p ON sr.ProID = p.ProID
WHERE sr.Status = 'Approved'
ORDER BY TotalProfit DESC;

-- 3.35  Full order summary (order ID, customer, branch, total, date)
SELECT o.ord_id                                 AS OrderID,
       CONCAT(c.CFirstName, ' ', c.CLastName)   AS Customer,
       b.BLocation                              AS Branch,
       SUM(od.quantity * od.price - od.Discount) AS TotalAmount,
       pp.date_order                            AS OrderDate
FROM Orders           o
JOIN Purchase_process pp ON o.ord_id    = pp.ID_order
JOIN Customer         c  ON pp.ID_cus   = c.CusID
JOIN Branch           b  ON o.Br_ID     = b.BraID
JOIN Order_details    od ON o.ord_id    = od.O_ID
GROUP BY o.ord_id, c.CusID, b.BraID, pp.date_order
ORDER BY o.ord_id DESC;

select * from Product;