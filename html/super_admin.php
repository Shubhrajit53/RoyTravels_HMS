<?php
session_start();
require_once('../config/db_connect.php');

if (!isset($_SESSION['user_id']) || $_SESSION['admin']) {
    header("Location: ../html/login.php");
    exit();
}

$success_msg = "";
$error_msg = "";

// --- PROCESS: DELETE ENTIRE HOTEL (Safe Cleanup) ---
if (isset($_GET['delete_hotel'])) {
    $del_id = mysqli_real_escape_string($connection, $_GET['delete_hotel']);
    
    // 1. Unlink the manager so their account doesn't break
    $get_owner = mysqli_query($connection, "SELECT owner_id FROM hotels WHERE id = '$del_id'");
    if($owner_row = mysqli_fetch_assoc($get_owner)) {
        $owner_id = $owner_row['owner_id'];
        mysqli_query($connection, "UPDATE users SET managed_hotel_id = NULL WHERE id = '$owner_id'");
    }
    
    // 2. Remove from Featured Hotels
    mysqli_query($connection, "DELETE FROM featured_hotels WHERE hotel_id = '$del_id'");
    
    // 3. Delete all Rooms attached to this hotel
    mysqli_query($connection, "DELETE FROM rooms WHERE hotel_id = '$del_id'");
    
    // 4. Delete all Bookings attached to this hotel
    mysqli_query($connection, "DELETE FROM bookings WHERE hotel_id = '$del_id'");

    // 5. Finally, Delete the Hotel itself
    mysqli_query($connection, "DELETE FROM hotels WHERE id = '$del_id'");
    
    header("Location: super_admin.php?tab=overview&msg=hotel_deleted");
    exit();
}

// --- PROCESS: ADD AMENITY ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_amenity') {
    $am_name = mysqli_real_escape_string($connection, $_POST['amenity_name']);
    $am_icon = mysqli_real_escape_string($connection, $_POST['amenity_icon']);
    mysqli_query($connection, "INSERT INTO amenities (name, icon) VALUES ('$am_name', '$am_icon')");
    $success_msg = "New amenity added!";
}

// --- PROCESS: DELETE AMENITY ---
if (isset($_GET['delete_amenity'])) {
    $del_id = mysqli_real_escape_string($connection, $_GET['delete_amenity']);
    mysqli_query($connection, "DELETE FROM amenities WHERE id = '$del_id'");
    header("Location: super_admin.php?tab=cms&msg=amenity_deleted");
    exit();
}

// --- PROCESS: ADD PROPERTY TYPE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_property_type') {
    $pt_name = mysqli_real_escape_string($connection, $_POST['pt_name']);
    mysqli_query($connection, "INSERT INTO property_types (name) VALUES ('$pt_name')");
    $success_msg = "New property type added!";
}

// --- PROCESS: DELETE PROPERTY TYPE ---
if (isset($_GET['delete_pt'])) {
    $del_id = mysqli_real_escape_string($connection, $_GET['delete_pt']);
    mysqli_query($connection, "DELETE FROM property_types WHERE id = '$del_id'");
    header("Location: super_admin.php?tab=cms&msg=pt_deleted");
    exit();
}

// --- PROCESS: CMS UPDATES (Text, Background Image, Min/Max Prices) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_cms') {
    if (isset($_POST['settings'])) {
        foreach ($_POST['settings'] as $key => $value) {
            $safe_val = mysqli_real_escape_string($connection, $value);
            mysqli_query($connection, "INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key', '$safe_val') ON DUPLICATE KEY UPDATE setting_value = '$safe_val'");
        }
    }
    if (isset($_FILES['hero_bg_image']) && $_FILES['hero_bg_image']['error'] == 0) {
        $ext = pathinfo($_FILES['hero_bg_image']['name'], PATHINFO_EXTENSION);
        $new_filename = "hero_bg_" . time() . "." . $ext;
        $target_path = "../uploads/" . $new_filename;
        if (move_uploaded_file($_FILES['hero_bg_image']['tmp_name'], $target_path)) {
            $db_path = "uploads/" . $new_filename;
            mysqli_query($connection, "INSERT INTO site_settings (setting_key, setting_value) VALUES ('hero_bg_image', '$db_path') ON DUPLICATE KEY UPDATE setting_value = '$db_path'");
        }
    }
    $success_msg = "Website content updated successfully!";
}

