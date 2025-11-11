<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

    // Get and sanitize provider_id from POST
    $provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;
    if ($provider_id <= 0) {
        throw new Exception('Invalid provider ID');
    }

    // Prepare SQL to get bookings for this provider
    // Join bookings with services to filter by provider_id
    $sql = "
        SELECT 
            b.id,
            b.username AS customer_name,
            b.phone_no AS customer_phone,
            b.booking_date AS date,
            b.booking_time AS time,
            b.status
        FROM bookings b
        INNER JOIN services s ON b.service_id = s.id
        WHERE s.provider_id = ?
        ORDER BY b.created_at DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new Exception('Prepare statement failed: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $provider_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $bookings = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $bookings[] = $row;
    }

    if (count($bookings) > 0) {
        echo json_encode([
            'message' => 'success',
            'bookings' => $bookings,
        ]);
    } else {
        echo json_encode([
            'message' => 'no bookings found',
            'bookings' => [],
        ]);
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'message' => 'error',
        'error' => $e->getMessage(),
    ]);
}
?>

