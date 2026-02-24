<?php
header('Content-Type: application/json');
include '../includes/connection.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$category = isset($_GET['category']) ? $_GET['category'] : null;

try {
    if ($id) {
        // Get specific menu item by ID for editing
        $stmt = $conn->prepare("
            SELECT m.id, m.name, m.category, m.price, m.description,
                   CASE WHEN m.image IS NOT NULL AND m.image != '' THEN CONCAT('../', m.image) ELSE NULL END as image,
                   m.available,
                   COALESCE(i.quantity, 0) as stock_quantity,
                   COALESCE(i.unit, 'pieces') as stock_unit,
                   COALESCE(i.min_stock, 10) as min_stock,
                   CASE WHEN COALESCE(i.quantity, 0) > 0 THEN 1 ELSE 0 END as in_stock
            FROM menus m
            LEFT JOIN inventory i ON m.id = i.menu_id
            WHERE m.id = ?
        ");
        $stmt->bind_param("i", $id);
    } elseif ($category) {
        $stmt = $conn->prepare("
            SELECT m.id, m.name, m.category, m.price, m.description,
                   CASE WHEN m.image IS NOT NULL AND m.image != '' THEN CONCAT('../', m.image) ELSE NULL END as image,
                   COALESCE(i.quantity, 0) as stock_quantity,
                   COALESCE(i.unit, 'pieces') as stock_unit,
                   COALESCE(i.min_stock, 10) as min_stock,
                   CASE WHEN COALESCE(i.quantity, 0) > 0 THEN 1 ELSE 0 END as in_stock
            FROM menus m
            LEFT JOIN inventory i ON m.id = i.menu_id
            WHERE m.category = ? AND m.available = 1
            ORDER BY m.name
        ");
        $stmt->bind_param("s", $category);
    } else {
        $stmt = $conn->prepare("
            SELECT m.id, m.name, m.category, m.price, m.description,
                   CASE WHEN m.image IS NOT NULL AND m.image != '' THEN CONCAT('../', m.image) ELSE NULL END as image,
                   COALESCE(i.quantity, 0) as stock_quantity,
                   COALESCE(i.unit, 'pieces') as stock_unit,
                   COALESCE(i.min_stock, 10) as min_stock,
                   CASE WHEN COALESCE(i.quantity, 0) > 0 THEN 1 ELSE 0 END as in_stock
            FROM menus m
            LEFT JOIN inventory i ON m.id = i.menu_id
            WHERE m.available = 1
            ORDER BY m.category, m.name
        ");
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($id) {
        // Return single menu item for editing
        $menu = $result->fetch_assoc();
        if ($menu) {
            echo json_encode($menu);
        } else {
            echo json_encode(['error' => 'Menu item not found']);
        }
    } else {
        // Return array of menu items for display
        $menus = [];
        while ($row = $result->fetch_assoc()) {
            // Include items that are in stock OR items without inventory records (for backward compatibility)
            // Also include items with 0 stock for display purposes (they'll show as out of stock)
            $menus[] = $row;
        }
        echo json_encode($menus);
    }

} catch (Exception $e) {
    // Fallback: If inventory table doesn't exist or has issues, show all available menu items
    try {
        if ($category) {
            $stmt = $conn->prepare("SELECT id, name, category, price, description, CASE WHEN image IS NOT NULL AND image != '' THEN CONCAT('../', image) ELSE NULL END as image FROM menus WHERE category = ? AND available = 1 ORDER BY name");
            $stmt->bind_param("s", $category);
        } else {
            $stmt = $conn->prepare("SELECT id, name, category, price, description, CASE WHEN image IS NOT NULL AND image != '' THEN CONCAT('../', image) ELSE NULL END as image FROM menus WHERE available = 1 ORDER BY category, name");
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $menus = [];
        while ($row = $result->fetch_assoc()) {
            // Add default inventory values for backward compatibility
            $row['stock_quantity'] = 50; // Default stock
            $row['stock_unit'] = 'pieces';
            $row['min_stock'] = 10;
            $row['in_stock'] = 1;
            $menus[] = $row;
        }

        echo json_encode($menus);

    } catch (Exception $fallbackError) {
        echo json_encode(['error' => 'Database error: ' . $fallbackError->getMessage()]);
    }
}

if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>
