<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../css/profile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>

    <nav class="navbar">
        <a href="../index.php" class="logo"><img src="../uploads/logo.png" alt="Roy Travels"></a>
        <ul class="nav-links">
            <li><a href="../index.php">Home</a></li>
            <li><a href="browse.php">Browse Hotels</a></li>
            <li><a href="bookings.php">My Bookings</a></li>
            <li><a href="profile.php" class="user-avatar-link active-link"><img src="https://ui-avatars.com/api/?name=John+Doe&background=159B9B&color=fff" alt="User" class="nav-avatar"></a></li>
        </ul>
    </nav>

    <main class="profile-container">
        <div class="profile-header">
            <h2>Account Settings</h2>
            <p>Manage your personal information, security, and preferences.</p>
        </div>

        <div class="profile-card">
            
            <aside class="profile-sidebar">
                <button class="profile-tab active" onclick="switchProfileTab('personal', this)">
                    <i class="fa-regular fa-user"></i> Personal Info
                </button>
                <button class="profile-tab" onclick="switchProfileTab('security', this)">
                    <i class="fa-solid fa-shield-halved"></i> Security & Password
                </button>
                <button class="profile-tab" onclick="switchProfileTab('notifications', this)">
                    <i class="fa-regular fa-bell"></i> Notifications
                </button>
            </aside>

            <div class="profile-content">
                
                <div id="personal-section" class="profile-section active-section">
                    <h3>Personal Information</h3>
                    
                    <div class="avatar-upload">
                        <img src="https://ui-avatars.com/api/?name=John+Doe&background=159B9B&color=fff&size=100" alt="Profile Picture" class="current-avatar">
                        <div class="avatar-actions">
                            <button class="btn-outline-small">Upload New Photo</button>
                            <p>JPG, GIF or PNG. Max size of 2MB.</p>
                        </div>
                    </div>

                    <form onsubmit="event.preventDefault(); showSaveMessage();">
                        <div class="form-row">
                            <div class="input-group">
                                <label>First Name</label>
                                <input type="text" value="John" required>
                            </div>
                            <div class="input-group">
                                <label>Last Name</label>
                                <input type="text" value="Doe" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label>Email Address</label>
                                <input type="email" value="john.doe@example.com" required>
                            </div>
                            <div class="input-group">
                                <label>Phone Number</label>
                                <input type="tel" value="+91 98765 43210">
                            </div>
                        </div>

                        <div class="input-group">
                            <label>Location</label>
                            <input type="text" value="Agartala, Tripura, India">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-save">Save Changes</button>
                        </div>
                    </form>
                </div>

                <div id="security-section" class="profile-section">
                    <h3>Security & Password</h3>
                    <p class="section-desc">Update your password to keep your account secure.</p>
                    
                    <form onsubmit="event.preventDefault(); showSaveMessage();">
                        <div class="input-group">
                            <label>Current Password</label>
                            <input type="password" placeholder="Enter current password" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="input-group">
                                <label>New Password</label>
                                <input type="password" placeholder="Create new password" required>
                            </div>
                            <div class="input-group">
                                <label>Confirm New Password</label>
                                <input type="password" placeholder="Confirm new password" required>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-save">Update Password</button>
                        </div>
                    </form>
                </div>

                <div id="notifications-section" class="profile-section">
                    <h3>Email Notifications</h3>
                    <p class="section-desc">Choose what updates you want to receive from RoyTravels.</p>
                    
                    <div class="toggle-list">
                        <div class="toggle-item">
                            <div class="toggle-text">
                                <h4>Booking Confirmations</h4>
                                <p>Receive emails about your successful bookings and invoices.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" checked>
                                <span class="slider round"></span>
                            </label>
                        </div>

                        <div class="toggle-item">
                            <div class="toggle-text">
                                <h4>Promotions & Deals</h4>
                                <p>Get notified about exclusive discounts and holiday packages.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox">
                                <span class="slider round"></span>
                            </label>
                        </div>

                        <div class="toggle-item">
                            <div class="toggle-text">
                                <h4>Reminders</h4>
                                <p>Receive a reminder email 48 hours before your check-in date.</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" checked>
                                <span class="slider round"></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions" style="margin-top: 30px;">
                        <button class="btn-save" onclick="showSaveMessage()">Save Preferences</button>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <div id="toast-message" class="toast">
        <i class="fa-solid fa-circle-check"></i> Settings saved successfully!
    </div>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 RoyTravels. All rights reserved.</p>
        </div>
    </footer>

    <script src="../javascript/profile.js"></script>
    <script src="../javascript/global.js"></script>
</body>
</html>