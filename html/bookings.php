<?php 
session_start(); 
require_once('../config/db_connect.php'); 

// 1. THE BOUNCER: Must be logged in to see bookings
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = mysqli_real_escape_string($connection, $_SESSION['user_id']);
$today = date('Y-m-d'); // Get today's date to sort Upcoming vs Past

// 2. FETCH UPCOMING BOOKINGS (Check-out date is today or in the future)
// We use JOIN to grab the hotel name, image, and room name all at once!
$upcoming_query = "SELECT b.*, h.name as hotel_name, h.location, h.main_image, r.room_name 
                   FROM bookings b 
                   JOIN hotels h ON b.hotel_id = h.id 
                   JOIN rooms r ON b.room_id = r.id 
                   WHERE b.user_id = '$user_id' AND b.check_out >= '$today' 
                   ORDER BY b.check_in ASC";
$upcoming_result = mysqli_query($connection, $upcoming_query);

// 3. FETCH PAST BOOKINGS (Check-out date is in the past)
$past_query = "SELECT b.*, h.name as hotel_name, h.location, h.main_image, r.room_name 
               FROM bookings b 
               JOIN hotels h ON b.hotel_id = h.id 
               JOIN rooms r ON b.room_id = r.id 
               WHERE b.user_id = '$user_id' AND b.check_out < '$today' 
               ORDER BY b.check_out DESC";
