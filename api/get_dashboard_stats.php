<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

header('Content-Type: application/json');

try {
    $today = date('Y-m-d');

    // Get today's stats from sales_reports
    $stmt = $conn->prepare("SELECT total_orders, total_sales FROM sales_reports WHERE date = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stats['total_orders'] = $row['total_orders'];
        $stats['total_sales'] = $row['total_sales'];
    } else {
        $stats['total_orders'] = 0;
        $stats['total_sales'] = 0;
    }

    // Pending orders
    $stmt = $conn->prepare("SELECT COUNT(*) as pending_orders FROM orders WHERE order_status IN ('pending', 'preparing')");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['pending_orders'] = $result->fetch_assoc()['pending_orders'];

    // Available tables
    $stmt = $conn->prepare("SELECT COUNT(*) as available_tables FROM tables WHERE status = 'available'");
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['available_tables'] = $result->fetch_assoc()['available_tables'];

    echo json_encode($stats);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch dashboard statistics']);
}
?>