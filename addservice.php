<?php
ob_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// Database connection settings
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

// JSON response array
$response = [];

try {
    // Connect to the database
    $conn = mysqli_connect($host, $username, $password, $database);
    if (!$conn) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }

    // Allow only POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Get and validate POST data
    $provider_id = isset($_POST['provider_id']) ? intval($_POST['provider_id']) : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $duration = isset($_POST['duration']) ? intval($_POST['duration']) : 0;

    // Validate required fields
    if ($provider_id <= 0) throw new Exception('Invalid provider ID');
    if (empty($name)) throw new Exception('Service name is required');
    if (empty($description)) throw new Exception('Service description is required');
    if ($price <= 0) throw new Exception('Price must be greater than 0');
    if ($duration <= 0) throw new Exception('Duration must be greater than 0');

    // Check if providers table and provider ID exists
    $check_provider = "SELECT id FROM providers WHERE id = ?";
    $stmt = mysqli_prepare($conn, $check_provider);
    mysqli_stmt_bind_param($stmt, 'i', $provider_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($result) === 0) {
        throw new Exception('Provider not found');
    }
    mysqli_stmt_close($stmt);

    // ✅ Check if `services` table exists and create it if it doesn't
    $create_table_sql = "
        CREATE TABLE IF NOT EXISTS services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            provider_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            price DOUBLE NOT NULL,
            duration INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (provider_id) REFERENCES providers(id)
        ) ENGINE=InnoDB;
    ";
    if (!mysqli_query($conn, $create_table_sql)) {
        throw new Exception('Failed to create services table: ' . mysqli_error($conn));
    }

    // Insert the service
    $insert_query = "INSERT INTO services (provider_id, name, description, price, duration) 
                     VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $insert_query);
    mysqli_stmt_bind_param($stmt, 'issdi', $provider_id, $name, $description, $price, $duration);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Failed to add service: ' . mysqli_stmt_error($stmt));
    }

    // Success response
    $response['message'] = 'success';

} catch (Exception $e) {
    // Error response
    $response['message'] = 'error';
    $response['error'] = $e->getMessage();
} finally {
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    if (isset($conn)) {
        mysqli_close($conn);
    }
    ob_clean(); // Clear any previous output
    echo json_encode($response);
    ob_end_flush();
}
?>

