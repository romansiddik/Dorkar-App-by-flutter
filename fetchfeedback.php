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

// Prepare the SQL query to fetch feedback
$sql = "SELECT * FROM feedback WHERE provider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $pid); // Bind the provider ID parameter
$stmt->execute();

// Get the result
$result = $stmt->get_result();

// Check if feedback exists
if ($result->num_rows > 0) {
    $feedbacks = [];

    while ($row = $result->fetch_assoc()) {
        $feedbacks[] = [
            'feedback_id' => $row['feedback_id'],
            'booking_id' => $row['booking_id'],
            'user_id' => $row['user_id'],
            'provider_id' => $row['provider_id'],
            'rating' => $row['rating'],
            'comments' => $row['comments']
        ];
    }

    // Return the feedback as a JSON response
    echo json_encode($feedbacks);
} else {
    // If no feedback found, return an empty array
    echo json_encode([]);
}

// Close the connection
$conn->close();
?>

