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

// Get the provider ID from the URL
$pid = isset($_GET['pid']) ? $_GET['pid'] : '';

// Check if provider ID is provided
if (empty($pid)) {
    echo json_encode(["error" => "Provider ID is required"]);
    exit();
}

// Prepare the SQL query to fetch accepted works (works with "accepted" status)
$sql = "SELECT * FROM bookings WHERE provider_id = ? AND status = 'accepted'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $pid); // Bind the provider ID parameter
$stmt->execute();

// Get the result
$result = $stmt->get_result();

// Check if any bookings are found
if ($result->num_rows > 0) {
    $bookings = [];

    while ($row = $result->fetch_assoc()) {
        $bookings[] = [
            'id' => $row['booking_id'],
            'date_of_booking' => $row['date_of_booking'],
            'time_of_booking' => $row['time_of_booking'],
            'status' => $row['status']
        ];
    }

    // Return the bookings as a JSON response
    echo json_encode($bookings);
} else {
    // If no bookings found, return an empty array
    echo json_encode([]);
}

// Close the connection
$conn->close();
?>

