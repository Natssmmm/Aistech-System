<?php
header('Content-Type: application/json');
include '../includes/connection.php';

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';

if (!$orderId || !in_array($status, ['pending', 'preparing', 'ready', 'served', 'cancelled'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Update order status
    $stmt = $conn->prepare("UPDATE orders SET order_status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->bind_param("si", $status, $orderId);
    $stmt->execute();

    // If order is served, update table status to available
    if ($status === 'served') {
        $stmt = $conn->prepare("
            UPDATE tables
            SET status = 'available'
            WHERE id = (SELECT table_id FROM orders WHERE id = ?)
        ");
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
    }

    // If order is cancelled, restore inventory and adjust sales reports
    if ($status === 'cancelled') {
        // Get order details for sales adjustment
        $stmt = $conn->prepare("SELECT payment_status, total_amount, payment_method FROM orders WHERE id = ?");
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        $orderResult = $stmt->get_result();
        $order = $orderResult->fetch_assoc();

        // Get order items
        $stmt = $conn->prepare("SELECT menu_id, quantity FROM order_items WHERE order_id = ?");
        $stmt->bind_param("i", $orderId);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($item = $result->fetch_assoc()) {
            // Restore inventory
            $stmt = $conn->prepare("UPDATE inventory SET quantity = quantity + ? WHERE menu_id = ?");
            $stmt->bind_param("ii", $item['quantity'], $item['menu_id']);
            $stmt->execute();
        }

        // Adjust sales reports if order was paid
        if ($order && $order['payment_status'] === 'paid') {
            $today = date('Y-m-d');
            $stmt = $conn->prepare("
                UPDATE sales_reports
                SET total_sales = total_sales - ?,
                    total_orders = total_orders - 1,
                    cash_payments = cash_payments - ?,
                    gcash_payments = gcash_payments - ?
                WHERE date = ?
            ");
            $cashAmount = ($order['payment_method'] === 'cash') ? $order['total_amount'] : 0;
            $gcashAmount = ($order['payment_method'] === 'gcash') ? $order['total_amount'] : 0;
            $stmt->bind_param("ddds", $order['total_amount'], $cashAmount, $gcashAmount, $today);
            $stmt->execute();
        }
    }

    // Commit transaction
    $conn->commit();

    echo json_encode(['success' => true, 'message' => 'Order status updated successfully']);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error updating order status: ' . $e->getMessage()]);
}

$conn->close();
?>
