<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST allowed.');
    }

    $conn = mysqli_connect($host, $username, $password, $database);
    if (!$conn) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }

    // Get and sanitize input
    $booking_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $status = 'completed'; // Hardcode the status to 'completed'

    // Validate input
    if ($booking_id <= 0) {
        throw new Exception('Invalid booking ID');
    }

    // First, check if the booking exists and is in a valid state to be completed
    $check_sql = "SELECT status FROM bookings WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    if (!$check_stmt) {
        throw new Exception('Failed to prepare check statement: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($check_stmt, "i", $booking_id);
    mysqli_stmt_execute($check_stmt);
    $result = mysqli_stmt_get_result($check_stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['status'] !== 'confirmed') {
            throw new Exception('Only confirmed bookings can be marked as completed');
        }
    } else {
        throw new Exception('No booking found with the provided ID');
    }
    mysqli_stmt_close($check_stmt);

    // Prepare SQL to update booking status
    $sql = "UPDATE bookings SET status = ? WHERE id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new Exception('Prepare statement failed: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "si", $status, $booking_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to update booking status: ' . mysqli_error($conn));
    }

    // Check if any row was actually updated
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        // Get the updated booking details
        $get_booking = mysqli_prepare($conn, 
            "SELECT b.*, 
                c.name as customer_name, 
                c.phone as customer_phone,
                s.name as service_name,
                s.price as service_price
            FROM bookings b 
            JOIN customers c ON b.customer_id = c.id 
            JOIN services s ON b.service_id = s.id 
            WHERE b.id = ?");
        
        mysqli_stmt_bind_param($get_booking, "i", $booking_id);
        mysqli_stmt_execute($get_booking);
        $booking_result = mysqli_stmt_get_result($get_booking);
        $booking_details = mysqli_fetch_assoc($booking_result);
        mysqli_stmt_close($get_booking);

        echo json_encode([
            'message' => 'success',
            'booking_id' => $booking_id,
            'status' => $status,
            'booking_details' => $booking_details
        ]);
    } else {
        throw new Exception('No booking found with the provided ID');
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'message' => 'error',
        'error' => $e->getMessage()
    ]);
}
?>