$past_result = mysqli_query($connection, $past_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../css/bookings.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>
<body style="background-color: #f8fafc;">
    
    <nav class="navbar">
        <a href="../index.php" class="logo"><img src="../uploads/logo.png" alt="Roy Travels"></a>
        <div class="menu-toggle" id="mobile-menu">
            <i class="fa-solid fa-bars"></i>
        </div>
        <ul class="nav-links" id="nav-links">
            <li><a href="../index.php">Home</a></li>
            <li><a href="browse.php">Browse Hotels</a></li>
            <li><a href="bookings.php" class="active-link">My Bookings</a></li>
            <li style="color: #0B2545; font-weight: 700; display: flex;justify-content:center; align-items: center; gap: 8px;">
                <i class="fa-regular fa-circle-user" style="color: #159B9B; font-size: 20px;"></i>
                <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?> 
            </li>
            <li><a href="logout.php" class="btn-logout">Logout</a></li>
        </ul>
    </nav>

    <section class="bookings-dashboard" style="max-width: 1000px; margin: 40px auto; padding: 0 5%;">
        
        <?php if(isset($_GET['booking']) && $_GET['booking'] == 'success'): ?>
            <div style="background: #dcfce7; color: #16a34a; padding: 15px; border-radius: 8px; margin-bottom: 25px; border: 1px solid #bbf7d0; display: flex; align-items: center; gap: 10px; font-weight: 600;">
                <i class="fa-solid fa-circle-check"></i> Booking Confirmed! Your itinerary is below.
            </div>
        <?php endif; ?>

        <div class="dashboard-header" style="text-align: center; margin-bottom: 30px;">
            <h2 style="font-size: 32px; color: #0B2545;">My Bookings</h2>
            <p style="color: #64748b;">Manage Your Upcoming Trips and Past Stays</p>
        </div>

        <div class="tabs-container" style="display: flex; justify-content: center; gap: 15px; margin-bottom: 30px;">
            <button class="tab-btn active" onclick="switchTab('upcoming')" style="padding: 10px 20px; border: none; background: #159B9B; color: white; border-radius: 6px; cursor: pointer; font-weight: bold;">Upcoming Bookings</button>
            <button class="tab-btn" onclick="switchTab('past')" style="padding: 10px 20px; border: 1px solid #cbd5e1; background: white; color: #4A5568; border-radius: 6px; cursor: pointer; font-weight: bold;">Past Bookings</button>
        </div>

        <div id="upcoming-section" class="tab-content active-content">
            
            <?php if(mysqli_num_rows($upcoming_result) > 0): ?>
                <?php while($booking = mysqli_fetch_assoc($upcoming_result)): ?>
                    
                    <div class="booking-card" style="display: flex; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid #e2e8f0;">
                        <div class="booking-img" style="width: 250px; flex-shrink: 0;">
                            <img src="../<?php echo $booking['main_image']; ?>" alt="Hotel" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div class="booking-details" style="padding: 25px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between;">
                            
                            <div class="booking-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                                <div>
                                    <h3 style="font-size: 22px; color: #0B2545; margin-bottom: 5px;"><?php echo $booking['hotel_name']; ?></h3>
                                    <p class="location" style="color: #64748b; font-size: 14px;"><i class="fa-solid fa-location-dot" style="color: #159B9B;"></i> <?php echo $booking['location']; ?></p>
                                </div>
                                <span class="status-badge" style="background: #dcfce7; color: #16a34a; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700;">Confirmed</span>
                            </div>

                            <div class="booking-info-grid" style="display: flex; gap: 40px; margin-bottom: 20px; background: #f8fafc; padding: 15px; border-radius: 8px;">
                                <div class="info-item">
                                    <span style="display: block; font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Check-In</span>
                                    <span style="display: block; font-size: 15px; font-weight: 700; color: #0B2545;"><?php echo date('d M Y', strtotime($booking['check_in'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <span style="display: block; font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Check-Out</span>
                                    <span style="display: block; font-size: 15px; font-weight: 700; color: #0B2545;"><?php echo date('d M Y', strtotime($booking['check_out'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <span style="display: block; font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Room Type</span>
                                    <span style="display: block; font-size: 15px; font-weight: 700; color: #0B2545;"><?php echo $booking['room_name']; ?></span>
                                </div>
                            </div>

                            <div class="booking-footer" style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; padding-top: 15px;">
                                <div class="total-price" style="font-size: 15px; color: #4A5568;">
                                    Total Paid: <span style="font-weight: 800; color: #0B2545; font-size: 18px;">₹<?php echo number_format($booking['total_amount']); ?></span>
                                </div>
                                <div class="booking-actions" style="display: flex; gap: 10px;">
                                    <button style="padding: 8px 16px; border: 1px solid #cbd5e1; background: white; border-radius: 6px; cursor: pointer; font-weight: 600; color: #4A5568;">View Invoice</button>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 12px; border: 1px dashed #cbd5e1;">
                    <i class="fa-solid fa-suitcase-rolling" style="font-size: 40px; color: #cbd5e1; margin-bottom: 15px;"></i>
                    <h3 style="color: #0B2545;">No upcoming trips</h3>
                    <p style="color: #64748b; margin-bottom: 20px;">Time to pack your bags and plan your next adventure!</p>
                    <a href="browse.php" style="display: inline-block; padding: 10px 20px; background: #159B9B; color: white; text-decoration: none; border-radius: 6px; font-weight: bold;">Explore Hotels</a>
                </div>
            <?php endif; ?>

        </div>
        
        <div id="past-section" class="tab-content" style="display: none;">
            
            <?php if(mysqli_num_rows($past_result) > 0): ?>
                <?php while($booking = mysqli_fetch_assoc($past_result)): ?>
                    
                    <div class="booking-card" style="display: flex; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid #e2e8f0; opacity: 0.85;">
                        <div class="booking-img" style="width: 250px; flex-shrink: 0;">
                            <img src="../<?php echo $booking['main_image']; ?>" alt="Hotel" style="width: 100%; height: 100%; object-fit: cover; filter: grayscale(30%);">
                        </div>
                        <div class="booking-details" style="padding: 25px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between;">
                            
                            <div class="booking-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                                <div>
                                    <h3 style="font-size: 22px; color: #4A5568; margin-bottom: 5px;"><?php echo $booking['hotel_name']; ?></h3>
                                    <p class="location" style="color: #94a3b8; font-size: 14px;"><i class="fa-solid fa-location-dot"></i> <?php echo $booking['location']; ?></p>
                                </div>
                                <span class="status-badge" style="background: #f1f5f9; color: #64748b; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 700;">Completed</span>
                            </div>

                            <div class="booking-info-grid" style="display: flex; gap: 40px; margin-bottom: 20px;">
                                <div class="info-item">
                                    <span style="display: block; font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Dates Stayed</span>
                                    <span style="display: block; font-size: 15px; font-weight: 700; color: #4A5568;"><?php echo date('d M', strtotime($booking['check_in'])) . ' - ' . date('d M Y', strtotime($booking['check_out'])); ?></span>
                                </div>
                                <div class="info-item">
                                    <span style="display: block; font-size: 12px; color: #94a3b8; text-transform: uppercase; font-weight: 700; margin-bottom: 5px;">Room Type</span>
                                    <span style="display: block; font-size: 15px; font-weight: 700; color: #4A5568;"><?php echo $booking['room_name']; ?></span>
                                </div>
                            </div>

                            <div class="booking-footer" style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e2e8f0; padding-top: 15px;">
                                <div class="total-price" style="font-size: 15px; color: #64748b;">
                                    Total Paid: <span style="font-weight: 800; color: #4A5568; font-size: 18px;">₹<?php echo number_format($booking['total_amount']); ?></span>
                                </div>
                                <div class="booking-actions" style="display: flex; gap: 10px;">
                                    <a href="hotel-details.php?id=<?php echo $booking['hotel_id']; ?>" style="padding: 8px 16px; border: 1px solid #159B9B; color: #159B9B; background: white; border-radius: 6px; text-decoration: none; font-weight: 600;">Book Again</a>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #64748b;">
                    <p>You have no past bookings yet.</p>
                </div>
            <?php endif; ?>

        </div>
    </section>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 RoyTravels. All rights reserved.</p>
        </div>
    </footer>
    <script src="../javascript/bookings.js"></script>
    <script src="..//javascript/global.js"></script>
</body>
</html>