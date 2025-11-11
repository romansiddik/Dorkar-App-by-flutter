<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");

// Create connection
$conn = new mysqli("localhost", "root", "", "dorkar");

// Check connection
if ($conn->connect_error) {
    die(json_encode(["message" => "Connection failed: " . $conn->connect_error]));
}

// Get input
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

// Use prepared statements
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Verify hashed password
    if (password_verify($password, $user['password'])) {
        echo json_encode([
            "message" => "success",
            "userInfo" => [
                "id" => $user['id'],
                "username" => $user['username'],
                "email" => $user['email'],
                "phone_no" => $user['phone_no'],
                "address" => $user['address']
            ]
        ]);
    } else {
        echo json_encode(["message" => "failed"]);
    }
} else {
    echo json_encode(["message" => "failed"]);
}

$stmt->close();
$conn->close();
?>

