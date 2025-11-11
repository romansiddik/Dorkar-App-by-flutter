<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Database config
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

try {
    // Only accept POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST allowed.');
    }

    // Connect to DB
    $conn = mysqli_connect($host, $username, $password, $database);
    if (!$conn) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }

    // Get and sanitize inputs
    $booking_id = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;
    $status = isset($_POST['status']) ? mysqli_real_escape_string($conn, $_POST['status']) : '';

    // Validate inputs
    if ($booking_id <= 0) {
        throw new Exception('Invalid booking ID.');
    }
    $allowed_statuses = ['pending', 'accepted', 'completed', 'cancelled'];
    if (!in_array(strtolower($status), $allowed_statuses)) {
        throw new Exception('Invalid status value.');
    }

    // Prepare update query
    $sql = "UPDATE bookings SET status = '$status' WHERE id = $booking_id";

    if (mysqli_query($conn, $sql)) {
        // Check if any row was actually updated
        if (mysqli_affected_rows($conn) > 0) {
            echo json_encode(['message' => 'success']);
        } else {
            echo json_encode(['message' => 'Booking not found or status unchanged.']);
        }
    } else {
        throw new Exception('Update failed: ' . mysqli_error($conn));
    }

    mysqli_close($conn);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'message' => 'error',
        'error' => $e->getMessage(),
    ]);
}

ob_end_flush();
?>

