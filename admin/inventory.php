<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_stock'])) {
        $menuId = intval($_POST['menu_id']);
        $quantity = intval($_POST['quantity']);
        $unit = trim($_POST['unit']);

        // Check if inventory record exists
        $stmt = $conn->prepare("SELECT id FROM inventory WHERE menu_id = ?");
        $stmt->bind_param("i", $menuId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update existing record
            $stmt = $conn->prepare("UPDATE inventory SET quantity = ?, unit = ? WHERE menu_id = ?");
            $stmt->bind_param("isi", $quantity, $unit, $menuId);
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO inventory (menu_id, quantity, unit) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $menuId, $quantity, $unit);
        }

        if ($stmt->execute()) {
            $message = "Inventory updated successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating inventory.";
            $messageType = "danger";
        }
    }
}

// Get inventory data with menu details
$inventoryItems = [];
$stmt = $conn->prepare("
    SELECT m.id, m.name, m.category, m.price, i.quantity, i.unit, i.min_stock,
           CASE WHEN i.quantity <= i.min_stock THEN 'low' ELSE 'normal' END as stock_status
    FROM menus m
    LEFT JOIN inventory i ON m.id = i.menu_id
    ORDER BY m.category, m.name
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $inventoryItems[] = $row;
}

// Get low stock alerts
$lowStockItems = array_filter($inventoryItems, function($item) {
    return ($item['quantity'] ?? 0) <= ($item['min_stock'] ?? 10);
});
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Ferrys Restobar</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-container">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block admin-sidebar">
                <div class="sidebar-sticky">
                    <div class="text-center py-3">
                        <h5>FERRYS RESTOBAR</h5>
                        <small>Admin Panel</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> DASHBOARD
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="menu_management.php">
                                <i class="fas fa-utensils"></i> MENU MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="inventory.php">
                                <i class="fas fa-boxes"></i> INVENTORY
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tables.php">
                                <i class="fas fa-chair"></i> TABLE GUIDE
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-clipboard-list"></i> ORDERS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sales_reports.php">
                                <i class="fas fa-chart-bar"></i> SALES REPORT
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                <i class="fas fa-comments"></i> FEEDBACK
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="user_management.php">
                                <i class="fas fa-users"></i> USER MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> LOGOUT
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 admin-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="inventory-management-title">Inventory Management</h1>
                    <div>
                        <span class="badge badge-danger"><?php echo count($lowStockItems); ?> Low Stock Alerts</span>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <!-- Low Stock Alerts -->
                <?php if (count($lowStockItems) > 0): ?>
                    <div class="alert alert-warning mb-4">
                        <h5><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</h5>
                        <p>The following items are running low on stock:</p>
                        <ul class="mb-0">
                            <?php foreach ($lowStockItems as $item): ?>
                                <li><?php echo htmlspecialchars($item['name']); ?> (<?php echo $item['quantity'] ?? 0; ?> <?php echo $item['unit'] ?? 'pieces'; ?> remaining)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Inventory Table -->
                <div class="admin-card">
                    <h4>Current Inventory</h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Current Stock</th>
                                    <th>Unit</th>
                                    <th>Min Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventoryItems as $item): ?>
                                    <tr class="<?php echo ($item['stock_status'] ?? 'normal') === 'low' ? 'table-warning' : ''; ?>">
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td><?php echo ucfirst($item['category']); ?></td>
                                        <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                        <td><?php echo $item['quantity'] ?? 0; ?></td>
                                        <td><?php echo $item['unit'] ?? 'pieces'; ?></td>
                                        <td><?php echo $item['min_stock'] ?? 10; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo ($item['stock_status'] ?? 'normal') === 'low' ? 'danger' : 'success'; ?>">
                                                <?php echo ($item['stock_status'] ?? 'normal') === 'low' ? 'Low Stock' : 'In Stock'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="updateStock(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['quantity'] ?? 0; ?>, '<?php echo $item['unit'] ?? 'pieces'; ?>')">
                                                <i class="fas fa-edit"></i> Update Stock
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Inventory Summary -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="admin-card text-center">
                            <h3><?php echo count($inventoryItems); ?></h3>
                            <p>Total Items</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="admin-card text-center">
                            <h3><?php echo count($lowStockItems); ?></h3>
                            <p>Low Stock Items</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="admin-card text-center">
                            <h3><?php echo count($inventoryItems) - count($lowStockItems); ?></h3>
                            <p>Well Stocked Items</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Update Stock Modal -->
    <div class="modal fade" id="updateStockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Stock</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="stock_menu_id" name="menu_id">
                        <div class="form-group">
                            <label>Item Name</label>
                            <p class="form-control-plaintext" id="stock_item_name"></p>
                        </div>
                        <div class="form-group">
                            <label for="quantity">Quantity *</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="unit">Unit</label>
                            <select class="form-control" id="unit" name="unit">
                                <option value="pieces">Pieces</option>
                                <option value="kg">Kilograms</option>
                                <option value="liters">Liters</option>
                                <option value="bottles">Bottles</option>
                                <option value="packs">Packs</option>
                                <option value="orders left">Orders Left</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_stock" class="btn btn-primary">Update Stock</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <script>
        function updateStock(menuId, itemName, currentQuantity, currentUnit) {
            document.getElementById('stock_menu_id').value = menuId;
            document.getElementById('stock_item_name').textContent = itemName;
            document.getElementById('quantity').value = currentQuantity;
            document.getElementById('unit').value = currentUnit;
            $('#updateStockModal').modal('show');
        }
    </script>
</body>
</html>
