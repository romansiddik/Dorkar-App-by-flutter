<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

try {
    if (!isset($_GET['pid']) || !is_numeric($_GET['pid'])) {
        throw new Exception("Provider ID (pid) is required and must be numeric.");
    }

    $provider_id = intval($_GET['pid']);

    // Connect to database
    $conn = mysqli_connect($host, $username, $password, $database);
    if (!$conn) {
        throw new Exception("Database connection failed: " . mysqli_connect_error());
    }

    // Get service IDs offered by this provider
    $service_ids = [];
    $service_query = mysqli_prepare($conn, "SELECT id FROM services WHERE provider_id = ?");
    mysqli_stmt_bind_param($service_query, 'i', $provider_id);
    mysqli_stmt_execute($service_query);
    $result = mysqli_stmt_get_result($service_query);
    while ($row = mysqli_fetch_assoc($result)) {
        $service_ids[] = $row['id'];
    }
    mysqli_stmt_close($service_query);

    if (empty($service_ids)) {
        echo json_encode([
            'pending' => 0,
            'completed' => 0,
            'cancelled' => 0
        ]);
        exit;
    }

    // Convert service IDs to a comma-separated string
    $service_ids_str = implode(',', $service_ids);

    // Query booking stats
    $pending_sql = "SELECT COUNT(*) AS count FROM bookings WHERE service_id IN ($service_ids_str) AND LOWER(status) = 'pending'";
    $completed_sql = "SELECT COUNT(*) AS count FROM bookings WHERE service_id IN ($service_ids_str) AND LOWER(status) = 'completed'";
    $cancelled_sql = "SELECT COUNT(*) AS count FROM bookings WHERE service_id IN ($service_ids_str) AND LOWER(status) = 'cancelled'";

    $pending_count = mysqli_fetch_assoc(mysqli_query($conn, $pending_sql))['count'] ?? 0;
    $completed_count = mysqli_fetch_assoc(mysqli_query($conn, $completed_sql))['count'] ?? 0;
    $cancelled_count = mysqli_fetch_assoc(mysqli_query($conn, $cancelled_sql))['count'] ?? 0;

    // Debug log
    error_log("Provider $provider_id status - Pending: $pending_count, Completed: $completed_count, Cancelled: $cancelled_count");

    echo json_encode([
        'pending' => (int)$pending_count,
        'completed' => (int)$completed_count,
        'cancelled' => (int)$cancelled_count
    ]);

} catch (Exception $e) {
    error_log("Error in providerbookingstats.php: " . $e->getMessage());
    echo json_encode([
        'error' => $e->getMessage(),
        'pending' => 0,
        'completed' => 0,
        'cancelled' => 0
    ]);
} finally {
    if (isset($conn)) {
        mysqli_close($conn);
    }
}
?>
