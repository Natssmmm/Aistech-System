<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_menu'])) {
        $name = trim($_POST['name']);
        $category = $_POST['category'];
        $price = floatval($_POST['price']);
        $description = trim($_POST['description']);
        $image = '';

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            if (in_array($_FILES['image']['type'], $allowedTypes) && $_FILES['image']['size'] <= $maxSize) {
                // Check if an image with the same name already exists
                $baseName = preg_replace('/[^a-zA-Z0-9\-_\.]/', '', $name);
                $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imageName = $baseName . '.' . $extension;
                $imagePath = '../images/' . $imageName;

                // If file exists, use timestamp to make it unique
                if (file_exists($imagePath)) {
                    $imageName = $baseName . '_' . time() . '.' . $extension;
                    $imagePath = '../images/' . $imageName;
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
                    $image = 'images/' . $imageName; // Store relative path for database
                } else {
                    $message = "Error uploading image.";
                    $messageType = "danger";
                }
            } else {
                $message = "Invalid image file. Please upload a JPEG, PNG, GIF, or WebP image under 5MB.";
                $messageType = "danger";
            }
        }

        if (empty($name) || empty($category) || $price <= 0) {
            $message = "Please fill in all required fields with valid data.";
            $messageType = "danger";
        } else {
            $stmt = $conn->prepare("INSERT INTO menus (name, category, price, description, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdss", $name, $category, $price, $description, $image);

            if ($stmt->execute()) {
                // Add to inventory with default quantity and unit
                $menuId = $conn->insert_id;
                $defaultQuantity = 50;
                $defaultUnit = 'pieces';
                $defaultMinStock = 10;

                $stmt = $conn->prepare("INSERT INTO inventory (menu_id, quantity, unit, min_stock) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isis", $menuId, $defaultQuantity, $defaultUnit, $defaultMinStock);

                if ($stmt->execute()) {
                    $message = "Menu item added successfully!";
                    $messageType = "success";
                    // Clear the form and close modal
                    echo "<script>setTimeout(function(){ $('#addMenuModal').modal('hide'); $('#addMenuModal form')[0].reset(); }, 1000);</script>";
                } else {
                    $message = "Menu item added but inventory setup failed. Please check inventory manually.";
                    $messageType = "warning";
                }
            } else {
                $message = "Error adding menu item.";
                $messageType = "danger";
            }
        }
    } elseif (isset($_POST['update_menu'])) {
        $id = intval($_POST['menu_id']);
        $name = trim($_POST['name']);
        $category = $_POST['category'];
        $price = floatval($_POST['price']);
        $description = trim($_POST['description']);
        $available = isset($_POST['available']) ? 1 : 0;

        // Get current image
        $stmt = $conn->prepare("SELECT image FROM menus WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $currentImage = $result->fetch_assoc()['image'];

        $image = $currentImage;

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $maxSize = 5 * 1024 * 1024; // 5MB

            if (in_array($_FILES['image']['type'], $allowedTypes) && $_FILES['image']['size'] <= $maxSize) {
                // Check if an image with the same name already exists
                $baseName = preg_replace('/[^a-zA-Z0-9\-_\.]/', '', $name);
                $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imageName = $baseName . '.' . $extension;
                $imagePath = '../images/' . $imageName;

                // If file exists, use timestamp to make it unique
                if (file_exists($imagePath)) {
                    $imageName = $baseName . '_' . time() . '.' . $extension;
                    $imagePath = '../images/' . $imageName;
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
                    $image = 'images/' . $imageName; // Store relative path for database
                    // Delete old image if it exists and is different from new one
                    if ($currentImage && $currentImage !== $image && file_exists('../' . $currentImage)) {
                        unlink('../' . $currentImage);
                    }
                } else {
                    $message = "Error uploading image.";
                    $messageType = "danger";
                }
            } else {
                $message = "Invalid image file. Please upload a JPEG, PNG, GIF, or WebP image under 5MB.";
                $messageType = "danger";
            }
        }

        $stmt = $conn->prepare("UPDATE menus SET name = ?, category = ?, price = ?, description = ?, image = ?, available = ? WHERE id = ?");
        $stmt->bind_param("ssdssii", $name, $category, $price, $description, $image, $available, $id);

        if ($stmt->execute()) {
            $message = "Menu item updated successfully!";
            $messageType = "success";
            // Close modal after successful update
            echo "<script>setTimeout(function(){ $('#editMenuModal').modal('hide'); }, 1000);</script>";
        } else {
            $message = "Error updating menu item.";
            $messageType = "danger";
        }
    } elseif (isset($_POST['delete_menu'])) {
        $id = intval($_POST['menu_id']);

        // Check if menu item has existing orders
        $stmt = $conn->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE menu_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $orderCount = $result->fetch_assoc()['order_count'];

        if ($orderCount > 0) {
            $message = "Cannot delete menu item. It has existing orders. You can mark it as unavailable instead.";
            $messageType = "warning";
        } else {
            $stmt = $conn->prepare("DELETE FROM menus WHERE id = ?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $message = "Menu item deleted successfully!";
                $messageType = "success";
            } else {
                $message = "Error deleting menu item.";
                $messageType = "danger";
            }
        }
    } elseif (isset($_POST['toggle_availability'])) {
        $id = intval($_POST['menu_id']);
        $available = intval($_POST['available']);

        $stmt = $conn->prepare("UPDATE menus SET available = ? WHERE id = ?");
        $stmt->bind_param("ii", $available, $id);

        if ($stmt->execute()) {
            $status = $available ? 'shown' : 'hidden';
            $message = "Menu item {$status} successfully!";
            $messageType = "success";
        } else {
            $message = "Error updating menu item availability.";
            $messageType = "danger";
        }
    }
}

