<?php
header('Content-Type: application/json');
error_reporting(0);

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

$response = [];

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    echo json_encode([
        'message' => 'error',
        'error' => 'Database connection failed: ' . mysqli_connect_error()
    ]);
    exit;
}

// SQL to fetch services with provider name
$sql = "
    SELECT 
        s.id,
        s.name AS service_name,
        s.description,
        s.price,
        s.duration,
        s.created_at,
        p.id AS provider_id,
        p.name AS provider_name
    FROM 
        services s
    INNER JOIN 
        providers p ON s.provider_id = p.id
    ORDER BY 
        s.created_at DESC
";

$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $services = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $services[] = $row;
    }

    $response['message'] = 'success';
    $response['services'] = $services;
} else {
    $response['message'] = 'error';
    $response['error'] = 'No services found';
}

mysqli_close($conn);

// Output as JSON
echo json_encode($response);
?>

