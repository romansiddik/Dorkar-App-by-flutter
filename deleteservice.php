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
    $service_id = mysqli_real_escape_string($conn, $_POST['service_id']);
    
    $query = "DELETE FROM services WHERE id = '$service_id'";
    
    if (mysqli_query($conn, $query)) {
        die(json_encode(array(
            'message' => 'success'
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
