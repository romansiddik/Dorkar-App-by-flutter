<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Database connection parameters
$host = 'localhost';
$dbname = 'dorkar';
$username = 'root';
$password = '';

try {
    // Create database connection
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Prepare and execute query to fetch active providers
    $stmt = $conn->prepare("
        SELECT 
            id,
            provider_name,
            provider_email,
            provider_phoneno,
            provider_location,
            provider_skills,
            average_rating,
            total_ratings,
            status
        FROM providers 
        WHERE status = 'active'
        ORDER BY average_rating DESC, provider_name ASC
    ");
    
    $stmt->execute();
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $response = array_map(function($provider) {
        return [
            'id' => $provider['id'],
            'providerName' => $provider['provider_name'],
            'providerEmail' => $provider['provider_email'],
            'providerPhoneno' => $provider['provider_phoneno'],
            'providerLocation' => $provider['provider_location'],
            'providerSkills' => $provider['provider_skills'],
            'averageRating' => floatval($provider['average_rating']),
            'totalRatings' => intval($provider['total_ratings']),
            'status' => $provider['status']
        ];
    }, $providers);
    
    // Return success response
    echo json_encode([
        'status' => 'success',
        'data' => $response
    ]);

} catch(PDOException $e) {
    // Return error response
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch(Exception $e) {
    // Return error response
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Server error: ' . $e->getMessage()
    ]);
} finally {
    // Close database connection
    if(isset($conn)) {
        $conn = null;
    }
}
?>
