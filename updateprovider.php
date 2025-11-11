<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "dorkar";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['message' => 'Connection failed: ' . $conn->connect_error]);
    exit();
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$service = trim($_POST['service'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($id <= 0 || empty($name) || empty($email) || empty($phone) || empty($service) || empty($password)) {
    http_response_code(400);
    echo json_encode(['message' => 'Please provide all fields including id']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid email format']);
    exit();
}

if (!preg_match('/^\+?\d{7,15}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['message' => 'Invalid phone number']);
    exit();
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Update query
$sql = "UPDATE providers SET name=?, email=?, phone=?, service=?, password=? WHERE id=?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['message' => 'Prepare failed: ' . $conn->error]);
    exit();
}

$stmt->bind_param("sssssi", $name, $email, $phone, $service, $hashed_password, $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(['message' => 'Provider updated successfully']);
    } else {
        http_response_code(404);
        echo json_encode(['message' => 'No provider found with given id']);
    }
} else {
    if ($conn->errno === 1062) {
        http_response_code(409);
        echo json_encode(['message' => 'Email or phone already exists']);
    } else {
        http_response_code(500);
        echo json_encode(['message' => 'Update failed: ' . $stmt->error]);
    }
}

$stmt->close();
$conn->close();
?>

