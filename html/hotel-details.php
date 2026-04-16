<?php
session_start();
require_once('../config/db_connect.php');

// 1. Check if an ID was actually passed in the URL
if (isset($_GET['id'])) {
  // Clean the ID to prevent security issues (SQL Injection)
  $hotel_id = mysqli_real_escape_string($connection, $_GET['id']);

  // 2. Ask the database for this specific hotel
  $query = "SELECT * FROM hotels WHERE id = '$hotel_id'";
  $result = mysqli_query($connection, $query);

  // 3. Check if the hotel actually exists in the database
  if (mysqli_num_rows($result) > 0) {
    $hotel = mysqli_fetch_assoc($result); // Grab the data array
  } else {
    // If someone types a fake ID like ?id=999, send them back to browse
    header("Location: browse.php");
    exit();
  }
} else {
  // If there is no ID at all in the URL, send them back
  header("Location: browse.php");
  exit();
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo $hotel['name']; ?> - Roy Travels</title>
  <link rel="stylesheet" href="../style.css" />
  <link rel="stylesheet" href="../css/hotel-details.css" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css"
    integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw=="
    crossorigin="anonymous"
    referrerpolicy="no-referrer" />
</head>

<body>
  <nav class="navbar">
    <a href="../index.php" class="logo"><img src="../uploads/logo.png" alt="Roy Travels" /></a>
    
    <div class="menu-toggle" id="mobile-menu">
        <i class="fa-solid fa-bars"></i>
    </div>
    
    <ul class="nav-links" id="nav-links">
      
      <?php 
      // CHECK: Is the logged-in user the owner of this specific hotel?
      if(isset($_SESSION['user_id']) && $_SESSION['user_id'] == $hotel['owner_id']): 
      ?>
          <li><span style="color: #159B9B; font-weight: 800; text-transform: uppercase; font-size: 14px; letter-spacing: 1px;">Partner Mode</span></li>
          <li><a href="admin_dashboard.php" style="font-weight: bold;">Dashboard</a></li>
          
          <li style="color: #0B2545; font-weight: 700; display: flex; justify-content:center; align-items: center; gap: 8px;">
            <i class="fa-regular fa-circle-user" style="color: #159B9B; font-size: 20px;"></i>
            <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?>
          </li>
          <li><a href="logout.php" class="btn-logout">Logout</a></li>

      <?php else: ?>
          <li><a href="../index.php">Home</a></li>
          <li><a href="browse.php" class="active-link">Browse Hotels</a></li>
          
          <?php if(isset($_SESSION['user_id'])): ?>
              <li><a href="bookings.php">My Bookings</a></li>
          <?php endif; ?>

          <?php if (isset($_SESSION['user_id'])): ?>
            <li style="color: #0B2545; font-weight: 700; display: flex; justify-content:center; align-items: center; gap: 8px;">
              <i class="fa-regular fa-circle-user" style="color: #159B9B; font-size: 20px;"></i>
              <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?>
            </li>
            <li><a href="logout.php" class="btn-logout">Logout</a></li>

          <?php else: ?>
            <li><a href="login.php" class="btn-login">Login</a></li>
          <?php endif; ?>

      <?php endif; ?>
    </ul>
  </nav>

  <main class="hotel-details-container">
    <div class="hotel-header">
      <div class="title-area">
        <h1><?php echo $hotel['name']; ?> 
            <span class="stars">
                <?php echo str_repeat('★', $hotel['stars']) . str_repeat('☆', 5 - $hotel['stars']); ?>
            </span>
        </h1>
        <p class="subtitle">
          <i class="fa-solid fa-location-dot" style="color: #159B9B;"></i> <?php echo $hotel['location']; ?>
        </p>
      </div>
      <button class="btn-wishlist">
        <i class="fa-regular fa-heart"></i> Wishlist
      </button>
    </div>

    <div class="image-gallery">
      <div class="main-image">
        <img src="../<?php echo $hotel['main_image']; ?>" alt="<?php echo $hotel['name']; ?>" />
      </div>

      <div class="side-images">
        <img src="../<?php echo $hotel['image_2']; ?>" alt="<?php echo $hotel['name']; ?>" />
        <img src="../<?php echo $hotel['image_3']; ?>" alt="<?php echo $hotel['name']; ?>" />
      </div>
    </div>

    <div class="details-layout">
      <div class="left-content">
        <section class="about-section">
          <h2>About Property</h2>
          <p><?php echo nl2br($hotel['description']); ?></p>
        </section>

        <section class="amenities-section">
          <h2>Popular Amenities</h2>
          <ul class="amenities-list" style="list-style: none; padding: 0;">
            <?php 
            // 1. Get the hotel's saved amenities and turn them into an array
            $saved_amenities = explode(',', $hotel['amenities'] ?? '');
            
            // 2. Fetch the master list of amenities from the database
            $amenities_query = mysqli_query($connection, "SELECT * FROM amenities ORDER BY name ASC");
            
            $found_any = false; // A flag to check if they have ANY amenities selected

            // 3. Loop through all possible amenities
            while($am = mysqli_fetch_assoc($amenities_query)): 
                
                // 4. If the amenity name exists in the hotel's saved array, print it!
                if(in_array($am['name'], $saved_amenities)):
                    $found_any = true;
            ?>
                    <li style="margin-bottom: 12px; color: #4A5568; display: flex; align-items: center; gap: 10px;">
                        <i class="<?php echo $am['icon']; ?>" style="color: #159B9B; font-size: 18px; width: 25px; text-align: center;"></i> 
                        <span style="font-weight: 500;"><?php echo htmlspecialchars($am['name']); ?></span>
                    </li>
            <?php 
                endif;
            endwhile; 

            // 5. Fallback just in case the manager hasn't selected any amenities yet
            if(!$found_any):
            ?>
                <li style="color: #94a3b8; font-style: italic;">No specific amenities listed yet.</li>
            <?php endif; ?>
          </ul>
        </section>

        <section class="reviews-section">
          <div class="reviews-header-top">
            <h2>Guest Reviews</h2>
            <button class="btn-outline-small">Write a Review</button>
          </div>

          <div class="reviews-layout">
            <div class="reviews-summary">
              <div class="overall-score">
                <h1>4.8</h1>
                <div class="score-details">
                  <span class="score-text">Excellent</span>
                  <span class="review-count">Based on 124 reviews</span>
                </div>
              </div>

              <div class="category-ratings">
                <div class="category-item">
                  <span class="cat-label">Cleanliness</span>
                  <div class="progress-track">
                    <div class="progress-fill" style="width: 95%"></div>
                  </div>
                  <span class="cat-score">4.9</span>
                </div>
                <div class="category-item">
                  <span class="cat-label">Location</span>
                  <div class="progress-track">
                    <div class="progress-fill" style="width: 90%"></div>
                  </div>
                  <span class="cat-score">4.7</span>
                </div>
                <div class="category-item">
                  <span class="cat-label">Service</span>
                  <div class="progress-track">
                    <div class="progress-fill" style="width: 98%"></div>
                  </div>
                  <span class="cat-score">4.9</span>
                </div>
                <div class="category-item">
                  <span class="cat-label">Value</span>
                  <div class="progress-track">
                    <div class="progress-fill" style="width: 85%"></div>
                  </div>
                  <span class="cat-score">4.5</span>
                </div>
              </div>
            </div>

            <div class="reviews-list">
              <div class="review-card">
                <div class="reviewer-info">
                  <img
                    src="https://ui-avatars.com/api/?name=Sarah+Jenkins&background=random"
                    alt="Sarah J."
                    class="reviewer-avatar" />
                  <div>
                    <h4>Sarah Jenkins</h4>
                    <span class="review-date">October 12, 2025</span>
                  </div>
                </div>
                <div class="review-stars">★★★★★</div>
                <p class="review-text">
                  "Absolutely stunning property! The private beach access was
                  exactly what we needed, and the complimentary breakfast had
                  so many delicious options. The staff went above and beyond
                  to make our anniversary special."
                </p>
              </div>

              <div class="review-card">
                <div class="reviewer-info">
                  <img
                    src="https://ui-avatars.com/api/?name=Michael+Chen&background=random"
                    alt="Michael C."
                    class="reviewer-avatar" />
                  <div>
                    <h4>Michael Chen</h4>
                    <span class="review-date">September 28, 2025</span>
                  </div>
                </div>
                <div class="review-stars">★★★★☆</div>
                <p class="review-text">
                  "Great location and very clean rooms. The poolside bar had
                  excellent drinks. My only minor complaint is that the Wi-Fi
                  was a bit slow in our specific room, but otherwise a
                  fantastic stay."
                </p>
              </div>

              <button class="btn-view-all">View All 124 Reviews</button>
            </div>
          </div>
        </section>
      </div>

      <aside class="right-sidebar">
        
        <?php 
        // CHECK: Is the logged-in user the owner of this specific hotel?
        if(isset($_SESSION['user_id']) && $_SESSION['user_id'] == $hotel['owner_id']): 
        ?>
            <div class="booking-card" style="text-align: center; padding: 40px 25px;">
                <div style="width: 60px; height: 60px; background: #e0f2fe; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="fa-solid fa-user-tie" style="font-size: 24px; color: #159B9B;"></i>
                </div>
                <h3 style="color: #0B2545; font-size: 20px; margin-bottom: 10px;">Manager View</h3>
                <p style="color: #64748b; font-size: 14px; margin-bottom: 25px; line-height: 1.5;">
                    This is the public view of your property. Everything looks great!
                </p>
                <a href="admin_dashboard.php" style="display: block; background: #0B2545; color: white; padding: 14px; border-radius: 8px; text-decoration: none; font-weight: bold; transition: background 0.3s;">
                    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

        <?php else: ?>
            <div class="booking-card">

              <div class="input-group" style="margin-bottom: 15px;">
                <label for="room-selector" style="font-size: 13px; font-weight: 700; color: #4A5568; text-transform: uppercase;">Select Room Type</label>
                
                <select id="room-selector" class="room-dropdown">
                    <?php
                    $rooms_query = "SELECT * FROM rooms WHERE hotel_id = '$hotel_id' ORDER BY price ASC";
                    $rooms_result = mysqli_query($connection, $rooms_query);
                    
                    if(mysqli_num_rows($rooms_result) > 0):
                        while($room = mysqli_fetch_assoc($rooms_result)):
                    ?>
                      <option value="<?php echo $room['id']; ?>" 
                              data-price="<?php echo $room['price']; ?>" 
                              data-taxes="<?php echo $room['taxes']; ?>" 
                              data-capacity="<?php echo $room['capacity']; ?>">
                          <?php echo $room['room_name']; ?>
                      </option>
                    <?php 
                        endwhile;
                    else:
                    ?>
                      <option value="">No rooms available</option>
                    <?php endif; ?>
                </select>
              </div>

              <p class="capacity" id="room-capacity">Loading capacity...</p>

              <ul class="room-perks">
                <li><i class="fa-solid fa-mug-hot"></i> Free breakfast included</li>
                <li><i class="fa-solid fa-champagne-glasses"></i> Welcome drinks on arrival</li>
                <li><i class="fa-solid fa-utensils"></i> Meals Included</li>
                <li class="warning-text">• Non-Refundable</li>
              </ul>

              <div class="price-breakdown">
                <span class="label">Per Night:</span>
                <div class="price-main">
                  <h2 id="display-price">₹ --</h2>
                  <span class="taxes" id="display-taxes">+ ₹ -- taxes & fees</span>
                </div>
              </div>

              <?php 
                  if(isset($_SESSION['user_id'])) {
                      $book_url = "checkout.php?hotel_id=" . $hotel['id'];
                  } else {
                      $book_url = "login.php";
                  }
              ?>
              <a href="<?php echo $book_url; ?>" id="book-btn" class="btn-book" style="display:block; text-align:center; text-decoration: none;">BOOK THIS NOW</a>

            </div>
        <?php endif; ?>
      </aside>
    </div>
  </main>

  <footer class="footer">
    <div class="footer-bottom">
      <p>&copy; 2026 RoyTravels. All rights reserved.</p>
    </div>
  </footer>
  <script src="../javascript/global.js"></script>
  <script src="../javascript/hotel-details.js"></script>
</body>

</html>