// --- PROCESS: REMOVE FEATURED HOTEL ---
if (isset($_GET['msg']) && $_GET['msg'] == 'removed') $success_msg = "Hotel removed from the homepage featured list.";
if (isset($_GET['msg']) && $_GET['msg'] == 'amenity_deleted') $success_msg = "Amenity successfully deleted.";
if (isset($_GET['msg']) && $_GET['msg'] == 'pt_deleted') $success_msg = "Property Type successfully deleted.";
if (isset($_GET['msg']) && $_GET['msg'] == 'hotel_deleted') $success_msg = "Hotel and all its data have been permanently deleted.";

if (isset($_GET['remove_featured'])) {
    $f_id = mysqli_real_escape_string($connection, $_GET['remove_featured']);
    mysqli_query($connection, "DELETE FROM featured_hotels WHERE id = '$f_id'");
    header("Location: super_admin.php?tab=featured&msg=removed");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    // --- PROCESS: ADD FEATURED HOTEL ---
    if ($_POST['action'] == 'add_featured') {
        $hotel_id = mysqli_real_escape_string($connection, $_POST['hotel_id']);
        $order = mysqli_real_escape_string($connection, $_POST['display_order']);
        $check = mysqli_query($connection, "SELECT * FROM featured_hotels WHERE hotel_id = '$hotel_id'");
        if(mysqli_num_rows($check) == 0) {
            mysqli_query($connection, "INSERT INTO featured_hotels (hotel_id, display_order) VALUES ('$hotel_id', '$order')");
            $success_msg = "Hotel successfully added to the homepage!";
        } else {
            $error_msg = "This hotel is already featured.";
        }
    }

    // --- PROCESS: CREATE PARTNER ---
    if ($_POST['action'] == 'create_partner') {
        $manager_name = mysqli_real_escape_string($connection, $_POST['manager_name']);
        $email = mysqli_real_escape_string($connection, $_POST['email']);
        $password = $_POST['temp_password'];
        $hotel_name = mysqli_real_escape_string($connection, $_POST['hotel_name']);
        
        $check_email = mysqli_query($connection, "SELECT id FROM users WHERE email = '$email'");
        if(mysqli_num_rows($check_email) > 0) {
            $error_msg = "A user with that email already exists!";
        } else {
            $hashed_pw = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($connection, "INSERT INTO users (full_name, email, password, role) VALUES ('$manager_name', '$email', '$hashed_pw', 'manager')");
            $new_manager_id = mysqli_insert_id($connection);
            mysqli_query($connection, "INSERT INTO hotels (owner_id, name, location, description, price) VALUES ('$new_manager_id', '$hotel_name', 'Update Location', 'Please update your property description.', 0)");
            $new_hotel_id = mysqli_insert_id($connection);
            mysqli_query($connection, "UPDATE users SET managed_hotel_id = '$new_hotel_id' WHERE id = '$new_manager_id'");
            $success_msg = "Successfully created partner account for '$hotel_name'!";
        }
    }
}

