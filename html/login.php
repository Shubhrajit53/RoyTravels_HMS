<?php
// 1. Include your database connection bridge
session_start();
require_once('../config/db_connect.php');

$success_message = "";
$error_message = "";

// 2. Check if the Registration form was submitted
if (isset($_POST['register_btn'])) {

    // 3. Grab the data from the form inputs (Role is removed!)
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // 4. Secure the password by hashing it
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // 5. Check if the email already exists in the database
    $check_email = mysqli_query($connection, "SELECT email FROM users WHERE email = '$email'");

    if (mysqli_num_rows($check_email) > 0) {
        $error_message = "This email is already registered!";
    } else {
        // 6. Insert the new user. Notice we automatically force the role to be 'guest'
        $query = "INSERT INTO users (full_name, email, password, role) 
                  VALUES ('$full_name', '$email', '$hashed_password', 'guest')";

        $result = mysqli_query($connection, $query);

        if ($result) {
            $success_message = "Account created successfully! You can now log in.";
        } else {
            $error_message = "Something went wrong. Please try again.";
        }
    }
}
// --- NEW LOGIN LOGIC ---
if (isset($_POST['login_btn'])) {

    // 1. Grab the login data
    $email = $_POST['login_email'];
    $password = $_POST['login_password'];

    // 2. Search the database for this email
    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($connection, $query);

    // 3. If the email exists in the database...
    if (mysqli_num_rows($result) > 0) {

        // 4. Fetch the user's data array
        $user = mysqli_fetch_assoc($result);

        // 5. Verify the password against the hashed password in the database
        if (password_verify($password, $user['password'])) {

            // PASSWORD IS CORRECT! Set the Session variables (The VIP Wristband)
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // 6. Smart Redirect: Send them to the right page based on their role
            if ($user['role'] === 'admin') {
                // 1. Super Admin goes to the Master Control Panel
                header("Location: super_admin.php");
                exit();
            } elseif ($user['role'] === 'manager') {
                // 2. Hotel Managers go to their specific hotel dashboard
                header("Location: admin_dashboard.php");
                exit();
            } else {
                // 3. Regular Guests go to the public homepage
                header("Location: ../index.php");
                exit();
            }
        } else {
            $error_message = "Incorrect password. Please try again.";
        }
    } else {
        $error_message = "No account found with that email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Register - RoyTravels</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>

<body>

    <nav class="navbar">
        <a href="../index.php" class="logo"><img src="../uploads/logo.png" alt="Roy Travels"></a>
        <div class="menu-toggle" id="mobile-menu">
            <i class="fa-solid fa-bars"></i>
        </div>
        <ul class="nav-links" id="nav-links">
            <li><a href="../index.php">Home</a></li>
            <li><a href="browse.php">Browse Hotels</a></li>
            <!-- <li><a href="login.php" class="btn-login">Login</a></li> -->
        </ul>
    </nav>

    <section class="auth-section">
        <div class="auth-card">
            <?php if ($error_message != ""): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center;">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message != ""): ?>
                <div style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center;">
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            <div id="login-form" class="auth-form active-form">
                <div class="auth-header">
                    <h2>LOGIN</h2>
                    <p>Log in to manage your bookings and special deals.</p>
                </div>

                <form method="POST" action="">
                    <div class="auth-input-group">
                        <label>Email Address</label>
                        <div class="input-with-icon">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" name="login_email" placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="auth-input-group">
                        <label>Password</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="login_password" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <div class="forgot-pass">
                        <a href="#">Forgot Password?</a>
                    </div>

                    <button type="submit" name="login_btn" class="btn-auth">Log In</button>
                </form>

                <p class="toggle-text">Don't have an account? <span onclick="toggleAuth()">Create one</span></p>
            </div>

            <div id="register-form" class="auth-form">
                <div class="auth-header">
                    <h2>Create an Account</h2>
                    <p>Join RoyTravels to unlock exclusive features.</p>
                </div>

                <form method="POST" action="">
                    <div class="auth-input-group">
                        <label>Full Name</label>
                        <div class="input-with-icon">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" name="full_name" placeholder="e.g., John Doe" required>
                        </div>
                    </div>

                    <div class="auth-input-group">
                        <label>Email Address</label>
                        <div class="input-with-icon">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" name="email" placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="auth-input-group">
                        <label>Password</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" placeholder="Create a password" required>
                        </div>
                    </div>

                    <button type="submit" name="register_btn" class="btn-auth">Sign Up</button>
                </form>

                <p class="toggle-text">Already have an account? <span onclick="toggleAuth()">Log in</span></p>
            </div>

        </div>
    </section>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 RoyTravels. All rights reserved.</p>
        </div>
    </footer>

    <script src="../javascript/login.js"></script>
    <script src="../javascript/global.js"></script>
</body>

</html>