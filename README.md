# Carrefour Management System (COMP333 - Database Systems)

##  Course Information
- Course: Database Systems (COMP333)
- Project Type: University Database Project
- ## 🎥 Project Demo Video
Watch the full project demo here:
👉 https://drive.google.com/file/d/1or62rT1XSc4iem8tuFXS7PHhe8qAdh44/view?usp=sharing

---

##  Project Description
This project is a **web-based Carrefour retail management system** developed using PHP and MySQL.

It simulates a real-world supermarket (Carrefour) environment where customers can browse products, place orders, and interact with a complete retail system. At the same time, administrators (managers, employees, and suppliers) can manage operations such as inventory, orders, and supply requests.

The system is designed to represent a **fully integrated retail workflow**, including customer shopping, order processing, inventory tracking, employee management, supplier interaction, and reporting.

---

##  System Objectives
- Simulate a real Carrefour supermarket system
- Manage multiple user roles (Customer, Manager, Employee, Supplier)
- Handle product inventory across branches
- Process customer orders with validation and discounts
- Track business operations through reports

---

## User Roles & Functionalities

###  Customer
- Register and login
- Browse available products
- Add products to cart
- Select branch and place orders
- View order history

---

###  Manager
- View branch dashboard and statistics
- Monitor inventory levels
- Manage employees and customers
- View products and categories
- Approve or reject supplier requests
- Analyze reports (sales, stock, performance)

---

###  Employee
- View pending orders
- Assign orders to themselves
- Process and complete orders
- Track assigned tasks

---

###  Supplier
- Provide products to branches
- Send supply requests
- Interact with managers for approvals

---

##  System Features
- Multi-role authentication system
- Shopping cart and checkout system
- Branch-based inventory management
- Stock validation before checkout
- Discount system based on total amount
- Order tracking and history
- Employee task management
- Supplier request system
- Admin dashboards
- Reporting and analytics system

---

##  Database Design
The system is built on a **relational database** that includes:
- Customers
- Employees
- Managers
- Suppliers
- Products
- Categories
- Orders
- Order details
- Branches
- Inventory (Branch_Product)
- Supply Requests

The database enforces **relationships using foreign keys** and supports real-world business logic.

---

##  Technologies Used
- PHP (Backend)
- MySQL (Database)
- HTML & CSS (Frontend)
- Bootstrap (Styling)
- JavaScript (Interaction)

---

##  Business Logic Implemented
- Order validation (stock availability)
- Discount calculation based on total price
- Automatic inventory update after checkout
- Role-based access control
- Transaction handling for safe operations

---

##  Database Setup
1. Open phpMyAdmin
2. Create a database named `Carrefour`
3. Import the file `carrefour.sql`

---

##  How to Run the Project
1. Move project folder to:
   `C:\xampp\htdocs`
2. Start Apache and MySQL from XAMPP
3. Open browser and go to:
   `http://localhost/Phase4/index.php`

---

##  Key Highlights
- Real-world system simulation
- Multiple interconnected modules
- Strong database design
- Full workflow from customer to supplier
- Clean and organized structure

---

##  Authors
This project was developed as a team effort by:

- Sara Shrouf
- Mohammad Omar
