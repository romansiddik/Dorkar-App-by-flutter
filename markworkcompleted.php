<?php
// Database configuration
$host = 'localhost'; // Database host
$username = 'root'; // Database username
$password = ''; // Database password
$dbname = 'dorkar'; // Database name

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get the booking ID from the POST request
$bookingId = isset($_POST['id']) ? $_POST['id'] : '';

// Check if booking ID is provided
if (empty($bookingId)) {
    echo json_encode(["error" => "Booking ID is required"]);
    exit();
}

// Prepare the SQL query to update the work status to 'completed'
$sql = "UPDATE bookings SET status = 'completed' WHERE booking_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $bookingId); // Bind the booking ID parameter
$stmt->execute();

// Check if the update was successful
if ($stmt->affected_rows > 0) {
    echo json_encode(["success" => "Work marked as completed"]);
} else {
    echo json_encode(["error" => "Failed to mark work as completed"]);
}

// Close the connection
$conn->close();
?>

