<?php
include '../includes/connection.php';

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create error log file
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../feedback_errors.log');

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

// Log the received data for debugging
error_log('Received feedback data: ' . json_encode($data));

if (!$data) {
    error_log('No data received in feedback submission');
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$rating = intval($data['rating']);
$order_type = $data['order_type'] ?? 'dine_in';
$customer_name = $data['customer_name'] ?? 'Anonymous Customer';
$comments = $data['comments'] ?? 'Rated via kiosk after payment';
$status = 'pending';

error_log("Processing feedback: rating=$rating, order_type=$order_type, customer=$customer_name");

if ($rating < 1 || $rating > 5) {
    error_log('Invalid rating received: ' . $rating);
    echo json_encode(['success' => false, 'error' => 'Invalid rating']);
    exit;
}

try {
    $stmt = $conn->prepare("INSERT INTO feedback (customer_name, rating, comments, order_type, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sisss", $customer_name, $rating, $comments, $order_type, $status);

    if ($stmt->execute()) {
        $inserted_id = $conn->insert_id;
        error_log('Feedback inserted successfully with ID: ' . $inserted_id);
        echo json_encode(['success' => true, 'id' => $inserted_id]);
    } else {
        error_log('Database error during feedback insertion: ' . $stmt->error);
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $stmt->error]);
    }
} catch (Exception $e) {
    error_log('Exception during feedback submission: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>