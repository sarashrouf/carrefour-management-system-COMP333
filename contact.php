<?php
session_start();
require 'connect.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $message = trim($_POST['message']);

    if ($email && !empty($message)) {
        $stmt = $conn->prepare("INSERT INTO ContactMessages (Email, Message) VALUES (?, ?)");
        $stmt->bind_param("ss", $email, $message);
        if ($stmt->execute()) {
            $success = "✅ Your message has been sent successfully.";
        } else {
            $error = "❌ Something went wrong. Please try again.";
        }
    } else {
        $error = "⚠️ Please fill out all fields correctly.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us - Carrefour</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="style.css" />
  <style>
    .banner {
      background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('contact-banner.jpg');
      background-size: cover;
      background-position: center;
      height: 300px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
    }
    .banner-text h1 {
      font-size: 3rem;
    }
    .contact-section {
      padding: 50px 0;
      background-color: #f9f9f9;
    }
    .contact-container {
      max-width: 1200px;
      margin: 0 auto;
      display: flex;
      flex-wrap: wrap;
      gap: 30px;
      padding: 0 20px;
    }
    .contact-form, .contact-info {
      flex: 1;
      min-width: 300px;
    }
    .contact-form {
      background: white;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    .contact-form h3 {
      margin-bottom: 20px;
      font-size: 1.5rem;
      color: #333;
    }
    .contact-form input,
    .contact-form textarea {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-family: 'Poppins', sans-serif;
    }
    .contact-form textarea {
      resize: vertical;
      min-height: 150px;
    }
    .contact-form button {
      background-color: #003087;
      color: white;
      border: none;
      padding: 12px 25px;
      border-radius: 4px;
      cursor: pointer;
      font-weight: 600;
      transition: background-color 0.3s;
    }
    .contact-form button:hover {
      background-color: #001f63;
    }
    .contact-info {
      display: flex;
      flex-direction: column;
      gap: 25px;
    }
    .info-item {
      background: white;
      padding: 25px;
      border-radius: 8px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
    }
    .info-item h4 {
      margin-bottom: 15px;
      font-size: 1.2rem;
      color: #2c3e50;
    }
    .info-item p {
      color: #555;
      line-height: 1.6;
    }
    .message {
      margin-bottom: 15px;
      padding: 12px;
      border-radius: 6px;
      font-weight: bold;
    }
    .success { background: #d4edda; color: #155724; }
    .error   { background: #f8d7da; color: #721c24; }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-container">
    <div class="logo">
      <img src="logo.png" alt="O&S Logo">
    </div>
        <div class="nav-links">
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <a href="aboutus.html"><i class="fas fa-info-circle"></i> About</a>
        <a href="contact.php"><i class="fas fa-phone"></i> Contact</a>
        <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart (<?= !empty($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0 ?>)</a>
        <a href="admin_login.php" class="admin-button"><i class="fas fa-tools"></i> Admin</a>

        <?php if (isset($_SESSION['CusID'])): ?>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  <?php else: ?>
    <a href="login.php"><i class="fas fa-user"></i> Account</a>
  <?php endif; ?>
</div>
  </div>
</nav>

<!-- Banner -->
<section class="banner">
  <div class="banner-text">
    <h1>CONTACT US</h1>
  </div>
</section>

<!-- Contact Form and Info Section -->
<section class="contact-section">
  <div class="contact-container">
    <!-- Left: Form -->
    <div class="contact-form">
      <h3>Send Us A Message</h3>
      <?php if ($success): ?>
        <div class="message success"><?= $success ?></div>
      <?php elseif ($error): ?>
        <div class="message error"><?= $error ?></div>
      <?php endif; ?>

      <form method="post">
        <input type="email" name="email" placeholder="Your Email Address" required />
        <textarea name="message" rows="6" placeholder="How Can We Help?" required></textarea>
        <button type="submit">SUBMIT</button>
      </form>
    </div>

    <!-- Right: Info -->
    <div class="contact-info">
      <div class="info-item">
        <h4>📍 Address</h4>
        <p>Ramallah Al-Irsal Street<br>Hebron Branch Ain Sara Street<br>Nablus Branch Al-Manshiyah Area</p>
      </div>
      <div class="info-item">
        <h4>📞 Let's Talk</h4>
        <p>+1 800 123 6879</p>
      </div>
      <div class="info-item">
        <h4>📧 Sale Support</h4>
        <p>carrefouros@gmail.com</p>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="site-footer">
  <div class="footer-content">
    <div class="footer-logo">
      <span>🌃 O&S</span>
    </div>
    <div class="footer-links">
      <a href="#">About Us</a>
      <a href="#">Privacy Policy</a>
      <a href="#">Terms of Service</a>
      <a href="#">Contact</a>
    </div>
    <div class="footer-bottom">
      <p>© 2025 O&S Carrefour. All rights reserved.</p>
    </div>
  </div>
</footer>

</body>
</html>
