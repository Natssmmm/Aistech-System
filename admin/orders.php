<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Handle order status updates
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $orderId = intval($_POST['order_id']);
        $status = $_POST['status'];

        if (in_array($status, ['pending', 'preparing', 'ready', 'served', 'cancelled'])) {
            $stmt = $conn->prepare("UPDATE orders SET order_status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->bind_param("si", $orderId, $status);

            if ($stmt->execute()) {
                $message = "Order status updated successfully!";
                $messageType = "success";
            } else {
                $message = "Error updating order status.";
                $messageType = "danger";
            }
        }
    }
}

// Get filter parameters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$dateFilter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Build query
$query = "
    SELECT o.*, t.table_number,
           GROUP_CONCAT(CONCAT(oi.quantity, 'x ', m.name) SEPARATOR ', ') as items_summary
    FROM orders o
    LEFT JOIN tables t ON o.table_id = t.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN menus m ON oi.menu_id = m.id
";

$whereConditions = [];
$params = [];
$types = '';

if ($statusFilter && $statusFilter !== 'all') {
    $whereConditions[] = "o.order_status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($dateFilter) {
    $whereConditions[] = "DATE(o.created_at) = ?";
    $params[] = $dateFilter;
    $types .= 's';
}

if (!empty($whereConditions)) {
    $query .= " WHERE " . implode(" AND ", $whereConditions);
}

$query .= " GROUP BY o.id ORDER BY o.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Get order statistics
$stats = [];
$stmt = $conn->prepare("
    SELECT order_status, COUNT(*) as count
    FROM orders
    WHERE DATE(created_at) = ?
    GROUP BY order_status
");
$stmt->bind_param("s", $dateFilter);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $stats[$row['order_status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - Ferrys Restobar</title>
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
                                <i class="fas fa-boxes"></i> INVENTORY
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tables.php">
                                <i class="fas fa-chair"></i> TABLE GUIDE
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="orders.php">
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
                    <h1 class="order-management-title">Order Management</h1>
                    <div>
                        <a href="../kitchen/orders.php" target="_blank" class="btn btn-warning">
                            <i class="fas fa-external-link-alt"></i> Open Kitchen View
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="admin-card mb-4">
                    <form method="GET" class="form-inline">
                        <div class="form-group mr-3">
                            <label for="date" class="mr-2">Date:</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo $dateFilter; ?>">
                        </div>
                        <div class="form-group mr-3">
                            <label for="status" class="mr-2">Status:</label>
                            <select class="form-control" id="status" name="status">
                                <option value="all" <?php echo $statusFilter == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $statusFilter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="preparing" <?php echo $statusFilter == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                <option value="ready" <?php echo $statusFilter == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                <option value="served" <?php echo $statusFilter == 'served' ? 'selected' : ''; ?>>Served</option>
                                <option value="cancelled" <?php echo $statusFilter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </form>
                </div>

                <!-- Order Statistics -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['pending'] ?? 0; ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['preparing'] ?? 0; ?></h3>
                            <p>Preparing</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['ready'] ?? 0; ?></h3>
                            <p>Ready</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['served'] ?? 0; ?></h3>
                            <p>Served</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['cancelled'] ?? 0; ?></h3>
                            <p>Cancelled</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="admin-card text-center">
                            <h3><?php echo array_sum($stats); ?></h3>
                            <p>Total Orders</p>
                        </div>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="admin-card">
                    <h4>Orders for <?php echo date('M d, Y', strtotime($dateFilter)); ?></h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Type</th>
                                    <th>Table</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $order['order_type'])); ?></td>
                                        <td><?php echo $order['table_number'] ? 'Table ' . $order['table_number'] : 'Takeout'; ?></td>
                                        <td><?php echo htmlspecialchars($order['items_summary']); ?></td>
                                        <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $order['payment_method'] == 'cash' ? 'success' : 'info'; ?>">
                                                <?php echo ucfirst($order['payment_method']); ?>
                                            </span>
                                            <?php if ($order['payment_status'] == 'paid'): ?>
                                                <i class="fas fa-check-circle text-success"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo getStatusBadgeClass($order['order_status']); ?>">
                                                <?php echo ucfirst($order['order_status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <select name="status" class="form-control form-control-sm d-inline-block w-auto">
                                                    <option value="pending" <?php echo $order['order_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="preparing" <?php echo $order['order_status'] == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                                    <option value="ready" <?php echo $order['order_status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                    <option value="served" <?php echo $order['order_status'] == 'served' ? 'selected' : ''; ?>>Served</option>
                                                    <option value="cancelled" <?php echo $order['order_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn btn-sm btn-primary ml-1">Update</button>
                                            </form>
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

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
</body>
</html>

<?php
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'pending': return 'warning';
        case 'preparing': return 'info';
        case 'ready': return 'success';
        case 'served': return 'secondary';
        case 'cancelled': return 'danger';
        default: return 'light';
    }
}
?>
