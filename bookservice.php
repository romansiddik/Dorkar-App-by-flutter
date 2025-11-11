<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST requests are allowed.');
    }

    $conn = mysqli_connect($host, $username, $password, $database);
    if (!$conn) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }

    // Create bookings table if it doesn't exist (with username and phone_no columns)
    $create_table_sql = "
        CREATE TABLE IF NOT EXISTS bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            service_id INT NOT NULL,
            user_id INT NOT NULL,
            username VARCHAR(100) NULL,
            phone_no VARCHAR(15) NULL,
            booking_date DATE NOT NULL,
            booking_time TIME NOT NULL,
            status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (service_id) REFERENCES services(id),
            FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB;
    ";

    if (!mysqli_query($conn, $create_table_sql)) {
        throw new Exception('Failed to create bookings table: ' . mysqli_error($conn));
    }

    // Validate and sanitize input
    $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $booking_date = isset($_POST['booking_date']) ? mysqli_real_escape_string($conn, $_POST['booking_date']) : '';
    $booking_time = isset($_POST['booking_time']) ? mysqli_real_escape_string($conn, $_POST['booking_time']) : '';

    if ($service_id <= 0) throw new Exception('Invalid service ID');
    if ($user_id <= 0) throw new Exception('Invalid user ID');
    if (empty($booking_date)) throw new Exception('Booking date is required');
    if (empty($booking_time)) throw new Exception('Booking time is required');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date)) throw new Exception('Invalid date format. Use YYYY-MM-DD');
    if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $booking_time)) throw new Exception('Invalid time format. Use HH:MM:SS');

    // Check if service exists
    $check_service = mysqli_prepare($conn, "SELECT id FROM services WHERE id = ?");
    mysqli_stmt_bind_param($check_service, 'i', $service_id);
    mysqli_stmt_execute($check_service);
    mysqli_stmt_store_result($check_service);
    if (mysqli_stmt_num_rows($check_service) === 0) throw new Exception('Service not found');
    mysqli_stmt_close($check_service);

    // Check if user exists and get username, phone_no
    $check_user = mysqli_prepare($conn, "SELECT username, phone_no FROM users WHERE id = ?");
    mysqli_stmt_bind_param($check_user, 'i', $user_id);
    mysqli_stmt_execute($check_user);
    $result = mysqli_stmt_get_result($check_user);
    $user_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($check_user);

    if (!$user_data) throw new Exception('User not found');

    $username = $user_data['username'];
    $phone_no = $user_data['phone_no'];

    // Check for conflicting bookings
    $check_booking = mysqli_prepare($conn, 
        "SELECT id FROM bookings 
         WHERE service_id = ? AND booking_date = ? AND booking_time = ? AND status != 'cancelled'");
    mysqli_stmt_bind_param($check_booking, 'iss', $service_id, $booking_date, $booking_time);
    mysqli_stmt_execute($check_booking);
    mysqli_stmt_store_result($check_booking);
    if (mysqli_stmt_num_rows($check_booking) > 0) throw new Exception('This time slot is already booked');
    mysqli_stmt_close($check_booking);

    // Insert booking with username and phone_no
    $insert_booking = mysqli_prepare($conn, 
        "INSERT INTO bookings (service_id, user_id, username, phone_no, booking_date, booking_time, status) 
         VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    if (!$insert_booking) throw new Exception('Failed to prepare booking statement: ' . mysqli_error($conn));

    mysqli_stmt_bind_param($insert_booking, 'iissss', $service_id, $user_id, $username, $phone_no, $booking_date, $booking_time);

    if (!mysqli_stmt_execute($insert_booking)) throw new Exception('Failed to book service: ' . mysqli_stmt_error($insert_booking));

    $booking_id = mysqli_insert_id($conn);
    mysqli_stmt_close($insert_booking);

    // Get service details
    $get_service = mysqli_prepare($conn, 
    "SELECT s.*, p.name AS provider_name 
     FROM services s 
     JOIN providers p ON s.provider_id = p.id 
     WHERE s.id = ?");

    mysqli_stmt_bind_param($get_service, 'i', $service_id);
    mysqli_stmt_execute($get_service);
    $service_result = mysqli_stmt_get_result($get_service);
    $service_details = mysqli_fetch_assoc($service_result);
    mysqli_stmt_close($get_service);

    ob_clean();
    echo json_encode([
        'message' => 'success',
        'booking_id' => $booking_id,
        'service' => $service_details,
        'booking_date' => $booking_date,
        'booking_time' => $booking_time,
        'username' => $username,
        'phone_no' => $phone_no
    ]);

} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'message' => 'error',
        'error' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) {
        mysqli_close($conn);
    }
}

ob_end_flush();
?>

