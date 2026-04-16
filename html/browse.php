<?php 
session_start(); 
require_once('../config/db_connect.php'); 

// Fetch Site Settings for the Slider Boundaries
$settings_query = mysqli_query($connection, "SELECT * FROM site_settings");
$site_settings = [];
if($settings_query) {
    while($row = mysqli_fetch_assoc($settings_query)) $site_settings[$row['setting_key']] = $row['setting_value'];
}
$global_min_price = isset($site_settings['filter_min_price']) ? $site_settings['filter_min_price'] : 1000;
$global_max_price = isset($site_settings['filter_max_price']) ? $site_settings['filter_max_price'] : 15000;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Hotels - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../css/browse.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" />
</head>
<body>

    <nav class="navbar">
        <a href="../index.php" class="logo"><img src="../uploads/logo.png" alt="Roy Travels"></a>
        <div class="menu-toggle" id="mobile-menu"><i class="fa-solid fa-bars"></i></div>
        <ul class="nav-links" id="nav-links">
            <li><a href="../index.php">Home</a></li>
            <li><a href="browse.php" class="active-link">Browse Hotels</a></li>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <li><a href="super_admin.php" style="color: #ef4444; font-weight: bold;">Master Panel</a></li>
            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
                <li><a href="admin_dashboard.php" style="color: #159B9B; font-weight: bold;">Partner Panel</a></li>
            <?php else: ?>
                <?php endif; ?>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="bookings.php">My Bookings</a></li>
                <li style="color: #0B2545; font-weight: 700; display: flex;justify-content:center; align-items: center; gap: 8px;">
                    <i class="fa-regular fa-circle-user" style="color: #159B9B; font-size: 20px;"></i>
                    <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?> 
                </li>
                <li><a href="logout.php" class="btn-logout">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php" class="btn-login">Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <main class="browse-layout"> 
        
        <form action="browse.php" method="GET" class="sidebar">
            <?php if(!empty($_GET['check_in'])): ?><input type="hidden" name="check_in" value="<?php echo htmlspecialchars($_GET['check_in']); ?>"><?php endif; ?>
            <?php if(!empty($_GET['check_out'])): ?><input type="hidden" name="check_out" value="<?php echo htmlspecialchars($_GET['check_out']); ?>"><?php endif; ?>
            <?php if(!empty($_GET['guests'])): ?><input type="hidden" name="guests" value="<?php echo htmlspecialchars($_GET['guests']); ?>"><?php endif; ?>
            
            <div class="filter-section">
                <div class="search-input-wrapper">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="text_search" placeholder="Text search" value="<?php echo isset($_GET['text_search']) ? htmlspecialchars($_GET['text_search']) : ''; ?>">
                </div>
            </div>

            <div class="filter-section">
                <h3 class="filter-title">Your Budget(Per Night)</h3>
                <?php 
                    $user_min = isset($_GET['min_price']) ? $_GET['min_price'] : $global_min_price;
                    $user_max = isset($_GET['max_price']) ? $_GET['max_price'] : $global_max_price;
                ?>
                <div class="range-slider">
                    <div class="slider-track" id="slider-track"></div>
                    <input type="range" min="<?php echo $global_min_price; ?>" max="<?php echo $global_max_price; ?>" value="<?php echo $user_min; ?>" id="slider-1" oninput="slideOne()">
                    <input type="range" min="<?php echo $global_min_price; ?>" max="<?php echo $global_max_price; ?>" value="<?php echo $user_max; ?>" id="slider-2" oninput="slideTwo()">
                </div>
                <div class="price-input-row">
                    <div class="price-field"><label>MIN</label><div class="price-box"><span class="currency">₹</span><input type="number" name="min_price" id="range1" value="<?php echo $user_min; ?>" oninput="setInputOne()"></div></div>
                    <div class="price-separator">-</div>
                    <div class="price-field"><label>MAX</label><div class="price-box"><span class="currency">₹</span><input type="number" name="max_price" id="range2" value="<?php echo $user_max; ?>" oninput="setInputTwo()"></div></div>
                </div>
            </div>

            <div class="filter-section">
                <h3 class="filter-title">Popular Amenities</h3>
                <div class="checkbox-group">
                    <?php 
                    $amenities_fetch = mysqli_query($connection, "SELECT * FROM amenities ORDER BY name ASC");
                    while($amenity = mysqli_fetch_assoc($amenities_fetch)): 
                        $is_checked = (isset($_GET['amenities']) && in_array($amenity['name'], $_GET['amenities'])) ? 'checked' : '';
                    ?>
                        <label class="custom-checkbox">
                            <input type="checkbox" name="amenities[]" value="<?php echo htmlspecialchars($amenity['name']); ?>" <?php echo $is_checked; ?>>
                            <span class="checkmark"></span>
                            <i class="<?php echo $amenity['icon']; ?>" style="width:25px; color:#159B9B; text-align:center;"></i> 
                            <?php echo htmlspecialchars($amenity['name']); ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="filter-section">
                <h3 class="filter-title">Property Type</h3>
                <div class="checkbox-group">
                    <?php 
                    $pt_fetch = mysqli_query($connection, "SELECT * FROM property_types ORDER BY name ASC");
                    while($pt = mysqli_fetch_assoc($pt_fetch)): 
                        $pt_value = strtolower(str_replace(' ', '_', $pt['name']));
                        $is_checked = (isset($_GET['property_type']) && in_array($pt_value, $_GET['property_type'])) ? 'checked' : '';
                    ?>
                        <label class="custom-checkbox">
                            <input type="checkbox" name="property_type[]" value="<?php echo htmlspecialchars($pt_value); ?>" <?php echo $is_checked; ?>>
                            <span class="checkmark"></span>
                            <?php echo htmlspecialchars($pt['name']); ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <button type="submit" class="btn-book" style="width: 100%; margin-top: 10px;">Apply Filters</button>
        </form>

        <section class="main-content">
            <div class="content-header">
                <div>
                    <h2>Explore Properties</h2>
                    <p>Find your perfect stay from our curated list.</p>
                </div>
            </div>

            <div class="hotel-grid">
                <?php
                $query = "SELECT * FROM hotels WHERE 1=1";
                
                $search_text = "";
                if(isset($_GET['text_search']) && !empty(trim($_GET['text_search']))) {
                    $search_text = trim($_GET['text_search']);
                } elseif (isset($_GET['location']) && !empty(trim($_GET['location']))) {
                    $search_text = trim($_GET['location']);
                }
                if($search_text !== "") {
                    $safe_search = mysqli_real_escape_string($connection, $search_text);
                    $query .= " AND (name LIKE '%$safe_search%' OR location LIKE '%$safe_search%')";
                }

                if(!empty($_GET['check_in']) && !empty($_GET['check_out'])) {
                    $ci = mysqli_real_escape_string($connection, $_GET['check_in']);
                    $co = mysqli_real_escape_string($connection, $_GET['check_out']);
                    $query .= " AND id IN (SELECT hotel_id FROM rooms WHERE id NOT IN (SELECT room_id FROM bookings WHERE check_in < '$co' AND check_out > '$ci'))";
                }

                if(isset($_GET['property_type']) && is_array($_GET['property_type'])) {
                    $selected_types = [];
                    foreach($_GET['property_type'] as $type) $selected_types[] = "'" . mysqli_real_escape_string($connection, $type) . "'";
                    $query .= " AND property_type IN (" . implode(",", $selected_types) . ")";
                }

                if(isset($_GET['amenities']) && is_array($_GET['amenities'])) {
                    foreach($_GET['amenities'] as $amenity) {
                        $safe_amenity = mysqli_real_escape_string($connection, $amenity);
                        $query .= " AND amenities LIKE '%$safe_amenity%'";
                    }
                }

                if(isset($_GET['min_price']) && isset($_GET['max_price'])) {
                    $min_price = (int)$_GET['min_price'];
                    $max_price = (int)$_GET['max_price'];
                    $query .= " AND price BETWEEN $min_price AND $max_price";
                }

                $query .= " ORDER BY id DESC";
                $result = mysqli_query($connection, $query);

                if(mysqli_num_rows($result) > 0): 
                    while($hotel = mysqli_fetch_assoc($result)): 
                        
                        // --- NEW: Fetch the cheapest room ID for the Quick Book button ---
                        $hotel_id = $hotel['id'];
                        $room_query = mysqli_query($connection, "SELECT id FROM rooms WHERE hotel_id = '$hotel_id' ORDER BY price ASC LIMIT 1");
                        $room_data = mysqli_fetch_assoc($room_query);
                        $room_id = $room_data ? $room_data['id'] : 0;

                        // URLs
                        if (isset($_SESSION['user_id'])) {
                            $details_url = "hotel-details.php?id=" . $hotel_id;
                            $checkout_url = "checkout.php?hotel_id=" . $hotel_id . "&room_id=" . $room_id;
                        } else {
                            $details_url = "login.php";
                            $checkout_url = "login.php";
                        }
                ?>
                        <div class="hotel-card" style="position: relative;">
                            
                            <a href="<?php echo $details_url; ?>" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 1;"></a>

                            <div class="card-image">
                                <img src="../<?php echo $hotel['main_image']; ?>" alt="<?php echo $hotel['name']; ?>" />
                                <div class="price-tag">₹<?php echo number_format($hotel['price']); ?> / night</div>
                            </div>
                            
                            <div class="card-content">    
                                <h3><?php echo $hotel['name']; ?></h3>
                                <p style="margin-bottom: 5px;"><i class="fa-solid fa-location-dot" style="color: #159B9B;"></i> <?php echo $hotel['location']; ?></p>
                                <div class="rating"><?php echo str_repeat('★', $hotel['stars']) . str_repeat('☆', 5 - $hotel['stars']); ?></div>
                                <p><?php echo substr($hotel['description'], 0, 90); ?>...</p>
                                
                                <a href="<?php echo $checkout_url; ?>" class="btn-book" style="position: relative; z-index: 10; display:block; text-align:center; text-decoration:none;">Quick Book</a>
                            </div>
                        </div>
                <?php 
                    endwhile; 
                else: 
                ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                        <h3>No properties found</h3>
                        <p>Try adjusting your filters or searching for a different location.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-bottom"><p>&copy; 2026 RoyTravels. All rights reserved.</p></div>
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
    <script src="../javascript/global.js"></script>
    <script src="../javascript/browse.js"></script>
</body>
</html>