<?php
header('Content-Type: application/json');
include '../includes/connection.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

$orderType = $data['orderType'];
$tableId = $data['tableId'] ?? null;
$paymentMethod = $data['paymentMethod'];
$paymentStatus = $data['paymentStatus'] ?? 'pending';
$items = $data['items'];
$totalAmount = $data['total'];

// Start transaction
$conn->begin_transaction();

try {
    // Insert order
    $stmt = $conn->prepare("INSERT INTO orders (order_type, table_id, total_amount, payment_method, payment_status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sidss", $orderType, $tableId, $totalAmount, $paymentMethod, $paymentStatus);
    $stmt->execute();
    $orderId = $conn->insert_id;

    // Check inventory and insert order items
    foreach ($items as $item) {
        // Check current inventory level
        $stmt = $conn->prepare("SELECT quantity FROM inventory WHERE menu_id = ?");
        $stmt->bind_param("i", $item['id']);
        $stmt->execute();
        $inventoryResult = $stmt->get_result();

        if ($inventoryResult->num_rows > 0) {
            $currentStock = $inventoryResult->fetch_assoc()['quantity'];

            // Check if there's enough stock
            if ($currentStock < $item['quantity']) {
                throw new Exception("Insufficient stock for item: " . $item['name'] . ". Available: " . $currentStock . ", Requested: " . $item['quantity']);
            }
        } else {
            // If no inventory record exists, create one with default quantity
            $stmt = $conn->prepare("INSERT INTO inventory (menu_id, quantity, unit, min_stock) VALUES (?, 100, 'pieces', 10)");
            $stmt->bind_param("i", $item['id']);
            $stmt->execute();
            $currentStock = 100; // Default quantity
        }

        // Get menu item details
        $stmt = $conn->prepare("SELECT id FROM menus WHERE id = ?");
        $stmt->bind_param("i", $item['id']);
        $stmt->execute();
        $menuResult = $stmt->get_result();

        if ($menuResult->num_rows > 0) {
            // Insert order item
            $stmt = $conn->prepare("INSERT INTO order_items (order_id, menu_id, quantity, size, price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            $subtotal = $item['price'] * $item['quantity'];
            $stmt->bind_param("iiissd", $orderId, $item['id'], $item['quantity'], $item['size'], $item['price'], $subtotal);
            $stmt->execute();

            // Deduct from inventory
            $stmt = $conn->prepare("UPDATE inventory SET quantity = quantity - ? WHERE menu_id = ?");
            $stmt->bind_param("ii", $item['quantity'], $item['id']);
            $stmt->execute();
        } else {
            throw new Exception("Menu item not found: " . $item['name']);
        }
    }

    // Update table status if dine-in
    if ($orderType === 'dine_in' && $tableId) {
        $stmt = $conn->prepare("UPDATE tables SET status = 'occupied' WHERE id = ?");
        $stmt->bind_param("i", $tableId);
        $stmt->execute();
    }

    // Update sales_reports table for ALL orders (both paid and unpaid) for inventory and sales tracking
    $today = date('Y-m-d');
    $stmt = $conn->prepare("
        INSERT INTO sales_reports (date, total_sales, total_orders, cash_payments, gcash_payments)
        VALUES (?, ?, 1, ?, ?)
        ON DUPLICATE KEY UPDATE
        total_sales = total_sales + VALUES(total_sales),
        total_orders = total_orders + 1,
        cash_payments = cash_payments + VALUES(cash_payments),
        gcash_payments = gcash_payments + VALUES(gcash_payments)
    ");
    $cashAmount = ($paymentMethod === 'cash') ? $totalAmount : 0;
    $gcashAmount = ($paymentMethod === 'gcash') ? $totalAmount : 0;
    $stmt->bind_param("sddd", $today, $totalAmount, $cashAmount, $gcashAmount);
    $stmt->execute();

    // Commit transaction
    $conn->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'message' => 'Order placed successfully'
    ]);

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    echo json_encode([
        'success' => false,
        'message' => 'Error placing order: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
