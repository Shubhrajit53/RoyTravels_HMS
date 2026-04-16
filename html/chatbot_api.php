<?php
// 1. PUT YOUR FREE GOOGLE GEMINI API KEY HERE!
$api_key = "AIzaSyCDgvzryAK25390rfEA_UBtnGDq9f0XB6g"; 

require_once('../config/db_connect.php');

// Read the message from the user
$data = json_decode(file_get_contents("php://input"), true);
$user_message = isset($data['message']) ? strtolower(trim($data['message'])) : '';

if(empty($user_message)) {
    echo json_encode(["reply" => "Error: No message received."]);
    exit;
}

// ======================================================================
//   THE "SMART SEARCH" UPGRADE
// ======================================================================
// Break the user's sentence into words and look for them in the database
$words = explode(" ", $user_message);
$conditions = [];

// Loop through the words to build a search query
foreach($words as $word) {
    // Ignore small words like "what", "the", "in", "are"
    if(strlen($word) > 3) { 
        $clean_word = mysqli_real_escape_string($connection, $word);
        $conditions[] = "name LIKE '%$clean_word%' OR location LIKE '%$clean_word%'";
    }
}

$where_clause = "";
if(count($conditions) > 0) {
    $where_clause = "WHERE " . implode(" OR ", $conditions);
}

// Now we pull name, location, price, AND amenities!
// We use the WHERE clause to only pull hotels the user is actually asking about.
// Now we pull ID, name, location, price, AND amenities!
$query_string = "SELECT id, name, location, price, amenities FROM hotels $where_clause LIMIT 3";
$query = mysqli_query($connection, $query_string);

$db_info = "";

// Check if we found anything based on their specific keywords
if (mysqli_num_rows($query) > 0) {
    while($row = mysqli_fetch_assoc($query)) {
        $hotel_id = $row['id'];
        $hotel_name = $row['name'];
        $location = $row['location'];
        $price = $row['price'];
        $amenities = !empty($row['amenities']) ? $row['amenities'] : "No specific amenities listed"; 
        
        // --- NEW: SEARCH THE ROOMS TABLE FOR THIS SPECIFIC HOTEL ---
        $rooms_info = "";
        $rooms_query = mysqli_query($connection, "SELECT room_name, price, capacity FROM rooms WHERE hotel_id = '$hotel_id'");
        
        if(mysqli_num_rows($rooms_query) > 0) {
            $room_array = [];
            while($room = mysqli_fetch_assoc($rooms_query)) {
                // Format it nicely for the AI: "Honeymoon Suite (₹5000/night, Fits 2 Adults)"
                $room_array[] = $room['room_name'] . " (₹" . $room['price'] . "/night, " . $room['capacity'] . ")";
            }
            $rooms_info = implode(", ", $room_array);
        } else {
            $rooms_info = "No specific rooms listed yet";
        }
        
        // Bundle everything together for Gemini!
        $db_info .= "- $hotel_name ($location). Base Price: ₹$price. Amenities: $amenities. Rooms Available: $rooms_info. \n";
    }
} else {
    // FALLBACK: If they didn't name a specific hotel, just grab 3 random ones to talk about
    $fallback_query = mysqli_query($connection, "SELECT id, name, location, price FROM hotels LIMIT 3");
    while($row = mysqli_fetch_assoc($fallback_query)) {
        $db_info .= "- " . $row['name'] . " in " . $row['location'] . " starting at ₹" . $row['price'] . ". \n";
    }
}
// ======================================================================

// Build the prompt for Gemini
$system_prompt = "You are a helpful hotel booking assistant for RoyTravels. Use the following database information to answer the user's question accurately. If the answer isn't in the database info, politely say you don't have that specific information right now.\n\nDatabase Info:\n" . $db_info;
$full_prompt = $system_prompt . "\n\nUser asked: " . $user_message;

// Connect to Google Gemini 2.5 Flash API
$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $api_key;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);

// Bypass SSL verification for Localhost
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$postData = [
    "contents" => [
        [
            "parts" => [
                ["text" => $full_prompt]
            ]
        ]
    ]
];
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));

$response = curl_exec($ch);

if(curl_errno($ch)){
    $error_msg = curl_error($ch);
    echo json_encode(["reply" => "Server connection error: " . $error_msg]);
    exit;
}
curl_close($ch);

$decoded_response = json_decode($response, true);

if (isset($decoded_response['error'])) {
    $api_error = $decoded_response['error']['message'];
    echo json_encode(["reply" => "Gemini API Error: " . $api_error]);
    exit;
}

if (isset($decoded_response['candidates'][0]['content']['parts'][0]['text'])) {
    $ai_reply = $decoded_response['candidates'][0]['content']['parts'][0]['text'];
    echo json_encode(["reply" => $ai_reply]);
} else {
    echo json_encode(["reply" => "The AI returned an empty response."]);
}
?>