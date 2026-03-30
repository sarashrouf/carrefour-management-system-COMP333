<?php
session_start();
require 'connect.php';
// query to get products along with their category names
$sql = "
    SELECT p.ProID, p.PName, p.Price,  c.CName AS CategoryName
    FROM Product p
    JOIN Category c ON p.CatgID = c.CatgID
";
$result = $conn->query($sql);

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['CusID']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>O & S Carrefour</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="style.css" />
</head>
<body>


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


<header class="hero">
  <div class="overlay"></div>
  <div class="hero-content">
    <h1 class="welcome">WELCOME TO</h1>
    <h2 class="brand">O<span class="and">&</span>S Carrefour</h2>
    <button class="btn" onclick="document.getElementById('products').scrollIntoView({behavior:'smooth'});">BUY NOW</button>
  </div>
</header>


<div class="categories-sticky-wrapper">
  <div class="categories-row">
    <div class="category-dropdown">
      <button class="category-toggle">Categories ▾</button>
        <div class="category-menu">
        <a href="#electronics">Electronics</a>
         <a href="#perfumes">Perfumes</a>
         <a href="#men-fashion">Clothing</a>
          <a href="#home-kitchen">Home & Kitchen</a>
           <a href="#beauty-health">Beauty & Health</a>
</div>
    </div>
        <div class="quick-categories">
           <a href="#electronics">Electronics</a>
         <a href="#perfumes">Perfumes</a>
          <a href="#home-kitchen">Home & Kitchen</a>
        <a href="#men-fashion">Clothing</a>
            <a href="#beauty-health">Beauty & Health</a>
              </div>
  </div>
</div>


<section class="promo-banner">
  <div class="promo-box promo-left">
    <img src="left-offer.png" alt="10% Off" />
  </div>
  <div class="promo-box promo-center">
    <img src="middle-offer.png" alt="20% Off" />
  </div>
  <div class="promo-box promo-center">
    <img src="right-offer.png" alt="Free Delivery" />
  </div>
  <div class="promo-box promo-right">
    <img src="kitchen-offer.png" alt="Kitchen Deals" />
  </div>
</section>


<section id="products" class="product-section">
  <h3>Our Products</h3>

  <div id="electronics" class="product-category">
    <h4>Electronics</h4>
    <div class="product-grid">
      <div class="product-card full">
    <div class="product-image"><img src="iphone16.png" alt="iPhone 16 Pro Max"></div>
    <h4>iPhone 16 Pro Max 256GB</h4>
    <p class="desc">Desert Titanium · Super Retina · A18 Bionic · 5G</p>
    <div class="price">$1000</div>
    <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="1">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
    </form>
</div>
      <div class="product-card full">
        <div class="product-image"><img src="laptop.png" alt="Laptop"></div>
        <h4>Gaming Laptop</h4>
        <p class="desc">Intel i7 · RTX 4060 · 16GB RAM · 1TB SSD</p>
        <div class="price">$1299</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="2">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
    </form>

      </div>
      <div class="product-card full">
        <div class="product-image"><img src="smartwatch.png" alt="Smartwatch"></div>
        <h4>Smartwatch Series 9</h4>
        <p class="desc">Heart Rate · GPS · Waterproof · Notifications</p>
        <div class="price">$399</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="6">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
    </form>

      </div>
      <div class="product-card full">
        <div class="product-image"><img src="tablet.png" alt="Tablet"></div>
        <h4>10.9" iPad Air</h4>
        <p class="desc">M1 Chip · 64GB · Retina Display</p>
        <div class="price">$700</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="4">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
    </form>

      </div>
    </div>
  </div>

  <div id="men-fashion" class="product-category">
    <h4>Clothing</h4>
    <div class="product-grid">
      <div class="product-card full">
        <div class="product-image"><img src="mens-shirt.png" alt="Casual Shirt"></div>
        <h4>Casual Shirt</h4>
        <div class="desc">Cotton • Slim Fit • Summer</div>
        <div class="price">$49</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="3">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
         </form>
      </div>
      <div class="product-card full">
        <div class="product-image"><img src="jacket.png" alt="Jacket"></div>
        <h4>Winter Jacket</h4>
        <div class="desc">Waterproof • Zipper • Thermal</div>
        <div class="price">$89</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="7">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
         </form>
      </div>
      <div class="product-card full">
        <div class="product-image"><img src="sneakers.png" alt="Sneakers"></div>
        <h4>Sneakers</h4>
        <div class="desc">Breathable • Mesh • Anti-Slip</div>
        <div class="price">$69</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="8">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
         </form>
      </div>
      <div class="product-card full">
        <div class="product-image"><img src="pants.png" alt="Pants"></div>
        <h4>Pants</h4>
        <div class="desc">Stretch • Formal • Pockets</div>
        <div class="price">$59</div>
        <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="5">
        <input type="number" name="quantity" value="1" min="1">
        <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
         </form>
      </div>
    </div>
  </div>

   <div id="perfumes" class="product-category">
    <h4>Perfumes</h4>
    <div class="product-grid">
        
        <div class="product-card full">
            <div class="product-image"><img src="chanel-perfume.jpg" alt="Chanel Perfume"></div>
            <h4>Chanel Perfume</h4>
            <p class="desc">Elegant Fragrance · Long-Lasting Scent · Luxury Bottle</p>
            <div class="price">$150</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="9">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="dior-perfume.jpg" alt="Dior Perfume"></div>
            <h4>Dior Perfume</h4>
            <p class="desc">Sophisticated Scent · Floral Notes · Premium Quality</p>
            <div class="price">$180</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="10">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="armani-perfume.jpg" alt="Armani Perfume"></div>
            <h4>Armani Perfume</h4>
            <p class="desc">Masculine Fragrance · Woody Notes · Timeless Design</p>
            <div class="price">$130</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="11">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="versace-perfume.jpg" alt="Versace Perfume"></div>
            <h4>Versace Perfume</h4>
            <p class="desc">Bold Scent · Citrus Notes · Modern Style</p>
            <div class="price">$100</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="12">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>
    </div>
