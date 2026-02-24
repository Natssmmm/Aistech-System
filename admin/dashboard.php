<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Get dashboard statistics
$stats = [];

// Get today's stats from sales_reports
$today = date('Y-m-d');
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Ferrys Restobar</title>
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
                        <small>ADMIN PANEL</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                DASHBOARD
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="menu_management.php">
                                MENU MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">
                                FOOD INVENTORY
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="non_food_inventory.php">
                                NON-FOOD INVENTORY
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tables.php">
                                TABLE GUIDE
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                ORDERS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sales_reports.php">
                                SALES REPORTS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                FEEDBACK
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="user_management.php">
                                USER MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="logout.php">
                                LOGOUT
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 admin-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="dashboard-title">Dashboard</h1>
                    <div class="d-flex align-items-center">
                        <button id="refresh-dashboard" class="btn btn-primary mr-3">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                        <div class="welcome-message">Welcome, <?php echo htmlspecialchars($currentAdmin['name']); ?>!</div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3 id="total-orders"><?php echo $stats['total_orders']; ?></h3>
                            <p>Orders Today</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3 id="total-sales">₱<?php echo number_format($stats['total_sales'], 2); ?></h3>
                            <p>Sales Today</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3 id="pending-orders"><?php echo $stats['pending_orders']; ?></h3>
                            <p>Pending Orders</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3 id="available-tables"><?php echo $stats['available_tables']; ?></h3>
                            <p>Available Tables</p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="admin-card">
                            <h4>Quick Actions</h4>
                            <div class="row">
                                <div class="col-md-3">
                                    <a href="menu_management.php" class="btn btn-primary btn-block">Add Menu Item</a>
                                </div>
                                <div class="col-md-3">
                                    <a href="inventory.php" class="btn btn-success btn-block">Update Inventory</a>
                                </div>
                                <div class="col-md-3">
                                    <a href="tables.php" class="btn btn-warning btn-block">Manage Tables</a>
                                </div>
                                <div class="col-md-3">
                                    <a href="sales_reports.php" class="btn btn-info btn-block">View Reports</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="admin-card">
                            <h4>Recent Orders</h4>
                            <div class="table-responsive">
                                <table class="table admin-table" id="recent-orders">
                                    <thead>
                                        <tr>
                                            <th>Order #</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Total</th>
                                            <th>Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $stmt = $conn->prepare("SELECT id, order_type, order_status, total_amount, created_at FROM orders ORDER BY created_at DESC LIMIT 10");
                                        $stmt->execute();
                                        $result = $stmt->get_result();

                                        while ($order = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>#{$order['id']}</td>";
                                            echo "<td>" . ucfirst(str_replace('_', ' ', $order['order_type'])) . "</td>";
                                            echo "<td><span class='badge badge-" . getStatusColor($order['order_status']) . "'>" . ucfirst($order['order_status']) . "</span></td>";
                                            echo "<td>₱" . number_format($order['total_amount'], 2) . "</td>";
                                            echo "<td>" . date('H:i', strtotime($order['created_at'])) . "</td>";
                                            echo "</tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="admin-card">
                            <h4>Table Status</h4>
                            <div id="table-status">
                                <?php
                                $stmt = $conn->prepare("SELECT table_number, status FROM tables ORDER BY CAST(table_number AS UNSIGNED)");
                                $stmt->execute();
                                $result = $stmt->get_result();

                                while ($table = $result->fetch_assoc()) {
                                    $statusClass = $table['status'] == 'available' ? 'success' : 'danger';
                                    echo "<div class='d-flex justify-content-between mb-2'>";
                                    echo "<span>Table {$table['table_number']}</span>";
                                    echo "<span class='badge badge-{$statusClass}'>" . ucfirst($table['status']) . "</span>";
                                    echo "</div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <script src="../assets/script.js"></script>
</body>
</html>

<?php
function getStatusColor($status) {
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
