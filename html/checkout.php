<?php 
session_start(); 
require_once('../config/db_connect.php'); 

// 1. THE BOUNCER
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. CHECK URL DATA
if(!isset($_GET['hotel_id']) || !isset($_GET['room_id'])) {
    header("Location: browse.php");
    exit();
}

$hotel_id = mysqli_real_escape_string($connection, $_GET['hotel_id']);
$room_id = mysqli_real_escape_string($connection, $_GET['room_id']);

// 3. FETCH HOTEL DATA
$hotel_query = "SELECT * FROM hotels WHERE id = '$hotel_id'";
$hotel_result = mysqli_query($connection, $hotel_query);
if(mysqli_num_rows($hotel_result) == 0) {
    header("Location: browse.php"); 
    exit();
}
$hotel = mysqli_fetch_assoc($hotel_result);

// 4. FETCH ROOM DATA
$room_query = "SELECT * FROM rooms WHERE id = '$room_id' AND hotel_id = '$hotel_id'";
$room_result = mysqli_query($connection, $room_query);
if(mysqli_num_rows($room_result) == 0) {
    header("Location: browse.php"); 
    exit();
}
$room = mysqli_fetch_assoc($room_result);

// Set base prices for JS to read later
$base_price = $room['price'];
$base_taxes = $room['taxes'];
$total_price = $base_price + $base_taxes;

// Get today's date so users can't book in the past!
$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../css/checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>
<body style="background-color: #f8fafc;">

    <nav class="navbar checkout-nav">
        <a href="../index.php" class="logo"><img src="../uploads/logo.png" alt="Roy Travels"></a>
        <div class="menu-toggle" id="mobile-menu">
            <i class="fa-solid fa-bars"></i>
        </div>
        <ul class="nav-links" id="nav-links">
            <li><a href="../index.php">Home</a></li>
            <li><a href="browse.php">Browse Hotels</a></li>
            <li><a href="bookings.php">My Bookings</a></li>
            <li style="color: #0B2545; font-weight: 700; display: flex;justify-content:center; align-items: center; gap: 8px;">
                <i class="fa-regular fa-circle-user" style="color: #159B9B; font-size: 20px;"></i>
                <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?> 
            </li>
            <li><a href="logout.php" class="btn-logout">Logout</a></li>
        </ul>
    </nav>

    <main class="checkout-container">
        
        <section class="checkout-section">
            
            <div class="section-header">
                <div class="step-number">1</div>
                <h2>Complete Your Booking</h2>
            </div>
            <p style="color: #64748b; margin-bottom: 30px;">Almost there! Please enter your details below.</p>

            <form action="process_booking.php" method="POST" id="checkout-form" data-base-price="<?php echo $base_price; ?>" data-base-taxes="<?php echo $base_taxes; ?>">
                
                <input type="hidden" name="hotel_id" value="<?php echo $hotel['id']; ?>">
                <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                <input type="hidden" name="total_amount" id="hidden_total" value="<?php echo $total_price; ?>">

                <h3 style="font-size: 18px; color: #0B2545; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 20px;">Guest Information</h3>
                
                <div class="form-row">
                    <div class="input-group">
                        <label>Full Name</label>
                        <input type="text" name="guest_name" value="<?php echo $_SESSION['full_name']; ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" placeholder="+91 XXXXX XXXXX" required>
                    </div>
                </div>

                <h3 style="font-size: 18px; color: #0B2545; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 20px;">Trip Dates</h3>
                
                <div class="form-row" style="margin-bottom: 40px;">
                    <div class="input-group">
                        <label>Check-in</label>
                        <input type="date" name="check_in" id="check_in" min="<?php echo $today; ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Check-out</label>
                        <input type="date" name="check_out" id="check_out" min="<?php echo $today; ?>" required>
                    </div>
                </div>

                <button type="submit" id="submit-btn" class="btn-confirm-pay">
                    Confirm & Pay ₹<?php echo number_format($total_price); ?>
                </button>
                <p class="terms-text">
                    <i class="fa-solid fa-lock"></i> Safe and secure encrypted payment.
                </p>

            </form>
        </section>

        <aside class="checkout-sidebar">
            <div class="summary-card">
                
                <div class="hotel-mini-card">
                    <img src="../<?php echo $hotel['main_image']; ?>" alt="Hotel">
                    <div class="hotel-mini-info">
                        <h3><?php echo $hotel['name']; ?></h3>
                        <p><i class="fa-solid fa-location-dot"></i> <?php echo $hotel['location']; ?></p>
                        <div class="rating">
                            <?php echo str_repeat('★', $hotel['stars']) . str_repeat('☆', 5 - $hotel['stars']); ?>
                        </div>
                    </div>
                </div>

                <div class="room-summary">
                    <div class="room-name"><?php echo $room['room_name']; ?></div>
                    <div class="guests"><i class="fa-solid fa-user-group"></i> <?php echo $room['capacity']; ?></div>
                </div>

                <h2 id="summary-title" style="margin-top: 20px;">Price Breakdown (1 Night)</h2>
                
                <div class="price-breakdown-list">
                    <div class="price-row">
                        <span>Room Price</span>
                        <span id="summary-room-price">₹<?php echo number_format($room['price']); ?></span>
                    </div>
                    <div class="price-row">
                        <span>Taxes & Fees</span>
                        <span id="summary-taxes">₹<?php echo number_format($room['taxes']); ?></span>
                    </div>
                    <hr>
                    <div class="price-row total">
                        <span>Total</span>
                        <span id="summary-total">₹<?php echo number_format($total_price); ?></span>
                    </div>
                </div>

            </div>
        </aside>

    </main>

    <div id="success-modal" class="success-modal">
        <div class="modal-content">
            <i class="fa-solid fa-circle-check success-icon"></i>
            <h2>Booking Confirmed!</h2>
            <p>Your stay has been successfully booked. An email confirmation has been sent.</p>
            <button onclick="window.location.href='bookings.php'" class="btn-view-bookings">View My Bookings</button>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 RoyTravels. All rights reserved.</p>
        </div>
    </footer>

    <script src="../javascript/checkout.js"></script>
    <script src="..//javascript/global.js"></script>
</body>
</html>