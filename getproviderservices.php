<?php
// Prevent any output before headers
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die(json_encode(array(
        'message' => 'error',
        'error' => 'Database connection failed'
    )));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $provider_id = mysqli_real_escape_string($conn, $_POST['provider_id']);
    
    $query = "SELECT * FROM services WHERE provider_id = '$provider_id'";
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        $services = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $services[] = array(
                'id' => $row['id'],
                'name' => $row['name'],
                'description' => $row['description'],
                'price' => $row['price'],
                'duration' => $row['duration']
            );
        }
        
        die(json_encode(array(
            'message' => 'success',
            'services' => $services
        )));
    } else {
        die(json_encode(array(
            'message' => 'error',
            'error' => mysqli_error($conn)
        )));
    }
} else {
    die(json_encode(array(
        'message' => 'error',
        'error' => 'Invalid request method'
    )));
}

mysqli_close($conn);
?>
