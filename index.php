<?php
session_start();
include('config/db_connect.php');

// --- NEW: FETCH LIVE WEBSITE CONTENT FROM CMS ---
$settings_query = mysqli_query($connection, "SELECT * FROM site_settings");
$site_settings = [];
if($settings_query) {
    while($row = mysqli_fetch_assoc($settings_query)) {
        $site_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Set fallbacks just in case the database is empty
$hero_title = isset($site_settings['hero_title']) ? $site_settings['hero_title'] : 'Find Your Perfect Stay';
$hero_subtitle = isset($site_settings['hero_subtitle']) ? $site_settings['hero_subtitle'] : 'Discover luxury hotels and cozy getaways around the world.';
$footer_text = isset($site_settings['footer_text']) ? $site_settings['footer_text'] : '© 2026 RoyTravels. All rights reserved.';
$contact_email = isset($site_settings['contact_email']) ? $site_settings['contact_email'] : 'support@roytravels.com';
$hero_bg_image = isset($site_settings['hero_bg_image']) && !empty($site_settings['hero_bg_image']) ? $site_settings['hero_bg_image'] : 'uploads/hero-bg.jpg';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Roy Travels - <?php echo htmlspecialchars($hero_title); ?></title>
  <link rel="stylesheet" href="style.css" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"
    integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw=="
    crossorigin="anonymous"
    referrerpolicy="no-referrer" />
</head>

<body>
  <nav class="navbar">
    <a href="index.php" class="logo"><img src="uploads/logo.png" alt="Roy Travels"></a>
    <div class="menu-toggle" id="mobile-menu">
      <i class="fa-solid fa-bars"></i>
    </div>
    <ul class="nav-links" id="nav-links">
      <li><a href="index.php" class="active-link">Home</a></li>
      <li><a href="html/browse.php">Browse Hotels</a></li>

      <?php if (isset($_SESSION['user_id'])): ?>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li><a href="html/super_admin.php" style="color: #ef4444; font-weight: bold;">Master Panel</a></li>
        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
            <li><a href="html/admin_dashboard.php" style="color: #159B9B; font-weight: bold;">Partner Panel</a></li>
        <?php else: ?>
            <li><a href="html/bookings.php">My Bookings</a></li>
        <?php endif; ?>

        <li style="color: #0B2545; font-weight: 700; display: flex;justify-content:center; align-items: center; gap: 8px;">
          <i class="fa-regular fa-circle-user" style="color: #159B9B; font-size: 20px;"></i>
          <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?>
        </li>
        <li><a href="html/logout.php" class="btn-logout">Logout</a></li>

      <?php else: ?>

        <li><a href="html/login.php" class="btn-login">Login</a></li>

      <?php endif; ?>
    </ul>
  </nav>

  <section class="hero" style="background-image: url('<?php echo $hero_bg_image; ?>'); background-size: cover; background-position: center; padding: 100px 5%; text-align: center; color: white;">
    <div class="hero-overlay">
      <div class="hero-content">
        
        <h1><?php echo htmlspecialchars($hero_title); ?></h1>
        <p><?php echo htmlspecialchars($hero_subtitle); ?></p>

        <form action="html/browse.php" method="GET" class="search-bar">

          <div class="input-group">
            <label for="location">Location</label>
            <input type="text" name="location" id="location" placeholder="Where are you going?" value="<?php echo isset($_GET['location']) ? htmlspecialchars($_GET['location']) : ''; ?>" />
          </div>

          <div class="input-group">
            <label for="check-in">Check-in</label>
            <input type="date" name="check_in" id="check-in" min="<?php echo date('Y-m-d'); ?>" />
          </div>

          <div class="input-group">
            <label for="check-out">Check-out</label>
            <input type="date" name="check_out" id="check-out" min="<?php echo date('Y-m-d'); ?>" />
          </div>

          <div class="input-group">
            <label for="guests">Guests</label>
            <select name="guests" id="guests">
              <option value="1 Adult">1 Adult</option>
              <option value="2 Adults" selected>2 Adults</option>
              <option value="Family">Family (3+)</option>
            </select>
          </div>

          <button type="submit" class="btn-search">Search</button>
        </form>
      </div>
    </div>
  </section>

  <section class="featured-hotels">
    <div class="section-header">
      <h2>Featured Hotels</h2>
      <p>Explore our most popular and highly-rated destinations.</p>
    </div>

    <div class="hotel-grid">

      <?php
      $query = "SELECT h.* FROM hotels h
                  JOIN featured_hotels f ON h.id = f.hotel_id
                  ORDER BY f.display_order ASC 
                  LIMIT 3";

      $result = mysqli_query($connection, $query);

      if (mysqli_num_rows($result) > 0):
        while ($hotel = mysqli_fetch_assoc($result)):

          // --- NEW: Fetch the cheapest room ID for the Quick Book button ---
          $hotel_id = $hotel['id'];
          $room_query = mysqli_query($connection, "SELECT id FROM rooms WHERE hotel_id = '$hotel_id' ORDER BY price ASC LIMIT 1");
          $room_data = mysqli_fetch_assoc($room_query);
          $room_id = $room_data ? $room_data['id'] : 0; // Fallback to 0 if no rooms exist yet

          // URLs
          if (isset($_SESSION['user_id'])) {
              $details_url = "html/hotel-details.php?id=" . $hotel_id;
              $checkout_url = "html/checkout.php?hotel_id=" . $hotel_id . "&room_id=" . $room_id;
          } else {
              $details_url = "html/login.php";
              $checkout_url = "html/login.php";
          }
      ?>

          <div class="hotel-card" style="position: relative;">
            
            <a href="<?php echo $details_url; ?>" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 1;"></a>

            <div class="card-image">
              <img src="<?php echo $hotel['main_image']; ?>" alt="<?php echo $hotel['name']; ?>" />
              <div class="price-tag">View Prices</div>
            </div>
            
            <div class="card-content">
              <h3><?php echo $hotel['name']; ?></h3>

              <div class="rating" style="color: #f59e0b; margin-bottom: 10px;">
                <?php echo str_repeat('★', $hotel['stars']) . str_repeat('☆', 5 - $hotel['stars']); ?>
              </div>

              <p><?php echo substr($hotel['description'], 0, 90); ?>...</p>

              <a href="<?php echo $checkout_url; ?>" class="btn-book" style="position: relative; z-index: 10; display:block; text-align:center; text-decoration: none;">Quick Book</a>
            </div>
          </div>

      <?php
        endwhile;
      endif;
      ?>

    </div>
  </section>

  <footer class="footer">
    <div class="footer-container">
      <div class="footer-col">
        <h3>RoyTravels</h3>
        <p>
          Your trusted partner for finding the perfect stay. Experience
          luxury, comfort, and adventure with our curated hotel selections
          across the globe.
        </p>
      </div>

      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="#">Browse Hotels</a></li>
          <li><a href="#">Special Deals</a></li>
          <li><a href="#">My Bookings</a></li>
          <li><a href="#">Contact Us</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Support</h4>
        <ul>
          <li><a href="#">FAQs</a></li>
          <li><a href="#">Terms of Service</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Help Center</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Newsletter</h4>
        <p>
          Subscribe for the latest deals, updates, and travel inspiration.
        </p>
        <div class="subscribe-form">
          <input type="email" placeholder="Enter your email" />
          <button class="btn-subscribe">Subscribe</button>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <p><?php echo htmlspecialchars($footer_text); ?></p>
      <p style="margin-top: 8px; color: #94a3b8; font-size: 14px;"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($contact_email); ?></p>
    </div>
  </footer>
  <div id="chat-widget" class="chat-widget">
        <div class="chat-header" onclick="toggleChat()">
            <div><i class="fa-solid fa-robot"></i> RoyTravels AI</div>
            <i class="fa-solid fa-chevron-down" id="chat-icon"></i>
        </div>
        <div class="chat-body" id="chat-body">
            <div class="bot-msg">Hi there! I am connected to the RoyTravels database. Ask me about our hotels!</div>
        </div>
        <div class="chat-footer">
            <input type="text" id="chat-input" placeholder="Type a message..." onkeypress="handleEnter(event)">
            <button onclick="sendMessage()"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>
  <script src="javascript/global.js"></script>
</body>

</html>