</div>

  <div id="home-kitchen" class="product-category">
    <h4>Home Appliances</h4>
    <div class="product-grid">
       
        <div class="product-card full">
            <div class="product-image"><img src="cookware-set.jpg" alt="Cookware Set"></div>
            <h4>Cookware Set</h4>
            <p class="desc">Stainless Steel · Non-Stick Coating · Oven Safe</p>
            <div class="price">$200</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="13">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="blender2.jpg" alt="Blender"></div>
            <h4>Blender</h4>
            <p class="desc">Powerful Motor · Quiet Operation · Easy Clean</p>
            <div class="price">$100</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="14">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="microwave2.jpg" alt="Microwave"></div>
            <h4>Microwave</h4>
            <p class="desc">1000W Power · Digital Display · Auto Defrost</p>
            <div class="price">$250</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="15">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="coffee-maker.jpg" alt="Coffee Maker"></div>
            <h4>Coffee Maker</h4>
            <p class="desc">Espresso Machine · Milk Frother · Programmable Timer</p>
            <div class="price">$400</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="16">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>
    </div>
</div>
 <div id="beauty-health" class="product-category">
    <h4>Beauty & Health</h4>
    <div class="product-grid">
        
        <div class="product-card full">
            <div class="product-image"><img src="skin-care-kit.jpg" alt="Skin Care Kit"></div>
            <h4>Skin Care Kit</h4>
            <p class="desc">Moisturizer · Cleanser · Serum · Eye Cream</p>
            <div class="price">$250</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="17">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="hair-dryer 2.jpg" alt="Hair Dryer"></div>
            <h4>Hair Dryer</h4>
            <p class="desc">Ionic Technology · Adjustable Temperature · Lightweight</p>
            <div class="price">$300</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="18">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="massage-gun2.jpg" alt="Massage Gun"></div>
            <h4>Massage Gun</h4>
            <p class="desc">Deep Tissue Massage · Adjustable Speeds · Portable</p>
            <div class="price">$600</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="19">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>

        
        <div class="product-card full">
            <div class="product-image"><img src="electric-toothbrush.jpg" alt="Electric Toothbrush"></div>
            <h4>Electric Toothbrush</h4>
            <p class="desc">Rotary Bristles · Timer · Rechargeable</p>
            <div class="price">$70</div>
            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="20">
                <input type="number" name="quantity" value="1" min="1">
                <button type="submit" name="add_to_cart">🛒 Add to Cart</button>
            </form>
        </div>
    </div>
</div>
</section>


<footer class="site-footer">
  <div class="footer-content">
    <div class="footer-logo">
      <span><i class="fas fa-store-alt"></i> O&S</span>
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