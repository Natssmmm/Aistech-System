<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

header('Content-Type: application/json');

try {
    $stmt = $conn->prepare("SELECT id, order_type, order_status, total_amount, created_at FROM orders ORDER BY created_at DESC LIMIT 10");
    $stmt->execute();
    $result = $stmt->get_result();

    $orders = [];
    while ($order = $result->fetch_assoc()) {
        $orders[] = $order;
    }

    echo json_encode($orders);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch recent orders']);
}
?>