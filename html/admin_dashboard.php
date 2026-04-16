<?php
session_start();
require_once('../config/db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = mysqli_real_escape_string($connection, $_SESSION['user_id']);
$user_query = "SELECT role, managed_hotel_id FROM users WHERE id = '$user_id'";
$user_result = mysqli_query($connection, $user_query);
$user_data = mysqli_fetch_assoc($user_result);

if ($user_data['role'] !== 'manager' || empty($user_data['managed_hotel_id'])) {
    header("Location: ../index.php");
    exit();
}

$hotel_id = $user_data['managed_hotel_id'];
$success_msg = "";

// --- DELETE ROOM PROCESS ---
if (isset($_GET['delete_room'])) {
    $del_id = mysqli_real_escape_string($connection, $_GET['delete_room']);
    mysqli_query($connection, "DELETE FROM rooms WHERE id = '$del_id' AND hotel_id = '$hotel_id'");
    header("Location: admin_dashboard.php?tab=rooms&msg=room_deleted");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    // --- ADD NEW ROOM PROCESS ---
    if ($_POST['action'] == 'add_room') {
        $r_name = mysqli_real_escape_string($connection, $_POST['room_name']);
        $r_price = mysqli_real_escape_string($connection, $_POST['price']);
        $r_taxes = mysqli_real_escape_string($connection, $_POST['taxes']);
        $r_cap = mysqli_real_escape_string($connection, $_POST['capacity']);
        $insert_room = "INSERT INTO rooms (hotel_id, room_name, price, taxes, capacity) VALUES ('$hotel_id', '$r_name', '$r_price', '$r_taxes', '$r_cap')";
        mysqli_query($connection, $insert_room);
        header("Location: admin_dashboard.php?tab=rooms&msg=room_added");
        exit();
    }

    // --- UPDATE ENTIRE HOTEL PROCESS ---
    if ($_POST['action'] == 'update_hotel') {
        $new_name = mysqli_real_escape_string($connection, $_POST['hotel_name']);
        $new_location = mysqli_real_escape_string($connection, $_POST['location']);
        $new_description = mysqli_real_escape_string($connection, $_POST['description']);
        $new_stars = mysqli_real_escape_string($connection, $_POST['stars']);
        $new_price = mysqli_real_escape_string($connection, $_POST['base_price']);
        $new_type = mysqli_real_escape_string($connection, $_POST['property_type']);
        
        // Safely turn the checked amenities boxes into a comma-separated string
        $amenities_array = isset($_POST['amenities']) ? $_POST['amenities'] : [];
        $new_amenities = mysqli_real_escape_string($connection, implode(',', $amenities_array));

        // Handle Image Uploads
        $image_sql_part = "";
        $target_dir = "../uploads/";
        $images_to_check = ['main_image', 'image_2', 'image_3'];

        foreach ($images_to_check as $img_name) {
            if (isset($_FILES[$img_name]) && $_FILES[$img_name]['error'] == 0) {
                $ext = pathinfo($_FILES[$img_name]["name"], PATHINFO_EXTENSION);
                $new_filename = "hotel_" . $hotel_id . "_" . $img_name . "_" . time() . "." . $ext;
                if (move_uploaded_file($_FILES[$img_name]["tmp_name"], $target_dir . $new_filename)) {
                    $image_sql_part .= ", $img_name = 'uploads/$new_filename'";
                }
            }
        }

        // The Master Update Query
        $update_query = "UPDATE hotels SET 
                            name='$new_name', 
                            location='$new_location', 
                            description='$new_description', 
                            stars='$new_stars', 
                            price='$new_price', 
                            amenities='$new_amenities',
                            property_type='$new_type'
                            $image_sql_part 
                         WHERE id='$hotel_id'";
                         
        if(mysqli_query($connection, $update_query)) {
            $success_msg = "Property updated successfully!";
        } else {
            $success_msg = "Database Error: " . mysqli_error($connection);
        }
    }
}

// Fetch Hotel Data for the form
$hotel_query = mysqli_query($connection, "SELECT * FROM hotels WHERE id = '$hotel_id'");
$hotel = mysqli_fetch_assoc($hotel_query);
if (!$hotel) exit("Hotel not found for this account.");

// Create an array of currently saved amenities to check the boxes
$current_amenities = explode(',', $hotel['amenities'] ?? '');

$rooms_query = mysqli_query($connection, "SELECT * FROM rooms WHERE hotel_id = '$hotel_id' ORDER BY price ASC");
$bookings_query = mysqli_query($connection, "SELECT * FROM bookings WHERE hotel_id = '$hotel_id' ORDER BY check_in DESC");

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'room_added') $success_msg = "New room added successfully!";
    if ($_GET['msg'] == 'room_deleted') $success_msg = "Room deleted successfully!";
}
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'property';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Dashboard - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../css/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>
<body style="background-color: #f8fafc;">

    <nav class="navbar" style="background: #0B2545; border-bottom: 4px solid #159B9B;">
        <a href="#" class="logo" style="color: white; text-decoration: none; font-weight: bold; font-size: 24px;">RoyTravels <span style="color: #159B9B;">Partner</span></a>
        <ul class="nav-links">
            <li><a href="hotel-details.php?id=<?php echo $hotel['id']; ?>" style="color: white !important;"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Public Page</a></li>
            <li style="color: white; font-weight: 700;"><i class="fa-regular fa-circle-user" style="color: #159B9B;"></i> <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?></li>
            <li><a href="logout.php" class="btn-logout" style="background: #ef4444; color: white;">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-wrapper">
        <div class="dashboard-header">
            <div>
                <h1><?php echo htmlspecialchars($hotel['name']); ?></h1>
                <p style="color: #64748b;">Manage your property, rooms, and guests.</p>
            </div>
        </div>

        <?php if ($success_msg != ""): ?>
            <div style="background: #dcfce7; color: #16a34a; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold;"><i class="fa-solid fa-circle-check"></i> <?php echo $success_msg; ?></div>
        <?php endif; ?>

        <div class="tab-nav">
            <button class="tab-btn <?php echo $active_tab == 'property' ? 'active' : ''; ?>" onclick="openTab('property')"><i class="fa-solid fa-building"></i> Property Details</button>
            <button class="tab-btn <?php echo $active_tab == 'rooms' ? 'active' : ''; ?>" onclick="openTab('rooms')"><i class="fa-solid fa-bed"></i> Manage Rooms</button>
            <button class="tab-btn <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>" onclick="openTab('bookings')"><i class="fa-solid fa-clipboard-list"></i> Guest Bookings</button>
        </div>

        <div id="property" class="tab-content <?php echo $active_tab == 'property' ? 'active' : ''; ?>">
            <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_hotel">
                <div class="form-grid">
                    <div class="form-group"><label>Property Name</label><input type="text" name="hotel_name" value="<?php echo htmlspecialchars($hotel['name']); ?>" required></div>
                    <div class="form-group"><label>Location</label><input type="text" name="location" value="<?php echo htmlspecialchars($hotel['location']); ?>" required></div>
                    
                    <div class="form-group">
                        <label>Star Rating</label>
                        <select name="stars">
                            <option value="2" <?php if ($hotel['stars'] == 2) echo 'selected'; ?>>2 Stars</option>
                            <option value="3" <?php if ($hotel['stars'] == 3) echo 'selected'; ?>>3 Stars</option>
                            <option value="4" <?php if ($hotel['stars'] == 4) echo 'selected'; ?>>4 Stars</option>
                            <option value="5" <?php if ($hotel['stars'] == 5) echo 'selected'; ?>>5 Stars</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Property Type</label>
                        <select name="property_type" required>
                            <option value="">Select Type...</option>
                            <?php 
                            $pt_fetch = mysqli_query($connection, "SELECT * FROM property_types ORDER BY name ASC");
                            while($pt = mysqli_fetch_assoc($pt_fetch)): 
                                $pt_value = strtolower(str_replace(' ', '_', $pt['name']));
                                $is_selected = (isset($hotel['property_type']) && $hotel['property_type'] == $pt_value) ? 'selected' : '';
                            ?>
                                <option value="<?php echo htmlspecialchars($pt_value); ?>" <?php echo $is_selected; ?>>
                                    <?php echo htmlspecialchars($pt['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group"><label>Display Price (Starting From ₹)</label><input type="number" name="base_price" value="<?php echo $hotel['price']; ?>" required></div>
                    
                    <div class="form-group full-width">
                        <label>Available Amenities</label>
                        <div class="checkbox-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #cbd5e1;">
                            <?php 
                            $amenities_fetch = mysqli_query($connection, "SELECT * FROM amenities ORDER BY name ASC");
                            while($amenity = mysqli_fetch_assoc($amenities_fetch)): 
                                $is_checked = in_array($amenity['name'], $current_amenities) ? 'checked' : '';
                            ?>
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="amenities[]" value="<?php echo htmlspecialchars($amenity['name']); ?>" <?php echo $is_checked; ?> style="width: 18px; height: 18px; cursor: pointer;"> 
                                    <i class="<?php echo $amenity['icon']; ?>" style="color:#159B9B; width: 20px; text-align: center;"></i> 
                                    <?php echo htmlspecialchars($amenity['name']); ?>
                                </label>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <div class="form-group full-width"><label>Main Image</label><input type="file" name="main_image" accept="image/*"></div>
                    <div class="form-group"><label>Gallery Image 2</label><input type="file" name="image_2" accept="image/*"></div>
                    <div class="form-group"><label>Gallery Image 3</label><input type="file" name="image_3" accept="image/*"></div>
                    <div class="form-group full-width"><label>Description</label><textarea name="description" rows="5" required><?php echo htmlspecialchars($hotel['description']); ?></textarea></div>
                </div>
                <button type="submit" class="btn-primary" style="width: 100%; padding: 15px; font-size: 16px; background: #159B9B; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">Save Property Changes</button>
            </form>
        </div>

        <div id="rooms" class="tab-content <?php echo $active_tab == 'rooms' ? 'active' : ''; ?>">
            <h3 style="margin-bottom: 15px; color: #0B2545;">Add New Room Type</h3>
            <form action="admin_dashboard.php" method="POST" style="background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 40px;">
                <input type="hidden" name="action" value="add_room">
                <div class="form-grid" style="align-items: end;">
                    <div class="form-group" style="margin: 0;"><label>Room Name</label><input type="text" name="room_name" placeholder="e.g. Honeymoon Suite" required></div>
                    <div class="form-group" style="margin: 0;"><label>Base Price (₹)</label><input type="number" name="price" required></div>
                    <div class="form-group" style="margin: 0;"><label>Taxes & Fees (₹)</label><input type="number" name="taxes" required></div>
                    <div class="form-group" style="margin: 0;"><label>Capacity</label><input type="text" name="capacity" placeholder="e.g. Fits 2 Adults" required></div>
                    <button type="submit" style="background: #159B9B; color: white; border: none; padding: 12px; border-radius: 6px; font-weight: bold; cursor: pointer;">Add Room</button>
                </div>
            </form>
            <h3 style="margin-bottom: 15px; color: #0B2545;">Current Rooms</h3>
            <table class="admin-table" style="width: 100%; border-collapse: collapse;">
                <tr style="background: #f1f5f9; text-align: left;">
                    <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Room Type</th>
                    <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Capacity</th>
                    <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Price</th>
                    <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Taxes</th>
                    <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Action</th>
                </tr>
                <?php while ($r = mysqli_fetch_assoc($rooms_query)): ?>
                    <tr>
                        <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><strong><?php echo $r['room_name']; ?></strong></td>
                        <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><?php echo $r['capacity']; ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;">₹<?php echo number_format($r['price']); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;">₹<?php echo number_format($r['taxes']); ?></td>
                        <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><a href="admin_dashboard.php?delete_room=<?php echo $r['id']; ?>" style="color: #ef4444; font-weight: bold; text-decoration: none;" onclick="return confirm('Delete this room?');">Delete</a></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div id="bookings" class="tab-content <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>">
            <h3 style="margin-bottom: 15px; color: #0B2545;">Recent Reservations</h3>
            <?php if (mysqli_num_rows($bookings_query) > 0): ?>
                <table class="admin-table" style="width: 100%; border-collapse: collapse;">
                    <tr style="background: #f1f5f9; text-align: left;">
                        <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Guest Name</th>
                        <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Contact</th>
                        <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Check-in</th>
                        <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Check-out</th>
                        <th style="padding: 12px; border-bottom: 2px solid #cbd5e1;">Total Paid</th>
                    </tr>
                    <?php while ($b = mysqli_fetch_assoc($bookings_query)): ?>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><strong><?php echo htmlspecialchars($b['guest_name']); ?></strong></td>
                            <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><?php echo htmlspecialchars($b['phone']); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><?php echo date('d M Y', strtotime($b['check_in'])); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><?php echo date('d M Y', strtotime($b['check_out'])); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #e2e8f0;"><strong>₹<?php echo number_format($b['total_amount']); ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                </table>
            <?php else: ?>
                <p style="color: #64748b; padding: 20px 0;">No bookings have been made for your property yet.</p>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function openTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
            window.history.replaceState(null, null, "?tab=" + tabName);
        }
    </script>
</body>
</html>