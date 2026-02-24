<?php
header('Content-Type: application/json');
include '../includes/connection.php';

$status = isset($_GET['status']) ? $_GET['status'] : null;

if ($status) {
    $stmt = $conn->prepare("
        SELECT
            o.*,
            t.table_number,
            GROUP_CONCAT(
                CONCAT(oi.quantity, 'x ', m.name, ' (', oi.size, ') - ₱', oi.price)
                SEPARATOR '; '
            ) as items_list
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN menus m ON oi.menu_id = m.id
        WHERE o.order_status = ?
        GROUP BY o.id
        ORDER BY o.created_at ASC
    ");
    $stmt->bind_param("s", $status);
} else {
    $stmt = $conn->prepare("
        SELECT
            o.*,
            t.table_number,
            GROUP_CONCAT(
                CONCAT(oi.quantity, 'x ', m.name, ' (', oi.size, ') - ₱', oi.price)
                SEPARATOR '; '
            ) as items_list
        FROM orders o
        LEFT JOIN tables t ON o.table_id = t.id
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN menus m ON oi.menu_id = m.id
        WHERE o.order_status IN ('pending', 'preparing', 'ready')
        GROUP BY o.id
        ORDER BY o.created_at ASC
    ");
}

$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    // Get detailed items
    $itemsStmt = $conn->prepare("
        SELECT oi.*, m.name
        FROM order_items oi
        JOIN menus m ON oi.menu_id = m.id
        WHERE oi.order_id = ?
    ");
    $itemsStmt->bind_param("i", $row['id']);
    $itemsStmt->execute();
    $itemsResult = $itemsStmt->get_result();

    $items = [];
    while ($item = $itemsResult->fetch_assoc()) {
        $items[] = $item;
    }

    $row['items'] = $items;
    $orders[] = $row;
    $itemsStmt->close();
}

echo json_encode($orders);

$stmt->close();
$conn->close();
?>
