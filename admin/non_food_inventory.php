<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Ensure non_food_inventory table exists
$table_check = $conn->query("SHOW TABLES LIKE 'non_food_inventory'");
if ($table_check->num_rows == 0) {
    // Table doesn't exist, try to create it
    $create_table_sql = "
        CREATE TABLE IF NOT EXISTS non_food_inventory (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            category VARCHAR(50) NOT NULL,
            quantity INT NOT NULL DEFAULT 0,
            unit VARCHAR(20) NOT NULL DEFAULT 'pieces',
            min_stock INT NOT NULL DEFAULT 10,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (category),
            INDEX idx_name (name)
        )
    ";
    if (!$conn->query($create_table_sql)) {
        die("Error creating non_food_inventory table: " . $conn->error);
    }
}

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_item'])) {
        $name = trim($_POST['name']);
        $category = trim($_POST['category']);
        $quantity = intval($_POST['quantity']);
        $unit = trim($_POST['unit']);
        $min_stock = intval($_POST['min_stock']);

        if (!empty($name) && !empty($category)) {
            $stmt = $conn->prepare("INSERT INTO non_food_inventory (name, category, quantity, unit, min_stock) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssisi", $name, $category, $quantity, $unit, $min_stock);

                if ($stmt->execute()) {
                    $message = "Non-food item added successfully!";
                    $messageType = "success";
                } else {
                    $message = "Error adding item.";
                    $messageType = "danger";
                }
                $stmt->close();
            } else {
                $message = "Database error: Could not prepare statement.";
                $messageType = "danger";
            }
        } else {
            $message = "Name and category are required.";
            $messageType = "danger";
        }
    } elseif (isset($_POST['update_stock'])) {
        $id = intval($_POST['item_id']);
        $quantity = intval($_POST['quantity']);
        $unit = trim($_POST['unit']);

        $stmt = $conn->prepare("UPDATE non_food_inventory SET quantity = ?, unit = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("isi", $quantity, $unit, $id);

            if ($stmt->execute()) {
                $message = "Stock updated successfully!";
                $messageType = "success";
            } else {
                $message = "Error updating stock.";
                $messageType = "danger";
            }
            $stmt->close();
        } else {
            $message = "Database error: Could not prepare statement.";
            $messageType = "danger";
        }
    } elseif (isset($_POST['delete_item'])) {
        $id = intval($_POST['item_id']);

        $stmt = $conn->prepare("DELETE FROM non_food_inventory WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $message = "Item deleted successfully!";
                $messageType = "success";
            } else {
                $message = "Error deleting item.";
                $messageType = "danger";
            }
            $stmt->close();
        } else {
            $message = "Database error: Could not prepare statement.";
            $messageType = "danger";
        }
    }
}

// Get non-food inventory data
$inventoryItems = [];
$stmt = $conn->prepare("SELECT * FROM non_food_inventory ORDER BY category, name");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $inventoryItems[] = $row;
    }
    $stmt->close();
} else {
    // Table might not exist yet, show empty array
    $inventoryItems = [];
}

// Get low stock alerts
$lowStockItems = array_filter($inventoryItems, function($item) {
    return $item['quantity'] <= $item['min_stock'];
});

// Get unique categories for filter
$categories = array_unique(array_column($inventoryItems, 'category'));
sort($categories);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Non-Food Inventory Management - Ferrys Restobar</title>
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
                            <a class="nav-link" href="inventory.php">
                                <i class="fas fa-boxes"></i> FOOD INVENTORY
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="non_food_inventory.php">
                                <i class="fas fa-tools"></i> NON-FOOD INVENTORY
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
                                <i class="fas fa-chart-bar"></i> SALES REPORTS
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
                    <h1 class="inventory-management-title">Non-Food Inventory Management</h1>
                    <div>
                        <span class="badge badge-danger"><?php echo count($lowStockItems); ?> Low Stock Alerts</span>
                        <button class="btn btn-primary ml-2" data-toggle="modal" data-target="#addItemModal">
                            <i class="fas fa-plus"></i> Add Item
                        </button>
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
                        <p>The following non-food items are running low on stock:</p>
                        <ul class="mb-0">
                            <?php foreach ($lowStockItems as $item): ?>
                                <li><?php echo htmlspecialchars($item['name']); ?> (<?php echo $item['quantity']; ?> <?php echo $item['unit']; ?> remaining)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Inventory Table -->
                <div class="admin-card">
                    <h4>Current Non-Food Inventory</h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Current Stock</th>
                                    <th>Unit</th>
                                    <th>Min Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventoryItems as $item): ?>
                                    <tr class="<?php echo $item['quantity'] <= $item['min_stock'] ? 'table-warning' : ''; ?>">
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td><?php echo ucfirst($item['category']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo $item['unit']; ?></td>
                                        <td><?php echo $item['min_stock']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $item['quantity'] <= $item['min_stock'] ? 'danger' : 'success'; ?>">
                                                <?php echo $item['quantity'] <= $item['min_stock'] ? 'Low Stock' : 'In Stock'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="updateStock(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['quantity']; ?>, '<?php echo $item['unit']; ?>')">
                                                <i class="fas fa-edit"></i> Update Stock
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')">
                                                <i class="fas fa-trash"></i> Delete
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

    <!-- Add Item Modal -->
    <div class="modal fade" id="addItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Non-Food Item</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">Item Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <input type="text" class="form-control" id="category" name="category" placeholder="e.g., Cleaning Supplies, Utensils, Equipment" required>
                        </div>
                        <div class="form-group">
                            <label for="quantity">Initial Quantity *</label>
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
                                <option value="boxes">Boxes</option>
                                <option value="rolls">Rolls</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="min_stock">Minimum Stock Level</label>
                            <input type="number" class="form-control" id="min_stock" name="min_stock" min="0" value="10">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_item" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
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
                        <input type="hidden" id="stock_item_id" name="item_id">
                        <div class="form-group">
                            <label>Item Name</label>
                            <p class="form-control-plaintext" id="stock_item_name"></p>
                        </div>
                        <div class="form-group">
                            <label for="stock_quantity">Quantity *</label>
                            <input type="number" class="form-control" id="stock_quantity" name="quantity" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="stock_unit">Unit</label>
                            <select class="form-control" id="stock_unit" name="unit">
                                <option value="pieces">Pieces</option>
                                <option value="kg">Kilograms</option>
                                <option value="liters">Liters</option>
                                <option value="bottles">Bottles</option>
                                <option value="packs">Packs</option>
                                <option value="boxes">Boxes</option>
                                <option value="rolls">Rolls</option>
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

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="delete_item_id" name="item_id">
                        <p>Are you sure you want to delete <strong id="delete_item_name"></strong>?</p>
                        <p class="text-danger">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_item" class="btn btn-danger">Delete Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <script>
        function updateStock(itemId, itemName, currentQuantity, currentUnit) {
            document.getElementById('stock_item_id').value = itemId;
            document.getElementById('stock_item_name').textContent = itemName;
            document.getElementById('stock_quantity').value = currentQuantity;
            document.getElementById('stock_unit').value = currentUnit;
            $('#updateStockModal').modal('show');
        }

        function deleteItem(itemId, itemName) {
            document.getElementById('delete_item_id').value = itemId;
            document.getElementById('delete_item_name').textContent = itemName;
            $('#deleteModal').modal('show');
        }
    </script>
</body>
</html>