// --- FETCH DASHBOARD DATA ---
$settings_query = mysqli_query($connection, "SELECT * FROM site_settings");
$site_settings = [];
if($settings_query) {
    while($row = mysqli_fetch_assoc($settings_query)) $site_settings[$row['setting_key']] = $row['setting_value'];
}
$amenities_list = mysqli_query($connection, "SELECT * FROM amenities ORDER BY id DESC");
$property_types_list = mysqli_query($connection, "SELECT * FROM property_types ORDER BY id DESC");
$total_users = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as count FROM users WHERE role = 'guest'"))['count'];
$total_hotels = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as count FROM hotels"))['count'];
$total_bookings = mysqli_fetch_assoc(mysqli_query($connection, "SELECT COUNT(*) as count FROM bookings"))['count'];
$all_hotels = mysqli_query($connection, "SELECT h.*, u.email as manager_email FROM hotels h JOIN users u ON h.owner_id = u.id ORDER BY h.id DESC");
$all_bookings = mysqli_query($connection, "SELECT b.*, h.name as hotel_name FROM bookings b JOIN hotels h ON b.hotel_id = h.id ORDER BY b.check_in DESC LIMIT 50");
$featured_query = mysqli_query($connection, "SELECT f.id as featured_id, f.display_order, h.name, h.location FROM featured_hotels f JOIN hotels h ON f.hotel_id = h.id ORDER BY f.display_order ASC");
$non_featured_hotels = mysqli_query($connection, "SELECT id, name FROM hotels WHERE id NOT IN (SELECT hotel_id FROM featured_hotels) ORDER BY name ASC");
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'overview';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <link rel="stylesheet" href="../css/super_admin.css">
</head>
<body style="background-color: #f8fafc;">

    <nav class="navbar" style="background: #0B2545; border-bottom: 4px solid #ef4444;">
        <a href="../index.php" class="logo" style="color: white; text-decoration: none; font-weight: bold; font-size: 24px;">RoyTravels <span style="color: #ef4444;">Master</span></a>
        <div class="menu-toggle" id="mobile-menu">
            <i class="fa-solid fa-bars" style="color: white;"></i>
        </div>
        <ul class="nav-links" id="nav-links">
            <li>
                <a href="../index.php" style="color: #ef4444; font-weight: bold; text-decoration: none; display: flex;justify-content:center; align-items: center; gap: 8px; padding-right: 15px; border-right: 1px solid rgba(255,255,255,0.2);">
                    <i class="fa-solid fa-arrow-left"></i> Back to Website
                </a>
            </li>
            <li style="color: #ef4444; font-weight: 700;"><i class="fa-solid fa-crown" style="color: #ef4444;"></i> <?php echo explode(' ', trim($_SESSION['full_name']))[0]; ?> (SUPER ADMIN)</li>
            <li><a href="logout.php" class="btn-logout" style="background: #ef4444; color: white;">Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-wrapper">
        <div class="dashboard-header">
            <h1>Master Control Panel</h1>
            <p style="color: #64748b;">Welcome back, boss. Here is the overview of your entire platform.</p>
        </div>

        <?php if($success_msg != "") echo "<div class='banner-green'><i class='fa-solid fa-circle-check'></i> $success_msg</div>"; ?>
        <?php if($error_msg != "") echo "<div class='banner-red'><i class='fa-solid fa-triangle-exclamation'></i> $error_msg</div>"; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fa-solid fa-users"></i></div>
                <div><h3><?php echo $total_users; ?></h3><p>Total Users</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #fef08a; color: #ca8a04;"><i class="fa-solid fa-hotel"></i></div>
                <div><h3><?php echo $total_hotels; ?></h3><p>Partner Hotels</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-check-double"></i></div>
                <div><h3><?php echo $total_bookings; ?></h3><p>Total Bookings</p></div>
            </div>
        </div>

        <div class="tab-nav">
            <button class="tab-btn <?php echo $active_tab == 'overview' ? 'active' : ''; ?>" onclick="openTab('overview')"><i class="fa-solid fa-building-user"></i> Partners</button>
            <button class="tab-btn <?php echo $active_tab == 'create' ? 'active' : ''; ?>" onclick="openTab('create')"><i class="fa-solid fa-plus-circle"></i> Add Partner</button>
            <button class="tab-btn <?php echo $active_tab == 'featured' ? 'active' : ''; ?>" onclick="openTab('featured')"><i class="fa-solid fa-star"></i> Featured Hotels</button>
            <button class="tab-btn <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>" onclick="openTab('bookings')"><i class="fa-solid fa-receipt"></i> Bookings</button>
            <button class="tab-btn <?php echo $active_tab == 'cms' ? 'active' : ''; ?>" onclick="openTab('cms')"><i class="fa-solid fa-pen-to-square"></i> Settings</button>
        </div>

        <div id="overview" class="tab-content <?php echo $active_tab == 'overview' ? 'active' : ''; ?>">
            <h2 style="color: #0B2545; margin-bottom: 20px;">Partner Directory</h2>
            <div class="table-wrapper">
                <table class="admin-table">
                    <tr><th>ID</th><th>Hotel Name</th><th>Location</th><th>Manager Email</th><th>Action</th></tr>
                    <?php while($h = mysqli_fetch_assoc($all_hotels)): ?>
                    <tr>
                        <td>#<?php echo $h['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($h['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($h['location']); ?></td>
                        <td><?php echo htmlspecialchars($h['manager_email']); ?></td>
                        <td>
                            <a href="hotel-details.php?id=<?php echo $h['id']; ?>" target="_blank" style="color: #159B9B; font-weight: bold; text-decoration: none; margin-right: 15px;"><i class="fa-solid fa-arrow-up-right-from-square"></i> View</a>
                            <a href="super_admin.php?delete_hotel=<?php echo $h['id']; ?>" style="color: #ef4444; font-weight: bold; text-decoration: none;" onclick="return confirm('WARNING: Are you sure you want to permanently delete this hotel, along with all its rooms and bookings? This cannot be undone.');"><i class="fa-solid fa-trash-can"></i> Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div id="create" class="tab-content <?php echo $active_tab == 'create' ? 'active' : ''; ?>">
            <h2 style="color: #0B2545; margin-bottom: 10px;">Create Partner Account</h2>
            <form action="super_admin.php" method="POST" style="max-width: 600px;">
                <input type="hidden" name="action" value="create_partner">
                <div class="form-group"><label>Manager's Full Name</label><input type="text" name="manager_name" required></div>
                <div class="form-group"><label>Manager's Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Temporary Password</label><input type="text" name="temp_password" value="RoyTravels2026!" required></div>
                <hr style="border-top: 1px dashed #cbd5e1; margin: 25px 0;">
                <div class="form-group"><label>Property Name</label><input type="text" name="hotel_name" required></div>
                <button type="submit" style="margin-top: 20px; background: #0b2545; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">Generate Partner</button>
            </form>
        </div>

        <div id="featured" class="tab-content <?php echo $active_tab == 'featured' ? 'active' : ''; ?>">
            <h2 style="color: #0B2545; margin-bottom: 10px;">Homepage Featured Hotels</h2>
            <form action="super_admin.php" method="POST" style="background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 40px; display: flex; gap: 15px; align-items: flex-end;" class="responsive-flex-form">
                <input type="hidden" name="action" value="add_featured">
                <div class="form-group" style="flex: 2; margin: 0;"><label>Select Hotel</label>
                    <select name="hotel_id" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;" required>
                        <?php if(mysqli_num_rows($non_featured_hotels) > 0): ?>
                            <?php while($nf = mysqli_fetch_assoc($non_featured_hotels)): ?><option value="<?php echo $nf['id']; ?>"><?php echo htmlspecialchars($nf['name']); ?></option><?php endwhile; ?>
                        <?php else: ?>
                            <option value="">All hotels are currently featured!</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group" style="flex: 1; margin: 0;"><label>Order</label><input type="number" name="display_order" min="1" max="99" value="1" required></div>
                <button type="submit" style="background: #0B2545; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">Add</button>
            </form>
            
            <div class="table-wrapper">
                <table class="admin-table">
                    <tr><th>Order</th><th>Hotel Name</th><th>Location</th><th>Action</th></tr>
                    <?php while($f = mysqli_fetch_assoc($featured_query)): ?>
                    <tr>
                        <td><span style="background: #0B2545; color: white; padding: 5px 12px; border-radius: 20px; font-weight: bold;">#<?php echo $f['display_order']; ?></span></td>
                        <td><strong><?php echo htmlspecialchars($f['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($f['location']); ?></td>
                        <td><a href="super_admin.php?remove_featured=<?php echo $f['featured_id']; ?>" style="color: #ef4444; font-weight: bold; text-decoration: none;" onclick="return confirm('Remove this hotel from homepage?');"><i class="fa-solid fa-minus-circle"></i> Remove</a></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div id="bookings" class="tab-content <?php echo $active_tab == 'bookings' ? 'active' : ''; ?>">
            <h2 style="color: #0B2545; margin-bottom: 20px;">System-wide Bookings</h2>
            <div class="table-wrapper">
                <table class="admin-table">
                    <tr><th>Guest Name</th><th>Hotel Booked</th><th>Dates</th><th>Total Paid</th></tr>
                    <?php while($b = mysqli_fetch_assoc($all_bookings)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($b['guest_name']); ?></strong><br><small style="color: #64748b;"><?php echo htmlspecialchars($b['phone']); ?></small></td>
                        <td><?php echo htmlspecialchars($b['hotel_name']); ?></td>
                        <td><?php echo date('M d', strtotime($b['check_in'])) . " - " . date('M d', strtotime($b['check_out'])); ?></td>
                        <td><strong style="color: #16a34a;">₹<?php echo number_format($b['total_amount']); ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

        <div id="cms" class="tab-content <?php echo $active_tab == 'cms' ? 'active' : ''; ?>">
            <h2 style="color: #0B2545; margin-bottom: 20px;">Edit Content & Filters</h2>
            <form action="super_admin.php" method="POST" enctype="multipart/form-data" style="max-width: 800px;">
                <input type="hidden" name="action" value="update_cms">
                
                <h3 style="color: #0B2545; font-size: 18px; margin-bottom: 10px; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px;">Homepage Assets</h3>
                <div class="form-group"><label>Main Headline (Hero Title)</label><input type="text" name="settings[hero_title]" value="<?php echo htmlspecialchars($site_settings['hero_title'] ?? ''); ?>" required></div>
                <div class="form-group"><label>Subheadline (Hero Subtitle)</label><textarea name="settings[hero_subtitle]" rows="3" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: inherit;" required><?php echo htmlspecialchars($site_settings['hero_subtitle'] ?? ''); ?></textarea></div>
                <div class="form-group">
                    <label>Homepage Background Image</label>
                    <?php if(!empty($site_settings['hero_bg_image'])): ?><img src="../<?php echo $site_settings['hero_bg_image']; ?>" style="width: 200px; border-radius: 6px; margin-bottom: 10px; border: 1px solid #cbd5e1; display: block;" alt="Current BG"><?php endif; ?>
                    <input type="file" name="hero_bg_image" accept="image/*" style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: white;">
                    <small style="color: #64748b; margin-top: 5px; display: block;">Leave blank to keep current background.</small>
                </div>

                <h3 style="color: #0B2545; font-size: 18px; margin-top: 30px; margin-bottom: 10px; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px;">Global Filter Limits</h3>
                <div style="display: flex; gap: 15px;" class="responsive-flex-form">
                    <div class="form-group" style="flex: 1;"><label>Slider Min Price (₹)</label><input type="number" name="settings[filter_min_price]" value="<?php echo htmlspecialchars($site_settings['filter_min_price'] ?? '1000'); ?>" required></div>
                    <div class="form-group" style="flex: 1;"><label>Slider Max Price (₹)</label><input type="number" name="settings[filter_max_price]" value="<?php echo htmlspecialchars($site_settings['filter_max_price'] ?? '15000'); ?>" required></div>
                </div>

                <h3 style="color: #0B2545; font-size: 18px; margin-top: 30px; margin-bottom: 10px; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px;">Footer Settings</h3>
                <div class="form-group"><label>Support Email</label><input type="email" name="settings[contact_email]" value="<?php echo htmlspecialchars($site_settings['contact_email'] ?? ''); ?>" required></div>
                <div class="form-group"><label>Footer Copyright Text</label><input type="text" name="settings[footer_text]" value="<?php echo htmlspecialchars($site_settings['footer_text'] ?? ''); ?>" required></div>
                
                <button type="submit" style="margin-top: 20px; background: #0b2545; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">Save Live Website Changes</button>
            </form>

            <hr style="border-top: 1px solid #cbd5e1; margin: 40px 0;">
            
            <div style="display: flex; gap: 40px; flex-wrap: wrap;" class="responsive-flex-form">
                <div style="flex: 1; min-width: 300px;">
                    <h2 style="color: #0B2545; margin-bottom: 10px; font-size: 22px;">Manage Amenities</h2>
                    <form action="super_admin.php" method="POST" style="background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px;">
                        <input type="hidden" name="action" value="add_amenity">
                        <div class="form-group"><label style="font-size: 14px;">Amenity Name</label><input type="text" name="amenity_name" placeholder="e.g. Pet Friendly" required></div>
                        <div class="form-group"><label style="font-size: 14px;">Icon Class</label><input type="text" name="amenity_icon" placeholder="e.g. fa-solid fa-dog" required></div>
                        <button type="submit" style="background: #0B2545; color: white; padding: 10px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">Add Amenity</button>
                    </form>
                    <div class="table-wrapper">
                        <table class="admin-table" style="font-size: 14px;">
                            <?php while($am = mysqli_fetch_assoc($amenities_list)): ?>
                            <tr>
                                <td><i class="<?php echo $am['icon']; ?>" style="color: #159B9B;"></i> <?php echo htmlspecialchars($am['name']); ?></td>
                                <td><a href="super_admin.php?delete_amenity=<?php echo $am['id']; ?>" style="color: #ef4444; font-weight: bold; text-decoration: none;" onclick="return confirm('Delete this amenity?');"><i class="fa-solid fa-trash"></i></a></td>
                            </tr>
                            <?php endwhile; ?>
                        </table>
                    </div>
                </div>

                <div style="flex: 1; min-width: 300px;">
                    <h2 style="color: #0B2545; margin-bottom: 10px; font-size: 22px;">Manage Property Types</h2>
                    <form action="super_admin.php" method="POST" style="background: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px;">
                        <input type="hidden" name="action" value="add_property_type">
                        <div class="form-group"><label style="font-size: 14px;">Property Type Name</label><input type="text" name="pt_name" placeholder="e.g. Treehouse" required></div>
                        <button type="submit" style="background: #0B2545; color: white; padding: 10px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">Add Property Type</button>
                    </form>
                    <div class="table-wrapper">
                        <table class="admin-table" style="font-size: 14px;">
                            <?php while($pt = mysqli_fetch_assoc($property_types_list)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($pt['name']); ?></strong></td>
                                <td><a href="super_admin.php?delete_pt=<?php echo $pt['id']; ?>" style="color: #ef4444; font-weight: bold; text-decoration: none;" onclick="return confirm('Delete this Property Type?');"><i class="fa-solid fa-trash"></i></a></td>
                            </tr>
                            <?php endwhile; ?>
                        </table>
                    </div>
                </div>
            </div>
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
<script src="../javascript/global.js"></script> 
</body>
</html>