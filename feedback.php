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
    $user_id = $_POST['user_id'] ?? '';
    $provider_id = $_POST['provider_id'] ?? '';
    $rating = $_POST['rating'] ?? '';
    $comments = $_POST['comments'] ?? '';

    if (empty($booking_id) || empty($user_id) || empty($provider_id) || empty($rating) || empty($comments)) {
        echo json_encode([
            'message' => 'error',
            'error' => 'All fields are required'
        ]);
        exit();
    }

    if (!is_numeric($rating) || $rating < 0 || $rating > 5) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Invalid rating value'
        ]);
        exit();
    }

    $check_booking_sql = "SELECT id FROM bookings WHERE id = ? AND user_id = ? AND provider_id = ?";
    $check_booking_stmt = $conn->prepare($check_booking_sql);
    $check_booking_stmt->bind_param("sss", $booking_id, $user_id, $provider_id);
    $check_booking_stmt->execute();
    $booking_result = $check_booking_stmt->get_result();

    if ($booking_result->num_rows == 0) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Invalid booking details'
        ]);
        exit();
    }

    $check_feedback_sql = "SELECT id FROM feedback WHERE booking_id = ?";
    $check_feedback_stmt = $conn->prepare($check_feedback_sql);
    $check_feedback_stmt->bind_param("s", $booking_id);
    $check_feedback_stmt->execute();
    $feedback_result = $check_feedback_stmt->get_result();

    if ($feedback_result->num_rows > 0) {
        echo json_encode([
            'message' => 'error',
            'error' => 'Feedback already submitted for this booking'
        ]);
        exit();
    }

    $sql = "INSERT INTO feedback (booking_id, user_id, provider_id, rating, comments, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssds", $booking_id, $user_id, $provider_id, $rating, $comments);

    if ($stmt->execute()) {
        $feedback_id = $conn->insert_id;

        $update_provider_rating_sql = "UPDATE providers 
                                     SET total_ratings = total_ratings + 1,
                                         average_rating = (average_rating * total_ratings + ?) / (total_ratings + 1)
                                     WHERE id = ?";
        $update_provider_stmt = $conn->prepare($update_provider_rating_sql);
        $update_provider_stmt->bind_param("ds", $rating, $provider_id);
        $update_provider_stmt->execute();

        echo json_encode([
            'message' => 'success',
            'feedback_id' => $feedback_id
        ]);
    } else {
        echo json_encode([
            'message' => 'error',
            'error' => 'Failed to submit feedback: ' . $stmt->error
        ]);
    }

    $stmt->close();
    $check_booking_stmt->close();
    $check_feedback_stmt->close();
    $update_provider_stmt->close();
} else {
    echo json_encode([
        'message' => 'error',
        'error' => 'Invalid request method'
    ]);
}

$conn->close();
?>
