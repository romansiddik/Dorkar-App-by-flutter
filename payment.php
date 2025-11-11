<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$username = "root";
$password = "";
$database = "dorkar";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode([
        'message' => 'Connection failed: ' . $conn->connect_error
    ]));
}

$conn->set_charset("utf8");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $booking_id = $_POST['booking_id'] ?? '';
    $agreed_amount = $_POST['agreed_amount'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';

    if (empty($booking_id) || empty($agreed_amount) || empty($payment_method) || empty($payment_status)) {
        echo json_encode([
            'message' => 'error',
            'error' => 'All fields are required'
        ]);
        exit();
    }

    if (!is_numeric($agreed_amount) || $agreed_amount <= 0) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Invalid amount'
        ]);
        exit();
    }

    $valid_payment_methods = ['Credit Card', 'Debit Card', 'PayPal', 'Cash'];
    if (!in_array($payment_method, $valid_payment_methods)) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Invalid payment method'
        ]);
        exit();
    }

    $check_booking_sql = "SELECT id FROM bookings WHERE id = ?";
    $check_booking_stmt = $conn->prepare($check_booking_sql);
    $check_booking_stmt->bind_param("s", $booking_id);
    $check_booking_stmt->execute();
    $booking_result = $check_booking_stmt->get_result();

    if ($booking_result->num_rows == 0) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Invalid booking ID'
        ]);
        exit();
    }

    $check_payment_sql = "SELECT id FROM payments WHERE booking_id = ?";
    $check_payment_stmt = $conn->prepare($check_payment_sql);
    $check_payment_stmt->bind_param("s", $booking_id);
    $check_payment_stmt->execute();
    $payment_result = $check_payment_stmt->get_result();

    if ($payment_result->num_rows > 0) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Payment already exists for this booking'
        ]);
        exit();
    }

    $sql = "INSERT INTO payments (booking_id, amount, payment_method, payment_status, created_at) 
            VALUES (?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sdss", $booking_id, $agreed_amount, $payment_method, $payment_status);

    if ($stmt->execute()) {
        $payment_id = $conn->insert_id;

        $update_booking_sql = "UPDATE bookings SET payment_status = 'paid' WHERE id = ?";
        $update_booking_stmt = $conn->prepare($update_booking_sql);
        $update_booking_stmt->bind_param("s", $booking_id);
        $update_booking_stmt->execute();

        echo json_encode([
            'message' => 'success',
            'payment_id' => $payment_id
        ]);
    } else {
        echo json_encode([
            'message' => 'error',
            'error' => 'Failed to process payment: ' . $stmt->error
        ]);
    }

    $stmt->close();
    $check_booking_stmt->close();
    $check_payment_stmt->close();
    $update_booking_stmt->close();
} else {
    echo json_encode([
        'message' => 'error',
        'error' => 'Invalid request method'
    ]);
}

$conn->close();
?>
