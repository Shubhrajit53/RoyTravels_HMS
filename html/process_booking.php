<?php
session_start();
require_once('../config/db_connect.php');

// 1. THE BOUNCER: Must be logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. CHECK METHOD: Ensure they actually submitted the form
// (Prevents people from just typing process_booking.php in their address bar)
if($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 3. SANITIZE DATA: Clean all the inputs to prevent SQL Injection hackers
    $user_id = mysqli_real_escape_string($connection, $_SESSION['user_id']);
    
    $hotel_id = mysqli_real_escape_string($connection, $_POST['hotel_id']);
    $room_id = mysqli_real_escape_string($connection, $_POST['room_id']);
    $guest_name = mysqli_real_escape_string($connection, $_POST['guest_name']);
    $phone = mysqli_real_escape_string($connection, $_POST['phone']);
    $check_in = mysqli_real_escape_string($connection, $_POST['check_in']);
    $check_out = mysqli_real_escape_string($connection, $_POST['check_out']);
    $total_amount = mysqli_real_escape_string($connection, $_POST['total_amount']);

    // 4. INSERT INTO DATABASE
    $query = "INSERT INTO bookings (user_id, hotel_id, room_id, guest_name, phone, check_in, check_out, total_amount, status) 
              VALUES ('$user_id', '$hotel_id', '$room_id', '$guest_name', '$phone', '$check_in', '$check_out', '$total_amount', 'Confirmed')";

    if(mysqli_query($connection, $query)) {
        // SUCCESS! 
        // Redirect the user to their My Bookings page and pass a success message in the URL
        header("Location: bookings.php?booking=success");
        exit();
    } else {
        // If the database fails for some reason
        echo "Error: " . mysqli_error($connection);
    }

} else {
    // If they didn't submit a POST request, send them back to the browse page
    header("Location: browse.php");
    exit();
}
?>