// Get all menu items
$menuItems = [];
$stmt = $conn->prepare("
    SELECT m.*,
           i.quantity as stock_quantity, i.unit as stock_unit, i.min_stock
    FROM menus m
    LEFT JOIN inventory i ON m.id = i.menu_id
    ORDER BY m.category, m.name
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    // Process image path for display
    if ($row['image'] && $row['image'] != '') {
        $row['display_image'] = '../' . $row['image'];
    } else {
        $row['display_image'] = null;
    }
    $menuItems[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MENU MANAGEMENT - FERRYS RESTOBAR</title>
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
                            <a class="nav-link active" href="menu_management.php">
                                <i class="fas fa-utensils"></i> MENU MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">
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
                    <h1 class="menu-management-title">MENU MANAGEMENT</h1>
                    <button class="btn btn-primary" data-toggle="modal" data-target="#addMenuModal">
                        <i class="fas fa-plus"></i> Add Menu Item
                    </button>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <!-- Menu Items Table -->
                <div class="admin-card">
                    <h4>Menu Items</h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menuItems as $item): ?>
                                    <tr>
                                        <td>
                                            <?php if ($item['display_image'] && file_exists('../images/' . basename($item['display_image']))): ?>
                                                <img src="<?php echo htmlspecialchars($item['display_image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 80px; height: 60px; object-fit: cover; cursor: pointer;" onclick="showFullImage('<?php echo htmlspecialchars($item['display_image']); ?>', '<?php echo htmlspecialchars($item['name']); ?>')">
                                            <?php else: ?>
                                                <div style="width: 80px; height: 60px; background: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-utensils"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td><?php echo ucfirst($item['category']); ?></td>
                                        <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                        <td><?php echo ($item['stock_quantity'] ?? 0) . ' ' . ($item['stock_unit'] ?? 'pieces'); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $item['available'] ? 'success' : 'danger'; ?>">
                                                <?php echo $item['available'] ? 'Available' : 'Unavailable'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" onclick="editMenu(<?php echo $item['id']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="deleteMenu(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                            <?php if ($item['available']): ?>
                                                <button class="btn btn-sm btn-secondary" onclick="toggleAvailability(<?php echo $item['id']; ?>, false)">
                                                    <i class="fas fa-eye-slash"></i> Hide
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-info" onclick="toggleAvailability(<?php echo $item['id']; ?>, true)">
                                                    <i class="fas fa-eye"></i> Show
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Menu Modal -->
    <div class="modal fade" id="addMenuModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Menu Item</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="category">Category *</label>
                            <select class="form-control" id="category" name="category" required>
                                <option value="foods">Foods</option>
                                <option value="drinks">Drinks</option>
                                <option value="desserts">Desserts</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="price">Price *</label>
                            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="image">Image</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_menu" class="btn btn-primary">Add Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Menu Modal -->
    <div class="modal fade" id="editMenuModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Menu Item</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" id="edit_menu_id" name="menu_id">
                        <div class="form-group">
                            <label for="edit_name">Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_category">Category *</label>
                            <select class="form-control" id="edit_category" name="category" required>
                                <option value="foods">Foods</option>
                                <option value="drinks">Drinks</option>
                                <option value="desserts">Desserts</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_price">Price *</label>
                            <input type="number" class="form-control" id="edit_price" name="price" step="0.01" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_description">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit_image">Image</label>
                            <div id="current_image_display"></div>
                            <input type="file" class="form-control" id="edit_image" name="image" accept="image/*">
                            <small class="form-text text-muted">Leave empty to keep current image, or select a new image to replace it.</small>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_available" name="available" checked>
                            <label class="form-check-label" for="edit_available">Available</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_menu" class="btn btn-primary">Update Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalTitle">Product Image</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body text-center">
                    <img id="fullImage" src="" alt="" style="max-width: 100%; max-height: 500px; object-fit: contain;">
                </div>
            </div>
        </div>
    </div>

    <script>
        function showFullImage(imageSrc, productName) {
            document.getElementById('fullImage').src = imageSrc;
            document.getElementById('fullImage').alt = productName;
            document.getElementById('imageModalTitle').textContent = productName;
            $('#imageModal').modal('show');
        }

        function editMenu(id) {
            // Fetch menu item data and populate edit modal
            fetch(`../api/get_menu.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data && !data.error) {
                        document.getElementById('edit_menu_id').value = data.id;
                        document.getElementById('edit_name').value = data.name;
                        document.getElementById('edit_category').value = data.category;
                        document.getElementById('edit_price').value = data.price;
                        document.getElementById('edit_description').value = data.description || '';
                        // Clear the file input since we can't pre-populate it
                        document.getElementById('edit_image').value = '';
                        // Show current image if exists
                        const currentImageDiv = document.getElementById('current_image_display');
                        if (data.image) {
                            currentImageDiv.innerHTML = '<p><strong>Current Image:</strong></p><img src="' + data.image + '" style="max-width: 100px; max-height: 100px; object-fit: cover;">';
                        } else {
                            currentImageDiv.innerHTML = '<p><em>No current image</em></p>';
                        }
                        document.getElementById('edit_available').checked = data.available == 1;
                        $('#editMenuModal').modal('show');
                    } else {
                        alert('Error loading menu item: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading menu item. Please try again.');
                });
        }

        function deleteMenu(id, name) {
            if (confirm(`Are you sure you want to delete "${name}"? Note: Items with existing orders cannot be deleted.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="menu_id" value="${id}">
                    <input type="hidden" name="delete_menu" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function toggleAvailability(id, available) {
            const action = available ? 'show' : 'hide';
            if (confirm(`Are you sure you want to ${action} this menu item?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="menu_id" value="${id}">
                    <input type="hidden" name="available" value="${available ? 1 : 0}">
                    <input type="hidden" name="toggle_availability" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
