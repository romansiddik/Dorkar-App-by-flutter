<?php
header('Content-Type: application/json');

// Replace with your actual database credentials
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'dorkar';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['message' => 'Database connection failed']);
    exit();
}

// Create users table if it does not exist
$createTableSQL = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone_no VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if (!$conn->query($createTableSQL)) {
    echo json_encode(['message' => 'Table creation failed']);
    exit();
}

// Receive data from POST
$username = $_POST['username'];
$email = $_POST['email'];
$password = password_hash($_POST['password'], PASSWORD_BCRYPT); // secure password
$phone_no = $_POST['phone_no'];
$address = $_POST['address'];

// Check if email already exists
$check = $conn->prepare("SELECT * FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo json_encode(['message' => 'email_exists']);
} else {
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, phone_no, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $email, $password, $phone_no, $address);
    if ($stmt->execute()) {
        echo json_encode(['message' => 'success']);
    } else {
        echo json_encode(['message' => 'insert_failed']);
    }
    $stmt->close();
}

$conn->close();
?>

