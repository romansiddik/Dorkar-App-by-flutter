<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection parameters
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// SQL to create the table if it does not exist
$table_creation_sql = "
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    provider_id INT NOT NULL,
    date_of_booking DATE NOT NULL,
    time_of_booking TIME NOT NULL,
    status VARCHAR(50) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Execute the create table query
if ($conn->query($table_creation_sql) === TRUE) {
    echo "Table 'bookings' created successfully (or already exists).";
} else {
    echo "Error creating table: " . $conn->error;
}

// Get data from POST request
$user_id = $_POST['user_id'];
$provider_id = $_POST['provider_id'];
$date_of_booking = $_POST['date_of_booking'];
$time_of_booking = $_POST['time_of_booking'];

// Insert booking data into database
$insert_sql = "INSERT INTO bookings (user_id, provider_id, date_of_booking, time_of_booking) 
        VALUES ('$user_id', '$provider_id', '$date_of_booking', '$time_of_booking')";

if ($conn->query($insert_sql) === TRUE) {
    // Return success response
    echo json_encode(['message' => 'success']);
} else {
    // Return error response
    echo json_encode(['message' => 'failure']);
}

$conn->close();
?>

