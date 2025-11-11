<?php
header('Content-Type: application/json');

// Database credentials
$host = 'localhost';
$dbname = 'dorkar';
$username = 'root';
$password = '';

try {
    // Connect to the database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get the user ID from URL parameters
    if (!isset($_GET['uid'])) {
        echo json_encode(["error" => "User ID not provided"]);
        exit;
    }

    $userId = $_GET['uid'];

    // SQL query to fetch bookings with joined service and provider data
    $stmt = $pdo->prepare("
    SELECT 
        b.id,
        b.service_id,
        b.user_id,
        b.username,
        b.phone_no,
        b.booking_date,
        b.booking_time,
        b.status,
        s.name AS service_name,
        s.price,
        s.provider_id,
        p.name AS provider_name
    FROM bookings b
    JOIN services s ON b.service_id = s.id
    JOIN providers p ON s.provider_id = p.id
    WHERE b.user_id = ?
    ORDER BY b.booking_date DESC, b.booking_time DESC
");


    $stmt->execute([$userId]);

    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($bookings);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>

