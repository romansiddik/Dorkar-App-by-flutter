<?php
// Disable error display and set error handling
error_reporting(0);
ini_set('display_errors', 0);

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Function to send JSON response
function sendJsonResponse($message, $status = 'success', $data = null) {
    $response = [
        'message' => $message,
        'status' => $status
    ];
    if ($data !== null) {
        $response['booking'] = $data;
    }
    echo json_encode($response);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse('Invalid request method. Only POST allowed.', 'error');
}

try {
    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'dorkar');

    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // Get and sanitize input
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    // Validate input
    if ($id <= 0) {
        throw new Exception('Invalid booking ID');
    }

    // First check if the booking exists
    $check_sql = "SELECT * FROM bookings WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        throw new Exception('Failed to prepare check statement: ' . $conn->error);
    }

    $check_stmt->bind_param('i', $id);
    if (!$check_stmt->execute()) {
        throw new Exception('Failed to execute check statement: ' . $check_stmt->error);
    }

    $result = $check_stmt->get_result();
    if ($result->num_rows === 0) {
        throw new Exception('Booking not found');
    }

    // Get the current booking status
    $booking = $result->fetch_assoc();
    $currentStatus = strtolower($booking['status']);

    // Check if the booking is already cancelled
    if ($currentStatus === 'cancelled') {
        throw new Exception('Booking is already cancelled');
    }

    // Check if the booking is in a valid state for cancellation
    if ($currentStatus !== 'confirmed') {
        throw new Exception('Booking cannot be cancelled. Current status: ' . $booking['status']);
    }

    // Update the booking status to cancelled
    $update_sql = "UPDATE bookings SET status = 'cancelled' WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if (!$update_stmt) {
        throw new Exception('Failed to prepare update statement: ' . $conn->error);
    }

    $update_stmt->bind_param('i', $id);
    if (!$update_stmt->execute()) {
        throw new Exception('Failed to update booking: ' . $update_stmt->error);
    }

    // Get the updated booking details
    $get_booking_sql = "SELECT b.*, 
        c.name as customer_name, 
        c.phone as customer_phone,
        s.name as service_name,
        s.price as service_price
        FROM bookings b 
        JOIN customers c ON b.customer_id = c.id 
        JOIN services s ON b.service_id = s.id 
        WHERE b.id = ?";
    
    $get_booking_stmt = $conn->prepare($get_booking_sql);
    if (!$get_booking_stmt) {
        throw new Exception('Failed to prepare get booking statement: ' . $conn->error);
    }

    $get_booking_stmt->bind_param('i', $id);
    if (!$get_booking_stmt->execute()) {
        throw new Exception('Failed to get updated booking: ' . $get_booking_stmt->error);
    }

    $booking_result = $get_booking_stmt->get_result();
    $booking = $booking_result->fetch_assoc();

    // Send success response
    sendJsonResponse('Booking cancelled successfully', 'success', $booking);

} catch (Exception $e) {
    sendJsonResponse($e->getMessage(), 'error');
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?> 
